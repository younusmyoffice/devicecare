<?php

use App\Enums\PaymentStatus;
use App\Filament\Admin\Resources\AmcContracts\Schemas\AmcContractForm;
use App\Filament\Admin\Resources\BuybackRequests\Schemas\BuybackRequestForm;
use App\Filament\Admin\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Admin\Resources\DeviceCategories\Pages\CreateDeviceCategory;
use App\Filament\Admin\Resources\Orders\Pages\EditOrder;
use App\Filament\Admin\Resources\Orders\Pages\ListOrders;
use App\Filament\Admin\Resources\Products\Pages\CreateProduct;
use App\Filament\Admin\Resources\Products\Pages\EditProduct;
use App\Filament\Admin\Resources\RepairJobs\RepairJobResource;
use App\Filament\Admin\Resources\RepairJobs\Schemas\RepairJobForm;
use App\Filament\Admin\Resources\ScrapPickups\Schemas\ScrapPickupForm;
use App\Models\Coupon;
use App\Models\DeviceCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Schemas\Schema;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Admin CRUD (Filament)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->seed();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail());
});

function validProductPayload(array $overrides = []): array
{
    return array_merge([
        'slug' => 'filament-laptop',
        'title' => 'Filament Laptop',
        'condition_type' => 'refurbished',
        'grade' => 'a',
        'cpu' => 'Intel Core i5',
        'ram' => '8GB',
        'storage' => '256GB',
        'warranty_months' => 6,
        'price' => 2899900,
        'mrp' => 5999900,
        'stock_qty' => 3,
        'is_active' => true,
        'is_featured' => false,
    ], $overrides);
}

it('creates a product from the admin form', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm(validProductPayload())
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('slug', 'filament-laptop')->firstOrFail();

    expect($product->price)->toBe(2899900)
        ->and($product->stock_qty)->toBe(3);
});

it('rejects a product without the required fields', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm(validProductPayload(['title' => '', 'price' => null]))
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'price' => 'required']);

    expect(Product::where('slug', 'filament-laptop')->exists())->toBeFalse();
});

it('edits a product price from the admin form', function () {
    $product = Product::create(validProductPayload(['slug' => 'edit-me']));

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['price' => 2499900])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->fresh()->price)->toBe(2499900);
});

it('creates a device category and a coupon', function () {
    Livewire::test(CreateDeviceCategory::class)
        ->fillForm([
            'name' => 'Wearables',
            'slug' => 'wearables',
            'is_active' => true,
            'sort_order' => 5,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateCoupon::class)
        ->fillForm([
            'code' => 'CRUD10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 0,
            'used_count' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DeviceCategory::where('slug', 'wearables')->exists())->toBeTrue()
        ->and(Coupon::where('code', 'CRUD10')->exists())->toBeTrue();
});

it('blocks the create form when the role lacks the permission', function () {
    $manager = User::factory()->create(['type' => 'staff']);
    $manager->assignRole('store_manager');
    $this->actingAs($manager);

    $this->get('/admin/coupons/create')->assertForbidden();
    $this->get('/admin/products/create')->assertSuccessful();
});

it('offers staff a partial Cashfree refund using the captured payment', function () {
    Setting::set('authority.admin.refund_limit', '100000', 'authority', 'integer');
    $order = Order::factory()->paid()->create(['payment_method' => 'cashfree', 'payment_gateway' => 'cashfree']);
    $order->payments()->create(['gateway' => 'cashfree', 'method' => 'cashfree', 'gateway_id' => 'cf_ref', 'amount' => $order->total, 'status' => 'paid']);
    Livewire::test(ListOrders::class)
        ->assertTableActionVisible('refund', $order)
        ->callTableAction('refund', $order, ['amount' => 250, 'reason' => 'Damaged accessory', 'request_key' => (string) str()->uuid()])
        ->assertHasNoFormErrors();
    expect($order->fresh()->payment_status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and($order->payments()->where('refund_reason', 'Damaged accessory')->firstOrFail()->amount)->toBe(250);
});

it('refuses a refund above the staff authority limit', function () {
    Setting::set('authority.admin.refund_limit', '100', 'authority', 'integer');
    $order = Order::factory()->paid()->create(['payment_method' => 'cashfree', 'payment_gateway' => 'cashfree']);
    $order->payments()->create(['gateway' => 'cashfree', 'method' => 'cashfree', 'gateway_id' => 'cf_ref2', 'amount' => $order->total, 'status' => 'paid']);

    Livewire::test(ListOrders::class)
        ->callTableAction('refund', $order, ['amount' => 250, 'reason' => 'Goodwill', 'request_key' => (string) str()->uuid()]);

    expect($order->fresh()->payment_status)->not->toBe(PaymentStatus::PartiallyRefunded);
});

it('keeps order and payment status out of the editable order form', function () {
    $order = Order::factory()->create();
    Livewire::test(EditOrder::class, ['record' => $order->code])
        ->assertFormFieldDoesNotExist('status')
        ->assertFormFieldDoesNotExist('payment_status');
});

it('protects workflow fields across staff forms', function (string $form) {
    $schema = $form::configure(Schema::make());
    $fields = collect($schema->getComponents(withHidden: true))->filter(fn ($component) => $component instanceof Field)
        ->map(fn ($field) => $field->getName());
    expect($fields->contains('status'))->toBeFalse()->and($fields->contains('payment_status'))->toBeFalse();
})->with([
    App\Filament\Agent\Resources\BuybackRequests\Schemas\BuybackRequestForm::class,
    App\Filament\Agent\Resources\ScrapPickups\Schemas\ScrapPickupForm::class,
    App\Filament\Technician\Resources\RepairJobs\Schemas\RepairJobForm::class,
    AmcContractForm::class,
    ScrapPickupForm::class,
    BuybackRequestForm::class,
    RepairJobForm::class,
]);

it('finds repair jobs by code and customer details in admin global search', function () {
    $customer = User::factory()->create(['name' => 'Searchable Repair Customer', 'phone' => '9000012345']);
    $job = RepairJob::factory()->for($customer, 'user')->create();

    foreach ([$job->code, $customer->name, $customer->phone] as $term) {
        expect(RepairJobResource::getGlobalSearchResults($term)->pluck('title'))->toContain($job->code);
    }
});
