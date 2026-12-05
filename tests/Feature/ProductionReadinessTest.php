<?php

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Ai\FakeAiClient;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('serves the PWA manifest with icons and theme colour', function () {
    $this->get('/manifest.webmanifest')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('display', 'standalone')
        ->assertJsonCount(4, 'icons')
        ->assertJsonCount(3, 'shortcuts');

    expect(collect($this->get('/manifest.webmanifest')->json('icons'))->pluck('purpose'))
        ->toContain('any', 'maskable');
});

it('serves the offline fallback page without auth', function () {
    $this->get('/offline')->assertOk()->assertSee('offline', false);
});

it('keeps the service worker free of authenticated cache paths', function () {
    $sw = file_get_contents(public_path('sw.js'));

    expect($sw)->toContain('/account')
        ->toContain('/checkout')
        ->toContain('/admin')
        ->toContain('NEVER_CACHE')
        ->toContain('offline');
});

it('stores push subscriptions for the signed-in user only', function () {
    $user = User::factory()->create();

    $this->postJson('/push/subscribe', [
        'endpoint' => 'https://push.example.com/endpoint-1',
        'keys' => ['p256dh' => 'key', 'auth' => 'secret'],
    ])->assertStatus(401);

    $this->actingAs($user)->postJson('/push/subscribe', [
        'endpoint' => 'https://push.example.com/endpoint-1',
        'keys' => ['p256dh' => 'key', 'auth' => 'secret'],
    ])->assertOk();

    expect(PushSubscription::where('user_id', $user->id)->count())->toBe(1);
});

it('logs web push when VAPID keys are absent instead of failing', function () {
    config(['services.webpush.public_key' => null, 'services.webpush.private_key' => null]);

    $subscription = PushSubscription::create([
        'user_id' => User::factory()->create()->id,
        'endpoint' => 'https://push.example.com/endpoint-2',
        'p256dh' => 'key',
        'auth' => 'secret',
    ]);

    expect(app(WebPushService::class)->send($subscription, ['title' => 'Test']))->toBeTrue();
});

it('returns JSON data export and records deletion requests', function () {
    $user = User::factory()->create(['phone' => '9000000009']);

    $this->actingAs($user)->get('/account/data-export')
        ->assertOk()
        ->assertHeader('Content-Disposition')
        ->assertJsonPath('account.phone', '9000000009');

    $this->actingAs($user)->post('/account/delete-request', ['reason' => 'No longer needed'])
        ->assertRedirect();

    expect($user->fresh()->deletion_requested_at)->not->toBeNull()
        ->and($user->fresh()->deletion_reason)->toBe('No longer needed');
});

it('keeps staging noindex and basic auth inert outside staging config', function () {
    config(['app.staging_noindex' => false, 'app.staging_basic_auth' => false]);

    $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
});

it('applies noindex and basic auth when staging is configured', function () {
    config([
        'app.staging_noindex' => true,
        'app.staging_basic_auth' => true,
        'app.staging_basic_auth_user' => 'stage',
        'app.staging_basic_auth_password' => 'secret',
    ]);

    $this->get('/')->assertStatus(401);

    $this->withHeaders(['Authorization' => 'Basic '.base64_encode('stage:secret')])
        ->get('/')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
});

it('runs the go-live check and fails outside production', function () {
    $exit = Artisan::call('app:go-live-check');

    expect($exit)->toBe(1);
});

it('prevents the fake assistant from replying in production', function () {
    $this->app['env'] = 'production';
    expect(fn () => (new FakeAiClient)->complete([], [], [], []))
        ->toThrow(RuntimeException::class);
});

it('checks archive freshness on the configured backup disk and folder', function (int $hours, string $status) {
    $disk = Storage::fake('drill');
    config(['backup.backup.destination.disks' => ['drill'], 'backup.backup.name' => 'DeviceCare']);
    $disk->put('DeviceCare/'.now()->subHours($hours)->format('Y-m-d-H-i-s').'.zip', 'fixture');
    $disk->put('unrelated/'.now()->format('Y-m-d-H-i-s').'.zip', 'fixture');

    Artisan::call('app:go-live-check');

    expect(Artisan::output())->toMatch('/A backup exists from the last 48 hours\s*\|\s*'.$status.'/');
})->with([[1, 'PASS'], [49, 'FAIL']]);

it('applies staging access to staff login pages', function (string $panel) {
    config([
        'app.staging_noindex' => true,
        'app.staging_basic_auth' => true,
        'app.staging_basic_auth_user' => 'stage',
        'app.staging_basic_auth_password' => 'secret',
    ]);

    $this->get("/$panel/login")->assertUnauthorized();
    $this->withBasicAuth('stage', 'secret')->get("/$panel/login")
        ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
})->with(['admin', 'technician', 'agent']);
