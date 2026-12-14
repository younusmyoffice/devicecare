<?php

namespace App\Http\Controllers;

use App\Models\ConsentRecord;
use App\Models\Grievance;
use App\Models\PrivacyRequest;
use App\Services\ConsentService;
use App\Services\GrievanceService;
use App\Services\PrivacyCaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrivacyController extends Controller
{
    public function grievanceForm(): View
    {
        return view('pages.grievance', ['cases' => $this->customerCases()]);
    }

    public function grievanceStore(Request $request, GrievanceService $service): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'subject' => ['required', 'string', 'max:191'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'related_code' => ['nullable', 'string', 'max:40'],
        ]);

        $grievance = $service->open($data, $request->user(), $request->ip());

        return back()->with('status', __('Your grievance is recorded. Reference :ref. We acknowledge it within two working days.', ['ref' => $grievance->reference]));
    }

    public function requestForm(): View
    {
        return view('pages.privacy-request', [
            'types' => PrivacyRequest::TYPES,
            'cases' => $this->customerCases(),
        ]);
    }

    public function requestStore(Request $request, PrivacyCaseService $service): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(PrivacyRequest::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'details' => ['nullable', 'string', 'max:3000'],
            'field' => ['nullable', 'string', 'max:120'],
            'value' => ['nullable', 'string', 'max:500'],
            'subject' => ['nullable', 'string', 'max:60'],
            'nominee_name' => ['nullable', 'string', 'max:120'],
            'nominee_phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'nominee_relationship' => ['nullable', 'string', 'max:60'],
        ]);

        $case = $service->open($data, $request->user(), $request->ip(), $request->user() ? 'account' : 'web');

        return back()->with('status', __('Your request is recorded. Reference :ref. We reply within 30 days.', ['ref' => $case->reference]));
    }

    /** One click to withdraw marketing consent from the account. */
    public function withdrawMarketing(Request $request, ConsentService $consent): RedirectResponse
    {
        $consent->record($request->user(), ConsentRecord::MARKETING, 'withdrawn', $request);

        return back()->with('status', __('Marketing messages are off. You will still get repair and payment emails.'));
    }

    public function optInMarketing(Request $request, ConsentService $consent): RedirectResponse
    {
        $consent->record($request->user(), ConsentRecord::MARKETING, 'granted', $request);

        return back()->with('status', __('Marketing messages are on. You can turn them off at any time.'));
    }

    /** The cookie banner reports the choice here so it is on record. */
    public function recordCookieConsent(Request $request, ConsentService $consent): JsonResponse
    {
        $data = $request->validate(['value' => ['required', Rule::in(['all', 'essential'])]]);

        $consent->record($request->user(), ConsentRecord::COOKIE, $data['value'], $request);

        return response()->json(['ok' => true]);
    }

    /** @return array{privacy: Collection<int, PrivacyRequest>, grievances: Collection<int, Grievance>} */
    protected function customerCases(): array
    {
        $user = auth()->user();

        return [
            'privacy' => $user ? PrivacyRequest::where('user_id', $user->id)->latest()->take(10)->get() : collect(),
            'grievances' => $user ? Grievance::where('user_id', $user->id)->latest()->take(10)->get() : collect(),
        ];
    }
}
