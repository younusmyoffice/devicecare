<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function gstCsv(Request $request): StreamedResponse
    {
        $month = (int) $request->integer('month', now()->month);
        $year = (int) $request->integer('year', now()->year);

        $from = now()->setDate($year, $month, 1)->startOfDay();
        $to = (clone $from)->endOfMonth();
        $homeState = (string) config('brand.state', 'Karnataka');

        $orders = Order::whereBetween('created_at', [$from, $to])
            ->where('payment_status', 'paid')
            ->orderBy('id')
            ->cursor();

        $gst = gst_registered();

        return response()->streamDownload(function () use ($orders, $homeState, $gst) {
            $out = fopen('php://output', 'w');

            fputcsv($out, $gst
                ? ['Order', 'Date', 'Customer', 'State', 'Taxable value', 'CGST', 'SGST', 'IGST', 'Total', 'Payment']
                : ['Order', 'Date', 'Customer', 'Total', 'Payment']);

            foreach ($orders as $order) {
                $total = (int) $order->total;
                $tax = (int) $order->tax;
                $taxable = $total - $tax;
                $state = (string) ($order->shipping_address['state'] ?? $homeState);
                $interState = strcasecmp($state, $homeState) !== 0;

                fputcsv($out, $gst ? [
                    $order->code,
                    $order->created_at?->format('Y-m-d'),
                    $order->customer_name,
                    $state,
                    number_format($taxable / 100, 2, '.', ''),
                    $interState ? '0.00' : number_format($tax / 2 / 100, 2, '.', ''),
                    $interState ? '0.00' : number_format($tax / 2 / 100, 2, '.', ''),
                    $interState ? number_format($tax / 100, 2, '.', '') : '0.00',
                    number_format($total / 100, 2, '.', ''),
                    strtoupper($order->payment_method->value),
                ] : [
                    $order->code,
                    $order->created_at?->format('Y-m-d'),
                    $order->customer_name,
                    number_format($total / 100, 2, '.', ''),
                    strtoupper($order->payment_method->value),
                ]);
            }

            fclose($out);
        }, ($gst ? "mydeviceservice-gst-{$year}-{$month}.csv" : "mydeviceservice-sales-{$year}-{$month}.csv"), ['Content-Type' => 'text/csv']);
    }
}
