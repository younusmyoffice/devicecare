<?php

namespace App\Http\Controllers;

use App\Enums\RepairStatus;
use App\Models\Brand;
use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use App\Models\Faq;
use App\Models\RepairJob;
use App\Models\Service;
use App\Services\PricingService;
use App\Services\RepairDocumentService;
use App\Services\RepairService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RepairController extends Controller
{
    public function __construct(protected PricingService $pricing) {}

    public function index(): View
    {
        $services = Service::availableForRepair()
            ->whereIn('category_id', DeviceCategory::repairable()->pluck('id'))
            ->get()
            ->unique('name')
            ->take(8)
            ->values();

        return view('pages.repair.index', [
            'categories' => DeviceCategory::repairable()->withCount('models')->get(),
            'services' => $services,
            'faqs' => Faq::visible()->where('page', 'repair')->orderBy('sort_order')->get(),
            'startingPrice' => (int) Service::availableForRepair()->where('base_price', '>', 0)->min('base_price'),
        ]);
    }

    public function category(DeviceCategory $category): View
    {
        abort_unless(DeviceCategory::repairable()->whereKey($category->id)->exists(), 404);
        $category->loadCount('models');

        return view('pages.repair.category', [
            'category' => $category,
            'brands' => Brand::active()->whereHas('models', fn ($q) => $q->where('category_id', $category->id))->get(),
            'services' => Service::availableForRepair()->where(fn ($q) => $q->where('category_id', $category->id)->orWhereNull('category_id'))->get(),
            'popularModels' => DeviceModel::active()->with('brand')->where('category_id', $category->id)->take(8)->get(),
        ]);
    }

    public function brand(DeviceCategory $category, Brand $brand): View
    {
        abort_unless(DeviceCategory::repairable()->whereKey($category->id)->exists(), 404);
        abort_unless($brand->is_active && $brand->models()->active()->where('category_id', $category->id)->exists(), 404);
        $models = DeviceModel::active()->where('category_id', $category->id)->where('brand_id', $brand->id)->orderBy('name')->get();

        return view('pages.repair.brand', [
            'category' => $category,
            'brand' => $brand,
            'models' => $models,
            'services' => Service::availableForRepair()->where(fn ($q) => $q->where('category_id', $category->id)->orWhereNull('category_id'))->get(),
        ]);
    }

    public function model(DeviceCategory $category, Brand $brand, DeviceModel $model): View
    {
        abort_unless(DeviceCategory::repairable()->whereKey($category->id)->exists(), 404);
        abort_unless($model->is_active && $brand->is_active && $model->brand_id === $brand->id && $model->category_id === $category->id, 404);

        $services = Service::availableForRepair()
            ->where(fn ($q) => $q->where('category_id', $category->id)->orWhereNull('category_id'))
            ->get()
            ->map(fn (Service $service) => [
                'service' => $service,
                'price' => $this->pricing->priceFor($service, $model, current_city()?->id),
            ]);

        return view('pages.repair.model', [
            'category' => $category,
            'brand' => $brand,
            'model' => $model,
            'prices' => $services,
            'minPrice' => $services->min(fn ($row) => $row['price']['min']),
        ]);
    }

    public function book(): View
    {
        return view('pages.repair.book');
    }

    public function quote(RepairJob $job, string $token): View
    {
        abort_unless(hash_equals((string) $job->approval_token, $token) && (! auth()->check() || ! $job->user_id || auth()->id() === $job->user_id || auth()->user()->can('repair.quote')), 403);

        return view('pages.repair.quote', ['job' => $job->load('services', 'parts', 'user')]);
    }

    public function approveQuote(Request $request, RepairJob $job, string $token, RepairService $repairs): RedirectResponse
    {
        abort_unless(hash_equals((string) $job->approval_token, $token) && (! auth()->check() || ! $job->user_id || auth()->id() === $job->user_id), 403);

        if ($job->status === RepairStatus::QuoteSent) {
            if ($job->isOutcomeUncertain() && ! $request->boolean('outcome_ack')) {
                return back()->withErrors([
                    'outcome_ack' => __('Please confirm that you understand this repair may not last and the charge is not refundable.'),
                ]);
            }

            $job = $repairs->approveQuote(
                $job,
                'online',
                $request->ip(),
                null,
                $request->boolean('outcome_ack'),
            );
        }

        return redirect()->route('repair.quote.show', [$job->code, $token])
            ->with('status', 'Thank you! The repair has been approved and our technician will begin shortly.');
    }

    public function rejectQuote(Request $request, RepairJob $job, string $token, RepairService $repairs): RedirectResponse
    {
        abort_unless(hash_equals((string) $job->approval_token, $token) && (! auth()->check() || ! $job->user_id || auth()->id() === $job->user_id), 403);

        if ($job->status === RepairStatus::QuoteSent) {
            $repairs->rejectQuote($job, $request->input('reason'));
        }

        return redirect()->route('repair.quote.show', [$job->code, $token])
            ->with('status', 'You have declined the quote. Diagnosis is free, so there is nothing to pay. We will return your device.');
    }

    public function jobCard(RepairJob $job): Response
    {
        Gate::authorize('downloadJobCard', $job);

        return app(RepairDocumentService::class)->jobCard($job)
            ->download("job-card-{$job->code}.pdf");
    }

    public function quotePdf(RepairJob $job, string $token): Response
    {
        abort_unless(hash_equals((string) $job->approval_token, $token) && (! auth()->check() || ! $job->user_id || auth()->id() === $job->user_id || auth()->user()->can('repair.quote')), 403);
        abort_if($job->quote_amount === null, 404);

        $job->load('services', 'parts', 'user', 'brand', 'deviceModel');

        return Pdf::loadView('pages.pdf.quotation', ['job' => $job])
            ->setPaper('a4')
            ->download("quotation-{$job->code}.pdf");
    }
}
