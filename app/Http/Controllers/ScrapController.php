<?php

namespace App\Http\Controllers;

use App\Enums\EnquiryType;
use App\Models\AmcPlan;
use App\Models\Brand;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\ScrapItem;
use App\Models\ScrapRate;
use App\Services\NotificationService;
use App\Services\ScrapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScrapController extends Controller
{
    public function __construct(protected ScrapService $scrap) {}

    public function index(): View
    {
        return view('pages.ewaste.index', [
            'items' => $this->scrap->rateCard(current_city()?->id),
        ]);
    }

    public function household(): View
    {
        return view('pages.ewaste.household', [
            'items' => ScrapItem::where('is_active', true)->orderBy('sort_order')->get(),
            'rateCard' => $this->scrap->rateCard(current_city()?->id),
        ]);
    }

    public function schedule(): View
    {
        return $this->household();
    }

    public function business(): View
    {
        return view('pages.ewaste.business', [
            'plans' => AmcPlan::where('is_active', true)->get(),
        ]);
    }

    public function dataDestruction(): View
    {
        return view('pages.ewaste.data-destruction');
    }

    public function rates(): View
    {
        $city = current_city();
        $items = ScrapItem::where('is_active', true)->orderBy('category')->orderBy('sort_order')->get();
        $rateCard = $this->scrap->rateCard($city?->id);

        return view('pages.scrap-rates', [
            'city' => $city,
            'items' => $items,
            'rateCard' => $rateCard->groupBy(fn ($row) => $row['category'] ?? 'Other'),
            'lastUpdated' => ScrapRate::where('city_id', $city?->id)->max('updated_at'),
        ]);
    }

    public function sellIndex(): View
    {
        return view('pages.sell.index', [
            'categories' => DeviceCategory::active()->withCount('models')->get(),
            'faqs' => Faq::where('is_active', true)->where('page', 'sell')->orderBy('sort_order')->get(),
        ]);
    }

    public function sellModel(DeviceCategory $category, Brand $brand, DeviceModel $model): View
    {
        return view('pages.sell.model', [
            'category' => $category,
            'brand' => $brand,
            'model' => $model,
        ]);
    }

    public function businessLanding(): View
    {
        return view('pages.business', [
            'plans' => feature_enabled('amc') ? AmcPlan::where('is_active', true)->get() : collect(),
            'types' => collect(EnquiryType::cases())
                ->when(! feature_enabled('scrap'), fn ($types) => $types->reject(fn (EnquiryType $type) => $type !== EnquiryType::Amc))
                ->values(),
        ]);
    }

    public function storeBusinessQuote(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:191'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'contact_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:191'],
            'type' => ['required', 'in:bulk_ewaste,bulk_laptops,rental,amc'],
            'items' => ['nullable', 'string', 'max:2000'],
            'quantity' => ['nullable', 'string', 'max:100'],
            'data_destruction' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,xls,xlsx,csv,jpg,png', 'max:5120'],
        ]);

        $attachment = $request->file('attachment')?->store('quotes', 'public');

        $quote = $this->scrap->createBusinessQuote([
            'company_name' => $data['company_name'],
            'gstin' => $data['gstin'] ?? null,
            'contact_name' => $data['contact_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'type' => $data['type'],
            'city_id' => current_city()?->id,
            'attachment_path' => $attachment,
            'notes' => $data['notes'] ?? null,
            'details' => [
                'items' => $data['items'] ?? null,
                'quantity' => $data['quantity'] ?? null,
                'data_destruction' => $request->boolean('data_destruction'),
            ],
        ], auth()->user());

        return redirect()->route('ewaste.business')->with('status', 'Thank you! Your request '.$quote->code.' is received. Our team will send a quotation within one working day.');
    }

    public function storeEnquiry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:bulk_ewaste,bulk_laptops,rental,amc'],
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:191'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if($data['type'] !== EnquiryType::Amc->value && ! feature_enabled('scrap'), 404);
        abort_if($data['type'] === EnquiryType::Amc->value && ! feature_enabled('amc'), 404);

        $enquiry = Enquiry::create($data + ['city_id' => current_city()?->id, 'status' => 'new']);

        app(NotificationService::class)->send('business_quote_received', auth()->user(), [
            'name' => $enquiry->name,
            'company' => $enquiry->company ?? $enquiry->name,
            'code' => 'ENQ-'.$enquiry->id,
        ], $enquiry->phone, $enquiry->email);

        return back()->with('status', 'Thanks! Our business team will call you within one working day.');
    }
}
