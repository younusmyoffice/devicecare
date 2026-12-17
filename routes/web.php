<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountTicketController;
use App\Http\Controllers\Admin\BulkDataController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\AmcController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BuybackIdentityController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ChatHistoryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\FactorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InboundSupportController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PayablePaymentController;
use App\Http\Controllers\PayoutReceiptController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\ScrapController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\VerifyPaymentWebhook;
use App\Livewire\Auth\Login;
use App\Livewire\Scrap\PickupWizard;
use App\Livewire\Sell\QuoteWizard;
use App\Livewire\Shop\CartPage;
use App\Livewire\Shop\CheckoutPage;
use App\Livewire\Staff\DeviceIntakeForm;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

if (app()->environment('local', 'testing')) {
    // Lets the browser suite see each branded error page. Never registered in production.
    Route::get('/_errors/{code}', function (int $code) {
        abort(in_array($code, [401, 402, 403, 404, 419, 429, 500, 503], true) ? $code : 404);
    })->whereNumber('code');
}

Route::view('/support/chat', 'pages.chat.frame')->name('support.chat');

Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/panel-manifests/{panel}.webmanifest', [PwaController::class, 'staffManifest'])
    ->whereIn('panel', ['technician', 'agent'])
    ->name('pwa.staff-manifest');
Route::get('/push/key', [PushSubscriptionController::class, 'key'])->name('push.key');
Route::middleware(['auth', 'feature:repairs'])->group(function () {
    Route::get('/staff/receipts', [ReceiptController::class, 'report'])->name('staff.receipts');
    Route::get('/receipts/{receipt}', [ReceiptController::class, 'download'])->name('receipt.download');
    Route::get('/staff/runs', [DispatchController::class, 'index'])->name('staff.runs');
    Route::post('/staff/runs/{job:code}', [DispatchController::class, 'update'])->middleware('throttle:30,1')->name('staff.runs.update');
});
Route::get('/staff/devices/{job:code}/{stage?}', DeviceIntakeForm::class)
    ->whereIn('stage', ['intake', 'handover'])
    ->middleware('auth')
    ->name('staff.devices.record');

Route::middleware('auth')->group(function () {
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/subscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');
});
Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');

Route::post('/city', function (Request $request) {
    $request->validate(['city_slug' => ['required', 'exists:cities,slug']]);
    session(['city_slug' => $request->input('city_slug')]);
    cookie()->queue('city_slug', $request->input('city_slug'), 60 * 24 * 30);

    return redirect()->to($request->input('redirect') ?: route('home'));
})->name('city.switch');

/* ------------------------------- Repair -------------------------------- */
Route::prefix('repair')->name('repair.')->middleware('feature:repairs')->group(function () {
    Route::get('/', [RepairController::class, 'index'])->name('index');
    Route::get('/book', [RepairController::class, 'book'])->name('book');
    Route::get('/job-card/{job:code}', [RepairController::class, 'jobCard'])->middleware('auth')->name('jobcard');
    Route::get('/quote/{job:code}/{token}', [RepairController::class, 'quote'])->name('quote.show');
    Route::get('/quote/{job:code}/{token}/pdf', [RepairController::class, 'quotePdf'])->name('quote.pdf');
    Route::post('/quote/{job:code}/{token}/approve', [RepairController::class, 'approveQuote'])->name('quote.approve');
    Route::post('/quote/{job:code}/{token}/reject', [RepairController::class, 'rejectQuote'])->name('quote.reject');
    Route::get('/{category}', [RepairController::class, 'category'])->name('category');
    Route::get('/{category}/{brand}', [RepairController::class, 'brand'])->name('brand');
    Route::get('/{category}/{brand}/{model}', [RepairController::class, 'model'])->name('model');
});

Route::middleware('feature:shop')->group(function () {
    Route::get('/compare', [ShopController::class, 'compare'])->name('compare');

    /* -------------------------------- Shop --------------------------------- */
    Route::prefix('laptops')->name('laptops.')->group(function () {
        Route::get('/', [ShopController::class, 'index'])->name('index');
        Route::get('/refurbished', [ShopController::class, 'refurbished'])->name('refurbished');
        Route::get('/second-hand', [ShopController::class, 'secondHand'])->name('second-hand');
        Route::get('/brand/{brand}', [ShopController::class, 'brand'])->name('brand');
        Route::get('/under-{price}', [ShopController::class, 'underPrice'])->name('under-price');
        Route::get('/compare', [ShopController::class, 'compare'])->name('compare');
        Route::get('/{product:slug}', [ShopController::class, 'show'])->name('show');
    });

    Route::post('/wishlist/{product}', [ShopController::class, 'toggleWishlist'])->name('wishlist.toggle');
    Route::post('/compare/{product}', [ShopController::class, 'toggleCompare'])->name('compare.toggle');
    Route::post('/cart/add/{product}', [ShopController::class, 'addToCart'])->name('cart.add');
    Route::get('/cart', CartPage::class)->name('cart.index');
    Route::get('/checkout', CheckoutPage::class)->middleware('auth')->name('checkout');
    Route::get('/checkout/pay/{order:code}', [ShopController::class, 'pay'])->middleware('auth')->name('checkout.pay');
    Route::post('/checkout/pay/{order:code}', [ShopController::class, 'verifyPayment'])->middleware('auth')->name('checkout.verify');
    Route::get('/order/{order:code}/thank-you', [ShopController::class, 'thankYou'])->middleware('auth')->name('orders.thank-you');
});

/* ------------------------------ Buyback -------------------------------- */
Route::prefix('sell')->name('sell.')->middleware('feature:buyback')->group(function () {
    Route::get('/', [ScrapController::class, 'sellIndex'])->name('index');
    Route::get('/quote', QuoteWizard::class)->name('quote');
    Route::get('/{category}/{brand}/{model}', [ScrapController::class, 'sellModel'])->name('model');
});

/* ------------------------------- E-waste ------------------------------- */
Route::prefix('e-waste')->name('ewaste.')->middleware('feature:scrap')->group(function () {
    Route::get('/', [ScrapController::class, 'index'])->name('index');
    Route::get('/household', [ScrapController::class, 'household'])->name('household');
    Route::get('/business', [ScrapController::class, 'business'])->name('business');
    Route::get('/data-destruction', [ScrapController::class, 'dataDestruction'])->name('data-destruction');
    Route::get('/schedule-pickup', PickupWizard::class)->name('schedule');
    Route::post('/business', [ScrapController::class, 'storeBusinessQuote'])->middleware('throttle:forms')->name('business.store');
});

Route::get('/scrap-rates', [ScrapController::class, 'rates'])->middleware('feature:scrap')->name('scrap.rates');

/* ------------------------------- Business ------------------------------ */
Route::get('/business', [ScrapController::class, 'businessLanding'])->middleware('feature:scrap,amc')->name('business');
Route::post('/business/enquiry', [ScrapController::class, 'storeEnquiry'])->middleware(['feature:scrap,amc', 'throttle:forms'])->name('business.enquiry');

/* -------------------------------- Track -------------------------------- */
Route::get('/track', [TrackController::class, 'form'])->name('track.form');
Route::post('/track', [TrackController::class, 'lookup'])->middleware('throttle:forms')->name('track.lookup');
Route::get('/track/{code}', [TrackController::class, 'show'])->name('track.show');
Route::get('/track/{code}/invoice', [TrackController::class, 'invoice'])->name('track.invoice');

/* ------------------------------ Locations ------------------------------ */
Route::get('/locations/{city}', [LocationController::class, 'city'])->name('locations.city');
Route::get('/locations/{city}/{area}', [LocationController::class, 'area'])->name('locations.area');

/* -------------------------------- Content ------------------------------ */
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/reviews', [PageController::class, 'reviews'])->name('reviews');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:forms')->name('contact.store');
Route::post('/newsletter', [ContactController::class, 'newsletter'])->middleware('throttle:forms')->name('newsletter.store');
Route::match(['get', 'post'], '/partner/invitations/{application}', [PartnerController::class, 'invitation'])
    ->middleware(['signed', 'auth', 'throttle:forms'])->name('partner.invite.accept');

Route::get('/become-a-partner', [PartnerController::class, 'index'])->name('partner');
Route::post('/become-a-partner', [PartnerController::class, 'store'])->middleware('throttle:forms')->name('partner.store');

Route::get('/verify/{number}', [CertificateController::class, 'verify'])->name('certificates.verify');

/* -------------------------- Privacy and grievance ----------------------- */
Route::get('/grievance', [PrivacyController::class, 'grievanceForm'])->name('grievance');
Route::post('/grievance', [PrivacyController::class, 'grievanceStore'])->middleware('throttle:forms')->name('grievance.store');
Route::get('/privacy-request', [PrivacyController::class, 'requestForm'])->name('privacy.request');
Route::post('/privacy-request', [PrivacyController::class, 'requestStore'])->middleware('throttle:forms')->name('privacy.request.store');
Route::post('/consent/cookie', [PrivacyController::class, 'recordCookieConsent'])->middleware('throttle:forms')->name('consent.cookie');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

/* ------------------------------- Auth ---------------------------------- */
Route::middleware('auth')->group(function () {
    Route::get('/account/authenticator', [FactorController::class, 'show'])->name('factor.show');
    Route::post('/account/authenticator', [FactorController::class, 'verify'])->middleware('throttle:5,1')->name('factor.verify');
});
Route::get('/login', Login::class)->middleware('guest')->name('login');
Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

/* ------------------------------- Account ------------------------------- */
Route::post('/laptops/{product:slug}/reviews', [ShopController::class, 'review'])
    ->middleware(['feature:shop', 'auth', 'throttle:forms'])->name('laptops.reviews.store');

Route::middleware(['feature:buyback', 'auth'])->prefix('staff/buybacks/{record:code}')->group(function () {
    Route::post('identity', [BuybackIdentityController::class, 'store'])->name('buyback.identity.store');
    Route::get('identity', [BuybackIdentityController::class, 'download'])->name('buyback.identity.download');
});

Route::prefix('account')->name('account.')->middleware('auth')->group(function () {
    Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/tickets', [AccountTicketController::class, 'index'])->name('tickets');
    Route::get('/tickets/{code}', [AccountTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{code}/reply', [AccountTicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{code}/close', [AccountTicketController::class, 'close'])->name('tickets.close');
    Route::post('/tickets/{code}/rate', [AccountTicketController::class, 'rate'])->name('tickets.rate');
    Route::get('/chats', [ChatHistoryController::class, 'index'])->name('chats');
    Route::get('/chats/{uuid}', [ChatHistoryController::class, 'show'])->name('chats.show');
    Route::get('/repairs', [AccountController::class, 'repairs'])->middleware('feature:repairs')->name('repairs');
    Route::get('/repairs/{job:code}', [AccountController::class, 'repair'])->middleware('feature:repairs')->name('repairs.show');
    Route::post('/repairs/{job:code}/rate', [AccountController::class, 'rateRepair'])->middleware('feature:repairs')->name('repairs.rate');
    Route::post('/repairs/{job:code}/warranty', [AccountController::class, 'warrantyClaim'])->middleware('feature:repairs')->name('repairs.warranty');
    Route::get('/orders', [AccountController::class, 'orders'])->middleware('feature:shop')->name('orders');
    Route::get('/orders/{order:code}', [AccountController::class, 'order'])->middleware('feature:shop')->name('orders.show');
    Route::post('/orders/{order:code}/return', [AccountController::class, 'requestReturn'])->middleware('feature:shop')->name('orders.return');
    Route::get('/orders/{order:code}/invoice', [AccountController::class, 'orderInvoice'])->middleware('feature:shop')->name('orders.invoice');
    Route::get('/sell', [AccountController::class, 'buybacks'])->middleware('feature:buyback')->name('sell');
    Route::post('/sell/{request:code}/accept', [AccountController::class, 'acceptBuyback'])->middleware('feature:buyback')->name('sell.accept');
    Route::post('/sell/{request:code}/reject', [AccountController::class, 'rejectBuyback'])->middleware('feature:buyback')->name('sell.reject');
    Route::get('/pickups', [AccountController::class, 'pickups'])->middleware('feature:scrap')->name('pickups');
    Route::get('/invoices', [AccountController::class, 'invoices'])->name('invoices');
    Route::get('/addresses', [AccountController::class, 'addresses'])->name('addresses');
    Route::post('/addresses', [AccountController::class, 'storeAddress'])->name('addresses.store');
    Route::post('/addresses/{address}/delete', [AccountController::class, 'deleteAddress'])->name('addresses.delete');
    Route::get('/wishlist', [AccountController::class, 'wishlist'])->middleware('feature:shop')->name('wishlist');
    Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
    Route::get('/data-export', [AccountController::class, 'exportData'])->name('data.export');
    Route::post('/delete-request', [AccountController::class, 'requestDeletion'])->name('delete-request');
    Route::post('/marketing/opt-in', [PrivacyController::class, 'optInMarketing'])->name('marketing.opt-in');
    Route::post('/marketing/withdraw', [PrivacyController::class, 'withdrawMarketing'])->name('marketing.withdraw');
    Route::post('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
});

/* ------------------------------- Webhooks ------------------------------ */
Route::post('/webhooks/support/{channel}', [InboundSupportController::class, 'receive'])
    ->whereIn('channel', ['email', 'whatsapp'])->withoutMiddleware([VerifyCsrfToken::class])->middleware('throttle:webhooks');
Route::get('/staff/support/attachments/{id}', [InboundSupportController::class, 'attachment'])
    ->whereNumber('id')->middleware('auth')->name('support.attachment');

Route::post('/webhooks/razorpay', [WebhookController::class, 'razorpay'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->middleware(['throttle:webhooks', VerifyPaymentWebhook::class.':razorpay'])
    ->name('webhooks.razorpay');

Route::post('/webhooks/cashfree', [WebhookController::class, 'cashfree'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->middleware(['throttle:webhooks', VerifyPaymentWebhook::class.':cashfree'])
    ->name('webhooks.cashfree');

Route::get('/amc-visits/{visit}/report', [AmcController::class, 'report'])
    ->middleware(['feature:amc', 'auth'])
    ->name('amc.visits.report');

Route::post('/account/amc/{contract:code}/renew', [AmcController::class, 'renew'])
    ->middleware(['feature:amc', 'auth'])
    ->name('account.amc.renew');

Route::get('/pay/{type}/{code}', [PayablePaymentController::class, 'pay'])
    ->whereIn('type', ['repair', 'amc', 'business'])
    ->middleware('auth')
    ->name('payables.pay');

Route::post('/pay/{type}/{code}', [PayablePaymentController::class, 'verify'])
    ->whereIn('type', ['repair', 'amc', 'business'])
    ->middleware('auth')
    ->name('payables.verify');

Route::get('/payouts/{payout}/receipt', PayoutReceiptController::class)
    ->middleware('auth')
    ->name('payouts.receipt');

Route::post('/webhooks/payouts', [WebhookController::class, 'payouts'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->middleware(['throttle:webhooks', VerifyPaymentWebhook::class.':payouts'])
    ->name('webhooks.payouts');

/* -------------------------------- Pages -------------------------------- */
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('pages.show');

Route::middleware(['auth', 'role:super_admin|admin'])->prefix('admin/bulk/{type}')->group(function () {
    Route::get('/template.csv', [BulkDataController::class, 'template'])->name('admin.bulk.template');
    Route::get('/export.csv', [BulkDataController::class, 'export'])->name('admin.bulk.export');
    Route::get('/export.xlsx', [BulkDataController::class, 'xlsx'])->name('admin.bulk.xlsx');
});

Route::get('/admin/reports/gst.csv', [ReportController::class, 'gstCsv'])
    ->middleware(['auth', 'role:super_admin|admin'])
    ->name('admin.reports.gst');

Route::get('/business/amc/{plan:slug}', [AmcController::class, 'show'])->middleware('feature:amc')->name('business.amc');
Route::post('/business/amc/{plan:slug}', [AmcController::class, 'store'])->middleware(['feature:amc', 'auth', 'throttle:forms'])->name('business.amc.store');
Route::get('/account/amc', [AccountController::class, 'amc'])->middleware(['feature:amc', 'auth'])->name('account.amc');
Route::get('/account/referrals', [AccountController::class, 'referrals'])->middleware('auth')->name('account.referrals');

Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'hi'], true), 404);
    session(['locale' => $locale]);

    return back();
})->name('language.switch');
