<?php

it('sends security headers on public web responses', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), payment=(self)');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->and($csp)->toContain("object-src 'none'")
        ->and($csp)->toContain('https://checkout.razorpay.com');
});

it('allows both payment gateways\' checkout scripts and endpoints', function () {
    $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');
    $directives = collect(explode(';', $csp))->mapWithKeys(function (string $d) {
        $parts = preg_split('/\s+/', trim($d));

        return [array_shift($parts) => $parts];
    });

    expect($directives['script-src'])->toContain('https://checkout.razorpay.com', 'https://sdk.cashfree.com')
        ->and($directives['connect-src'])->toContain('https://api.razorpay.com', 'https://sandbox.cashfree.com', 'https://api.cashfree.com')
        ->and($directives['frame-src'])->toContain('https://sdk.cashfree.com')
        ->and($directives['form-action'])->toContain('https://api.cashfree.com');
});

it('sends security headers on api responses', function () {
    $response = $this->getJson('/api/v1/catalog/categories');

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    expect($response->headers->get('Content-Security-Policy'))->not->toBeNull();
});

it('only sends HSTS over https', function () {
    $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

    $secure = $this->withServerVariables(['HTTPS' => 'on'])->get('https://localhost/');
    $secure->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});
