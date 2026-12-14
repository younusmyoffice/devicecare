<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RepairStatus;
use App\Http\Controllers\Controller;
use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\RepairStatusLog;
use App\Models\ScrapPickup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class TrackController extends Controller
{
    private function verified(Model $record): bool
    {
        $user = request()->user('sanctum');

        return session('track.'.$record->getAttribute('code')) === true || ($user && $user->is_active && $record->getAttribute('user_id') === $user->id);
    }

    public function show(string $code): JsonResponse
    {
        $code = strtoupper($code);

        if (str_starts_with($code, 'RPR-') && feature_enabled('repairs')) {
            $job = RepairJob::where('code', $code)->with('services')->firstOrFail();

            if (! $this->verified($job)) {
                return response()->json(['code' => $code, 'type' => 'repair', 'verification_required' => true]);
            }

            return response()->json([
                'type' => 'repair',
                'code' => $job->code,
                'status' => $job->status->value,
                'status_label' => $job->status->label(),
                'device' => $job->deviceLabel(),
                'amount' => ['paise' => $job->total, 'formatted' => money($job->total)],
                'timeline' => $job->statusLogs()->oldest('id')->get()->map(fn (RepairStatusLog $log) => [
                    'status' => $log->status instanceof RepairStatus ? $log->status->label() : $log->status,
                    'note' => $log->note,
                    'at' => $log->created_at?->toIso8601String(),
                ]),
            ]);
        }

        if (str_starts_with($code, 'ORD-') && feature_enabled('shop')) {
            $order = Order::where('code', $code)->firstOrFail();

            if (! $this->verified($order)) {
                return response()->json(['code' => $code, 'type' => 'order', 'verification_required' => true]);
            }

            return response()->json([
                'type' => 'order',
                'code' => $order->code,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'payment_status' => $order->payment_status->value,
                'amount' => ['paise' => $order->total, 'formatted' => money($order->total)],
                'courier' => $order->courier,
                'tracking_no' => $order->tracking_no,
                'timeline' => collect([
                    ['status' => 'Placed', 'at' => $order->created_at],
                    ['status' => 'Shipped', 'at' => $order->shipped_at],
                    ['status' => 'Delivered', 'at' => $order->delivered_at],
                ])->filter(fn ($row) => $row['at'] !== null)->values(),
            ]);
        }

        if (str_starts_with($code, 'SEL-') && feature_enabled('buyback')) {
            $request = BuybackRequest::where('code', $code)->firstOrFail();

            if (! $this->verified($request)) {
                return response()->json(['code' => $code, 'type' => 'buyback', 'verification_required' => true]);
            }

            return response()->json([
                'type' => 'buyback',
                'code' => $request->code,
                'status' => $request->status->value,
                'status_label' => $request->status->label(),
                'amount' => ['paise' => $request->final_price ?? $request->estimated_price, 'formatted' => money($request->final_price ?? $request->estimated_price)],
            ]);
        }

        if (str_starts_with($code, 'SCR-') && feature_enabled('scrap')) {
            $pickup = ScrapPickup::where('code', $code)->firstOrFail();

            if (! $this->verified($pickup)) {
                return response()->json(['code' => $code, 'type' => 'scrap', 'verification_required' => true]);
            }

            return response()->json([
                'type' => 'scrap',
                'code' => $pickup->code,
                'status' => $pickup->status->value,
                'status_label' => $pickup->status->label(),
                'amount' => ['paise' => $pickup->final_amount ?? $pickup->estimated_amount, 'formatted' => money($pickup->final_amount ?? $pickup->estimated_amount)],
            ]);
        }

        abort(404, 'We could not find a booking with that code.');
    }
}
