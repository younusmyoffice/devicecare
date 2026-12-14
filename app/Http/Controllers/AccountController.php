<?php

namespace App\Http\Controllers;

use App\Enums\BuybackStatus;
use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Models\BusinessQuote;
use App\Models\BuybackRequest;
use App\Models\Certificate;
use App\Models\City;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Services\BuybackService;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Services\PrivacyCaseService;
use App\Services\SupportPrivacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function dashboard(): View
    {
        $user = auth()->user();

        return view('pages.account.dashboard', [
            'user' => $user,
            'activeRepairs' => feature_enabled('repairs') ? $user->repairJobs()->active()->with('deviceModel.brand')->latest()->take(3)->get() : collect(),
            'recentOrders' => feature_enabled('shop') ? $user->orders()->with('items')->latest()->take(3)->get() : collect(),
            'buybacks' => feature_enabled('buyback') ? $user->buybackRequests()->with('deviceModel.brand')->latest()->take(3)->get() : collect(),
            'pickups' => feature_enabled('scrap') ? $user->scrapPickups()->latest()->take(3)->get() : collect(),
            'counts' => [
                'repairs' => feature_enabled('repairs') ? $user->repairJobs()->count() : 0,
                'orders' => feature_enabled('shop') ? $user->orders()->count() : 0,
                'buybacks' => feature_enabled('buyback') ? $user->buybackRequests()->count() : 0,
                'pickups' => feature_enabled('scrap') ? $user->scrapPickups()->count() : 0,
                'points' => $user->reward_points,
            ],
        ]);
    }

    public function repairs(): View
    {
        return view('pages.account.repairs', [
            'jobs' => auth()->user()->repairJobs()->with('deviceModel', 'brand')->latest()->paginate(10),
        ]);
    }

    public function repair(RepairJob $job): View
    {
        Gate::authorize('own', $job);

        return view('pages.account.repair-show', [
            'job' => $job->load('services', 'parts', 'statusLogs', 'technician', 'address', 'warrantyClaims'),
        ]);
    }

    public function rateRepair(Request $request, RepairJob $job): RedirectResponse
    {
        Gate::authorize('own', $job);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $job->update(['rating' => $data['rating'], 'rating_comment' => $data['comment'] ?? null]);

        $job->reviews()->create([
            'user_id' => auth()->id(),
            'author_name' => auth()->user()->name,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'is_approved' => false,
        ]);

        return back()->with('status', 'Thanks for rating our service!');
    }

    public function warrantyClaim(Request $request, RepairJob $job): RedirectResponse
    {
        Gate::authorize('own', $job);

        abort_unless($job->underWarranty(), 422, 'This repair is no longer under warranty.');

        $data = $request->validate(['issue' => ['required', 'string', 'max:2000']]);

        WarrantyClaim::create([
            'repair_job_id' => $job->id,
            'user_id' => auth()->id(),
            'issue' => $data['issue'],
            'status' => 'open',
        ]);

        return back()->with('status', 'Warranty claim raised. We reply within 2 working days and aim to resolve the claim within 30 days.');
    }

    public function orders(): View
    {
        return view('pages.account.orders', [
            'orders' => auth()->user()->orders()->latest()->paginate(10),
        ]);
    }

    public function order(Order $order): View
    {
        Gate::authorize('own', $order);

        return view('pages.account.order-show', ['order' => $order->load('items')]);
    }

    public function requestReturn(Order $order, OrderService $orders): RedirectResponse
    {
        Gate::authorize('own', $order);

        if ($order->status !== OrderStatus::Delivered) {
            return back()->with('error', 'A return can only be requested after delivery.');
        }

        $orders->transition($order, OrderStatus::ReturnRequested, auth()->user(), 'Return requested by customer');

        return back()->with('status', 'Return requested. Our team will contact you with the next steps.');
    }

    public function orderInvoice(Order $order, InvoiceService $invoices): Response
    {
        Gate::authorize('own', $order);

        $invoice = $invoices->forOrder($order);

        return response()->download(storage_path('app/public/'.$invoice->pdf_path));
    }

    public function buybacks(): View
    {
        return view('pages.account.buybacks', [
            'requests' => auth()->user()->buybackRequests()->with('deviceModel.brand')->latest()->paginate(10),
        ]);
    }

    public function acceptBuyback(BuybackRequest $request, BuybackService $buybacks): RedirectResponse
    {
        Gate::authorize('own', $request);

        if ($request->status !== BuybackStatus::OfferFinal) {
            return back()->with('error', 'There is no open offer for this request.');
        }

        $buybacks->acceptOffer($request);

        return back()->with('status', 'Offer accepted. Please keep the device ready for pickup and payout.');
    }

    public function rejectBuyback(BuybackRequest $request, BuybackService $buybacks): RedirectResponse
    {
        Gate::authorize('own', $request);

        if ($request->status !== BuybackStatus::OfferFinal) {
            return back()->with('error', 'There is no open offer for this request.');
        }

        $buybacks->rejectOffer($request);

        return back()->with('status', 'Offer declined. Thanks for considering us.');
    }

    public function pickups(): View
    {
        return view('pages.account.pickups', [
            'pickups' => auth()->user()->scrapPickups()->with('items.scrapItem')->latest()->paginate(10),
        ]);
    }

    public function invoices(): View
    {
        $orderIds = auth()->user()->orders()->pluck('id');
        $repairIds = auth()->user()->repairJobs()->pluck('id');

        $invoices = Invoice::query()
            ->with('invoiceable')
            ->where(fn ($q) => $q->where('invoiceable_type', Order::class)->whereIn('invoiceable_id', $orderIds))
            ->orWhere(fn ($q) => $q->where('invoiceable_type', RepairJob::class)->whereIn('invoiceable_id', $repairIds))
            ->latest()
            ->paginate(12);

        return view('pages.account.invoices', [
            'invoices' => $invoices,
            'certificates' => Certificate::with('certifiable')->where(fn ($q) => $q->where('certifiable_type', ScrapPickup::class)->whereIn('certifiable_id', auth()->user()->scrapPickups()->pluck('id')))
                ->orWhere(fn ($q) => $q->where('certifiable_type', BusinessQuote::class)->whereIn('certifiable_id', BusinessQuote::where('user_id', auth()->id())->pluck('id')))
                ->latest()->get(),
        ]);
    }

    public function addresses(): View
    {
        return view('pages.account.addresses', [
            'addresses' => auth()->user()->addresses()->latest()->get(),
            'cities' => City::active()->get(),
        ]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'line1' => ['required', 'string', 'max:191'],
            'line2' => ['nullable', 'string', 'max:191'],
            'landmark' => ['nullable', 'string', 'max:191'],
            'city_id' => ['required', 'exists:cities,id'],
            'pincode' => ['required', 'digits:6'],
        ]);

        if ($request->boolean('is_default')) {
            auth()->user()->addresses()->update(['is_default' => false]);
        }

        auth()->user()->addresses()->create($data + ['is_default' => $request->boolean('is_default')]);

        return back()->with('status', 'Address saved.');
    }

    public function deleteAddress(Address $address): RedirectResponse
    {
        Gate::authorize('own', $address);

        $address->delete();

        return back()->with('status', 'Address removed.');
    }

    public function wishlist(): View
    {
        $ids = session()->get('wishlist', []);

        return view('pages.account.wishlist', [
            'products' => Product::whereIn('id', $ids)->with('brand')->get(),
        ]);
    }

    public function profile(): View
    {
        return view('pages.account.profile', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:191', 'unique:users,email,'.auth()->id()],
            'company_name' => ['nullable', 'string', 'max:191'],
            'gstin' => ['nullable', 'string', 'max:20'],
        ]);

        $user = $request->user();
        if ($request->has('cart_followup')) {
            $request->validate(['cart_followup' => ['boolean']]);
            $user->forceFill(['cart_followup_consent_at' => $request->boolean('cart_followup') ? ($user->cart_followup_consent_at ?? now()) : null]);
        }
        $user->fill($data)->save();

        return back()->with('status', 'Profile updated.');
    }

    public function exportData(): Response
    {
        $user = auth()->user()->load(['addresses', 'orders.items', 'repairJobs', 'buybackRequests', 'scrapPickups', 'rewardTransactions']);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'company' => $user->company_name,
                'gstin' => $user->gstin,
                'reward_points' => $user->reward_points,
                'referral_code' => $user->referral_code,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'addresses' => $user->addresses,
            'orders' => $user->orders,
            'repairs' => $user->repairJobs,
            'buybacks' => $user->buybackRequests,
            'scrap_pickups' => $user->scrapPickups,
            'reward_transactions' => $user->rewardTransactions,
        ] + app(SupportPrivacy::class)->export($user);

        $cases = app(PrivacyCaseService::class);
        $cases->complete($cases->open(['type' => 'export'], $user, request()->ip()), $user);
        activity()->performedOn($user)->withProperties(['type' => 'data_export'])->log('Personal data exported');

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="mydeviceservice-data-'.now()->format('Ymd').'.json"',
        ]);
    }

    public function requestDeletion(Request $request): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $user = auth()->user();

        app(PrivacyCaseService::class)->open(['type' => 'deletion', 'details' => $data['reason'] ?? ''], $user, $request->ip());
        $user->update([
            'deletion_requested_at' => now(),
            'deletion_reason' => $data['reason'] ?? null,
        ]);

        activity()->performedOn($user)->withProperties(['reason' => $data['reason'] ?? null])->log('Account deletion requested');

        return back()->with('status', 'Your deletion request is recorded. Our privacy team will contact you within 30 days; records we must keep for tax and warranty purposes are retained as described in the privacy policy.');
    }

    public function amc(): View
    {
        $contracts = AmcContract::where('user_id', auth()->id())->with('plan', 'visits')->latest('id')->get();
        $plans = AmcPlan::where('is_active', true)->orderBy('price_per_device')->get();

        return view('pages.account.amc', ['contracts' => $contracts, 'plans' => $plans]);
    }

    public function referrals(): View
    {
        $user = auth()->user();

        return view('pages.account.referrals', [
            'user' => $user,
            'invited' => User::where('referred_by_id', $user->id)->latest('id')->get(),
            'transactions' => $user->rewardTransactions()->latest('id')->take(30)->get(),
        ]);
    }
}
