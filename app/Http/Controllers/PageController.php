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
        $page = Page::where('slug', $slug)->visible()->firstOrFail();

        return view('pages.cms', ['page' => $page]);
    }

    public function about(): View
    {
        return view('pages.about', [
            'testimonials' => Testimonial::visible()->take(3)->get(),
        ]);
    }

    public function faq(): View
    {
        return view('pages.faq', [
            'faqs' => Faq::visible()->orderBy('page')->orderBy('sort_order')->get()->groupBy('page'),
        ]);
    }

    public function reviews(): View
    {
        return view('pages.reviews', [
            'testimonials' => Testimonial::visible()->latest()->paginate(12),
            'average' => round((float) Testimonial::visible()->avg('rating'), 1),
            'count' => Testimonial::visible()->count(),
        ]);
    }
}
