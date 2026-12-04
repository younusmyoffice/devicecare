<?php

use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

it('exports paid sales with the correct interstate and local tax split to finance staff', function () {
    config(['brand.state' => 'Karnataka']);
    $orders = [];
    foreach (['Karnataka', 'Kerala'] as $state) {
        $orders[] = Order::factory()->paid()->create(['shipping_address' => ['state' => $state], 'tax' => 1800, 'total' => 11800]);
    }
    $unpaid = Order::factory()->create();
    $path = route('admin.reports.gst');
    $this->actingAs($unpaid->user)->get($path)->assertForbidden();
    $csv = $this->actingAs(User::where('phone', '9000000001')->firstOrFail())->get($path)->assertOk()->streamedContent();
    $rows = collect(explode("\n", trim($csv)))->map(fn ($row) => str_getcsv($row))->keyBy(0);
    expect(array_slice($rows[$orders[0]->code], 4, 5))->toBe(['100.00', '9.00', '9.00', '0.00', '118.00'])
        ->and(array_slice($rows[$orders[1]->code], 4, 5))->toBe(['100.00', '0.00', '0.00', '18.00', '118.00'])
        ->and($rows->has($unpaid->code))->toBeFalse();
});

it('limits repair billing details to authorised staff in the admin panel', function () {
    $job = RepairJob::factory()->quoted()->create();
    $path = '/admin/repair-jobs/'.$job->getRouteKey();
    $this->actingAs($job->user)->get($path)->assertForbidden();
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail())->get($path)->assertOk()->assertSee($job->code)->assertSee('Quote amount');
    $this->get($path.'/edit')->assertOk()->assertSee('Save changes');
});

it('scopes the technician visit list to assigned or unassigned contracts', function () {
    $tech = User::where('phone', '9000000002')->firstOrFail();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $contracts = [];
    foreach ([$tech->id, null, $other->id] as $assigned) {
        $contract = AmcContract::create(['code' => 'AMC-TEST-'.count($contracts), 'user_id' => $owner->id, 'amc_plan_id' => AmcPlan::firstOrFail()->id,
            'company_name' => 'Maintenance '.count($contracts), 'devices_count' => 2, 'start_date' => today(), 'end_date' => today()->addYear(), 'amount' => 20000, 'status' => 'active']);
        $contract->visits()->create(['scheduled_for' => now()->addDay(), 'technician_id' => $assigned, 'status' => 'scheduled']);
        $contracts[] = $contract;
    }
    $this->actingAs($owner)->get('/technician/amc-visits')->assertForbidden();
    $this->actingAs($tech)->get('/technician/amc-visits')->assertOk()->assertSee($contracts[0]->code)->assertSee($contracts[1]->code)->assertDontSee($contracts[2]->code);
    $this->get('/technician/parts')->assertOk()->assertSee('SKU');
    $this->get('/technician/parts/create')->assertOk()->assertSee('SKU', false);
});
