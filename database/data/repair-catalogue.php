<?php

/*
 * Production repair catalogue for Mydeviceservice.com.
 *
 * Every price below is owner-to-confirm and stored in whole rupees here; the
 * command converts it to paise. The final price is always set by a written
 * quote after diagnosis. No part-origin or turnaround promise is implied.
 *
 * Edit this file, run `php artisan app:seed-repair-catalogue --dry-run`, review
 * the plan, then run it without --dry-run. Existing rows are never renamed,
 * reactivated or deleted. Add --update-prices to refresh prices only.
 */

return [
    'price_status' => 'owner-to-confirm',
    'categories' => [
        [
            'name' => 'Laptop',
            'slug' => 'laptop',
            'description' => 'Windows and Linux laptop repair for homes and businesses.',
            'brands' => [
                'HP' => ['Pavilion 15', 'Victus 15', 'EliteBook 840', 'Other HP laptop'],
                'Dell' => ['Inspiron 15', 'Latitude 5000', 'XPS 13', 'Other Dell laptop'],
                'Lenovo' => ['IdeaPad Slim 5', 'ThinkPad E14', 'Legion 5', 'Other Lenovo laptop'],
                'Asus' => ['VivoBook 15', 'ZenBook 14', 'TUF Gaming A15', 'Other Asus laptop'],
                'Acer' => ['Aspire 5', 'Swift Go 14', 'Nitro V 15', 'Other Acer laptop'],
                'MSI' => ['Modern 14', 'Katana 15', 'Cyborg 15', 'Other MSI laptop'],
                'Samsung' => ['Galaxy Book4', 'Galaxy Book4 Pro', 'Galaxy Book4 360', 'Other Samsung laptop'],
                'LG' => ['Gram 14', 'Gram 16', 'UltraPC 15', 'Other LG laptop'],
                'Microsoft Surface' => ['Laptop 5', 'Laptop Go 3', 'Pro 9', 'Other Surface device'],
                'Avita' => ['Liber V14', 'Essential 14', 'Pura Aero 14', 'Other Avita laptop'],
                'Infinix' => ['INBook X2', 'Zero Book 14', 'GT Book 14', 'Other Infinix laptop'],
                'Realme' => ['Book Prime', 'Book Air', 'Book 15', 'Other Realme laptop'],
            ],
        ],
        [
            'name' => 'MacBook',
            'slug' => 'macbook',
            'description' => 'MacBook Air and MacBook Pro repair.',
            'brands' => [
                'Apple' => [
                    'MacBook Air M1', 'MacBook Air M2', 'MacBook Air M3',
                    'MacBook Pro 13 M2', 'MacBook Pro 14 M3', 'MacBook Pro 16 M3 Pro',
                    'Other MacBook',
                ],
            ],
        ],
        [
            'name' => 'Desktop / All-in-One',
            'slug' => 'desktop',
            'description' => 'Desktop computer and all-in-one repair, including custom-built PCs.',
            'brands' => [
                'HP' => ['Pavilion Desktop', 'ProDesk 400 G9', 'OmniStudio X AIO', 'Other HP desktop'],
                'Dell' => ['Inspiron AIO', 'OptiPlex 7010', 'XPS Desktop', 'Other Dell desktop'],
                'Lenovo' => ['IdeaCentre AIO', 'ThinkCentre Neo', 'Legion Tower', 'Other Lenovo desktop'],
                'Asus' => ['ExpertCenter', 'AiO V241', 'ROG G22', 'Other Asus desktop'],
                'Acer' => ['Aspire C AIO', 'Veriton', 'Nitro 50', 'Other Acer desktop'],
                'Apple' => ['iMac 24 M3', 'Mac mini M2', 'Mac Studio', 'Other Apple desktop'],
                'Assembled/Custom PC' => ['Custom Gaming PC', 'Custom Workstation', 'Home/Office Custom PC', 'Other custom desktop'],
            ],
        ],
    ],
    'services' => [
        'laptop' => [
            ['name' => 'Free diagnosis', 'slug' => 'laptop-free-diagnosis', 'description' => 'Fault inspection with a written quote. No repair charge if you do not approve the quote.', 'price' => [0, 0], 'warranty_days' => 0, 'turnaround' => '30–45 min'],
            ['name' => 'Screen replacement', 'slug' => 'laptop-screen-replacement', 'description' => 'Laptop display panel replacement. Final price depends on panel type and availability.', 'price' => [3500, 9500], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'Keyboard replacement', 'slug' => 'laptop-keyboard-replacement', 'description' => 'Keyboard assembly replacement after diagnosis.', 'price' => [1800, 4500], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'Battery replacement', 'slug' => 'laptop-battery-replacement', 'description' => 'Battery replacement with a health check after fitting.', 'price' => [2500, 6500], 'warranty_days' => 90, 'turnaround' => '1–2 days'],
            ['name' => 'Charging port / DC jack repair', 'slug' => 'laptop-charging-port-repair', 'description' => 'Charging socket or DC jack repair after diagnosis.', 'price' => [1500, 4000], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'Charger / adapter replacement', 'slug' => 'laptop-charger-replacement', 'description' => 'Replacement charger matched to the laptop after inspection.', 'price' => [1500, 4500], 'warranty_days' => 90, 'turnaround' => '30–60 min'],
            ['name' => 'Hinge repair', 'slug' => 'laptop-hinge-repair', 'description' => 'Hinge or mounting repair. The quote confirms whether parts are needed.', 'price' => [2000, 5500], 'warranty_days' => 30, 'turnaround' => '2–3 days'],
            ['name' => 'Motherboard / chip-level repair', 'slug' => 'laptop-motherboard-repair', 'description' => 'Board-level diagnosis and repair. Final price is set after inspection.', 'price' => [4500, 18000], 'warranty_days' => 90, 'turnaround' => '3–5 days'],
            ['name' => 'Liquid damage treatment', 'slug' => 'laptop-liquid-damage-treatment', 'description' => 'Cleaning, corrosion treatment and testing after liquid exposure.', 'price' => [2500, 9000], 'warranty_days' => 90, 'turnaround' => '3–5 days'],
            ['name' => 'Overheating cleanup and fan service', 'slug' => 'laptop-overheating-fan-service', 'description' => 'Cooling cleanup, fan service and thermal testing.', 'price' => [800, 2500], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'Speaker / mic / webcam repair', 'slug' => 'laptop-speaker-mic-webcam-repair', 'description' => 'Diagnosis and repair of speaker, microphone or webcam faults.', 'price' => [1200, 4500], 'warranty_days' => 30, 'turnaround' => '2–3 days'],
            ['name' => 'Touchpad repair', 'slug' => 'laptop-touchpad-repair', 'description' => 'Touchpad or click-button repair after diagnosis.', 'price' => [1800, 5000], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'SSD / RAM upgrade labour', 'slug' => 'laptop-ssd-ram-upgrade-labour', 'description' => 'Fitting labour for a customer-approved SSD or RAM upgrade. Parts are quoted separately.', 'price' => [500, 1500], 'warranty_days' => 90, 'turnaround' => '1–2 hours'],
            ['name' => 'OS installation and software setup', 'slug' => 'laptop-os-software-setup', 'description' => 'Operating system installation, drivers and basic software setup.', 'price' => [800, 2500], 'warranty_days' => 30, 'turnaround' => '2–4 hours'],
            ['name' => 'Virus and malware removal', 'slug' => 'laptop-virus-removal', 'description' => 'Malware cleanup and basic security check.', 'price' => [700, 2000], 'warranty_days' => 30, 'turnaround' => '1–3 hours'],
            ['name' => 'Data backup (best effort, no guarantee)', 'slug' => 'laptop-data-backup', 'description' => 'Copying accessible files before service. Recovery is not guaranteed and a failed drive may need data recovery.', 'price' => [1000, 6000], 'warranty_days' => 0, 'turnaround' => '1–2 days'],
            ['name' => 'BIOS / password service', 'slug' => 'laptop-bios-password-service', 'description' => 'BIOS settings or password service after ownership checks.', 'price' => [800, 3000], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
        ],
        'macbook' => [
            ['name' => 'Free diagnosis', 'slug' => 'macbook-free-diagnosis', 'description' => 'Fault inspection with a written quote. No repair charge if you do not approve the quote.', 'price' => [0, 0], 'warranty_days' => 0, 'turnaround' => '30–45 min'],
            ['name' => 'MacBook display replacement', 'slug' => 'macbook-display-replacement', 'description' => 'Display assembly replacement after diagnosis. Final price depends on model and part availability.', 'price' => [12000, 42000], 'warranty_days' => 90, 'turnaround' => '2–4 days'],
            ['name' => 'MacBook battery replacement', 'slug' => 'macbook-battery-replacement', 'description' => 'Battery replacement with a health check after fitting.', 'price' => [6500, 18000], 'warranty_days' => 90, 'turnaround' => '1–3 days'],
            ['name' => 'MacBook keyboard replacement', 'slug' => 'macbook-keyboard-replacement', 'description' => 'Keyboard replacement after diagnosis. The quote confirms the required assembly.', 'price' => [6500, 18000], 'warranty_days' => 90, 'turnaround' => '3–5 days'],
            ['name' => 'MacBook logic board repair', 'slug' => 'macbook-logic-board-repair', 'description' => 'Logic-board diagnosis and repair. Final price is set after inspection.', 'price' => [12000, 45000], 'warranty_days' => 90, 'turnaround' => '5–7 days'],
            ['name' => 'Charging port / MagSafe repair', 'slug' => 'macbook-charging-port-repair', 'description' => 'Charging port or MagSafe connector repair after diagnosis.', 'price' => [3500, 12000], 'warranty_days' => 90, 'turnaround' => '2–4 days'],
            ['name' => 'Charger / adapter replacement', 'slug' => 'macbook-charger-replacement', 'description' => 'Replacement charger matched to the MacBook after inspection.', 'price' => [4500, 9500], 'warranty_days' => 90, 'turnaround' => '30–60 min'],
            ['name' => 'Hinge repair', 'slug' => 'macbook-hinge-repair', 'description' => 'Hinge or display-mount repair after diagnosis.', 'price' => [3500, 9000], 'warranty_days' => 90, 'turnaround' => '2–4 days'],
            ['name' => 'Liquid damage treatment', 'slug' => 'macbook-liquid-damage-treatment', 'description' => 'Cleaning, corrosion treatment and testing after liquid exposure.', 'price' => [5000, 18000], 'warranty_days' => 90, 'turnaround' => '5–7 days'],
            ['name' => 'Overheating cleanup and fan service', 'slug' => 'macbook-overheating-fan-service', 'description' => 'Cooling cleanup, fan service and thermal testing.', 'price' => [1200, 3500], 'warranty_days' => 90, 'turnaround' => '1–2 days'],
            ['name' => 'Speaker / mic / webcam repair', 'slug' => 'macbook-speaker-mic-webcam-repair', 'description' => 'Diagnosis and repair of speaker, microphone or webcam faults.', 'price' => [2500, 8500], 'warranty_days' => 90, 'turnaround' => '2–5 days'],
            ['name' => 'Trackpad repair', 'slug' => 'macbook-trackpad-repair', 'description' => 'Trackpad or click assembly repair after diagnosis.', 'price' => [3500, 10000], 'warranty_days' => 90, 'turnaround' => '2–4 days'],
            ['name' => 'SSD / RAM upgrade labour (where supported)', 'slug' => 'macbook-ssd-ram-upgrade-labour', 'description' => 'Fitting labour only where the model supports an upgrade. Parts are quoted separately.', 'price' => [800, 2500], 'warranty_days' => 90, 'turnaround' => '1–2 hours'],
            ['name' => 'macOS installation and software setup', 'slug' => 'macbook-macos-software-setup', 'description' => 'macOS installation, updates and basic software setup.', 'price' => [1200, 3000], 'warranty_days' => 30, 'turnaround' => '2–4 hours'],
            ['name' => 'Data backup (best effort, no guarantee)', 'slug' => 'macbook-data-backup', 'description' => 'Copying accessible files before service. Recovery is not guaranteed and a failed drive may need data recovery.', 'price' => [1500, 8000], 'warranty_days' => 0, 'turnaround' => '1–2 days'],
            ['name' => 'Data recovery (best effort, no guarantee)', 'slug' => 'macbook-data-recovery', 'description' => 'Recovery attempt from a failing drive. Success is not guaranteed and the final price follows inspection.', 'price' => [5000, 25000], 'warranty_days' => 0, 'turnaround' => '3–7 days'],
            ['name' => 'Firmware / password service', 'slug' => 'macbook-firmware-password-service', 'description' => 'Firmware or password service after ownership checks.', 'price' => [1500, 5000], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
        ],
        'desktop' => [
            ['name' => 'Free diagnosis', 'slug' => 'desktop-free-diagnosis', 'description' => 'Fault inspection with a written quote. No repair charge if you do not approve the quote.', 'price' => [0, 0], 'warranty_days' => 0, 'turnaround' => '30–45 min'],
            ['name' => 'All-in-one display replacement', 'slug' => 'desktop-aio-display-replacement', 'description' => 'Display replacement for all-in-one computers after diagnosis.', 'price' => [4500, 15000], 'warranty_days' => 30, 'turnaround' => '2–4 days'],
            ['name' => 'All-in-one keyboard replacement', 'slug' => 'desktop-aio-keyboard-replacement', 'description' => 'Keyboard replacement for supported all-in-one models.', 'price' => [2200, 6500], 'warranty_days' => 30, 'turnaround' => '2–3 days'],
            ['name' => 'CMOS battery replacement', 'slug' => 'desktop-cmos-battery-replacement', 'description' => 'CMOS battery replacement and settings check.', 'price' => [300, 900], 'warranty_days' => 30, 'turnaround' => '30–60 min'],
            ['name' => 'Power socket / charging repair', 'slug' => 'desktop-power-socket-repair', 'description' => 'Power inlet or socket repair after diagnosis.', 'price' => [800, 2500], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'Motherboard / chip-level repair', 'slug' => 'desktop-motherboard-repair', 'description' => 'Board-level diagnosis and repair. Final price is set after inspection.', 'price' => [4000, 16000], 'warranty_days' => 90, 'turnaround' => '3–5 days'],
            ['name' => 'Liquid damage treatment', 'slug' => 'desktop-liquid-damage-treatment', 'description' => 'Cleaning, corrosion treatment and testing after liquid exposure.', 'price' => [2500, 9000], 'warranty_days' => 90, 'turnaround' => '3–5 days'],
            ['name' => 'Overheating cleanup and fan service', 'slug' => 'desktop-overheating-fan-service', 'description' => 'Cooling cleanup, fan service and thermal testing.', 'price' => [800, 2500], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'Speaker / mic / webcam repair', 'slug' => 'desktop-speaker-mic-webcam-repair', 'description' => 'Diagnosis and repair of speaker, microphone or webcam faults on all-in-ones.', 'price' => [1500, 5000], 'warranty_days' => 30, 'turnaround' => '2–3 days'],
            ['name' => 'Stand / hinge repair', 'slug' => 'desktop-stand-hinge-repair', 'description' => 'Stand or hinge repair for all-in-one computers.', 'price' => [1500, 4500], 'warranty_days' => 30, 'turnaround' => '2–3 days'],
            ['name' => 'Power adapter replacement', 'slug' => 'desktop-power-adapter-replacement', 'description' => 'Replacement power adapter for supported all-in-one or compact desktops.', 'price' => [1800, 5500], 'warranty_days' => 90, 'turnaround' => '30–60 min'],
            ['name' => 'SSD / RAM upgrade labour', 'slug' => 'desktop-ssd-ram-upgrade-labour', 'description' => 'Fitting labour for a customer-approved SSD or RAM upgrade. Parts are quoted separately.', 'price' => [500, 1500], 'warranty_days' => 90, 'turnaround' => '1–2 hours'],
            ['name' => 'OS installation and software setup', 'slug' => 'desktop-os-software-setup', 'description' => 'Operating system installation, drivers and basic software setup.', 'price' => [800, 2500], 'warranty_days' => 30, 'turnaround' => '2–4 hours'],
            ['name' => 'Virus and malware removal', 'slug' => 'desktop-virus-removal', 'description' => 'Malware cleanup and basic security check.', 'price' => [700, 2000], 'warranty_days' => 30, 'turnaround' => '1–3 hours'],
            ['name' => 'Data backup (best effort, no guarantee)', 'slug' => 'desktop-data-backup', 'description' => 'Copying accessible files before service. Recovery is not guaranteed and a failed drive may need data recovery.', 'price' => [1000, 6000], 'warranty_days' => 0, 'turnaround' => '1–2 days'],
            ['name' => 'Data recovery (best effort, no guarantee)', 'slug' => 'desktop-data-recovery', 'description' => 'Recovery attempt from a failing drive. Success is not guaranteed and the final price follows inspection.', 'price' => [3000, 15000], 'warranty_days' => 0, 'turnaround' => '3–7 days'],
            ['name' => 'BIOS / password service', 'slug' => 'desktop-bios-password-service', 'description' => 'BIOS settings or password service after ownership checks.', 'price' => [800, 3000], 'warranty_days' => 30, 'turnaround' => '1–2 days'],
            ['name' => 'Desktop SMPS replacement', 'slug' => 'desktop-smps-replacement', 'description' => 'Power supply replacement after diagnosis. The quote confirms capacity and connectors.', 'price' => [1800, 6500], 'warranty_days' => 90, 'turnaround' => '1–2 days'],
            ['name' => 'GPU / component fitting', 'slug' => 'desktop-gpu-component-fitting', 'description' => 'Fitting labour for a customer-supplied graphics card or component, with compatibility check.', 'price' => [800, 3000], 'warranty_days' => 90, 'turnaround' => '2–4 hours'],
        ],
    ],
];
