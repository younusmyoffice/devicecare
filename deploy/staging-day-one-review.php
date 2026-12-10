<?php

use App\Models\Product;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (PHP_SAPI !== 'cli' || ! $app->environment('staging') || config('app.url') !== 'https://digiscrap.mytechpark.com' || ! config('app.staging_basic_auth')) {
    throw new RuntimeException('The day-one review catalog may only be published on the protected DeviceCare staging site.');
}

$skus = [
    'DCL-FM15IN2N', 'DCL-GL12DKHC', 'DCL-MHQOIBWJ', 'DCL-WYXUK225',
    'DCL-TV4LSWUV', 'DCL-GF0PIHUA', 'DCL-1QZ4XDCJ', 'DCL-BVYTXAY9',
    'DCL-TPIFNJNE', 'DCL-QQ53IWST', 'DCL-AX8BU46B', 'DCL-VPGEBP20',
];

$reviewNote = 'staging review — not yet approved for production';

DB::transaction(function () use ($skus, $reviewNote) {
    $products = Product::whereIn('sku', $skus)->lockForUpdate()->get()->keyBy('sku');
    $missing = array_values(array_diff($skus, $products->keys()->all()));

    if ($missing !== []) {
        throw new RuntimeException('Missing day-one products: '.implode(', ', $missing));
    }

    $otherActive = Product::where('is_active', true)->whereNotIn('sku', $skus)->count();

    if ($otherActive > 0) {
        throw new RuntimeException("Refusing to publish while {$otherActive} other product(s) are active. Review the catalog first.");
    }

    foreach ($skus as $sku) {
        $product = $products[$sku];
        $available = $product->units()->where('status', 'available')->count();

        if ($available < 1) {
            throw new RuntimeException("{$sku} has no available serial unit; reconcile the stock before publishing.");
        }

        $product->update([
            'stock_qty' => $available,
            'is_active' => true,
            'admin_note' => $reviewNote,
        ]);

        fwrite(STDOUT, sprintf("%-14s stock=%d ₹%s\n", $sku, $available, number_format($product->price / 100, 2, '.', ',')));
    }
});

$published = Product::where('is_active', true)->count();
$inactive = Product::where('is_active', false)->count();

fwrite(STDOUT, "Published {$published} product(s); {$inactive} remain unpublished.\n");
