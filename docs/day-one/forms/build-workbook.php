<?php

/**
 * Builds docs/day-one/forms/business-details.xlsx from the staging business
 * inputs. Values marked Pending or in [BRACKETS] need owner approval.
 *
 * Run: ./bin/php docs/day-one/forms/build-workbook.php
 */

require __DIR__.'/../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet;
$spreadsheet->removeSheetByIndex(0);

$headerFill = 'FF0F766E';
$pendingFill = 'FFFEF3C7';
$noteFill = 'FFF1F5F9';

$addSheet = function (string $title, array $rows, array $widths, int $freezeRows = 1) use ($spreadsheet, $headerFill): Worksheet {
    $sheet = $spreadsheet->createSheet();
    $sheet->setTitle($title);
    $sheet->fromArray($rows, null, 'A1');

    $lastColumn = $sheet->getHighestColumn();
    $lastRow = $sheet->getHighestRow();

    $sheet->getStyle('A1:'.$lastColumn.'1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle('A1:'.$lastColumn.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($headerFill);
    $sheet->getStyle('A1:'.$lastColumn.$lastRow)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);

    $index = 0;
    foreach ($widths as $width) {
        $sheet->getColumnDimensionByColumn(++$index)->setWidth($width);
    }

    $sheet->freezePane('A'.($freezeRows + 1));
    $sheet->setAutoFilter('A1:'.$lastColumn.$lastRow);

    return $sheet;
};

$markPending = function ($sheet, string $range) use ($pendingFill): void {
    $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($pendingFill);
};

$dropdown = function ($sheet, string $range, string $list): void {
    [$start, $end] = array_pad(explode(':', $range), 2, null);
    [$startColumn, $startRow] = Coordinate::coordinateFromString($start);
    [$endColumn, $endRow] = Coordinate::coordinateFromString($end ?? $start);
    $startIndex = Coordinate::columnIndexFromString($startColumn);
    $endIndex = Coordinate::columnIndexFromString($endColumn);

    for ($row = $startRow; $row <= $endRow; $row++) {
        for ($column = $startIndex; $column <= $endIndex; $column++) {
            $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$row);
            $validation = $cell->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1('"'.$list.'"');
            $validation->setPromptTitle('Choose a value');
            $validation->setPrompt('Pick one of: '.$list);
            $validation->setShowInputMessage(true);
        }
    }
};

/* ------------------------------------------------------------------ */
/* Read me */
/* ------------------------------------------------------------------ */

$readme = $addSheet('Read me', [
    ['DeviceCare owner intake — business details'],
    ['Purpose', 'Collect every business decision the application needs before production. The app is fully built; these answers unlock configuration, content and provider setup.'],
    ['How to fill', 'Work through each sheet. Replace [BRACKETS] and "Pending". Tick a decision on every row you are approving, amending or deferring.'],
    ['Return to', '[OWNER EMAIL / PROJECT OWNER] by [DATE]'],
    ['Rules', 'Do not paste passwords, API keys or private keys here. Give a reference to your secret store instead (for example 1Password item name).'],
    ['Prices', 'Enter rupees for people. The importer converts to paise. Do not add GST again if the price already includes it.'],
    ['What this does not cover', 'SKU quantities and unit condition live in inventory.csv. Legal page wording lives in policy-decisions.csv. Production steps live in docs/PRODUCTION-PLAN.md.'],
    ['Sheet', 'What it answers', 'Applied by the agent in'],
    ['Sign-off', 'Approval for each decision block', 'Recorded in the launch approval log; gated before changing settings'],
    ['Identity', 'Legal entity, invoice, contact, charges and hours', 'Settings, invoice templates, policy pages, .env values that are not secret'],
    ['Providers', 'Which live services to enable and their secret references', 'Config values and .env keys; secrets stay in the server secret store'],
    ['Repair rates', 'Base and model-range repair prices plus warranty', 'Admin → Bulk data → Services and Service prices'],
    ['Buyback models', 'Base and floor price per model and variant', 'Admin → Bulk data → Buyback base prices'],
    ['Buyback deductions', 'Condition questions and deduction amounts', 'Admin → Buyback deduction settings'],
    ['Scrap rates', 'Per-item, per-city buy rates', 'Admin → Bulk data → Scrap city rates'],
    ['AMC plans', 'Plan price, minimum devices, visits and entitlements', 'Admin → AMC plans'],
    ['Coverage', 'Cities, service flags, pincodes and lead times', 'Admin → Bulk data → Cities, Areas, Pincodes'],
    ['Slots', 'Bookable windows and capacity per city', 'Admin → Bulk data → Time slots'],
    ['Support', 'Response targets, roster, retention and AI budget', 'Settings and config; retention values in .env'],
    ['', '', ''],
    ['Placeholders used', '[COMPANY LEGAL NAME], [GSTIN], [GRIEVANCE OFFICER NAME/EMAIL], [RECYCLER NAME/REGISTRATION]. These are deliberate; do not invent values.'],
], [22, 70, 70]);

$readme->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$readme->getStyle('A1')->getFont()->getColor()->setARGB($headerFill);
$readme->getStyle('A2:B7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($noteFill);

/* ------------------------------------------------------------------ */
/* Sign-off */
/* ------------------------------------------------------------------ */

$signoff = $addSheet('Sign-off', [
    ['Section', 'Decision', 'Corrections / exceptions', 'Approver name and role', 'Date'],
    ['Identity, invoice details and contacts', 'Pending', '', '', ''],
    ['Shop charges, inspection fee and quote validity', 'Pending', '₹0 staging diagnosis approved. Confirm production effective date, coverage, quote validity and remaining charges.', '', ''],
    ['Six launch offerings', 'Pending', 'Sales, repair, buyback, household scrap, business e-waste, AMC: Offer or Defer each.', '', ''],
    ['Repair prices and warranty', 'Pending', '', '', ''],
    ['Buyback base, floor and deductions', 'Pending', '', '', ''],
    ['Scrap rates and business e-waste terms', 'Pending', '', '', ''],
    ['AMC prices, visits and entitlements', 'Pending', 'Staging visits approved: Essential 2, Business 4, Enterprise 12 per year. Confirm launch staffing, prices and response commitments.', '', ''],
    ['City coverage, slots and capacity', 'Pending', '', '', ''],
    ['Support hours, SLA and roster', 'Pending', '', '', ''],
    ['Provider decisions and sandbox references', 'Pending', '', '', ''],
    ['', '', '', '', ''],
    ['Effective date', '[EFFECTIVE DATE]', '', '', ''],
], [42, 28, 60, 28, 14]);
$dropdown($signoff, 'B2:B11', 'Approve as shown,Approve with listed changes,Defer');
$markPending($signoff, 'B2:B11');

/* ------------------------------------------------------------------ */
/* Identity */
/* ------------------------------------------------------------------ */

$identity = $addSheet('Identity', [
    ['Field', 'Staging value / proposal', 'Owner answer', 'Notes'],
    ['Legal entity name', '[COMPANY LEGAL NAME]', '', 'Appears on invoices, terms, privacy and grievance pages.'],
    ['Trading name', 'DeviceCare', '', 'Public brand; confirm rights to the name.'],
    ['Logo file and usage rights', 'public/images/logo.svg', '', 'Confirm the artwork and wordmark are owned or licensed.'],
    ['Brand colours', 'Teal #0F766E, amber #F59E0B', '', 'Used across site and email.'],
    ['Production website', 'https://[PRODUCTION DOMAIN]', '', 'Must match APP_URL.'],
    ['Customer support email', 'care@devicecare.in (staging)', '', 'Confirm the mailbox exists and is monitored.'],
    ['Customer support phone / WhatsApp', '+91 80 4718 2200 (staging)', '', 'Confirm live number and WhatsApp business number.'],
    ['Outbound mail sender', 'care@mytechpark.com (staging)', '', 'Must be on a domain you control with SPF/DKIM.'],
    ['Registered address', '[REGISTERED ADDRESS]', '', 'Full address including floor and landmark.'],
    ['City / State / PIN', 'Bengaluru / Karnataka / [PIN]', '', 'Registered address, not a store.'],
    ['GSTIN', '[GSTIN]', '', 'The staging 29ABCDE1234F1Z5 is a sample and must not be used.'],
    ['PAN', '[PAN]', '', 'Required on some invoices and payout KYC.'],
    ['Invoice seller name', '[INVOICE SELLER NAME]', '', 'Exactly as registered.'],
    ['Place of supply / state code', '[STATE CODE]', '', 'Two-digit GST state code.'],
    ['Invoice prefix', '[INVOICE PREFIX]', '', 'For example DC/2026-27/.'],
    ['Prices include GST', 'Yes — 18% included (18/118)', '', 'Changing this affects all totals.'],
    ['Currency / timezone', 'INR / Asia/Kolkata', '', 'Fixed by the app.'],
    ['Inspection fee', '₹0 (staging, approved)', '', 'Production effective date and travel coverage.'],
    ['Quote validity', '7 calendar days (proposed)', '', 'Itemised quote after inspection.'],
    ['Cancellation before work / missed visit', '₹0 (proposed)', '', 'Inspection fee refunded if charged in error.'],
    ['Return window', '7 days from delivery', '', 'For faulty or incorrect items; see policy draft.'],
    ['Shipping fee', '₹0 (staging)', '', 'Confirm remote-area surcharge or free-shipping threshold.'],
    ['COD ceiling', '₹30,000', '', 'Applies to eligible pincodes.'],
    ['Public contact hours', 'Mon–Sat 09:00–20:00', '', 'Shown on the contact page.'],
    ['Staff SLA clock', 'Mon–Fri 09:00–18:00', '', 'Support targets are counted only in these hours.'],
    ['Grievance officer', '[GRIEVANCE OFFICER NAME/EMAIL]', '', 'Required for consumer grievance and data requests.'],
    ['Privacy / data request contact', '[PRIVACY CONTACT EMAIL]', '', 'May be the same as grievance.'],
    ['E-waste recycler', '[RECYCLER NAME/REGISTRATION]', '', 'CPCB/SPCB-authorised partner or own authorisation.'],
    ['Recycler authorisation number', '[CPCB/SPCB AUTHORISATION NUMBER]', '', 'Print on pickup receipts and the e-waste page.'],
    ['Business e-waste minimum volume', '[MINIMUM VOLUME]', '', 'Quote-based service; state the threshold.'],
    ['E-waste certificate issuer', '[CERTIFICATE ISSUER]', '', 'Who signs the recycling certificate.'],
    ['', '', '', ''],
    ['Placeholders', '[COMPANY LEGAL NAME], [GSTIN], [GRIEVANCE OFFICER NAME/EMAIL], [RECYCLER NAME/REGISTRATION] must be replaced before launch.', '', ''],
], [34, 54, 40, 55]);
$markPending($identity, 'C2:C31');

/* ------------------------------------------------------------------ */
/* Providers */
/* ------------------------------------------------------------------ */

$providers = $addSheet('Providers', [
    ['Capability', 'Decision', 'Provider', 'Environment', 'Secret-store reference (no secrets here)', 'Public URL / webhook route', 'Test recipient', 'Monthly budget ₹', 'Notes'],
    ['Collections and refunds', 'Pending', 'Razorpay (staging choice; Cashfree supported)', 'Sandbox', '[SECRET ITEM NAME]', '/webhooks/razorpay and /webhooks/cashfree', '[TEST PAYER PHONE/EMAIL]', '', 'Webhook secret required; live KYC needs live policy pages.'],
    ['Buyback and scrap payouts', 'Pending', 'Manual (staging)', 'n/a', '', '/webhooks/payouts', '', '', 'Name the provider if switching to Cashfree Payouts or RazorpayX.'],
    ['Transactional email', 'Pending', '[MAIL PROVIDER]', 'Sandbox', '[SECRET ITEM NAME]', '', '[TEST MAILBOX]', '', 'Hostinger SMTP, Brevo or SES. Sender domain needs SPF/DKIM.'],
    ['Inbound email (support)', 'Pending', 'Mailgun integration available', 'Sandbox', '[SECRET ITEM NAME]', '[INBOUND ROUTE]', '[TEST MAILBOX]', '', 'Enable or defer. Signed route required.'],
    ['Login OTP and SMS', 'Pending', 'MSG91', 'Sandbox', '[SECRET ITEM NAME]', '', '[TEST MOBILE]', '', 'DLT entity, header and OTP template IDs are mandatory in India.'],
    ['WhatsApp outbound', 'Pending', 'Meta Cloud API or provider', 'Sandbox', '[SECRET ITEM NAME]', '', '[TEST WHATSAPP NUMBER]', '', 'Template approval needed.'],
    ['WhatsApp inbound (support)', 'Pending', 'Twilio integration available', 'Sandbox', '[SECRET ITEM NAME]', '[INBOUND ROUTE]', '[TEST WHATSAPP NUMBER]', '', 'Enable or defer.'],
    ['Courier', 'Pending', 'Shiprocket', 'Sandbox', '[SECRET ITEM NAME]', '', '[TEST ORDER]', '', 'Pickup origin and coverage must be configured.'],
    ['AI support chat', 'Pending', 'Anthropic (fake driver on staging)', 'Sandbox', '[SECRET ITEM NAME]', '', '', '', 'Approve model, token price, daily budget and privacy wording.'],
    ['Backups / off-site copy', 'Pending', 'S3-compatible or Cloudflare R2', 'Production', '[SECRET ITEM NAME]', '', '', '', 'Keep 7 daily and 4 weekly; test a restore.'],
    ['Error and uptime monitoring', 'Pending', 'Email alerts (log-only default)', 'Production', '', '/up', '[ALERT EMAIL]', '', 'Optional external uptime monitor and error tracker.'],
    ['Web push', 'Pending', 'VAPID keys', 'Production', '[SECRET ITEM NAME]', '', '', '', 'Optional. Keys generated per deployment.'],
    ['Maps / address lookup', 'Pending', 'Google Maps (optional)', 'Production', '[SECRET ITEM NAME]', '', '', '', 'Only if address autocomplete is enabled.'],
    ['Product analytics', 'Pending', 'GA4 (optional)', 'Production', '', '', '', '', 'Add measurement ID after launch.'],
], [30, 24, 38, 18, 34, 38, 30, 18, 55]);
$dropdown($providers, 'B2:B14', 'Enable,Manual,Defer');
$markPending($providers, 'B2:B14');

/* ------------------------------------------------------------------ */
/* Repair rates */
/* ------------------------------------------------------------------ */

$repair = $addSheet('Repair rates', [
    ['Service', 'Base ₹', 'Range min ₹', 'Range max ₹', 'Scope', 'Warranty days', 'Decision', 'Effective date', 'Notes'],
    ['Screen replacement', 2500, 2000, 3375, 'All 26 models, same range, no city restriction', 30, 'Pending', '[DATE]', ''],
    ['Battery replacement', 3500, 2800, 4725, 'All 26 models, same range, no city restriction', 30, 'Pending', '[DATE]', ''],
    ['Keyboard replacement', 2200, 1760, 2970, 'All 26 models, same range, no city restriction', 30, 'Pending', '[DATE]', ''],
    ['Motherboard repair', 4500, null, null, 'Base price only', 90, 'Pending', '[DATE]', ''],
    ['Charging port repair', 1900, 1520, 2565, 'All 26 models, same range, no city restriction', 30, 'Pending', '[DATE]', ''],
    ['Data recovery', 4000, null, null, 'Base price only', 30, 'Pending', '[DATE]', ''],
    ['OS installation & tune-up', 899, 719, 1214, 'All 26 models, same range, no city restriction', 30, 'Pending', '[DATE]', ''],
    ['Liquid damage treatment', 5000, null, null, 'Base price only', 90, 'Pending', '[DATE]', ''],
    ['Thermal repaste', 1499, null, null, 'Base price only', 30, 'Pending', '[DATE]', ''],
    ['Fan replacement', 1800, null, null, 'Base price only', 30, 'Pending', '[DATE]', ''],
    ['Storage upgrade', 3999, 3199, 5399, 'All 26 models, same range, no city restriction', 180, 'Pending', '[DATE]', 'Parts included unless stated.'],
    ['RAM upgrade', 2499, null, null, 'Base price only', 180, 'Pending', '[DATE]', ''],
    ['', '', '', '', '', '', '', '', ''],
    ['Rule', 'Enter rupees. Blank range means base price only. Warranty is measured from handover.', '', '', '', '', '', '', ''],
], [32, 12, 14, 14, 52, 14, 18, 16, 40]);
$dropdown($repair, 'G2:G13', 'Approve,Amend,Defer');
$markPending($repair, 'G2:G13');

/* ------------------------------------------------------------------ */
/* Buyback models */
/* ------------------------------------------------------------------ */

$models = [
    ['MacBook Air M1', 'default', 62000, 27900],
    ['MacBook Air M2', 'default', 49000, 22050],
    ['MacBook Pro 13 M1', 'default', 82000, 36900],
    ['MacBook Pro 14 M3', 'default', 38000, 17100],
    ['XPS 13 9310', 'default', 16500, 7425],
    ['Inspiron 15 3511', 'default', 9000, 4050],
    ['Latitude 5420', 'default', 10500, 4725],
    ['Vostro 3510', 'default', 12000, 5400],
    ['Pavilion 15', 'default', 13500, 6075],
    ['EliteBook 840 G8', 'default', 15000, 6750],
    ['ProBook 450 G9', 'default', 16500, 7425],
    ['ThinkPad T14 Gen 2', 'default', 9000, 4050],
    ['IdeaPad Slim 5', 'default', 10500, 4725],
    ['ThinkBook 14', 'default', 12000, 5400],
    ['VivoBook 15', 'default', 13500, 6075],
    ['ZenBook 14', 'default', 15000, 6750],
    ['Aspire 5', 'default', 16500, 7425],
    ['Swift 3', 'default', 9000, 4050],
    ['iPhone 13', 'default', 22000, 9900],
    ['iPhone 13', '256GB', 23500, 10575],
    ['iPhone 14', 'default', 12000, 5400],
    ['iPhone 14', '256GB', 13500, 6075],
    ['Galaxy S22', 'default', 14500, 6525],
    ['Galaxy S22', '256GB', 16000, 7200],
    ['Galaxy A54', 'default', 17000, 7650],
    ['Galaxy A54', '256GB', 18500, 8325],
    ['Redmi Note 12', 'default', 19500, 8775],
    ['Redmi Note 12', '256GB', 21000, 9450],
    ['iPad Air 4', 'default', 9000, 4050],
    ['iPad Air 4', '256GB', 10500, 4725],
    ['iPad 9th Gen', 'default', 11000, 4950],
    ['iPad 9th Gen', '256GB', 12500, 5625],
    ['Galaxy Tab S7 FE', 'default', 13000, 5850],
    ['Galaxy Tab S7 FE', '256GB', 14500, 6525],
];

$buybackRows = [['Model', 'Variant', 'Base ₹', 'Floor ₹', 'Decision', 'Effective date', 'Notes']];
foreach ($models as $model) {
    $buybackRows[] = [$model[0], $model[1], $model[2], $model[3], 'Pending', '[DATE]', ''];
}
$buyback = $addSheet('Buyback models', $buybackRows, [30, 14, 14, 14, 18, 16, 55]);
$dropdown($buyback, 'E2:E'.count($buybackRows), 'Approve,Amend,Defer');
$markPending($buyback, 'E2:E'.count($buybackRows));

/* ------------------------------------------------------------------ */
/* Buyback deductions */
/* ------------------------------------------------------------------ */

$deductions = $addSheet('Buyback deductions', [
    ['Inspection question', 'Answer option', 'Deduction', 'Decision', 'Notes'],
    ['Is the screen free of cracks or dead pixels?', 'Perfect — no scratches', '₹0', 'Pending', ''],
    ['Is the screen free of cracks or dead pixels?', 'Minor scratches', '₹800', 'Pending', 'Fixed amount'],
    ['Is the screen free of cracks or dead pixels?', 'Cracked or lines', '₹3,500', 'Pending', 'Fixed amount'],
    ['What is the physical condition?', 'Like new', '₹0', 'Pending', ''],
    ['What is the physical condition?', 'Light wear', '3% of base', 'Pending', 'Percentage'],
    ['What is the physical condition?', 'Dents or heavy wear', '10% of base', 'Pending', 'Percentage'],
    ['How is the battery health?', 'Above 85%', '₹0', 'Pending', ''],
    ['How is the battery health?', '70–85%', '₹700', 'Pending', 'Fixed amount'],
    ['How is the battery health?', 'Below 70% / needs service', '₹1,800', 'Pending', 'Fixed amount'],
    ['Are all keys and the trackpad working?', 'Yes, all working', '₹0', 'Pending', ''],
    ['Are all keys and the trackpad working?', 'A few keys fail', '₹1,200', 'Pending', 'Fixed amount'],
    ['Are all keys and the trackpad working?', 'Keyboard needs replacement', '₹2,500', 'Pending', 'Fixed amount'],
    ['Has the device been opened or repaired before?', 'Never opened', '₹0', 'Pending', ''],
    ['Has the device been opened or repaired before?', 'Repaired by a professional', '4% of base', 'Pending', 'Percentage'],
    ['Has the device been opened or repaired before?', 'Locally repaired', '9% of base', 'Pending', 'Percentage'],
    ['Do you have the charger and box?', 'Charger + original box', '₹0', 'Pending', ''],
    ['Do you have the charger and box?', 'Charger only', '₹600', 'Pending', 'Fixed amount'],
    ['Do you have the charger and box?', 'No accessories', '₹1,500', 'Pending', 'Fixed amount'],
    ['', '', '', '', ''],
    ['Rule', 'The estimate starts at the base, subtracts selected deductions and never goes below the floor.', '', '', ''],
], [46, 34, 22, 18, 50]);
$dropdown($deductions, 'D2:D19', 'Approve,Amend,Defer');
$markPending($deductions, 'D2:D19');

/* ------------------------------------------------------------------ */
/* Scrap rates */
/* ------------------------------------------------------------------ */

$cities = ['Bengaluru', 'Hyderabad', 'Chennai', 'Pune', 'Mumbai', 'Delhi'];
$items = [
    ['Laptop — complete, working', 'kg', [180, 176, 173, 169, 166, 162]],
    ['Laptop — dead / no display', 'kg', [120, 118, 115, 113, 110, 108]],
    ['MacBook body (aluminium)', 'kg', [210, 206, 202, 197, 193, 189]],
    ['Laptop battery', 'kg', [90, 88, 86, 85, 83, 81]],
    ['Lithium-ion cells', 'kg', [150, 147, 144, 141, 138, 135]],
    ['UPS battery', 'kg', [65, 64, 62, 61, 60, 59]],
    ['Motherboard — laptop', 'kg', [320, 314, 307, 301, 294, 288]],
    ['RAM sticks', 'kg', [280, 274, 269, 263, 258, 252]],
    ['Hard disk / SSD', 'kg', [80, 78, 77, 75, 74, 72]],
    ['CPU / processors', 'kg', [650, 637, 624, 611, 598, 585]],
    ['Copper wire & cables', 'kg', [420, 412, 403, 395, 386, 378]],
    ['LCD / LED monitor', 'kg', [45, 44, 43, 42, 41, 41]],
    ['Laptop screen panel', 'kg', [38, 37, 36, 36, 35, 34]],
    ['Printer / scanner', 'kg', [30, 29, 29, 28, 28, 27]],
    ['Air conditioner', 'kg', [55, 54, 53, 52, 51, 50]],
    ['Refrigerator', 'kg', [32, 31, 31, 30, 29, 29]],
    ['Washing machine', 'kg', [28, 27, 27, 26, 26, 25]],
    ['Mobile phone (scrap)', 'piece', [150, 147, 144, 141, 138, 135]],
    ['Charger / adapter', 'piece', [60, 59, 58, 56, 55, 54]],
    ['Mixed e-waste', 'kg', [22, 22, 21, 21, 20, 20]],
];

$scrapRows = [array_merge(['Item', 'Unit'], $cities, ['Effective from', 'Decision', 'Notes'])];
foreach ($items as $item) {
    $scrapRows[] = array_merge([$item[0], $item[1]], $item[2], ['2026-11-21', 'Pending', '']);
}
$scrap = $addSheet('Scrap rates', $scrapRows, [36, 10, 13, 13, 13, 13, 13, 13, 16, 18, 40]);
$dropdown($scrap, 'J2:J'.count($scrapRows), 'Approve,Amend,Defer');
$markPending($scrap, 'J2:J'.count($scrapRows));

/* ------------------------------------------------------------------ */
/* AMC */
/* ------------------------------------------------------------------ */

$amc = $addSheet('AMC plans', [
    ['Plan', '₹ per device', 'Minimum devices', 'Term months', 'Annual visits', 'Visit schedule', 'Parts discount', 'Response commitment', 'Loaner', 'Decision', 'Effective date', 'Notes'],
    ['Essential AMC', 1499, 5, 12, 2, 'Every six months', '10%', 'Business-hours support', 'No', 'Pending', '[DATE]', 'Visit count approved for staging.'],
    ['Business AMC', 2499, 10, 12, 4, 'Quarterly', '15%', '24-hour on-site response', 'Yes', 'Pending', '[DATE]', 'Visit count approved for staging.'],
    ['Enterprise AMC', 3999, 25, 12, 12, 'Monthly', '20%', '8-hour on-site SLA and quarterly asset audit', 'Yes', 'Pending', '[DATE]', 'Visit count approved for staging.'],
    ['', '', '', '', '', '', '', '', '', '', '', ''],
    ['Rule', 'One preventive visit covers all devices on the contract. Incident response is separate and follows the support SLA.', '', '', '', '', '', '', '', '', '', ''],
], [24, 14, 16, 12, 14, 26, 14, 40, 10, 18, 16, 42]);
$dropdown($amc, 'J2:J4', 'Approve,Amend,Defer');
$markPending($amc, 'J2:J4');

/* ------------------------------------------------------------------ */
/* Coverage */
/* ------------------------------------------------------------------ */

$coverage = $addSheet('Coverage', [
    ['City', 'Address / phone', 'Named areas', 'Serviceable pincodes', 'Doorstep repair', 'Pickup / drop', 'Scrap pickup', 'Buyback', 'Delivery', 'Working days', 'Booking cut-off', 'Lead time (days)', 'Closures', 'Decision', 'Notes'],
    ['Bengaluru', 'No. 42, 2nd Floor, 80 Feet Road, Indiranagar, Bengaluru 560038 · +91 80 4000 1000', 'Indiranagar, Koramangala, HSR Layout, Whitefield, Jayanagar', '560001–560008, 560025, 560038', 'Yes', 'Yes', 'Yes', 'Yes', 'Yes', 'Mon–Sat', '[TIME]', '[DAYS]', '', 'Pending', ''],
    ['Hyderabad', 'Plot 18, HITEC City Main Road, Madhapur, Hyderabad 500081 · +91 80 4000 1001', 'Madhapur, Gachibowli, Kukatpally, Banjara Hills', '500081–500088', 'Yes', 'Yes', 'Yes', 'Yes', 'Yes', 'Mon–Sat', '[TIME]', '[DAYS]', '', 'Pending', ''],
    ['Chennai', 'New No. 7, Velachery Main Road, Chennai 600042 · +91 80 4000 1002', 'Velachery, Adyar, Anna Nagar, T Nagar', '600042–600049', 'Yes', 'Yes', 'Yes', 'Yes', 'Yes', 'Mon–Sat', '[TIME]', '[DAYS]', '', 'Pending', ''],
    ['Pune', 'Office 302, Kharadi Bypass, Pune 411014 · +91 80 4000 1003', 'Kharadi, Baner, Viman Nagar, Hinjewadi', '411014–411021', 'Yes', 'Yes', 'Yes', 'Yes', 'Yes', 'Mon–Sat', '[TIME]', '[DAYS]', '', 'Pending', ''],
    ['Mumbai', 'Unit 5, Powai Industrial Estate, Mumbai 400076 · +91 80 4000 1004', 'Powai, Andheri, Bandra, Malad', '400076–400083', 'Yes', 'Yes', 'Yes', 'Yes', 'Yes', 'Mon–Sat', '[TIME]', '[DAYS]', '', 'Pending', ''],
    ['Delhi', 'B-14, Hauz Khas Enclave, New Delhi 110016 · +91 80 4000 1005', 'Hauz Khas, Saket, Dwarka, Rohini', '110016–110023', 'Yes', 'Yes', 'Yes', 'Yes', 'Yes', 'Mon–Sat', '[TIME]', '[DAYS]', '', 'Pending', ''],
    ['', '', '', '', '', '', '', '', '', '', '', '', '', '', ''],
    ['Note', 'Staging has 50 active pincode rows and one inactive Delhi reference record. Confirm premises, staffed areas and exceptions per city before advertising coverage.', '', '', '', '', '', '', '', '', '', '', '', '', ''],
], [14, 60, 50, 30, 16, 16, 16, 14, 14, 18, 16, 16, 24, 18, 45]);
$dropdown($coverage, 'N2:N7', 'Approve,Amend,Defer');
$markPending($coverage, 'N2:N7');

/* ------------------------------------------------------------------ */
/* Slots */
/* ------------------------------------------------------------------ */

$slotTemplates = [
    ['pickup', '10:00', '13:00', 6],
    ['pickup', '13:00', '16:00', 6],
    ['pickup', '16:00', '19:00', 6],
    ['repair', '09:00', '11:00', 8],
    ['repair', '11:00', '13:00', 8],
    ['repair', '14:00', '16:00', 8],
    ['repair', '16:00', '19:00', 8],
];

$slotRows = [['City', 'Service type', 'Start', 'End', 'Capacity', 'Operating days', 'Decision', 'Notes']];
foreach ($cities as $city) {
    foreach ($slotTemplates as $slot) {
        $slotRows[] = [$city, $slot[0], $slot[1], $slot[2], $slot[3], 'Mon–Sun (unset)', 'Pending', 'Weekday restrictions are unset on staging.'];
    }
}
$slots = $addSheet('Slots', $slotRows, [14, 16, 10, 10, 12, 22, 18, 50]);
$dropdown($slots, 'G2:G'.count($slotRows), 'Approve,Amend,Defer');
$markPending($slots, 'G2:G'.count($slotRows));

/* ------------------------------------------------------------------ */
/* Support */
/* ------------------------------------------------------------------ */

$support = $addSheet('Support', [
    ['Priority', 'First response (minutes)', 'Resolution (minutes)', 'Decision', 'Notes'],
    ['low', 480, 1920, 'Pending', 'Business minutes, Mon–Fri 09:00–18:00.'],
    ['normal', 240, 960, 'Pending', ''],
    ['high', 60, 480, 'Pending', ''],
    ['urgent', 30, 240, 'Pending', ''],
    ['', '', '', '', ''],
    ['Setting', 'Staging value / proposal', 'Owner answer', 'Decision', 'Notes'],
    ['Support hours', 'Mon–Fri 09:00–18:00 (SLA clock)', 'Pending', '', 'Confirm evening and Saturday cover.'],
    ['Public contact hours', 'Mon–Sat 09:00–20:00', 'Pending', '', 'Shown on the contact page.'],
    ['Escalation owner', '[ESCALATION OWNER NAME/PHONE]', '', 'Pending', 'Who receives urgent tickets.'],
    ['Duty roster', '[ROSTER REFERENCE]', '', 'Pending', 'Where the weekly roster lives.'],
    ['AI chat retention', '180 days', 'Pending', '', 'Then conversations are pruned.'],
    ['Support ticket retention', '365 days', 'Pending', '', 'Then tickets are pruned.'],
    ['Buyback ID proof retention', '90 days', 'Pending', '', 'Then identity proofs are deleted.'],
    ['AI model and token budget', '[MODEL] / ₹[DAILY BUDGET] per day', '', 'Pending', 'Required before enabling the live AI driver.'],
    ['AI privacy wording', 'Draft in docs/legal pack', 'Pending', '', 'Must match the approved privacy page.'],
], [28, 40, 38, 18, 55]);
$dropdown($support, 'D2:D5', 'Approve,Amend,Defer');
$dropdown($support, 'D8:D16', 'Approve,Amend,Defer');
$markPending($support, 'D2:D5');
$markPending($support, 'D8:D16');

/* ------------------------------------------------------------------ */

$spreadsheet->setActiveSheetIndex(0);

$target = __DIR__.'/business-details.xlsx';
(new Xlsx($spreadsheet))->save($target);

echo 'Wrote '.$target.PHP_EOL;
