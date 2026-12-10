<?php

namespace App\Services;

use App\Enums\InventoryStage;
use App\Models\BuybackRequest;
use App\Models\InventoryUnit;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use App\Support\CodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function acquireFromBuyback(BuybackRequest $request): InventoryUnit
    {
        $existing = InventoryUnit::where('source_type', BuybackRequest::class)
            ->where('source_id', $request->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($request) {
            $model = $request->deviceModel;

            $unit = InventoryUnit::create([
                'code' => CodeGenerator::next('INV'),
                'source_type' => BuybackRequest::class,
                'source_id' => $request->id,
                'device_model_id' => $model?->id,
                'brand_id' => $model?->brand_id,
                'name' => $model?->fullName() ?? 'Device from buyback '.$request->code,
                'serial_no' => $request->imei,
                'imei' => $request->imei,
                'grade' => $request->inspection_checklist['grade'] ?? 'a',
                'purchase_cost' => $request->agreedPrice(),
                'stage' => InventoryStage::Acquired,
                'acquired_at' => now(),
                'notes' => 'Created from buyback '.$request->code,
            ]);

            $unit->stageLogs()->create([
                'stage' => InventoryStage::Acquired,
                'note' => 'Received from buyback '.$request->code,
            ]);

            return $unit;
        });
    }

    public function transition(InventoryUnit $unit, InventoryStage $next, ?User $actor = null, ?string $note = null): InventoryUnit
    {
        if ($unit->stage === $next) {
            return $unit;
        }

        if (! $unit->stage->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'stage' => "Cannot move unit from {$unit->stage->label()} to {$next->label()}.",
            ]);
        }

        DB::transaction(function () use ($unit, $next, $actor, $note) {
            $attributes = ['stage' => $next];

            if ($next === InventoryStage::Listed) {
                $attributes['listed_at'] = now();
            }

            if ($next === InventoryStage::Sold) {
                $attributes['sold_at'] = now();
            }

            $unit->update($attributes);

            $unit->stageLogs()->create([
                'stage' => $next,
                'note' => $note,
                'changed_by' => $actor?->id,
            ]);
        });

        return $unit->fresh();
    }

    public function addRefurbCost(InventoryUnit $unit, int $costPaise): InventoryUnit
    {
        $unit->increment('refurb_cost', $costPaise);

        return $unit->fresh();
    }

    /**
     * Add a sellable serial unit to an existing product from the admin panel.
     *
     * @param  array<string, mixed>  $data
     */
    public function addSellableUnit(Product $product, array $data): ProductUnit
    {
        $serial = trim((string) $data['serial_no']);

        if ($serial === '') {
            throw ValidationException::withMessages(['serial_no' => 'Enter the unit serial number.']);
        }

        if ($product->units()->where('serial_no', $serial)->exists()) {
            throw ValidationException::withMessages(['serial_no' => 'This serial number is already recorded for the product.']);
        }

        return DB::transaction(function () use ($product, $data, $serial) {
            $unit = InventoryUnit::create([
                'code' => CodeGenerator::next('INV'),
                'source_type' => 'manual',
                'name' => $product->title,
                'serial_no' => $serial,
                'brand_id' => $product->brand_id,
                'device_model_id' => $product->device_model_id,
                'grade' => $product->grade?->value,
                'purchase_cost' => (int) ($data['purchase_cost'] ?? 0),
                'supplier_id' => $data['supplier_id'] ?? null,
                'stage' => InventoryStage::Listed,
                'acquired_at' => $data['acquired_at'] ?? now(),
                'listed_at' => now(),
                'notes' => $data['notes'] ?? 'Added from the admin product form.',
            ]);

            $productUnit = ProductUnit::create([
                'product_id' => $product->id,
                'inventory_unit_id' => $unit->id,
                'serial_no' => $serial,
                'status' => 'available',
            ]);

            $unit->update(['product_unit_id' => $productUnit->id]);

            $unit->stageLogs()->create([
                'stage' => InventoryStage::Listed,
                'note' => 'Serial unit added to '.$product->title,
            ]);

            $this->syncStock($product);

            return $productUnit->fresh();
        });
    }

    public function syncStock(Product $product): int
    {
        $available = $product->units()->where('status', 'available')->count();

        $product->update(['stock_qty' => $available]);

        return $available;
    }

    /**
     * Create a sellable product from a refurbished unit and link them.
     *
     * @param  array<string, mixed>  $data
     */
    public function listForSale(InventoryUnit $unit, array $data): Product
    {
        if (! $unit->stage->canTransitionTo(InventoryStage::Listed)) {
            throw ValidationException::withMessages(['stage' => 'This unit cannot be listed from its current stage.']);
        }

        return DB::transaction(function () use ($unit, $data) {
            $product = Product::create([
                'slug' => $data['slug'] ?? Str::slug(($data['title'] ?? $unit->name).' '.Str::lower(Str::random(5))),
                'title' => $data['title'] ?? $unit->name,
                'brand_id' => $unit->brand_id,
                'device_model_id' => $unit->device_model_id,
                'condition_type' => $data['condition_type'] ?? 'refurbished',
                'grade' => $data['grade'] ?? 'a',
                'cpu' => $data['cpu'] ?? null,
                'generation' => $data['generation'] ?? null,
                'ram' => $data['ram'] ?? null,
                'storage' => $data['storage'] ?? null,
                'storage_type' => $data['storage_type'] ?? 'SSD',
                'screen_size' => $data['screen_size'] ?? null,
                'resolution' => $data['resolution'] ?? null,
                'gpu' => $data['gpu'] ?? null,
                'os' => $data['os'] ?? null,
                'battery_health' => $data['battery_health'] ?? null,
                'warranty_months' => $data['warranty_months'] ?? 6,
                'accessories' => $data['accessories'] ?? 'Charger',
                'cosmetic_notes' => $data['cosmetic_notes'] ?? null,
                'description' => $data['description'] ?? null,
                'usage_tags' => $data['usage_tags'] ?? ['office'],
                'photos' => $data['photos'] ?? [],
                'price' => $data['price'],
                'mrp' => $data['mrp'] ?? null,
                'stock_qty' => 1,
                'sku' => $data['sku'] ?? 'SKU-'.$unit->code,
                'is_active' => true,
                'is_featured' => $data['is_featured'] ?? false,
            ]);

            $productUnit = ProductUnit::create([
                'product_id' => $product->id,
                'inventory_unit_id' => $unit->id,
                'serial_no' => $unit->serial_no,
                'status' => 'available',
            ]);

            $unit->update(['product_unit_id' => $productUnit->id]);

            $this->transition($unit, InventoryStage::Listed, null, 'Listed as '.$product->title);

            return $product->fresh();
        });
    }
}
