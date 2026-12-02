<?php

use App\Models\Setting;

it('uses the caller default for absent settings and sees same-request updates', function () {
    expect(Setting::get('brand.sample', 'first'))->toBe('first')
        ->and(Setting::get('brand.sample', 'second'))->toBe('second');
    Setting::set('brand.sample', 'updated');
    expect(Setting::get('brand.sample'))->toBe('updated');
});
