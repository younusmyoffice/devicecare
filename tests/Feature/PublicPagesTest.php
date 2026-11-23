<?php

use App\Models\Post;
use App\Models\Product;

beforeEach(function () {
    $this->seed();
});

it('renders the key public pages', function (string $uri) {
    $this->get($uri)->assertOk();
})->with([
    '/',
    '/repair',
    '/repair/book',
    '/repair/laptop',
    '/repair/laptop/dell',
    '/laptops',
    '/laptops/refurbished',
    '/sell',
    '/sell/quote',
    '/e-waste',
    '/e-waste/household',
    '/e-waste/business',
    '/e-waste/data-destruction',
    '/e-waste/schedule-pickup',
    '/scrap-rates',
    '/business',
    '/blog',
    '/track',
    '/about',
    '/faq',
    '/reviews',
    '/contact',
    '/become-a-partner',
    '/login',
    '/cart',
    '/compare',
    '/locations/bengaluru',
    '/locations/bengaluru/indiranagar',
]);

it('exposes a sitemap and robots file', function () {
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    $this->get('/robots.txt')->assertOk();
});

it('renders a product page and a seeded blog article', function () {
    $product = Product::query()->firstOrFail();
    $post = Post::query()->firstOrFail();

    $this->get(route('laptops.show', $product))->assertOk()->assertSee($product->title);
    $this->get(route('blog.show', $post))->assertOk()->assertSee($post->title);
});

it('protects the account area from guests', function () {
    $this->get('/account')->assertRedirect('/login');
});
