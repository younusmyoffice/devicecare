<?php

use Illuminate\Http\Request;

it('shows the consent banner with both choices on a first visit', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Cookies and local storage')
        ->assertSee('Accept all')
        ->assertSee('Essential only')
        ->assertSee('data-cookie-settings', false)
        ->assertSee('Essential cookies are needed for login and security, so they cannot be turned off on our site.');
});

it('hides the banner once a choice is remembered and keeps the footer link', function () {
    $html = $this->withCookie('cookie_consent', 'all')->get('/')->getContent();

    expect($html)->toMatch('/<div[^>]*id="cookie-banner"[^>]*hidden[^>]*>/')
        ->and($html)->toContain('Cookie settings');
});

it('renders an optional script only when the cookie allows it', function () {
    $component = fn () => view('components.optional-script', ['src' => '/optional-test.js'])->render();

    expect($component())->not->toContain('/optional-test.js')
        ->and(cookie_consent_allows())->toBeFalse();

    $this->app->instance('request', Request::create('/', 'GET', [], ['cookie_consent' => 'essential']));
    expect($component())->not->toContain('/optional-test.js')
        ->and(cookie_consent_allows())->toBeFalse();

    $this->app->instance('request', Request::create('/', 'GET', [], ['cookie_consent' => 'all']));
    expect($component())->toContain('src="/optional-test.js"')
        ->and(cookie_consent_allows())->toBeTrue();
});

it('exposes the optional-script gate that only Accept all opens', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('window.dcConsent')
        ->and($html)->toContain("optionalAllowed: function () { return read() === 'all'; }")
        ->and($html)->toContain('loadOptionalScript')
        ->and($html)->toContain("max-age=' + maxAge");
});
