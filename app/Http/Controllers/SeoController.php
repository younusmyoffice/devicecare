<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\DeviceCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect();

        $urls->push(['loc' => route('home'), 'priority' => '1.0']);

        $static = ['about' => '0.5', 'contact' => '0.5', 'faq' => '0.6'];
        if (Testimonial::visible()->exists()) {
            $static['reviews'] = '0.6';
        }
        if (Post::published()->exists()) {
            $static['blog.index'] = '0.7';
        }
        if (feature_enabled('repairs')) {
            $static = ['repair.index' => '0.9'] + $static;
        }
        if (feature_enabled('shop')) {
            $static = ['laptops.index' => '0.9'] + $static;
        }
        if (feature_enabled('buyback')) {
            $static = ['sell.index' => '0.8'] + $static;
        }
        if (feature_enabled('scrap')) {
            $static = ['scrap.rates' => '0.8', 'ewaste.index' => '0.8'] + $static;
        }
        if (feature_enabled('scrap') || feature_enabled('amc')) {
            $static = ['business' => '0.7'] + $static;
        }
        foreach ($static as $name => $priority) {
            $urls->push(['loc' => route($name), 'priority' => $priority]);
        }

        if (feature_enabled('repairs')) {
            foreach (DeviceCategory::repairable()->get() as $category) {
                $urls->push(['loc' => route('repair.category', $category), 'priority' => '0.8']);

                foreach ($category->models()->active()->whereHas('brand', fn ($query) => $query->active())->with('brand')->get() as $model) {
                    $urls->push(['loc' => route('repair.brand', [$category, $model->brand]), 'priority' => '0.7']);
                    if ($model->isCatchAll()) {
                        continue;
                    }

                    $urls->push([
                        'loc' => route('repair.model', [$category, $model->brand, $model]),
                        'priority' => '0.7',
                    ]);
                }
            }
        }

        if (feature_enabled('shop')) {
            foreach (Product::active()->get() as $product) {
                $urls->push(['loc' => route('laptops.show', $product), 'priority' => '0.8']);
            }
        }

        foreach (Post::published()->get() as $post) {
            $urls->push(['loc' => route('blog.show', $post), 'priority' => '0.6']);
        }

        foreach (City::visible()->get() as $city) {
            $urls->push(['loc' => route('locations.city', $city), 'priority' => '0.7']);
            foreach ($city->areas()->where('is_active', true)->get() as $area) {
                $urls->push(['loc' => route('locations.area', [$city, $area]), 'priority' => '0.5']);
            }
        }

        foreach (Page::visible()->get() as $page) {
            $urls->push(['loc' => route('pages.show', $page->slug), 'priority' => '0.3']);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls->unique('loc') as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc><changefreq>weekly</changefreq><priority>'.$url['priority'].'</priority></url>'."\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $content = "User-agent: *\n"
            ."Disallow: /admin\nDisallow: /technician\nDisallow: /agent\nDisallow: /account\nDisallow: /checkout\nDisallow: /cart\n"
            ."Allow: /\n\n"
            .'Sitemap: '.route('sitemap')."\n";

        return response($content, 200, ['Content-Type' => 'text/plain']);
    }
}
