<?php

it('rate limits the contact form after ten submissions', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/contact', [])->assertStatus(302);
    }

    $this->post('/contact', [])->assertStatus(429);
});

it('rate limits the newsletter form', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/newsletter', ['email' => 'reader@example.com'])->assertStatus(302);
    }

    $this->post('/newsletter', ['email' => 'reader@example.com'])->assertStatus(429);
});

it('rate limits the tracking lookup', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/track', [])->assertStatus(302);
    }

    $this->post('/track', [])->assertStatus(429);
});

it('throttles repeated invalid login verification and reopens after the minute', function () {
    $attempt = ['phone' => '9876501234', 'code' => '000000'];
    // Local and test fixtures permit 30 attempts per minute, deployed environments permit three.
    for ($i = 0; $i < 30; $i++) {
        $this->postJson('/api/v1/auth/verify', $attempt)->assertUnprocessable()->assertJsonValidationErrors('code');
    }
    $this->postJson('/api/v1/auth/verify', $attempt)->assertTooManyRequests()->assertHeader('Retry-After');
    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/verify', $attempt)->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->assertGuest();
});
