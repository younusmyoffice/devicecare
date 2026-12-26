<?php

it('keeps incomplete staging credentials closed', function (string $user, string $password) {
    config([
        'app.staging_basic_auth' => true,
        'app.staging_basic_auth_user' => $user,
        'app.staging_basic_auth_password' => $password,
    ]);

    $this->withBasicAuth($user, $password)->get('/')->assertUnauthorized();
})->with([['demo', ''], ['', 'synthetic'], ['', '']]);

it('enforces configured staging access without losing noindex', function () {
    config([
        'app.staging_basic_auth' => true,
        'app.staging_basic_auth_user' => 'demo',
        'app.staging_basic_auth_password' => 'synthetic',
        'app.staging_noindex' => true,
    ]);

    $this->get('/')->assertUnauthorized();
    $this->withBasicAuth('demo', 'synthetic')->get('/')->assertOk()->assertHeader('X-Robots-Tag');
});
