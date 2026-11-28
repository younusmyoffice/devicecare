<?php

namespace App\Console\Commands;

use App\Http\Controllers\SeoController;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Write a static sitemap.xml alongside the public files';

    public function handle(SeoController $seo): int
    {
        $path = public_path('sitemap.xml');
        $xml = $seo->sitemap()->getContent();

        if (file_put_contents($path, $xml) === false) {
            $this->error("Could not write {$path}");

            return self::FAILURE;
        }

        $this->info("Sitemap written to {$path} (".substr_count($xml, '<url>').' URLs)');

        return self::SUCCESS;
    }
}
