<?php

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\InvoiceService;

beforeEach(function () {
    $this->seed();
});

it('extracts GST for new invoices when the business is registered', function () {
    config(['brand.gst_registered' => true]);

    $order = Order::factory()->create(['subtotal' => 118000, 'discount' => 0, 'tax' => 18000, 'total' => 118000, 'gstin' => '29ABCDE1234F1Z5']);
    $order->items()->create(['title' => 'Test laptop', 'price' => 118000, 'qty' => 1, 'tax' => 18000, 'total' => 118000]);

    $invoice = app(InvoiceService::class)->forOrder($order);

    expect($invoice->taxable_amount)->toBe(100000)
        ->and($invoice->cgst + $invoice->sgst + $invoice->igst)->toBe(18000)
        ->and($invoice->customer_gstin)->toBe('29ABCDE1234F1Z5');
});

it('charges no GST and issues a plain invoice when the business is not registered', function () {
    config(['brand.gst_registered' => false]);

    $buyer = User::factory()->create();
    $this->actingAs($buyer);
    $product = Product::factory()->create(['price' => 118000, 'stock_qty' => 2]);
    app(CartService::class)->add($product);

    $totals = app(CartService::class)->totals();

    expect($totals['tax'])->toBe(0)
        ->and($totals['total'])->toBe(118000);

    $this->get('/cart')
        ->assertOk()
        ->assertDontSee('Includes GST')
        ->assertDontSee('GST invoice');

    $order = Order::factory()->create([
        'subtotal' => 118000, 'discount' => 0, 'tax' => 0, 'total' => 118000, 'gstin' => '29ABCDE1234F1Z5',
    ]);
    $order->items()->create(['title' => 'Test laptop', 'price' => 118000, 'qty' => 1, 'tax' => 0, 'total' => 118000]);

    $invoice = app(InvoiceService::class)->forOrder($order);

    expect($invoice->taxable_amount)->toBe(118000)
        ->and($invoice->cgst)->toBe(0)
        ->and($invoice->sgst)->toBe(0)
        ->and($invoice->igst)->toBe(0)
        ->and($invoice->customer_gstin)->toBeNull();
});

it('keeps historical GST invoices unchanged and renders new ones as plain invoices', function () {
    config(['brand.gst_registered' => false]);

    $taxed = Invoice::create([
        'number' => 'INV-26-TAX01', 'invoiceable_type' => Order::class, 'invoiceable_id' => 1,
        'customer_name' => 'Old customer', 'customer_gstin' => '29ABCDE1234F1Z5', 'state' => 'Karnataka',
        'taxable_amount' => 100000, 'cgst' => 9000, 'sgst' => 9000, 'igst' => 0, 'total' => 118000,
        'issued_at' => now()->subMonth(),
    ]);

    $html = view('pages.pdf.invoice', ['invoice' => $taxed, 'intraState' => true])->render();

    expect($html)->toContain('TAX INVOICE')->not->toContain('Not registered under GST')
        ->and($html)->toContain('CGST')
        ->and($html)->toContain('GSTIN: 29ABCDE1234F1Z5');

    $plain = Invoice::create([
        'number' => 'INV-26-PLAIN1', 'invoiceable_type' => Order::class, 'invoiceable_id' => 2,
        'customer_name' => 'New customer', 'state' => 'Karnataka',
        'taxable_amount' => 118000, 'cgst' => 0, 'sgst' => 0, 'igst' => 0, 'total' => 118000,
        'issued_at' => now(),
    ]);

    $html = view('pages.pdf.invoice', ['invoice' => $plain, 'intraState' => true])->render();

    expect($html)->toContain('INVOICE')
        ->and($html)->not->toContain('TAX INVOICE')
        ->and($html)->not->toContain('CGST')
        ->and($html)->not->toContain('inclusive of GST')
        ->and($html)->not->toContain('GSTIN:');
});

it('exports sales without tax columns when the business is not registered', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    Order::factory()->paid()->create(['created_at' => now()]);
    config(['brand.gst_registered' => false]);

    $response = $this->actingAs($admin)->get(route('admin.reports.gst', ['month' => now()->month, 'year' => now()->year]));
    $csv = $response->streamedContent();

    expect($csv)->toContain('Order,Date,Customer,Total,Payment')
        ->and($csv)->not->toContain('CGST')
        ->and($csv)->not->toContain('Taxable');
});

it('omits GST labels on the product page when the business is not registered', function () {
    config(['features.shop' => true, 'brand.gst_registered' => false]);

    $product = Product::factory()->create();

    $this->get(route('laptops.show', $product))
        ->assertOk()
        ->assertDontSee('Inclusive of GST')
        ->assertDontSee('GST invoice');
});
