<?php

use Illuminate\Support\Facades\DB;

it('seeds a demonstration without invented endorsements or business metrics', function () {
    $this->seed();

    expect(DB::table('testimonials')->count())->toBe(0)
        ->and(DB::table('settings')->where('key', 'like', 'stats.%')->count())->toBe(0)
        ->and(brand('phone'))->toBe('0000000000')
        ->and(brand('whatsapp'))->toBe('0000000000');
});
