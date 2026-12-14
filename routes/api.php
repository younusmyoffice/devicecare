<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BuybackController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\ExtrasController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\RepairBookingController;
use App\Http\Controllers\Api\V1\ScrapPickupController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\TrackController as ApiTrackController;
use App\Http\Middleware\RequireStaffFactor;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/otp', [AuthController::class, 'sendOtp'])->middleware('throttle:otp')->name('auth.otp');
    Route::post('auth/verify', [AuthController::class, 'verify'])->middleware('throttle:otp')->name('auth.verify');

    Route::get('catalog/categories', [CatalogController::class, 'categories'])->name('catalog.categories');
    Route::get('catalog/brands', [CatalogController::class, 'brands'])->name('catalog.brands');
    Route::get('catalog/models', [CatalogController::class, 'models'])->name('catalog.models');
    Route::get('catalog/cities', [CatalogController::class, 'cities'])->name('catalog.cities');
    Route::get('repair/prices', [CatalogController::class, 'repairPrices'])->middleware('feature:repairs')->name('repair.prices');
    Route::get('scrap/rates', [CatalogController::class, 'scrapRates'])->middleware('feature:scrap')->name('scrap.rates');

    Route::get('products', [ProductController::class, 'index'])->middleware('feature:shop')->name('products.index');
    Route::get('products/{slug}', [ProductController::class, 'show'])->middleware('feature:shop')->name('products.show');

    Route::get('buyback/models', [BuybackController::class, 'models'])->middleware('feature:buyback')->name('buyback.models');
    Route::post('buyback/quote', [BuybackController::class, 'quote'])->middleware('feature:buyback')->name('buyback.quote');

    Route::post('repair/bookings', [RepairBookingController::class, 'store'])->middleware('feature:repairs')->name('repair.bookings.store');
    Route::get('repair/bookings/{code}', [RepairBookingController::class, 'show'])->middleware('feature:repairs')->name('repair.bookings.show');

    Route::post('buyback/requests', [BuybackController::class, 'store'])
        ->middleware(['feature:buyback', 'auth:sanctum'])->name('buyback.store');
    Route::post('scrap/pickups', [ScrapPickupController::class, 'store'])->middleware('feature:scrap')->name('scrap.pickups.store');

    Route::get('track/{code}', [ApiTrackController::class, 'show'])->middleware(['web', 'throttle:30,1'])->name('track.show');

    Route::middleware(['auth:sanctum', RequireStaffFactor::class])->group(function () {
        Route::get('staff/jobs/{code}/photos/{index}', [StaffController::class, 'photo'])->whereNumber('index')->middleware('feature:repairs')->name('staff.repair-photo');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('me', [AccountController::class, 'show'])->name('me');
        Route::patch('me', [AccountController::class, 'update'])->name('me.update');
        Route::get('me/summary', [AccountController::class, 'summary'])->name('me.summary');
        Route::get('me/rewards', [AccountController::class, 'rewards'])->name('me.rewards');
        Route::get('me/addresses', [AccountController::class, 'addresses'])->name('me.addresses');
        Route::post('me/addresses', [AccountController::class, 'storeAddress'])->name('me.addresses.store');
        Route::delete('me/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('me.addresses.destroy');

        Route::get('repair/bookings', [RepairBookingController::class, 'index'])->middleware('feature:repairs')->name('repair.bookings.index');
        Route::get('me/buybacks', [BuybackController::class, 'index'])->middleware('feature:buyback')->name('me.buybacks');
        Route::get('me/buybacks/{code}', [BuybackController::class, 'show'])->middleware('feature:buyback')->name('me.buybacks.show');
        Route::post('me/buybacks/{code}/accept', [BuybackController::class, 'accept'])->middleware('feature:buyback')->name('me.buybacks.accept');
        Route::get('me/pickups', [ScrapPickupController::class, 'index'])->middleware('feature:scrap')->name('me.pickups');
        Route::get('me/pickups/{code}', [ScrapPickupController::class, 'show'])->middleware('feature:scrap')->name('me.pickups.show');

        Route::get('cart', [CartController::class, 'show'])->middleware('feature:shop')->name('cart.show');
        Route::post('cart/items', [CartController::class, 'addItem'])->middleware('feature:shop')->name('cart.items.store');
        Route::patch('cart/items/{item}', [CartController::class, 'updateItem'])->middleware('feature:shop')->name('cart.items.update');
        Route::delete('cart/items/{item}', [CartController::class, 'removeItem'])->middleware('feature:shop')->name('cart.items.destroy');
        Route::post('cart/coupon', [CartController::class, 'applyCoupon'])->middleware('feature:shop')->name('cart.coupon');
        Route::delete('cart/coupon', [CartController::class, 'removeCoupon'])->middleware('feature:shop')->name('cart.coupon.remove');

        Route::get('orders', [OrderController::class, 'index'])->middleware('feature:shop')->name('orders.index');
        Route::post('orders', [OrderController::class, 'store'])->middleware('feature:shop')->name('orders.store');
        Route::get('orders/{code}', [OrderController::class, 'show'])->middleware('feature:shop')->name('orders.show');
        Route::post('orders/{order:code}/return', [OrderController::class, 'requestReturn'])->middleware('feature:shop')->name('orders.return');
        Route::post('orders/{code}/payments', [PaymentController::class, 'create'])->middleware('feature:shop')->name('orders.payments.create');
        Route::post('orders/{code}/payments/verify', [PaymentController::class, 'verify'])->middleware('feature:shop')->name('orders.payments.verify');

        Route::get('me/notifications', [ExtrasController::class, 'notifications'])->name('me.notifications');
        Route::get('me/amc', [ExtrasController::class, 'amc'])->middleware('feature:amc')->name('me.amc');
        Route::post('reviews', [ExtrasController::class, 'reviews'])->middleware(['feature:shop', 'throttle:forms'])->name('reviews.store');

        // Staff mode: technicians, pickup agents and administrators only.
        Route::prefix('staff')->name('staff.')->group(function () {
            Route::get('jobs', [StaffController::class, 'jobs'])->middleware('feature:repairs')->name('jobs.index');
            Route::get('jobs/{code}', [StaffController::class, 'job'])->middleware('feature:repairs')->name('jobs.show');
            Route::patch('jobs/{code}/status', [StaffController::class, 'updateStatus'])->middleware('feature:repairs')->name('jobs.status');
            Route::post('jobs/{code}/photos', [StaffController::class, 'uploadPhotos'])->middleware('feature:repairs')->name('jobs.photos');

            Route::get('visits', [StaffController::class, 'visits'])->middleware('feature:amc')->name('visits.index');
            Route::post('visits/{visit}/check-in', [StaffController::class, 'checkIn'])->middleware('feature:amc')->name('visits.check-in');
            Route::post('visits/{visit}/complete', [StaffController::class, 'completeVisit'])->middleware('feature:amc')->name('visits.complete');

            Route::get('pickups', [StaffController::class, 'pickups'])->middleware('feature:scrap')->name('pickups.index');
            Route::post('pickups/{code}/weigh', [StaffController::class, 'weigh'])->middleware('feature:scrap')->name('pickups.weigh');
            Route::post('pickups/{code}/pay', [StaffController::class, 'payPickup'])->middleware('feature:scrap')->name('pickups.pay');
        });
    });
});
