<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BuybackController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\ExtrasController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\RepairBookingController;
use App\Http\Controllers\Api\V1\ScrapPickupController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\TrackController as ApiTrackController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/otp', [AuthController::class, 'sendOtp'])->middleware('throttle:otp')->name('auth.otp');
    Route::post('auth/verify', [AuthController::class, 'verify'])->middleware('throttle:otp')->name('auth.verify');

    Route::get('catalog/categories', [CatalogController::class, 'categories'])->name('catalog.categories');
    Route::get('catalog/brands', [CatalogController::class, 'brands'])->name('catalog.brands');
    Route::get('catalog/models', [CatalogController::class, 'models'])->name('catalog.models');
    Route::get('catalog/cities', [CatalogController::class, 'cities'])->name('catalog.cities');
    Route::get('repair/prices', [CatalogController::class, 'repairPrices'])->name('repair.prices');
    Route::get('scrap/rates', [CatalogController::class, 'scrapRates'])->name('scrap.rates');

    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{slug}', [ProductController::class, 'show'])->name('products.show');

    Route::get('buyback/models', [BuybackController::class, 'models'])->name('buyback.models');
    Route::post('buyback/quote', [BuybackController::class, 'quote'])->name('buyback.quote');

    Route::post('repair/bookings', [RepairBookingController::class, 'store'])->name('repair.bookings.store');
    Route::get('repair/bookings/{code}', [RepairBookingController::class, 'show'])->name('repair.bookings.show');

    Route::post('buyback/requests', [BuybackController::class, 'store'])
        ->middleware('auth:sanctum')->name('buyback.store');
    Route::post('scrap/pickups', [ScrapPickupController::class, 'store'])->name('scrap.pickups.store');

    Route::get('track/{code}', [ApiTrackController::class, 'show'])->name('track.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('me', [AccountController::class, 'show'])->name('me');
        Route::patch('me', [AccountController::class, 'update'])->name('me.update');
        Route::get('me/summary', [AccountController::class, 'summary'])->name('me.summary');
        Route::get('me/rewards', [AccountController::class, 'rewards'])->name('me.rewards');
        Route::get('me/addresses', [AccountController::class, 'addresses'])->name('me.addresses');
        Route::post('me/addresses', [AccountController::class, 'storeAddress'])->name('me.addresses.store');
        Route::delete('me/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('me.addresses.destroy');

        Route::get('repair/bookings', [RepairBookingController::class, 'index'])->name('repair.bookings.index');
        Route::get('me/buybacks', [BuybackController::class, 'index'])->name('me.buybacks');
        Route::get('me/buybacks/{code}', [BuybackController::class, 'show'])->name('me.buybacks.show');
        Route::post('me/buybacks/{code}/accept', [BuybackController::class, 'accept'])->name('me.buybacks.accept');
        Route::get('me/pickups', [ScrapPickupController::class, 'index'])->name('me.pickups');
        Route::get('me/pickups/{code}', [ScrapPickupController::class, 'show'])->name('me.pickups.show');

        Route::get('cart', [CartController::class, 'show'])->name('cart.show');
        Route::post('cart/items', [CartController::class, 'addItem'])->name('cart.items.store');
        Route::patch('cart/items/{item}', [CartController::class, 'updateItem'])->name('cart.items.update');
        Route::delete('cart/items/{item}', [CartController::class, 'removeItem'])->name('cart.items.destroy');
        Route::post('cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon');
        Route::delete('cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{code}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{code}/payments', [PaymentController::class, 'create'])->name('orders.payments.create');
        Route::post('orders/{code}/payments/verify', [PaymentController::class, 'verify'])->name('orders.payments.verify');

        Route::post('me/devices', [DeviceController::class, 'store'])->name('me.devices.store');
        Route::delete('me/devices/{token}', [DeviceController::class, 'destroy'])->name('me.devices.destroy');
        Route::get('me/notifications', [ExtrasController::class, 'notifications'])->name('me.notifications');
        Route::get('me/amc', [ExtrasController::class, 'amc'])->name('me.amc');
        Route::post('reviews', [ExtrasController::class, 'reviews'])->middleware('throttle:forms')->name('reviews.store');

        // Staff mode: technicians, pickup agents and administrators only.
        Route::prefix('staff')->name('staff.')->group(function () {
            Route::get('jobs', [StaffController::class, 'jobs'])->name('jobs.index');
            Route::get('jobs/{code}', [StaffController::class, 'job'])->name('jobs.show');
            Route::patch('jobs/{code}/status', [StaffController::class, 'updateStatus'])->name('jobs.status');
            Route::post('jobs/{code}/photos', [StaffController::class, 'uploadPhotos'])->name('jobs.photos');

            Route::get('visits', [StaffController::class, 'visits'])->name('visits.index');
            Route::post('visits/{visit}/check-in', [StaffController::class, 'checkIn'])->name('visits.check-in');
            Route::post('visits/{visit}/complete', [StaffController::class, 'completeVisit'])->name('visits.complete');

            Route::get('pickups', [StaffController::class, 'pickups'])->name('pickups.index');
            Route::post('pickups/{code}/weigh', [StaffController::class, 'weigh'])->name('pickups.weigh');
            Route::post('pickups/{code}/pay', [StaffController::class, 'payPickup'])->name('pickups.pay');
        });
    });
});
