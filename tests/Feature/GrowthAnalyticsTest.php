<?php

use App\Models\InventoryUnit;
use App\Models\Order;
use App\Models\User;
use App\Services\GrowthAnalytics;
use Illuminate\Support\Carbon;

it('measures inventory profit and age without treating missing sale prices as zero', function () {
    Carbon::setTestNow('2026-11-30 12:00:00');
    try {
        InventoryUnit::create(['code' => 'INV-A', 'name' => 'Laptop', 'stage' => 'sold', 'sold_at' => now(), 'sold_price' => 15000, 'purchase_cost' => 10000, 'refurb_cost' => 2000]);
        InventoryUnit::create(['code' => 'INV-B', 'name' => 'Unknown sale', 'stage' => 'sold', 'sold_at' => now(), 'purchase_cost' => 1000]);
        InventoryUnit::create(['code' => 'INV-C', 'name' => 'Old stock', 'stage' => 'listed', 'acquired_at' => now()->subDays(91), 'purchase_cost' => 7000]);
        $report = app(GrowthAnalytics::class)->report(now());
        expect($report['profit'])->toBe(3000)->and($report['margin'])->toBe(20.0)->and($report['missing_prices'])->toBe(1)
            ->and($report['ages']['91+ days'])->toBe(['units' => 1, 'cost' => 7000]);
    } finally {
        Carbon::setTestNow();
    }
});

it('counts distinct customers per cohort month and excludes unpaid orders', function () {
    $user = User::factory()->create();
    foreach (['2026-09-01', '2026-09-15', '2026-10-02'] as $date) {
        Order::factory()->paid()->create(['user_id' => $user->id, 'paid_at' => $date]);
    }
    Order::factory()->create(['user_id' => $user->id]);
    $report = app(GrowthAnalytics::class)->report(Carbon::parse('2026-11-01'));
    expect($report['cohorts']['2026-09']['customers'])->toBe(1)
        ->and(array_slice($report['cohorts']['2026-09']['retained'], 0, 3))->toBe([1, 1, 0]);
});

it('handles an empty report', function () {
    $report = app(GrowthAnalytics::class)->report(now());
    expect($report['margin'])->toBeNull()->and($report['profit'])->toBe(0)->and($report['cohorts'])->toBe([]);
});
