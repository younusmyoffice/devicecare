<?php

use App\Enums\AmcStatus;
use App\Enums\BuybackStatus;
use App\Enums\OrderStatus;
use App\Enums\RepairStatus;
use App\Enums\ScrapStatus;
use App\Models\Address;
use App\Models\AmcContract;
use App\Models\BuybackRequest;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\RepairJob;
use App\Models\Review;
use App\Models\ScrapPickup;

/*
|--------------------------------------------------------------------------
| Model factories
|--------------------------------------------------------------------------
*/

it('builds products in every condition and stock state', function () {
    $product = Product::factory()->create();

    expect($product->condition_type->value)->toBe('refurbished')
        ->and($product->grade->value)->toBe('a')
        ->and($product->price)->toBeGreaterThan(0)
        ->and($product->is_active)->toBeTrue();

    expect(Product::factory()->secondHand()->create()->condition_type->value)->toBe('second_hand')
        ->and(Product::factory()->openBox()->create()->grade->value)->toBe('a_plus')
        ->and(Product::factory()->soldOut()->create()->stock_qty)->toBe(0)
        ->and(Product::factory()->inactive()->create()->is_active)->toBeFalse()
        ->and(Product::factory()->featured()->create()->is_featured)->toBeTrue();
});

it('builds orders at every lifecycle step', function () {
    expect(Order::factory()->create()->status)->toBe(OrderStatus::Placed);

    $shipped = Order::factory()->shipped()->create();

    expect($shipped->status)->toBe(OrderStatus::Shipped)
        ->and($shipped->tracking_no)->not->toBeNull()
        ->and(Order::factory()->paid()->create()->isPaid())->toBeTrue()
        ->and(Order::factory()->delivered()->create()->status)->toBe(OrderStatus::Delivered)
        ->and(Order::factory()->cancelled()->create()->status)->toBe(OrderStatus::Cancelled);
});

it('builds repair jobs at every lifecycle step', function () {
    expect(RepairJob::factory()->create()->status)->toBe(RepairStatus::Booked);

    $assigned = RepairJob::factory()->assigned()->create();
    expect($assigned->status)->toBe(RepairStatus::TechnicianAssigned)
        ->and($assigned->technician_id)->not->toBeNull();

    $quoted = RepairJob::factory()->quoted()->create();
    expect($quoted->status)->toBe(RepairStatus::QuoteSent)
        ->and($quoted->approval_token)->not->toBeNull();

    expect(RepairJob::factory()->inProgress()->create()->status)->toBe(RepairStatus::InProgress)
        ->and(RepairJob::factory()->ready()->create()->status)->toBe(RepairStatus::Ready)
        ->and(RepairJob::factory()->delivered()->create()->status)->toBe(RepairStatus::Delivered)
        ->and(RepairJob::factory()->cancelled()->create()->status)->toBe(RepairStatus::Cancelled);
});

it('builds addresses, coupons and reviews with their states', function () {
    $address = Address::factory()->default()->create();
    expect($address->is_default)->toBeTrue()
        ->and(Address::factory()->office()->create()->label)->toBe('Office');

    expect(Coupon::factory()->expired()->create()->isUsable(100000))->toBeFalse()
        ->and(Coupon::factory()->exhausted()->create()->isUsable(100000))->toBeFalse()
        ->and(Coupon::factory()->inactive()->create()->isUsable(100000))->toBeFalse()
        ->and(Coupon::factory()->create()->isUsable(100000))->toBeTrue()
        ->and(Coupon::factory()->fixed()->create()->type)->toBe('fixed');

    expect(Review::factory()->create()->is_approved)->toBeFalse()
        ->and(Review::factory()->approved()->create()->is_approved)->toBeTrue();
});

it('builds scrap pickups, buybacks and AMC contracts through their statuses', function () {
    expect(ScrapPickup::factory()->create()->status)->toBe(ScrapStatus::Requested)
        ->and(ScrapPickup::factory()->scheduled()->create()->status)->toBe(ScrapStatus::Scheduled)
        ->and(ScrapPickup::factory()->collected()->create()->status)->toBe(ScrapStatus::Collected)
        ->and(ScrapPickup::factory()->paid()->create()->status)->toBe(ScrapStatus::Paid)
        ->and(ScrapPickup::factory()->cancelled()->create()->status)->toBe(ScrapStatus::Cancelled);

    expect(BuybackRequest::factory()->create()->status)->toBe(BuybackStatus::Requested)
        ->and(BuybackRequest::factory()->inspected()->create()->status)->toBe(BuybackStatus::Inspected)
        ->and(BuybackRequest::factory()->accepted()->create()->status)->toBe(BuybackStatus::Accepted)
        ->and(BuybackRequest::factory()->paid()->create()->status)->toBe(BuybackStatus::Paid)
        ->and(BuybackRequest::factory()->cancelled()->create()->status)->toBe(BuybackStatus::Cancelled);

    expect(AmcContract::factory()->create()->status)->toBe(AmcStatus::Draft)
        ->and(AmcContract::factory()->active()->create()->status)->toBe(AmcStatus::Active)
        ->and(AmcContract::factory()->expired()->create()->status)->toBe(AmcStatus::Expired)
        ->and(AmcContract::factory()->cancelled()->create()->status)->toBe(AmcStatus::Cancelled);
});
