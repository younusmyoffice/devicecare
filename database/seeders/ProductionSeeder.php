<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SupportPrivacy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Production skeleton: roles, permissions and editable settings, with no demo
 * accounts or sample business records.
 *
 * Catalog data (cities, brands, services, prices) is loaded by the owner from
 * Admin → Bulk data or entered by hand after the first deploy.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        app(DatabaseSeeder::class)->seedAccessControl();
        app(DatabaseSeeder::class)->seedServiceArea();

        $settings = [
            ['brand.name', config('brand.name', 'Mydeviceservice.com'), 'brand', 'string'],
            ['brand.phone', '', 'brand', 'string'],
            ['brand.email', config('brand.email'), 'brand', 'string'],
            ['brand.whatsapp', '', 'brand', 'string'],
            ['brand.address', '', 'brand', 'string'],
            ['brand.gstin', '', 'brand', 'string'],
            ['brand.hours', 'Mon–Sat, 9:00–20:00', 'brand', 'string'],
            ['seo.default_title', config('brand.name', 'Mydeviceservice.com').' — laptop, MacBook and desktop repair in Bengaluru', 'seo', 'string'],
            ['shop.cod_max_amount', '0', 'shop', 'string'],
            ['shop.free_shipping_threshold', '0', 'shop', 'string'],
        ];

        foreach ($settings as [$key, $value, $group, $type]) {
            Setting::set($key, $value, $group, $type);
        }

        $this->seedLegalPages();
    }

    /**
     * Policy pages the footer, login and checkout link to. They are published so
     * the public site never shows a 404, and flagged for legal review so the owner
     * replaces them with the signed-off versions before launch (B16).
     */
    private function seedLegalPages(): void
    {
        $pages = [
            ['terms', 'Terms of Service', 'The terms that govern repair bookings at Mydeviceservice.com.', 'All repairs are subject to free diagnosis. Quotes are valid for 7 days. Every paid repair carries a 30-day warranty from handover on the replaced part and workmanship. Diagnosis, data backup and data recovery carry no warranty. Completed repair charges are not refundable; money is returned only for a duplicate or wrong payment, or an advance for work not done.'],
            ['privacy-policy', 'Privacy Policy', 'How Mydeviceservice.com collects, uses and protects your data.', 'We collect only the information needed to deliver repairs and pickups. We never sell personal data. You may request access, correction, portability or erasure of your data under the DPDP Act, 2023 by writing to our grievance officer.'],
            ['refund-policy', 'Refund Policy', 'Refunds for repairs and other paid services.', 'Diagnosis is free. Once you approve a written quote and work is done, repair charges are not refundable. Refunds are limited to duplicate or wrong payments, or an advance for work that was not carried out. A failed repair is redone free under the repair warranty.'],
            ['warranty', 'Warranty Policy', 'What is covered by repair warranties.', 'Every paid repair carries a 30-day warranty from handover. It covers the replaced part and our workmanship. Diagnosis, data backup and data recovery carry no warranty. A repair that fails within its warranty period is inspected and re-done free. Claims can be raised from your account.'],
            ['shipping-policy', 'Service Delivery Policy', 'How devices reach the shop and come back.', 'Customers bring devices to our Bengaluru shop or arrange pickup and drop by our own staff inside Bengaluru city limits. We do not use couriers. Every hand-over is recorded, and delivery requires the customer hand-over code or signature.'],
            ['cancellation-policy', 'Cancellation Policy', 'How to cancel repair bookings and pickups.', 'Repair and pickup bookings can be cancelled before collection. If work has already been approved and completed, the repair charge remains payable.'],
            ['ewaste-policy', 'E-Waste Policy', 'Responsible recycling, data destruction and compliance.', 'We collect e-waste only through authorised channels and issue a recycling certificate for business consignments. Devices are wiped to NIST 800-88 aligned standards before refurbishment or dismantling.'],
            ['buyback-terms', 'Buyback Terms & Conditions', 'Seller declaration, ownership and payout terms.', 'By selling a device you declare lawful ownership and that any activation lock has been removed. Quotes are indicative until physical inspection; payouts are made after acceptance.'],
        ];

        foreach ($pages as [$slug, $title, $excerpt, $body]) {
            $existing = DB::table('pages')->where('slug', $slug)->first();

            if ($existing) {
                $legacyTitles = [
                    'refund-policy' => ['Refund & Returns Policy', 'Returns & Refunds Policy'],
                    'shipping-policy' => ['Shipping & Delivery Policy'],
                ];

                // Correct old placeholder titles only; never overwrite an edited
                // body, excerpt, publication state or legal-review flag.
                if (in_array($existing->title, $legacyTitles[$slug] ?? [], true)) {
                    DB::table('pages')->where('id', $existing->id)->update([
                        'title' => $title,
                        'updated_at' => now(),
                    ]);
                }

                continue;
            }

            DB::table('pages')->insert([
                'slug' => $slug,
                'title' => $title,
                'excerpt' => $excerpt,
                'body' => '<h2>'.$title.'</h2><p>'.$body.'</p>'.($slug === 'privacy-policy' ? SupportPrivacy::NOTICE : ''),
                'is_published' => true,
                'needs_legal_review' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
