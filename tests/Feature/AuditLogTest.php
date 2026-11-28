<?php

use App\Models\Product;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/*
|--------------------------------------------------------------------------
| Admin audit trail
|--------------------------------------------------------------------------
*/

function auditProduct(array $attributes = []): Product
{
    return Product::create(array_merge([
        'slug' => 'audit-'.uniqid(),
        'title' => 'Audit Product',
        'condition_type' => 'refurbished',
        'grade' => 'a',
        'price' => 2500000,
        'stock_qty' => 2,
        'warranty_months' => 6,
        'is_active' => true,
    ], $attributes));
}

beforeEach(function () {
    $this->seed();
});

it('records a created, updated and deleted entry for a staff write', function () {
    $admin = User::where('phone', '9000000001')->firstOrFail();
    $this->actingAs($admin);

    $product = auditProduct();
    $product->update(['price' => 2300000]);
    $product->delete();

    $entries = Activity::where('log_name', 'admin')
        ->where('subject_type', Product::class)
        ->pluck('description');

    expect($entries)->toHaveCount(3)
        ->and($entries->all())->toContain('Product created', 'Product updated', 'Product deleted');
});

it('stores the changed values without leaking secrets', function () {
    $admin = User::where('phone', '9000000001')->firstOrFail();
    $this->actingAs($admin);

    $user = User::factory()->create();
    $user->update(['name' => 'Renamed Customer']);

    $entry = Activity::where('log_name', 'admin')
        ->where('subject_type', User::class)
        ->where('description', 'User updated')
        ->latest('id')
        ->firstOrFail();

    expect($entry->properties['changes']['after']['name'])->toBe('Renamed Customer')
        ->and($entry->properties['changes']['after'] ?? [])->not->toHaveKey('password');
});

it('does not log customer activity as an admin audit entry', function () {
    $customer = User::where('phone', '9000000004')->firstOrFail();
    $this->actingAs($customer);

    $before = Activity::where('log_name', 'admin')->count();
    auditProduct();

    $customer->addresses()->create([
        'label' => 'Home',
        'name' => $customer->name,
        'phone' => $customer->phone,
        'line1' => '1 Audit Road',
        'city_id' => $customer->city_id,
        'pincode' => '560038',
        'is_default' => true,
    ]);

    expect(Activity::where('log_name', 'admin')->count())->toBe($before);
});

it('does not log writes made by a signed-out visitor', function () {
    $before = Activity::count();
    auditProduct();

    expect(Activity::count())->toBe($before);
});
