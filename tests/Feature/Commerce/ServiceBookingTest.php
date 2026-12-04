<?php

use App\Livewire\Repair\BookingWizard;
use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Models\DeviceModel;
use App\Models\RepairJob;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
});

it('books a priced repair only after the customer verifies the service address and phone', function () {
    $model = DeviceModel::active()->firstOrFail();
    $service = Service::active()->where(fn ($query) => $query->where('category_id', $model->category_id)->orWhereNull('category_id'))->firstOrFail();
    $slot = TimeSlot::active()->where('service_type', 'repair')->firstOrFail();
    $this->getJson('/api/v1/catalog/brands?category_id='.$model->category_id)->assertOk()->assertJsonFragment(['id' => $model->brand_id]);
    $this->getJson('/api/v1/catalog/models?'.http_build_query(['q' => $model->name, 'category_id' => $model->category_id, 'brand_id' => $model->brand_id]))->assertOk()->assertJsonFragment(['slug' => $model->slug]);
    $this->getJson('/api/v1/repair/prices?device_model_id='.$model->id)->assertOk()->assertJsonFragment(['slug' => $service->slug]);
    $page = Livewire::test(BookingWizard::class);
    $page->call('selectCategory', $model->category_id)
        ->call('selectBrand', $model->brand_id)
        ->call('selectModel', $model->id)
        ->call('confirmModel');
    $page->call('continueToMode')->assertHasErrors('serviceIds');
    $page->call('toggleService', $service->id)->call('continueToMode')->call('continueToAddress');
    $page->set('addressLine1', 'Workshop 10')->set('pincode', '000000')->call('checkPincode')->assertHasErrors('pincode');
    $page->set('pincode', '560038')->call('continueToSlot')->assertSet('step', 7);
    $page->set('timeSlotId', $slot->id)->call('continueToVerify')->assertSet('step', 8);
    $page->set('name', 'Repair buyer')->set('phone', '9888800111')->call('sendOtp')->assertSet('otpSent', true);
    $page->set('otp', '000000')->call('book')->assertHasErrors('otp');
    $page->set('otp', '123456')->call('book')->assertSet('step', 9);

    $job = RepairJob::where('code', $page->get('bookingCode'))->sole();
    expect($job->user->phone)->toBe('9888800111')->and($job->services()->count())->toBe(1)->and($job->time_slot_id)->toBe($slot->id);
});

it('calculates AMC purchase and renewal amounts and restricts payment to the owner', function () {
    $owner = User::factory()->create();
    $plan = AmcPlan::where('is_active', true)->firstOrFail();
    $devices = max(2, $plan->min_devices);
    $path = route('business.amc', $plan->slug);
    $this->get($path)->assertOk()->assertSee($plan->name);
    $this->actingAs($owner)->post($path, ['company_name' => 'Test buyer', 'devices_count' => $devices])->assertRedirect(route('account.amc'));
    $contract = AmcContract::whereBelongsTo($owner)->sole();
    expect($contract->amount)->toBe($plan->price_per_device * $devices);
    $renew = route('account.amc.renew', $contract->code);
    $this->actingAs(User::factory()->create())->post($renew)->assertForbidden();
    $this->actingAs($owner)->post($renew)->assertRedirect();
    $renewal = AmcContract::whereBelongsTo($owner)->where('id', '!=', $contract->id)->sole();
    $pay = route('payables.pay', ['amc', $renewal->code]);
    $this->actingAs(User::factory()->create())->get($pay)->assertForbidden();
    $this->actingAs($owner)->get($pay)->assertOk();
    $this->post(route('payables.verify', ['amc', $renewal->code]))->assertRedirect(route('account.dashboard'));
    expect($renewal->fresh()->status->value)->toBe('active');
});
