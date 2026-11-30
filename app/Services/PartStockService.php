<?php

namespace App\Services;

use App\Models\Part;
use App\Models\RepairJob;
use App\Models\RepairJobPart;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartStockService
{
    /** @param array<string, mixed> $attributes */
    public function recordMovement(Part $part, int $delta, array $attributes): StockMovement
    {
        return DB::transaction(function () use ($part, $delta, $attributes) {
            $query = Part::whereKey($part->getKey());
            if ($delta === 0) {
                throw ValidationException::withMessages(['qty' => 'Enter a nonzero stock adjustment.']);
            }

            $changed = $delta > 0
                ? $query->increment('stock', $delta)
                : $query->where('stock', '>=', -$delta)->decrement('stock', -$delta);

            if ($changed !== 1) {
                throw ValidationException::withMessages(['qty' => 'Insufficient part stock.']);
            }

            return StockMovement::create(['part_id' => $part->getKey(), 'qty' => $delta] + $attributes);
        });
    }

    public function useForRepair(RepairJob $job, Part $part, int $quantity): RepairJobPart
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['qty' => 'Enter a positive quantity.']);
        }

        return DB::transaction(function () use ($job, $part, $quantity) {
            $this->recordMovement($part, -$quantity, [
                'type' => 'repair', 'reference_type' => $job->getMorphClass(),
                'reference_id' => $job->getKey(), 'unit_cost' => $part->cost,
            ]);

            return $job->parts()->create([
                'part_id' => $part->getKey(), 'qty' => $quantity, 'cost' => $part->cost, 'price' => $part->price,
            ]);
        });
    }
}
