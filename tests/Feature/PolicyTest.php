<?php

use App\Models\Address;
use App\Models\AmcContract;
use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\User;
use App\Policies\AddressPolicy;
use App\Policies\AmcContractPolicy;
use App\Policies\BuybackRequestPolicy;
use App\Policies\OrderPolicy;
use App\Policies\RepairJobPolicy;
use App\Policies\ScrapPickupPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('registers a policy for every customer-owned model', function () {
    expect(Gate::getPolicyFor(RepairJob::class))->toBeInstanceOf(RepairJobPolicy::class)
        ->and(Gate::getPolicyFor(Order::class))->toBeInstanceOf(OrderPolicy::class)
        ->and(Gate::getPolicyFor(BuybackRequest::class))->toBeInstanceOf(BuybackRequestPolicy::class)
        ->and(Gate::getPolicyFor(ScrapPickup::class))->toBeInstanceOf(ScrapPickupPolicy::class)
        ->and(Gate::getPolicyFor(Address::class))->toBeInstanceOf(AddressPolicy::class)
        ->and(Gate::getPolicyFor(AmcContract::class))->toBeInstanceOf(AmcContractPolicy::class);
});

it('lets the owner view and act, office staff view only, and strangers nothing', function () {
    $order = Order::query()->whereNotNull('user_id')->firstOrFail();
    $owner = $order->user;
    $admin = userWithRole('admin');
    $stranger = userWithRole('customer');

    expect(Gate::forUser($owner)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('own', $order))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('own', $order))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('view', $order))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('own', $order))->toBeFalse();
});

it('lets only the assigned technician (plus owner and office) see a repair job and its job card', function () {
    $job = RepairJob::query()->whereNotNull('technician_id')->whereNotNull('user_id')->firstOrFail();
    $otherTech = userWithRole('technician');

    expect(Gate::forUser($job->technician)->allows('downloadJobCard', $job))->toBeTrue()
        ->and(Gate::forUser($job->user)->allows('downloadJobCard', $job))->toBeTrue()
        ->and(Gate::forUser($otherTech)->allows('downloadJobCard', $job))->toBeFalse()
        ->and(Gate::forUser($otherTech)->allows('view', $job))->toBeFalse()
        ->and(Gate::forUser($job->technician)->allows('own', $job))->toBeFalse();
});

it('lets only the assigned pickup agent see a pickup besides owner and office', function () {
    $pickup = ScrapPickup::query()->firstOrFail();
    $assigned = userWithRole('pickup_agent');
    $pickup->update(['agent_id' => $assigned->id]);
    $other = userWithRole('pickup_agent');

    expect(Gate::forUser($assigned)->allows('view', $pickup->fresh()))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $pickup->fresh()))->toBeFalse()
        ->and(Gate::forUser($assigned)->allows('own', $pickup->fresh()))->toBeFalse();
});

it('never treats an unowned record as owned', function () {
    $pickup = ScrapPickup::query()->firstOrFail();
    $pickup->update(['user_id' => null]);

    expect(Gate::forUser(userWithRole('customer'))->allows('own', $pickup->fresh()))->toBeFalse();
});
