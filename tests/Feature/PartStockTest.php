<?php

use App\Models\Part;
use App\Models\RepairJob;
use App\Services\PartStockService;
use Illuminate\Validation\ValidationException;

it('rejects a stale repair allocation and leaves its ledger unchanged', function () {
    $part = Part::create(['name' => 'Battery', 'sku' => 'TEST-BAT', 'stock' => 1, 'price' => 900, 'cost' => 400]);
    $job = RepairJob::factory()->create();
    $service = app(PartStockService::class);
    $service->useForRepair($job, $part, 1);
    expect(fn () => $service->useForRepair($job, $part, 1))->toThrow(ValidationException::class);
    expect($part->refresh()->stock)->toBe(0)->and($job->parts()->count())->toBe(1);
    $this->assertDatabaseCount('stock_movements', 1);
});

it('applies signed adjustments only when the current balance covers them', function () {
    $part = Part::create(['name' => 'Cable', 'sku' => 'TEST-CAB', 'stock' => 0]);
    $service = app(PartStockService::class);
    $service->recordMovement($part, 3, ['type' => 'received']);
    expect(fn () => $service->recordMovement($part, -4, ['type' => 'issued']))->toThrow(ValidationException::class);
    $service->recordMovement($part, -2, ['type' => 'issued']);
    expect($part->refresh()->stock)->toBe(1);
    $this->assertDatabaseCount('stock_movements', 2);
});
