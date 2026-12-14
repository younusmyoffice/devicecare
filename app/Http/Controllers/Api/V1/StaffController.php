<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PayoutMethod;
use App\Enums\RepairStatus;
use App\Http\Controllers\Controller;
use App\Models\AmcVisit;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Services\AmcService;
use App\Services\RepairService;
use App\Services\ScrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Staff (technician / pickup agent) endpoints used by the mobile staff mode.
 * Every query is scoped to the signed-in user unless they are an administrator.
 */
class StaffController extends Controller
{
    private const STAFF_ROLES = ['technician', 'pickup_agent', 'store_manager', 'admin', 'super_admin'];

    private const TECHNICIAN_STATUSES = ['picked_up', 'diagnosed', 'in_progress', 'quality_check', 'ready', 'on_hold'];

    public function jobs(Request $request): JsonResponse
    {
        $this->ensureStaff($request);
        $user = $request->user();

        $request->validate([
            'scope' => ['nullable', 'string', 'in:active,today,all'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_keys(RepairStatus::options()))],
        ]);

        $jobs = RepairJob::query()
            ->with(['services', 'statusLogs', 'deviceModel', 'brand', 'category', 'user'])
            ->when(! $this->isAdmin($user), fn ($q) => $q->where('technician_id', $user->id))
            ->when($request->string('scope')->toString() === 'today', fn ($q) => $q->whereDate('slot_date', today()))
            ->when(in_array($request->string('scope')->toString(), ['active', 'today'], true), fn ($q) => $q->active())
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->orderByRaw('slot_date is null')
            ->orderBy('slot_date')
            ->latest('id')
            ->paginate(25);

        return response()->json([
            'data' => $jobs->getCollection()->map(fn (RepairJob $job) => $this->jobPayload($job))->values(),
            'meta' => [
                'current_page' => $jobs->currentPage(),
                'last_page' => $jobs->lastPage(),
                'total' => $jobs->total(),
                'active' => RepairJob::when(! $this->isAdmin($user), fn ($q) => $q->where('technician_id', $user->id))->active()->count(),
                'today' => RepairJob::when(! $this->isAdmin($user), fn ($q) => $q->where('technician_id', $user->id))
                    ->whereDate('slot_date', today())->active()->count(),
            ],
        ]);
    }

    public function job(Request $request, string $code): JsonResponse
    {
        $this->ensureStaff($request);
        $job = $this->findJob($request, $code);

        return response()->json(['data' => $this->jobPayload($job)]);
    }

    public function updateStatus(Request $request, string $code, RepairService $repairs): JsonResponse
    {
        $this->ensureStaff($request);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', self::TECHNICIAN_STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
            'diagnosis' => ['nullable', 'string', 'max:2000'],
        ]);

        $job = $this->findJob($request, $code);

        if ($data['diagnosis'] ?? null) {
            $job->update(['diagnosis' => $data['diagnosis']]);
        }

        $job = $repairs->transition($job, RepairStatus::from($data['status']), $request->user(), $data['note'] ?? null);

        return response()->json(['data' => $this->jobPayload($job->load('services', 'statusLogs', 'deviceModel', 'brand', 'category'))]);
    }

    public function uploadPhotos(Request $request, string $code): JsonResponse
    {
        $this->ensureStaff($request);

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $job = $this->findJob($request, $code);
        if (count($job->photos ?? []) + count($request->file('photos')) > 8) {
            throw ValidationException::withMessages(['photos' => 'Maximum eight repair photos.']);
        }
        $paths = $job->photos ?? [];

        foreach ($request->file('photos') as $photo) {
            $paths[] = $photo->store('repairs/'.$job->code, 'local');
        }

        $job->update(['photos' => array_values($paths)]);

        return response()->json(['data' => ['photos' => collect($job->photos)->keys()->map(fn ($index) => route('api.v1.staff.repair-photo', [$job->code, $index]))]], 201);
    }

    public function photo(Request $request, string $code, int $index): StreamedResponse
    {
        $this->ensureStaff($request);
        $job = $this->findJob($request, $code);
        $path = $job->photos[$index] ?? '';
        abort_unless(is_string($path) && preg_match('~^repairs/'.preg_quote($job->code, '~').'/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~iD', $path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function visits(Request $request): JsonResponse
    {
        $this->ensureStaff($request);
        $user = $request->user();

        $visits = AmcVisit::query()
            ->with(['contract.plan', 'contract.user'])
            ->when(! $this->isAdmin($user), fn ($q) => $q->where(fn ($w) => $w->where('technician_id', $user->id)->orWhereNull('technician_id')))
            ->when($request->boolean('open'), fn ($q) => $q->whereIn('status', ['scheduled', 'in_progress']))
            ->orderBy('scheduled_for')
            ->paginate(25);

        return response()->json([
            'data' => $visits->getCollection()->map(fn (AmcVisit $visit) => $this->visitPayload($visit))->values(),
            'meta' => ['current_page' => $visits->currentPage(), 'last_page' => $visits->lastPage(), 'total' => $visits->total()],
        ]);
    }

    public function checkIn(Request $request, AmcVisit $visit, AmcService $amc): JsonResponse
    {
        $this->ensureStaff($request);
        $this->ensureVisitAccess($request, $visit);

        $amc->checkIn($visit, $request->user());

        return response()->json(['data' => $this->visitPayload($visit->fresh(['contract.plan', 'contract.user']))]);
    }

    public function completeVisit(Request $request, AmcVisit $visit, AmcService $amc): JsonResponse
    {
        $this->ensureStaff($request);
        $this->ensureVisitAccess($request, $visit);

        $data = $request->validate([
            'otp' => ['required', 'digits:4'],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'recommendations' => ['nullable', 'string', 'max:2000'],
            'signed_by' => ['nullable', 'string', 'max:120'],
        ]);

        $visit = $amc->complete(
            $visit,
            $request->user(),
            $data['otp'],
            $data['checklist'] ?? [],
            $data['notes'] ?? null,
            $data['recommendations'] ?? null,
            $data['signed_by'] ?? null,
        );

        return response()->json(['data' => $this->visitPayload($visit->load('contract.plan', 'contract.user'))]);
    }

    public function pickups(Request $request): JsonResponse
    {
        $this->ensureStaff($request);
        $user = $request->user();

        $pickups = ScrapPickup::query()
            ->with('items.scrapItem')
            ->when(! $this->isAdmin($user), fn ($q) => $q->where(fn ($w) => $w->where('agent_id', $user->id)->orWhereNull('agent_id')))
            ->when($request->boolean('open'), fn ($q) => $q->whereNotIn('status', ['paid', 'delivered', 'processed', 'certificate_issued', 'cancelled']))
            ->orderByRaw('slot_date is null')
            ->orderBy('slot_date')
            ->latest('id')
            ->paginate(25);

        return response()->json([
            'data' => $pickups->getCollection()->map(fn (ScrapPickup $pickup) => $this->pickupPayload($pickup))->values(),
            'meta' => ['current_page' => $pickups->currentPage(), 'last_page' => $pickups->lastPage(), 'total' => $pickups->total()],
        ]);
    }

    public function weigh(Request $request, string $code, ScrapService $scrap): JsonResponse
    {
        $this->ensureStaff($request);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'min:0'],
            'items.*.rate' => ['nullable', 'integer', 'min:0'],
        ]);

        $pickup = ScrapPickup::where('code', strtoupper($code))->firstOrFail();
        $this->ensurePickupAccess($request, $pickup);

        $weighed = [];

        foreach ($data['items'] as $item) {
            $weighed[(int) $item['id']] = array_filter([
                'qty' => (float) $item['qty'],
                'rate' => isset($item['rate']) ? (int) $item['rate'] : null,
            ], fn ($value) => $value !== null);
        }

        $pickup = $scrap->recordWeighing($pickup, $weighed, $request->user());

        return response()->json(['data' => $this->pickupPayload($pickup->load('items.scrapItem'))]);
    }

    public function payPickup(Request $request, string $code, ScrapService $scrap): JsonResponse
    {
        $this->ensureStaff($request);

        $data = $request->validate([
            'method' => ['required', 'string', 'in:upi,bank,cash'],
            'reference' => ['nullable', 'string', 'max:120'],
            'beneficiary' => ['nullable', 'array'],
            'beneficiary.name' => ['nullable', 'string', 'max:120'],
            'beneficiary.vpa' => ['nullable', 'string', 'max:120'],
            'beneficiary.account' => ['nullable', 'string', 'max:40'],
            'beneficiary.ifsc' => ['nullable', 'string', 'max:20'],
            'beneficiary.phone' => ['nullable', 'string', 'max:20'],
        ]);

        $pickup = ScrapPickup::where('code', strtoupper($code))->firstOrFail();
        $this->ensurePickupAccess($request, $pickup);

        if ($pickup->final_amount <= 0) {
            throw ValidationException::withMessages(['pickup' => 'Record the weighed items before paying.']);
        }

        $pickup = $scrap->pay(
            $pickup,
            PayoutMethod::from($data['method']),
            $data['reference'] ?? null,
            $request->user(),
            array_filter($data['beneficiary'] ?? [], fn ($value) => $value !== null && $value !== ''),
        );

        return response()->json(['data' => $this->pickupPayload($pickup->load('items.scrapItem'))]);
    }

    private function ensureStaff(Request $request): void
    {
        abort_unless($request->user()?->hasAnyRole(self::STAFF_ROLES), 403, 'Staff access only.');
    }

    private function isAdmin($user): bool
    {
        return $user->hasAnyRole(['admin', 'super_admin', 'store_manager']);
    }

    private function findJob(Request $request, string $code): RepairJob
    {
        $job = RepairJob::where('code', strtoupper($code))
            ->with(['services', 'statusLogs', 'deviceModel', 'brand', 'category', 'user'])
            ->firstOrFail();

        abort_unless($this->isAdmin($request->user()) || $job->technician_id === $request->user()->id, 403);

        return $job;
    }

    private function ensureVisitAccess(Request $request, AmcVisit $visit): void
    {
        abort_unless(
            $this->isAdmin($request->user())
            || $visit->technician_id === null
            || $visit->technician_id === $request->user()->id,
            403
        );
    }

    private function ensurePickupAccess(Request $request, ScrapPickup $pickup): void
    {
        abort_unless(
            $this->isAdmin($request->user())
            || $pickup->agent_id === null
            || $pickup->agent_id === $request->user()->id,
            403
        );
    }

    /** @return array<string, mixed> */
    private function jobPayload(RepairJob $job): array
    {
        return [
            'code' => $job->code,
            'status' => $job->status->value,
            'status_label' => $job->status->label(),
            'device' => $job->deviceLabel(),
            'service_mode' => $job->service_mode?->value,
            'customer_name' => $job->address_snapshot['name'] ?? $job->user?->name,
            'customer_phone' => $job->address_snapshot['phone'] ?? $job->user?->phone,
            'address' => $job->address_snapshot,
            'pincode' => $job->pincode,
            'slot_date' => $job->slot_date?->toDateString(),
            'total' => ['paise' => $job->total, 'formatted' => money($job->total)],
            'quote' => $job->quote_amount === null ? null : ['paise' => $job->quote_amount, 'formatted' => money($job->quote_amount)],
            'diagnosis' => $job->diagnosis,
            'notes' => $job->notes,
            'photos' => $job->photos ?? [],
            'services' => $job->services->map(fn ($service) => ['name' => $service->name, 'price' => money($service->price)]),
            'timeline' => $job->statusLogs->map(fn ($log) => [
                'status' => $log->status,
                'note' => $log->note,
                'at' => $log->created_at?->toIso8601String(),
            ])->values(),
            'allowed_statuses' => collect($job->status->allowedTransitions())
                ->map(fn (RepairStatus $status) => $status->value)
                ->intersect(self::TECHNICIAN_STATUSES)
                ->values(),
            'created_at' => $job->created_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function visitPayload(AmcVisit $visit): array
    {
        return [
            'id' => $visit->id,
            'status' => $visit->status,
            'scheduled_for' => $visit->scheduled_for?->toIso8601String(),
            'contract_code' => $visit->contract?->code,
            'plan' => $visit->contract?->plan?->name,
            'customer_name' => $visit->contract?->company_name ?: $visit->contract?->user?->name,
            'address' => $visit->contract?->user?->defaultAddress()?->toSnapshot(),
            'check_in_at' => $visit->check_in_at ? Carbon::parse($visit->check_in_at)->toIso8601String() : null,
            'check_out_at' => $visit->check_out_at ? Carbon::parse($visit->check_out_at)->toIso8601String() : null,
            'checklist' => $visit->checklist ?? [],
            'notes' => $visit->notes,
            'recommendations' => $visit->recommendations,
            'has_check_in' => $visit->check_in_at !== null,
            'report_url' => $visit->isCompleted() ? route('amc.visits.report', $visit) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function pickupPayload(ScrapPickup $pickup): array
    {
        return [
            'code' => $pickup->code,
            'status' => $pickup->status->value,
            'status_label' => $pickup->status->label(),
            'customer_name' => $pickup->customer_name,
            'customer_phone' => $pickup->customer_phone,
            'address' => $pickup->address_snapshot,
            'pincode' => $pickup->pincode,
            'slot_date' => $pickup->slot_date?->toDateString(),
            'estimated_amount' => ['paise' => $pickup->estimated_amount, 'formatted' => money($pickup->estimated_amount)],
            'final_amount' => ['paise' => $pickup->final_amount, 'formatted' => money($pickup->final_amount)],
            'weight_total' => (float) $pickup->weight_total,
            'payout_method' => $pickup->payout_method?->value,
            'paid_at' => $pickup->paid_at?->toIso8601String(),
            'items' => $pickup->items->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->scrapItem?->name,
                'unit' => $item->scrapItem?->unit,
                'rate' => ['paise' => $item->rate, 'formatted' => money($item->rate)],
                'qty_estimated' => (float) $item->qty_estimated,
                'qty_actual' => $item->qty_actual === null ? null : (float) $item->qty_actual,
            ])->values(),
        ];
    }
}
