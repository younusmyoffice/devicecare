<?php

namespace App\Http\Controllers;

use App\Mail\ShopReceipt;
use App\Models\RepairReceipt;
use App\Services\RepairDispatch;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function download(Request $request, RepairReceipt $receipt)
    {
        $user = $request->user();
        abort_unless($user->is_active && ($receipt->job->user_id === $user->id || RepairDispatch::manager($user)), 403);

        return ShopReceipt::pdf($receipt)->download($receipt->number().'.pdf');
    }

    public function report(Request $request)
    {
        abort_unless(RepairDispatch::manager($request->user()), 403);
        $day = $request->validate(['day' => 'nullable|date_format:Y-m-d'])['day'] ?? today()->toDateString();
        $rows = RepairReceipt::with('staff')->whereDate('created_at', $day)->orderBy('id')->get();
        $totals = fn ($receipts) => ['cash' => $receipts->where('method', 'cash')->sum('amount'), 'upi' => $receipts->where('method', 'upi')->sum('amount')];
        $summary = $rows->groupBy('staff_id')->map(fn ($group) => ['staff' => $group->first()->staff?->name ?? 'Unassigned'] + $totals($group));

        return view('pages.staff.receipts', ['day' => $day, 'rows' => $rows, 'summary' => $summary, 'total' => $totals($rows)]);
    }
}
