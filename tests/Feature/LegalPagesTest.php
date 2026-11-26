<?php

use App\Models\Page;

it('seeds every legal page as a draft that needs legal review', function () {
    $this->seed();

    $slugs = ['terms', 'privacy-policy', 'refund-policy', 'warranty', 'shipping-policy', 'cancellation-policy', 'ewaste-policy', 'buyback-terms'];

    foreach ($slugs as $slug) {
        $page = Page::where('slug', $slug)->first();
        expect($page, $slug)->not->toBeNull()
            ->and($page->needs_legal_review, $slug)->toBeTrue();
    }
});

it('never shows the internal legal-review note on the public page', function () {
    $this->seed();

    $this->get('/privacy-policy')
        ->assertOk()
        ->assertDontSee('requires legal review')
        ->assertDontSee('Draft —');
});
