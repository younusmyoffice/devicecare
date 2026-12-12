<?php

namespace App\Http\Controllers;

use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TrackController extends Controller
{
    public function form(): View
    {
        return view('pages.track.form');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:15'],
        ]);

        $record = $this->find($data['code']);

        if (! $record) {
            return back()->withInput()->withErrors(['code' => 'We could not find that booking code.']);
        }

        if (! $this->phoneMatches($record, $data['phone'])) {
            return back()->withInput()->withErrors(['phone' => 'The mobile number does not match this booking.']);
        }

        session()->put('track.'.$record->code, true);

        return redirect()->route('track.show', $record->code);
    }

    public function show(string $code, InvoiceService $invoices): View
    {
        $record = $this->find($code);

        abort_unless($record, 404);

        $authorised = session('track.'.$code)
            || (auth()->check() && $this->owns($record, auth()->id()));

        return view('pages.track.show', [
            'record' => $record,
            'code' => $code,
            'authorised' => $authorised,
            'type' => $this->typeOf($record),
        ]);
    }

    public function invoice(string $code, InvoiceService $invoices): Response
    {
        $record = $this->find($code);
        abort_unless($record, 404);

        $authorised = session('track.'.$code) || (auth()->check() && $this->owns($record, auth()->id()));
        abort_unless($authorised, 403);

        if ($record instanceof Order) {
            $invoice = $invoices->forOrder($record);
        } elseif ($record instanceof RepairJob) {
            abort_unless($record->canBill(), 404);
            $invoice = $invoices->forRepair($record);
        } else {
            abort(404);
        }

        return response()->download(storage_path('app/public/'.$invoice->pdf_path));
    }

    protected function find(string $code)
    {
        $code = strtoupper(trim($code));

        if (str_starts_with($code, 'RPR') && feature_enabled('repairs')) {
            return RepairJob::with('statusLogs', 'technician')->where('code', $code)->first();
        }

        if (str_starts_with($code, 'ORD') && feature_enabled('shop')) {
            return Order::with('items')->where('code', $code)->first();
        }

        if (str_starts_with($code, 'SEL') && feature_enabled('buyback')) {
            return BuybackRequest::with('deviceModel', 'agent')->where('code', $code)->first();
        }

        if (str_starts_with($code, 'SCR') && feature_enabled('scrap')) {
            return ScrapPickup::with('items.scrapItem', 'agent')->where('code', $code)->first();
        }

        return RepairJob::with('statusLogs', 'technician')->where('code', $code)->first();
    }

    protected function owns($record, int $userId): bool
    {
        return (int) $record->user_id === $userId;
    }

    protected function phoneMatches($record, string $phone): bool
    {
        $digits = preg_replace('/\D+/', '', $phone);
        $digits = str_starts_with((string) $digits, '91') && strlen((string) $digits) === 12 ? substr($digits, 2) : $digits;

        $candidates = [
            $record->user?->phone,
            $record->customer_phone ?? null,
            $record->seller_phone ?? null,
            $record->address_snapshot['phone'] ?? null,
        ];

        foreach (array_filter($candidates) as $candidate) {
            if (preg_replace('/\D+/', '', (string) $candidate) === $digits) {
                return true;
            }
        }

        return false;
    }

    protected function typeOf($record): string
    {
        return match (true) {
            $record instanceof RepairJob => 'repair',
            $record instanceof Order => 'order',
            $record instanceof BuybackRequest => 'buyback',
            default => 'scrap',
        };
    }
}
