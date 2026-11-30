<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class PublishSourcePreview extends Command
{
    protected $signature = 'catalog:publish-preview';

    protected $description = 'Expose source drafts on local/staging only; never invent stock or warranties';

    public function handle(): int
    {
        if (! app()->environment(['local', 'staging'])) {
            $this->error('Source previews may only be published in local or staging environments.');

            return self::FAILURE;
        }

        $count = Product::where('sku', 'like', 'SOURCE-%')
            ->where('condition_report->stock_status', 'unknown')
            ->where('stock_qty', 0)
            ->where('is_active', false)
            ->update(['is_active' => true]);
        $this->info($count.' source previews published. Stock and warranties unchanged; checkout unavailable.');

        return self::SUCCESS;
    }
}
