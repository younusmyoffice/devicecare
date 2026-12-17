<?php

namespace App\Http\Controllers;

use App\Enums\AmcStatus;
use App\Enums\BusinessQuoteStatus;
use App\Enums\PaymentStatus;
use App\Models\AmcContract;
use App\Models\BusinessQuote;
use App\Models\Payment;
use App\Models\RepairJob;
use App\Services\Payments\CashfreePaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\RepairService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * One checkout for money owed outside the shop: repair quotes, AMC contracts
 * and accepted business quotes. Uses whichever gateway captured the payment.
 */
class PayablePaymentController extends Controller
{
    /** @return array{0: Model, 1: int} */
    protected function resolve(string $type, string $code): array
    {
        abort_unless(feature_enabled(['repair' => 'repairs', 'amc' => 'amc', 'business' => 'scrap'][$type] ?? ''), 404);

        $payable = match ($type) {
            'repair' => RepairJob::where('code', $code)->firstOrFail(),
            'amc' => AmcContract::where('code', $code)->firstOrFail(),
            'business' => BusinessQuote::where('code', $code)->firstOrFail(),
            default => abort(404),
        };

        $owner = (int) data_get($payable, 'user_id');

        abort_unless(auth()->check() && ($owner === auth()->id() || auth()->user()->hasAnyRole(['super_admin', 'admin'])), 403);

        if ($payable instanceof RepairJob) {
            abort_unless($payable->canBill(), 404);
        }

        $amount = match ($type) {
            'repair' => $payable->invoiceTotal() - $payable->amount_paid,
            'amc' => (int) $payable->amount,
            default => (int) $payable->quoted_amount,
        };

        abort_if($amount <= 0, 404);

        return [$payable, $amount];
    }

    public function pay(string $type, string $code, PaymentManager $gateways): View|RedirectResponse
    {
        abort_unless($gateways->checkoutAvailable(), 403);
        if ($redirect = $this->paidRepair($type, $code)) {
            return $redirect;
        }

        [$payable, $amount] = $this->resolve($type, $code);

        $payment = Payment::where('payable_type', $payable::class)->where('payable_id', $payable->getKey())
            ->where('status', PaymentStatus::Pending)->where('amount', $amount)->latest('id')->first();

        if (! $payment) {
            $gateway = $gateways->default();
            $payment = Payment::create([
                'payable_type' => $payable::class,
                'payable_id' => $payable->getKey(),
                'gateway' => $gateway,
                'amount' => $amount,
                'method' => $gateway,
                'status' => PaymentStatus::Pending,
            ]);
        }

        if (Payment::where('payable_type', $payable::class)->where('payable_id', $payable->getKey())->where('status', PaymentStatus::Paid)->exists()) {
            return redirect()->route('account.dashboard')->with('status', 'This payment is already complete.');
        }

        if (! $payment->gateway_order_id) {
            $driver = $gateways->gateway($payment->gateway);
            $gatewayOrder = $driver->createOrder($payment->amount, $this->receiptCode($type, $payable), [
                'user_id' => (string) auth()->id(),
                'name' => auth()->user()->name,
                'phone' => auth()->user()->phone,
                'email' => auth()->user()->email,
                'return_url' => url()->current(),
                'notify_url' => url('/webhooks/'.$payment->gateway),
            ]);

            $payment->update([
                'gateway_order_id' => $gatewayOrder['id'],
                'raw' => $gatewayOrder,
            ]);
        }

        $driver = $gateways->gateway($payment->gateway);

        return view('pages.payables.pay', [
            'payable' => $payable,
            'payment' => $payment->fresh(),
            'type' => $type,
            'code' => $code,
            'gateway' => $payment->gateway,
            'gatewayOrder' => [
                'id' => $payment->gateway_order_id,
                'amount' => $payment->amount,
                'currency' => 'INR',
                'key' => $payment->gateway === 'cashfree'
                    ? config('payments.cashfree.client_id')
                    : ($payment->raw['key'] ?? config('services.razorpay.key', 'rzp_test_fake')),
                'payment_session_id' => $payment->raw['payment_session_id'] ?? null,
            ],
            'isFake' => $driver->isFake(),
        ]);
    }

    public function verify(Request $request, string $type, string $code, PaymentManager $gateways): RedirectResponse
    {
        abort_unless($gateways->checkoutAvailable(), 403);
        if ($redirect = $this->paidRepair($type, $code)) {
            return $redirect;
        }

        [$payable, $amount] = $this->resolve($type, $code);

        $payment = Payment::where('payable_type', $payable::class)->where('payable_id', $payable->getKey())
            ->where('status', PaymentStatus::Pending)->where('amount', $amount)->latest('id')->first();

        if (! $payment) {
            $payment = Payment::create([
                'payable_type' => $payable::class,
                'payable_id' => $payable->getKey(),
                'gateway' => $gateways->default(),
                'amount' => $amount,
                'method' => $gateways->default(),
                'status' => PaymentStatus::Pending,
            ]);
        }

        $driver = $gateways->gateway($payment->gateway);

        if ($driver->isFake()) {
            $this->markPaid($payable, $payment, 'fake_'.strtolower(Str::random(12)), ['fake' => true]);

            return redirect()->route('account.dashboard')->with('status', 'Payment received. Thank you!');
        }

        if ($payment->gateway === 'cashfree') {
            $data = $request->validate(['cf_payment_id' => ['nullable', 'string']]);
            $verified = ! empty($data['cf_payment_id'])
                ? $driver->fetchPayment((string) $payment->gateway_order_id, $data['cf_payment_id'])
                : ($driver instanceof CashfreePaymentGateway ? $driver->latestPayment((string) $payment->gateway_order_id) : ['status' => 'pending']);

            if ($verified['status'] !== 'captured' || empty($verified['id']) || ($verified['amount'] ?? null) !== $amount
                || ($verified['order_id'] ?? null) !== $payment->gateway_order_id
                || ($verified['raw']['payment_currency'] ?? 'INR') !== 'INR') {
                return back()->with('error', 'Payment is not complete yet.');
            }

            $this->markPaid($payable, $payment, $verified['id'], $verified);

            return redirect()->route('account.dashboard')->with('status', 'Payment received. Thank you!');
        }

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        if ($data['razorpay_order_id'] !== $payment->gateway_order_id || ! $driver->verifySignature($data, $data['razorpay_signature'])) {
            return back()->with('error', 'Payment could not be verified.');
        }

        $verified = $driver->fetchPayment((string) $payment->gateway_order_id, $data['razorpay_payment_id']);

        if (! in_array($verified['status'], ['captured', 'authorized'], true)) {
            return back()->with('error', 'The payment is not captured yet.');
        }

        $this->markPaid($payable, $payment, $data['razorpay_payment_id'], $data + $verified);

        return redirect()->route('account.dashboard')->with('status', 'Payment received. Thank you!');
    }

    private function paidRepair(string $type, string $code): ?RedirectResponse
    {
        if ($type === 'repair' && feature_enabled('repairs') && auth()->check()) {
            $job = RepairJob::where('code', $code)->where('user_id', auth()->id())->first();
            if ($job && $job->payment_status === PaymentStatus::Paid && $job->payments()->where('status', PaymentStatus::Paid)->exists()) {
                return redirect()->route('account.repairs.show', $code)->with('status', __('Payment received. Thank you!'));
            }
        }

        return null;
    }

    protected function receiptCode(string $type, Model $payable): string
    {
        return strtoupper($type).'-'.(string) data_get($payable, 'code');
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    protected function markPaid(Model $payable, Payment $payment, string $gatewayPaymentId, array $raw): void
    {
        if ($payable instanceof RepairJob) {
            app(RepairService::class)->settleCapture($payment, $gatewayPaymentId, $raw);

            return;
        }

        $payment->update(['status' => PaymentStatus::Paid, 'gateway_id' => $gatewayPaymentId, 'raw' => $raw]);

        if ($payable instanceof AmcContract) {
            $payable->update(['status' => AmcStatus::Active]);
        }

        if ($payable instanceof BusinessQuote) {
            $payable->update(['status' => BusinessQuoteStatus::Accepted, 'accepted_at' => $payable->accepted_at ?? now()]);
        }

        activity()->performedOn($payable)->withProperties(['gateway' => $payment->gateway, 'amount' => $payment->amount])->log('Online payment received');
    }
}
