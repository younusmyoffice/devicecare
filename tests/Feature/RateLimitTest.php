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
