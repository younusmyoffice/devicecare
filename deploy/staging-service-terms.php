<?php

use App\Models\AmcPlan;
use App\Models\Setting;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (PHP_SAPI !== 'cli' || ! $app->environment('staging') || config('app.url') !== 'https://digiscrap.mytechpark.com' || ! config('app.staging_basic_auth')) {
    throw new RuntimeException('These approved service terms apply only to the protected DeviceCare staging site.');
}

DB::transaction(function () {
    foreach (['essential-amc' => 2, 'business-amc' => 4, 'enterprise-amc' => 12] as $slug => $visits) {
        $plan = AmcPlan::where('slug', $slug)->where('duration_months', 12)->lockForUpdate()->sole();
        if ((int) $plan->visits_per_year === $visits) {
            continue;
        }
        if ($plan->contracts()->exists()) {
            throw new RuntimeException("Review existing contracts before changing {$slug}.");
        }
        $plan->visits_per_year = $visits;
        $plan->save();
    }

    Setting::set('brand.inspection_fee', 0, 'brand', 'integer');
});
