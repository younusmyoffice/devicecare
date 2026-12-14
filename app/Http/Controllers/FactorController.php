<?php

namespace App\Http\Controllers;

use App\Services\StaffFactor;
use Illuminate\Http\Request;

class FactorController extends Controller
{
    public function show(Request $request, StaffFactor $factor)
    {
        abort_unless($request->user()->is_active, 403);

        return response()->view('pages.factor', ['secret' => $factor->challenge($request->user()), 'codes' => []])->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request, StaffFactor $factor)
    {
        $user = $request->user();
        $code = $request->validate(['factor' => 'required|string|max:32'])['factor'];
        $codes = $factor->verify($user, trim($code), $factor->challenge($user));
        $request->session()->forget('factor_setup.'.$user->id);
        $request->session()->regenerate();
        $request->session()->put('factor_verified', $factor->marker($user->refresh()));
        if (! $codes) {
            return redirect()->intended(route('account.dashboard'));
        }

        return response()->view('pages.factor', ['secret' => null, 'codes' => $codes])->header('Cache-Control', 'no-store, private');
    }
}
