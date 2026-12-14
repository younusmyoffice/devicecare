<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\RepairJob;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceService
{
    /**
     * GST invoice for a shop order. Prices are GST-inclusive, so the tax is
     * extracted and split as CGST+SGST (intra-state) or IGST (inter-state).
     */
    public function forOrder(Order $order): Invoice
    {
        $existing = $order->invoices()->first();

        if ($existing) {
            return $existing;
        }

        $state = $order->shipping_address['state'] ?? config('brand.state');
        $intraState = $this->normaliseState($state) === $this->normaliseState(config('brand.state'));

        $tax = gst_registered() ? (int) round(($order->subtotal - $order->discount) * 18 / 118) : 0;
        $taxable = $order->total - $tax;

        $invoice = Invoice::create([
            'number' => $this->nextNumber(),
            'invoiceable_type' => Order::class,
            'invoiceable_id' => $order->id,
            'customer_name' => $order->customer_name,
            'customer_gstin' => gst_registered() ? $order->gstin : null,
            'state' => $state,
            'taxable_amount' => $taxable,
            'cgst' => $intraState ? (int) round($tax / 2) : 0,
            'sgst' => $intraState ? $tax - (int) round($tax / 2) : 0,
            'igst' => $intraState ? 0 : $tax,
            'total' => $order->total,
            'issued_at' => now(),
        ]);

        $this->render($invoice, 'pages.pdf.invoice', [
            'invoice' => $invoice->fresh(),
            'order' => $order->load('items'),
            'intraState' => $intraState,
        ]);

        return $invoice->fresh();
    }

    public function forRepair(RepairJob $job): Invoice
    {
        $existing = $job->invoice()->first();

        if ($existing) {
            return $existing;
        }

        $state = $job->address_snapshot['state'] ?? config('brand.state');
        $intraState = $this->normaliseState($state) === $this->normaliseState(config('brand.state'));
        $total = $job->invoiceTotal();
        $tax = gst_registered() ? (int) round($total * 18 / 118) : 0;

        $invoice = Invoice::create([
            'number' => $this->nextNumber(),
            'invoiceable_type' => RepairJob::class,
            'invoiceable_id' => $job->id,
            'customer_name' => $job->user?->name ?? 'Customer',
            'customer_gstin' => gst_registered() ? $job->user?->gstin : null,
            'state' => $state,
            'taxable_amount' => $total - $tax,
            'cgst' => $intraState ? (int) round($tax / 2) : 0,
            'sgst' => $intraState ? $tax - (int) round($tax / 2) : 0,
            'igst' => $intraState ? 0 : $tax,
            'total' => $total,
            'issued_at' => now(),
        ]);

        $this->render($invoice, 'pages.pdf.invoice', [
            'invoice' => $invoice->fresh(),
            'job' => $job->load('services', 'parts'),
            'intraState' => $intraState,
        ]);

        return $invoice->fresh();
    }

    public function nextNumber(): string
    {
        $prefix = 'INV-'.now()->format('y');

        do {
            $number = $prefix.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (Invoice::where('number', $number)->exists());

        return $number;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function render(Invoice $invoice, string $view, array $data): void
    {
        $pdf = Pdf::loadView($view, $data)->setPaper('a4');

        $path = 'invoices/'.$invoice->number.'.pdf';
        if (! Storage::disk('local')->put($path, $pdf->output())) {
            throw new \RuntimeException('Invoice storage failed.');
        }

        $invoice->update(['pdf_path' => $path]);
    }

    public function download(Invoice $invoice): BinaryFileResponse
    {
        $path = 'invoices/'.$invoice->number.'.pdf';
        abort_unless(preg_match('/^[a-zA-Z0-9_-]+$/D', $invoice->number) && $invoice->pdf_path === $path, 404);
        $disk = Storage::disk('local')->exists($path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return response()->download(Storage::disk($disk)->path($path), basename($path), ['Cache-Control' => 'private, no-store']);
    }

    protected function normaliseState(?string $state): string
    {
        return Str::lower(trim((string) $state));
    }
}
