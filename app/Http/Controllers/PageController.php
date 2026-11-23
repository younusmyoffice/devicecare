<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Testimonial;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();

        return view('pages.cms', ['page' => $page]);
    }

    public function about(): View
    {
        return view('pages.about', [
            'testimonials' => Testimonial::where('is_active', true)->take(3)->get(),
        ]);
    }

    public function faq(): View
    {
        return view('pages.faq', [
            'faqs' => Faq::where('is_active', true)->orderBy('page')->orderBy('sort_order')->get()->groupBy('page'),
        ]);
    }

    public function reviews(): View
    {
        return view('pages.reviews', [
            'testimonials' => Testimonial::where('is_active', true)->latest()->paginate(12),
            'average' => round((float) Testimonial::where('is_active', true)->avg('rating'), 1),
            'count' => Testimonial::where('is_active', true)->count(),
        ]);
    }
}
