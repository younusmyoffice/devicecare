<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Services\Payouts\PayoutService;
use Symfony\Component\HttpFoundation\Response;

class PayoutReceiptController extends Controller
{
    public function __invoke(Payout $payout, PayoutService $payouts): Response
    {
        $user = auth()->user();
        $ownerId = data_get($payout->payable, 'user_id') ?? data_get($payout->payable, 'seller_id');

        abort_unless(
            $user?->hasAnyRole(['super_admin', 'admin', 'store_manager', 'pickup_agent']) || ($ownerId && $ownerId === $user?->id),
            403
        );

        return response($payouts->receipt($payout), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="payout-'.$payout->reference.'.pdf"',
        ]);
    }
}
