<?php

use App\Models\Address;
use App\Models\City;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('scopes the account summary, address book and reward statement to the API customer', function () {
    $this->seed();
    $buyer = User::factory()->create();
    $other = User::factory()->create();
    Order::factory()->for($buyer)->create();
    Order::factory()->for($other)->create();
    $buyer->addRewardPoints(25, 'Referral');
    Sanctum::actingAs($buyer);
    $this->patchJson('/api/v1/me', ['name' => 'New name'])->assertOk();
    expect($buyer->fresh()->name)->toBe('New name');
    $this->getJson('/api/v1/me/summary')->assertOk()->assertJsonPath('orders.total', 1)->assertJsonPath('reward_points', 25);
    $this->getJson('/api/v1/me/rewards')->assertOk()->assertJsonPath('data.data.0.reason', 'Referral');
    $old = Address::factory()->for($buyer)->create(['is_default' => true]);
    $private = Address::factory()->for($other)->create();
    $payload = ['label' => 'Office', 'name' => 'Buyer', 'phone' => '9876543210', 'line1' => 'Unit 4', 'city_id' => City::firstOrFail()->id, 'pincode' => '560038', 'is_default' => true];
    $id = $this->postJson('/api/v1/me/addresses', $payload)->assertCreated()->json('data.id');
    $this->getJson('/api/v1/me/addresses')->assertOk()->assertJsonCount(2, 'data')->assertJsonMissing(['id' => $private->id]);
    expect($old->fresh()->is_default)->toBeFalse();
    $this->deleteJson('/api/v1/me/addresses/'.$private->id)->assertForbidden();
    $this->deleteJson('/api/v1/me/addresses/'.$id)->assertOk();
    $this->assertDatabaseMissing('addresses', ['id' => $id]);
});

it('shows the customer their service and order records and protects another customer’s records', function () {
    $this->seed();
    $buyer = User::factory()->create();
    $order = Order::factory()->for($buyer)->paid()->create();
    $other = Order::factory()->create();
    $job = RepairJob::factory()->for($buyer)->delivered()->create();
    $this->actingAs($buyer);
    $this->get('/account')->assertOk()->assertSee($order->code);
    $this->get('/account/orders')->assertOk()->assertSee($order->code)->assertDontSee($other->code);
    $this->get('/account/orders/'.$other->code)->assertForbidden();
    $this->get('/account/repairs/'.$job->code)->assertOk()->assertSee($job->code);
    $this->post('/account/repairs/'.$job->code.'/rate', ['rating' => 4, 'comment' => 'Quick service'])->assertRedirect();
    expect($job->reviews()->sole()->is_approved)->toBeFalse();
    $this->post('/account/repairs/'.$job->code.'/warranty', ['issue' => 'Screen flickers'])->assertRedirect();
    expect($job->warrantyClaims()->sole()->issue)->toBe('Screen flickers');
    foreach (['repairs', 'sell', 'pickups', 'invoices', 'addresses', 'wishlist', 'profile', 'amc', 'referrals'] as $page) {
        $this->get('/account/'.$page)->assertOk();
    }
});

it('keeps tracking invoices private until the phone matches the booking', function () {
    $order = Order::factory()->paid()->create(['customer_phone' => '9876543210']);
    $this->get(route('track.invoice', $order->code))->assertForbidden();
    $this->post(route('track.lookup'), ['code' => $order->code, 'phone' => '9888888888'])->assertSessionHasErrors('phone');
    $this->post(route('track.lookup'), ['code' => $order->code, 'phone' => '+919876543210'])->assertRedirect(route('track.show', $order->code));
    $this->get(route('track.show', $order->code))->assertOk()->assertViewHas('authorised', true);
    $this->get(route('track.invoice', $order->code))->assertDownload();
    $this->getJson('/api/v1/track/'.$order->code)->assertOk()->assertJsonPath('amount.paise', $order->total);
});
