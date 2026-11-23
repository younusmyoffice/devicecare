<?php

namespace App\Http\Controllers;

use App\Enums\PartnerType;
use App\Models\City;
use App\Models\PartnerApplication;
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

        PartnerApplication::create($data + ['status' => 'pending']);

        return back()->with('status', 'Application received! Our partner team will contact you within 3 working days.');
    }
}
