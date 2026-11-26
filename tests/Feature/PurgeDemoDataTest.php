<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('refuses to purge demo data without --force', function () {
    $demo = User::factory()->create(['phone' => '9000000004']);

    $this->artisan('app:purge-demo-data')->assertFailed();

    expect(User::find($demo->id))->not->toBeNull();
});

it('removes demo accounts, their records and demo leads but keeps real accounts', function () {
    $demo = User::factory()->create(['phone' => '9000000004']);
    $real = User::factory()->create(['phone' => '9812345678']);

    DB::table('contact_messages')->insert([
        'name' => 'Demo Lead', 'phone' => '9876543210', 'email' => 'lead@example.com',
        'subject' => 'Demo enquiry', 'message' => 'Please call me', 'is_read' => false,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->artisan('app:purge-demo-data', ['--force' => true])->assertSuccessful();

    expect(User::find($demo->id))->toBeNull()
        ->and(User::find($real->id))->not->toBeNull()
        ->and(DB::table('contact_messages')->count())->toBe(0);
});
