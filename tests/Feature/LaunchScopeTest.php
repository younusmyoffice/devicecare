<?php

use App\Enums\RepairStatus;
use App\Filament\Admin\Actions\RepairActions;
use App\Filament\Admin\Pages\ServiceAreaSettings;
use App\Filament\Technician\Resources\RepairJobs\RepairJobResource;
use App\Models\AiConversation;
use App\Models\DeviceModel;
use App\Models\Page;
use App\Models\RepairJob;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AssistantService;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\ToolRegistry;
use App\Services\PickupArea;
use App\Services\RepairService;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    config(['features.amc' => false, 'features.shop' => false, 'features.buyback' => false,
        'features.scrap' => false, 'features.mobile_repair' => false, 'features.doorstep_repair' => false]);
});

it('keeps the current identity in old settings, the logo and push fallback', function () {
    Setting::set('brand.name', 'DeviceCare');
    expect(brand('name'))->toBe('Mydeviceservice.com');
    foreach (['images/logo.svg', 'sw.js'] as $asset) {
        expect(file_get_contents(public_path($asset)))->toContain('mydeviceservice')->not->toContain('DeviceCare');
    }
});

it('identifies free diagnosis without advertising an inspection charge at launch', function () {
    Setting::set('brand.inspection_fee', 29900, 'brand', 'integer');
    expect(RepairService::inspectionFee())->toBe(0);
    $this->get(route('repair.book'))->assertOk()->assertSee('Free diagnosis')->assertDontSee('Inspection fee');
});

it('blocks retired routes before guest redirection and removes hidden PWA shortcuts', function () {
    foreach (['/repair/mobile', '/repair/tablet', '/checkout', '/buyback-terms', '/ewaste-policy', '/cart', '/business', '/laptops', '/sell', '/e-waste', '/scrap-rates'] as $path) {
        $this->get($path)->assertNotFound();
    }
    $this->getJson('/manifest.webmanifest')->assertOk()->assertJsonCount(1, 'shortcuts')->assertJsonPath('shortcuts.0.url', '/repair/book');
});

it('checks every launch sitemap entry, repair brand and public form for hidden offers and links', function () {
    $this->artisan('app:seed-repair-catalogue')->assertSuccessful();
    $this->artisan('app:publish-legal-pages')->assertSuccessful();
    Setting::set('ai.enabled', true);
    config(['ai.driver' => 'fake']);
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    $hidden = '~^/(?:laptops|cart|compare|checkout|sell|e-waste|scrap-rates|business|buyback-terms|ewaste-policy|repair/(?:mobile|tablet)|account/(?:orders|pickups|sell|amc|wishlist))(?:[/?#]|$)~i';
    $paths = ['/grievance', '/privacy-request', '/about', '/faq', '/reviews', '/contact', '/blog', '/repair', '/login', '/offline', '/track', '/become-a-partner', '/repair/book', '/support/chat'];
    foreach (simplexml_load_string($xml)->url as $entry) {
        $paths[] = parse_url((string) $entry->loc, PHP_URL_PATH) ?: '/';
    }
    foreach (DeviceModel::active()->with(['brand', 'category'])->get() as $model) {
        if (in_array($model->category->slug, ['laptop', 'macbook', 'desktop'], true)) {
            $paths[] = route('repair.brand', [$model->category, $model->brand], false);
        }
    }
    foreach (Page::visible()->get() as $page) {
        $paths[] = route('pages.show', $page, false);
    }
    foreach (Route::getRoutes() as $public) {
        if (! in_array('GET', $public->methods(), true) || ! in_array('web', $public->middleware(), true) || str_contains($public->uri(), '{') || in_array('auth', $public->middleware(), true)) {
            continue;
        }
        $path = '/'.ltrim($public->uri(), '/');
        if (preg_match($hidden, $path)) {
            $this->get($path)->assertNotFound();

            continue;
        }
        if (! preg_match('~^/(?:_errors|api|livewire|auth|storage|up|admin|technician|agent|sanctum|filament|push|sitemap\.xml|robots\.txt|manifest\.webmanifest|debugbar|_ignition|_boost|_debugbar|telescope|horizon|staff|account)(?:/|$)~', $path)) {
            $paths[] = $path;
        }
    }
    $issues = [];
    foreach (array_unique($paths) as $path) {
        if (preg_match($hidden, $path)) {
            $issues[] = "sitemap $path";
        }
        $response = $this->get($path);
        if ($response->status() !== 200) {
            $issues[] = "$path HTTP ".$response->status();

            continue;
        }
        $dom = new DOMDocument;
        @$dom->loadHTML($response->getContent(), LIBXML_NONET);
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//a/@href | //form/@action | //link[@rel="canonical"]/@href') as $link) {
            if (preg_match($hidden, (string) parse_url($link->nodeValue, PHP_URL_PATH))) {
                $issues[] = "$path links to ".$link->nodeValue;
            }
        }
        foreach ($xpath->query('//form[translate(@method,"POST","post")="post" and not(.//input[@name="_token"])]') as $form) {
            $issues[] = "$path missing CSRF token";
        }
        foreach ($xpath->query('//text()[not(ancestor::style or ancestor::script)] | //meta[@name="description"]/@content | //script[@type="application/ld+json"]/text()') as $node) {
            // The signed terms describe refurbished repair parts and lawful disposal.
            // Neither phrase offers sales or a recycling service. Keep checking every link.
            $text = $path === '/terms' ? str_replace(['serviceable refurbished parts', 'a part is refurbished.', 'authorised e-waste recycler', 'E-Waste (Management) Rules'], '', $node->nodeValue) : $node->nodeValue;
            if (preg_match('/\b(?:we offer refunds|money.back guarantee|insured pickup|insurance included|(?:60|90|180)[ -]day warranty)\b/i', $text, $offer)) {
                $issues[] = "$path ".$offer[0];
            }
            if (preg_match('~.{0,20}\\b(?:devicecare|buyback|doorstep|amc|e-?waste|scrap|refurbished|recycling|mobile repair|phone repair|tablet repair|planning figure|owner.to.confirm)\\b.{0,28}~i', $text, $match)) {
                $issues[] = "$path ".trim($match[0]);
            }
        }
    }
    $this->assertEmpty(array_unique($issues), implode("\n", array_unique($issues)));
});

it('keeps hidden offers out of chat answers, saved messages, APIs and tools', function () {
    config(['ai.enabled' => true, 'ai.daily_budget_paise' => 100, 'ai.input_paise_per_million' => 1000000]);
    $chat = AiConversation::create(['locale' => 'en']);
    $client = new FakeAiClient([['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Try our buyback at /sell']]]]);
    $tools = app(ToolRegistry::class);
    $reply = (new AssistantService($client, $tools))->reply($chat, 'What is available?');
    expect($reply->text)->toContain('MacBooks')->not->toContain('/sell')
        ->and($chat->messages()->where('role', 'assistant')->sole()->content)->toBe($reply->text)
        ->and($tools->execute($chat, 'search_help', ['query' => 'buyback'])['faqs'])->toBeEmpty()
        ->and($tools->execute($chat, 'check_pincode', ['pincode' => '560005'])['services'])->toBe(['pickup_drop']);
    $this->getJson('/api/v1/catalog/categories')->assertOk()->assertJsonMissing(['slug' => 'mobile'])->assertJsonMissing(['slug' => 'tablet']);
    $this->get('/admin')->assertRedirect();
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('gives only office managers access to collecting money and restricts raw status changes', function () {
    $ready = RepairJob::where('status', 'ready')->firstOrFail();
    $actions = RepairActions::class;
    expect($actions::statusChoices($ready))->toBeEmpty();
    $quote = RepairJob::where('status', 'quote_sent')->firstOrFail();
    expect($actions::statusChoices($quote))->toBe([RepairStatus::Cancelled]);
    $this->actingAs(User::role('technician')->firstOrFail());
    expect($actions::canCollect($ready))->toBeFalse()
        ->and(RepairJobResource::canEdit(new RepairJob))->toBeFalse()
        ->and(RepairJobResource::canEdit(new RepairJob(['technician_id' => auth()->id()])))->toBeTrue()
        ->and(ServiceAreaSettings::canAccess())->toBeFalse();
    $this->actingAs(User::role('super_admin')->firstOrFail());
    expect($actions::canCollect($ready))->toBeTrue();
    Livewire::test(ServiceAreaSettings::class)
        ->set('data.pickup_charge', 90)->set('data.pickup_pincodes', ['560005', '562106'])
        ->set('data.pickup_beyond_city', false)->call('save')->assertHasNoErrors();
    $area = app(PickupArea::class);
    expect($area->charge())->toBe(9000)->and($area->covered('560005'))->toBeTrue()
        ->and($area->covered('562106'))->toBeFalse()->and($area->covered('560001'))->toBeFalse();
});
