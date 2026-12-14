<?php

namespace App\Http\Controllers;

use App\Models\RepairJob;
use App\Models\User;
use App\Services\RepairDispatch;
use Illuminate\Http\Request;

class DispatchController extends Controller
{
    public function index(Request $request, RepairDispatch $dispatch)
    {
        $day = $request->validate(['day' => 'nullable|date_format:Y-m-d'])['day'] ?? today()->toDateString();
        $jobs = $dispatch->sheet($day, $request->user());
        $agents = RepairDispatch::manager($request->user()) ? User::role(['pickup_agent', 'technician', 'store_manager', 'admin', 'super_admin'])->where('is_active', true)->orderBy('name')->pluck('name', 'id') : collect();

        return view('pages.staff.runs', compact('day', 'jobs', 'agents'));
    }

    public function update(Request $request, RepairJob $job, RepairDispatch $dispatch)
    {
        $data = $request->validate(['action' => 'required|in:assign,pickup,dispatch,deliver', 'agent' => 'required_if:action,assign|integer', 'drop_at' => 'nullable|date_format:Y-m-d\TH:i', 'otp' => 'required_if:action,deliver|digits:6']);
        $dispatch->update($job, $request->user(), $data);

        return back()->with('status', 'Run updated');
    }
}
