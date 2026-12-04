<?php

namespace App\Http\Controllers;

use App\Enums\PartnerType;
use App\Models\City;
use App\Models\PartnerApplication;
use App\Services\PartnerApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function index(): View
    {
        return view('pages.partner', [
            'types' => PartnerType::cases(),
            'cities' => City::active()->get(),
        ]);
    }

    public function invitation(Request $request, PartnerApplication $application, PartnerApproval $partners): View|RedirectResponse
    {
        abort_unless($application->user_id === $request->user()->id, 403);
        abort_unless($application->status === 'invited', 410);
        if ($request->isMethod('get')) {
            return view('pages.partner-invitation', ['application' => $application]);
        }
        $partners->accept($application, $request->user(), $request->input('password'));

        return redirect()->route('account.dashboard')->with('status', 'Partner invitation accepted.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email'],
            'type' => ['required', 'in:technician,pickup_agent,store_partner'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'experience' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $exists = PartnerApplication::where('phone', $data['phone'])->where('type', $data['type'])
            ->whereIn('status', ['pending', 'invited', 'approved'])->exists();
        if (! $exists) {
            $key = hash('sha256', $data['phone'].'|'.$data['type']);
            PartnerApplication::firstOrCreate(['submission_key' => $key], $data + ['status' => 'pending']);
        }

        return back()->with('status', 'Application received! Our partner team will contact you within 3 working days.');
    }
}
