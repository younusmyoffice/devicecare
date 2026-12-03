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

        $settings = [
            ['brand.name', config('brand.name', 'DeviceCare'), 'brand', 'string'],
            ['brand.phone', '', 'brand', 'string'],
            ['brand.email', '', 'brand', 'string'],
            ['brand.whatsapp', '', 'brand', 'string'],
            ['brand.address', '', 'brand', 'string'],
            ['brand.gstin', '', 'brand', 'string'],
            ['brand.hours', 'Mon–Sat, 9:00–19:00', 'brand', 'string'],
            ['seo.default_title', config('brand.name', 'DeviceCare').' — laptop repair, buyback and e-waste recycling', 'seo', 'string'],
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
            ['terms', 'Terms of Service', 'The terms that govern DeviceCare services.', 'All repairs are subject to diagnosis. Quotes are valid for 7 days. Warranty covers the replaced part and workmanship, and excludes physical or liquid damage after service. Buyback offers are confirmed after physical inspection.'],
            ['privacy-policy', 'Privacy Policy', 'How DeviceCare collects, uses and protects your data.', 'We collect only the information needed to deliver repairs, buybacks, orders and pickups. We never sell personal data. You may request access, correction, portability or erasure of your data under the DPDP Act, 2023 by writing to our grievance officer.'],
            ['refund-policy', 'Refund & Returns Policy', 'Returns, replacements and refunds at DeviceCare.', 'Refurbished laptops can be returned within 7 days of delivery for a replacement or refund if there is a functional fault. Refunds are processed to the original payment method within 5–7 working days.'],
            ['warranty', 'Warranty Policy', 'What is covered by DeviceCare warranties.', 'Repair warranties range from 30 to 180 days depending on the service and part. Refurbished laptops include a 6-month hardware warranty. Claims can be raised from your account.'],
            ['shipping-policy', 'Shipping & Delivery Policy', 'Delivery timelines, charges and coverage.', 'Orders ship to serviceable pincodes in 2–6 working days after payment confirmation. Every shipment requires an OTP or signature at delivery.'],
            ['cancellation-policy', 'Cancellation Policy', 'How to cancel orders, repairs and pickups.', 'Shop orders can be cancelled free of charge before dispatch. Repair, buyback and scrap bookings can be cancelled before the technician or agent arrives.'],
            ['ewaste-policy', 'E-Waste Policy', 'Responsible recycling, data destruction and compliance.', 'We collect e-waste only through authorised channels and issue a recycling certificate for business consignments. Devices are wiped to NIST 800-88 aligned standards before refurbishment or dismantling.'],
            ['buyback-terms', 'Buyback Terms & Conditions', 'Seller declaration, ownership and payout terms.', 'By selling a device you declare lawful ownership and that any activation lock has been removed. Quotes are indicative until physical inspection; payouts are made after acceptance.'],
        ];

        foreach ($pages as [$slug, $title, $excerpt, $body]) {
            DB::table('pages')->updateOrInsert(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => '<h2>'.$title.'</h2><p>'.$body.'</p>'.($slug === 'privacy-policy' ? SupportPrivacy::NOTICE : ''),
                    'is_published' => true,
                    'needs_legal_review' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
