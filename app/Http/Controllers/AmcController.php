<?php

namespace App\Http\Controllers;

use App\Enums\AmcStatus;
use App\Models\AmcContract;
use App\Models\AmcPlan;
use App\Services\NotificationService;
use App\Support\CodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AmcController extends Controller
{
    public function show(AmcPlan $plan): View
    {
        abort_unless($plan->is_active, 404);

        return view('pages.business.amc', ['plan' => $plan]);
    }

    public function store(Request $request, AmcPlan $plan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('status', 'Sign in to purchase an AMC plan.');
        }

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:190'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'devices_count' => ['required', 'integer', 'min:'.max(1, $plan->min_devices), 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contract = AmcContract::create([
            'code' => CodeGenerator::next('AMC'),
            'user_id' => $user->id,
            'amc_plan_id' => $plan->id,
            'company_name' => $data['company_name'],
            'gstin' => $data['gstin'] ?? $user->gstin,
            'devices_count' => $data['devices_count'],
            'start_date' => today(),
            'end_date' => today()->addMonths($plan->duration_months),
            'amount' => $plan->price_per_device * $data['devices_count'],
            'status' => AmcStatus::Active,
            'notes' => $data['notes'] ?? null,
        ]);

        app(NotificationService::class)->send('amc_purchased', $user, [
            'name' => $user->name,
            'company' => $contract->company_name,
            'plan' => $plan->name,
            'code' => $contract->code,
            'amount' => money($contract->amount),
            'end_date' => $contract->end_date->format('d M Y'),
        ], $user->phone, $user->email);

        return redirect()->route('account.amc')->with('status', 'AMC '.$contract->code.' is active until '.$contract->end_date->format('d M Y').'.');
    }
}
