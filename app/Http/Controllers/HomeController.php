<?php

namespace App\Http\Controllers;

use App\Models\AmcPlan;
use App\Models\Banner;
use App\Models\Faq;
use App\Models\Post;
use App\Models\Product;
use App\Models\ScrapItem;
use App\Models\Testimonial;
use App\Services\RepairShowcase;
use App\Services\ScrapService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ScrapService $scrap, RepairShowcase $showcase): View
    {
        if (request()->filled('ref')) {
            session(['ref' => request()->string('ref')->toString()]);
        }

        $cityId = current_city()?->id;

        $rateCard = feature_enabled('scrap')
            ? $scrap->rateCard($cityId)->filter(fn ($row) => $row['rate'] > 0)->take(8)
            : collect();

        return view('pages.home', [
            'categories' => feature_enabled('repairs') ? $showcase->categories() : collect(),
            'brands' => feature_enabled('repairs') ? $showcase->brands() : collect(),
            'serviceGroups' => feature_enabled('repairs') ? $showcase->serviceGroups() : collect(),
            'featured' => feature_enabled('shop')
                ? Product::active()->inStock()->with('brand')->orderByDesc('is_featured')->latest()->take(6)->get()
                : collect(),
            'rates' => $rateCard,
            'amcPlans' => feature_enabled('amc') ? AmcPlan::where('is_active', true)->orderBy('price_per_device')->take(3)->get() : collect(),
            'testimonials' => Testimonial::visible()->orderByDesc('is_featured')->latest()->take(6)->get(),
            'faqs' => Faq::visible()->whereIn('page', ['home', 'repair'])->orderBy('sort_order')->take(6)->get(),
            'posts' => Post::published()->with('category')->latest('published_at')->take(3)->get(),
            'banners' => Banner::where('is_active', true)->where('position', 'home')->orderBy('sort_order')->get(),
            'scrapItems' => feature_enabled('scrap') ? ScrapItem::where('is_active', true)->count() : 0,
        ]);
    }
}
