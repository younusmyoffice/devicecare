<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AmcContract;
use App\Models\NotificationLog;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExtrasController extends Controller
{
    public function notifications(Request $request): JsonResponse
    {
        $logs = NotificationLog::where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(25);

        return response()->json([
            'data' => $logs->getCollection()->map(fn (NotificationLog $log) => [
                'id' => $log->id,
                'channel' => $log->channel,
                'template' => $log->template_key,
                'subject' => $log->subject,
                'body' => $log->body,
                'sent_at' => $log->sent_at ? Carbon::parse($log->sent_at)->toIso8601String() : null,
            ])->values(),
            'meta' => ['current_page' => $logs->currentPage(), 'last_page' => $logs->lastPage(), 'total' => $logs->total()],
        ]);
    }

    public function reviews(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_slug' => ['required', 'string', 'exists:products,slug'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Product::where('slug', $data['product_slug'])->firstOrFail();

        $review = Review::create([
            'user_id' => $request->user()->id,
            'author_name' => $request->user()->name,
            'reviewable_type' => Product::class,
            'reviewable_id' => $product->id,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'] ?? null,
            'is_approved' => false,
        ]);

        return response()->json(['data' => ['id' => $review->id, 'status' => 'pending']], 201);
    }

    public function amc(Request $request): JsonResponse
    {
        $contracts = AmcContract::where('user_id', $request->user()->id)
            ->with('plan')
            ->latest('id')
            ->get();

        return response()->json([
            'data' => $contracts->map(fn (AmcContract $contract) => [
                'code' => $contract->code,
                'plan' => $contract->plan?->name,
                'status' => $contract->status->value,
                'start_date' => $contract->start_date?->toDateString(),
                'end_date' => $contract->end_date?->toDateString(),
                'devices_count' => $contract->devices_count,
                'amount' => $contract->amount,
                'renewal_of' => $contract->renewal_of_id,
                'renew_url' => url('/account/amc/'.$contract->code.'/renew'),
            ]),
        ]);
    }
}
