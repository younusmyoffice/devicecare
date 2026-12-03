<?php

use App\Models\AiConversation;
use App\Models\AmcContract;
use App\Models\BusinessQuote;
use App\Models\BuybackRequest;
use App\Models\Cart;
use App\Models\CustomerSegment;
use App\Models\Enquiry;
use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\PartnerApplication;
use App\Models\Product;
use App\Models\RepairJob;
use App\Models\Review;
use App\Models\ScrapPickup;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Crm\CustomerProfile;
use App\Services\Crm\CustomerTimeline;
use App\Services\Crm\LeadCapture;
use App\Services\Crm\MergeCustomers;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('records customer events, orders timeline entries, and backfills without duplicating history', function () {
    $user = User::factory()->create();
    $owner = ['user_id' => $user->id];
    foreach ([Order::class, BuybackRequest::class, RepairJob::class, Review::class, ScrapPickup::class] as $model) {
        $model::factory()->create($owner);
    }
    $amc = AmcContract::factory()->create($owner);
    $amc->payments()->create(['amount' => 600, 'status' => 'paid']);
    Ticket::create($owner + ['code' => 'TKT-CRM', 'channel' => 'web', 'subject' => 'Warranty']);
    AiConversation::create($owner);
    $log = NotificationLog::create($owner + ['recipient' => 'contact@example.test', 'channel' => 'email', 'status' => 'queued']);
    $log->update(['status' => 'sent']);
    event(new Login('web', $user, false));
    $events = DB::table('customer_activities')->where($owner);
    foreach (CustomerTimeline::SOURCES as $event) {
        expect($events->clone()->where('event', $event)->exists())->toBeTrue();
    }
    expect($events->clone()->where('detail', 'queued → sent')->exists())->toBeTrue()
        ->and($events->clone()->where('event', 'Login')->exists())->toBeTrue();
    $n = $events->count();
    $this->artisan('crm:backfill-activities')->assertSuccessful();
    expect($events->count())->toBe($n);
});

it('counts paid orders repairs and AMC in paise and applies all saved segment filters', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    RepairJob::factory()->create(['user_id' => $user->id, 'total' => 135, 'payment_status' => 'paid']);
    $contract = AmcContract::factory()->create(['user_id' => $user->id]);
    $contract->payments()->create(['amount' => 210, 'status' => 'paid']);
    $contract->payments()->create(['amount' => 999, 'status' => 'failed']);
    Order::factory()->create(['user_id' => $user->id, 'total' => 999]);
    $segment = CustomerSegment::create(['name' => 'Recent repair', 'filters' => ['repair_days' => 90, 'no_purchase' => true]]);
    expect($segment->members()->pluck('id')->all())->toBe([$user->id]);
    Order::factory()->paid()->create(['user_id' => $user->id, 'total' => 775]);
    expect($segment->members()->count())->toBe(0)->and(app(CustomerProfile::class)->lifetimeValue($user))->toBe(1120)
        ->and(app(CustomerProfile::class)->lifetimeValue($other))->toBe(0);
    foreach (array_keys(CustomerProfile::TABS) as $tab) {
        app(CustomerProfile::class)->records($user, $tab)->get();
    }
});

it('captures each form and unconverted chat once and requires consent for an abandoned cart', function () {
    $user = User::factory()->create();
    $fields = ['name' => 'Person', 'phone' => '9000000123'];
    Enquiry::create($fields);
    PartnerApplication::create($fields);
    BusinessQuote::create(['code' => 'BIZ-CRM', 'type' => 'ewaste', 'company_name' => 'Company', 'contact_name' => 'Person', 'phone' => '9000000123']);
    $chat = AiConversation::create([]);
    $chat->messages()->create(['role' => 'user', 'content' => 'Please email person@example.test']);
    $chat->forceFill(['status' => 'closed'])->save();
    $this->travel(-25)->hours();
    $cart = Cart::create(['user_id' => $user->id]);
    $cart->items()->create(['product_id' => Product::factory()->create()->id, 'qty' => 1, 'price' => 100]);
    $this->travelBack();
    app(LeadCapture::class)->scan();
    expect(Lead::count())->toBe(4);
    $user->forceFill(['cart_followup_consent_at' => now()])->save();
    app(LeadCapture::class)->scan();
    app(LeadCapture::class)->scan();
    expect(Lead::count())->toBe(5);
});

it('restricts CRM access and atomically merges records with a matching normalized identity', function () {
    $source = User::factory()->create(['phone' => '+919123456789', 'reward_points' => 3]);
    $target = User::factory()->create(['phone' => '9123456789', 'reward_points' => 5]);
    $order = Order::factory()->create(['user_id' => $source->id]);
    $this->actingAs($source)->get('/admin/customers')->assertForbidden();
    expect(fn () => app(MergeCustomers::class)->merge($source, $source->id, $target->id))->toThrow(HttpException::class);
    $admin = User::factory()->create(['type' => 'staff']);
    $admin->assignRole('super_admin');
    $this->actingAs($admin)->get('/admin/customers/'.$source->id)->assertSuccessful()->assertSee('Lifetime value');
    expect(fn () => app(MergeCustomers::class)->merge($admin, $source->id, User::factory()->create()->id))->toThrow(ValidationException::class);
    app(MergeCustomers::class)->merge($admin, $source->id, $target->id);
    expect($order->refresh()->user_id)->toBe($target->id)->and($target->refresh()->reward_points)->toBe(8)
        ->and($source->fresh()->trashed())->toBeTrue()->and(DB::table('activity_log')->where('description', 'Duplicate customer merged')->exists())->toBeTrue();
});
