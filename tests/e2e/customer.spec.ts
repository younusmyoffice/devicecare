import { test, expect } from '@playwright/test';
import path from 'node:path';
import { clearCart, expectNoHorizontalScroll, loginCustomer, shot } from './helpers';

test.describe('Customer journeys', () => {
    test('OTP login opens the account dashboard and every account page', async ({ page }, testInfo) => {
        await loginCustomer(page);
        await page.goto('/account');
        await expect(page.getByRole('heading', { name: /Hello/ })).toBeVisible();
        await shot(page, testInfo, '10-account-dashboard');

        const pages = [
            ['/account/repairs', 'repairs'],
            ['/account/orders', 'orders'],
            ['/account/sell', 'sell'],
            ['/account/pickups', 'pickups'],
            ['/account/invoices', 'invoices'],
            ['/account/amc', 'amc'],
            ['/account/referrals', 'referrals'],
            ['/account/addresses', 'addresses'],
            ['/account/wishlist', 'wishlist'],
            ['/account/profile', 'profile'],
        ];

        for (const [url, name] of pages) {
            const response = await page.goto(url);
            expect(response?.status(), `${url} should be 200`).toBe(200);
            await expect(page.locator('h1').first()).toBeVisible();
            await expectNoHorizontalScroll(page);
            await shot(page, testInfo, `11-account-${name}`);
        }
    });

    test('OTP login rejects a wrong code with an inline error', async ({ page }) => {
        await page.goto('/login');
        await page.locator('#phone').fill('9000000004');
        await page.getByRole('button', { name: 'Send OTP' }).click();
        await page.locator('#otp').fill('000000');
        await page.getByRole('button', { name: /Verify/ }).click();

        await expect(page.locator('.error')).toContainText(/OTP/i);
    });

    test('repair booking wizard creates a tracked job', async ({ page }, testInfo) => {
        await page.goto('/repair/book');

        await page.getByRole('button', { name: /^Laptop/ }).first().click();
        await page.getByRole('button', { name: 'Dell', exact: true }).click();
        await page.getByRole('button', { name: /Latitude/ }).first().click();
        await page.getByRole('button', { name: /Screen replacement/ }).first().click();
        await page.getByRole('button', { name: 'Continue', exact: true }).click();

        await expect(page.getByRole('heading', { name: 'How should we repair it?' })).toBeVisible();
        await page.getByRole('radio', { name: /doorstep/i }).first().check();
        await page.getByRole('button', { name: 'Continue', exact: true }).click();

        await page.locator('#pincode').fill('560038');
        await page.getByRole('button', { name: 'Check' }).click();
        await expect(page.getByText('We serve this pincode')).toBeVisible();
        await page.locator('#address1').fill('12, 5th Cross, Indiranagar');
        await page.getByRole('button', { name: 'Continue', exact: true }).click();

        await page.getByRole('radio').first().check({ force: true });
        await page.getByRole('button', { name: 'Continue', exact: true }).click();

        await page.locator('#name').fill('E2E Booking');
        await page.locator('#phone').fill('9876543211');
        await page.getByRole('button', { name: 'Send OTP' }).click();
        await expect(page.locator('#otp')).toBeVisible();
        await page.locator('#otp').fill('123456');
        await page.locator('#notes').fill('Screen flickers when the lid moves.');
        await page.getByRole('button', { name: 'Confirm booking' }).click();

        await expect(page.getByRole('heading', { name: 'Booking confirmed' })).toBeVisible();
        const code = (await page.locator('text=/RPR-\\d+/').first().innerText()).trim();
        expect(code).toMatch(/^RPR-/);
        await shot(page, testInfo, '12-repair-confirmed');

        await page.getByRole('link', { name: 'Track my repair' }).click();
        await expect(page.getByRole('heading', { name: code })).toBeVisible();
        await expect(page.getByText('Timeline')).toBeVisible();
        await shot(page, testInfo, '13-repair-track');
    });

    test('customer approves a pending repair quote', async ({ page }, testInfo) => {
        await loginCustomer(page);
        await page.goto('/account/repairs');

        const quoted = page.locator('a.card', { hasText: 'Quote Sent' }).first();
        await expect(quoted).toBeVisible();
        await quoted.click();

        await page.getByRole('link', { name: 'Review & approve quote' }).click();
        await expect(page.getByRole('heading', { name: 'Your repair quote' })).toBeVisible();
        await shot(page, testInfo, '14-quote-approval');

        await page.getByRole('button', { name: 'Approve & start repair' }).click();
        await expect(page.getByText(/approved/i).first()).toBeVisible();
    });

    test('shop: filter, sort, wishlist, compare, coupon, COD checkout and invoice', async ({ page }, testInfo) => {
        await loginCustomer(page);
        await clearCart(page);

        await page.goto('/laptops');
        await page.locator('#f-brand').selectOption('acer');
        await expect(page.locator('#f-sort')).toBeVisible();
        await page.locator('#f-sort').selectOption('price_asc');
        await page.waitForLoadState('networkidle');
        await shot(page, testInfo, '15-shop-filtered');

        const firstProduct = page.locator('article.card h3 a').first();
        await expect(firstProduct).toBeVisible();
        await firstProduct.click();
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();

        await page.getByRole('button', { name: 'Save' }).click();
        await page.waitForLoadState('networkidle');
        await page.getByRole('button', { name: 'Compare' }).click();
        await page.waitForLoadState('networkidle');
        await shot(page, testInfo, '16-product-detail');

        await page.getByRole('button', { name: 'Add to cart' }).first().click();
        await page.waitForLoadState('networkidle');

        await page.goto('/cart');
        await expect(page.getByRole('heading', { name: 'Your cart' })).toBeVisible();
        await page.locator('#coupon').fill('SAVE5');
        await page.getByRole('button', { name: 'Apply' }).click();
        await expect(page.getByText('Coupon SAVE5 applied')).toBeVisible();
        await shot(page, testInfo, '17-cart');

        await page.getByRole('link', { name: 'Proceed to checkout' }).click();
        await expect(page.getByRole('heading', { name: 'Checkout' })).toBeVisible();

        if (await page.locator('#c-line1').isVisible()) {
            await page.locator('#c-line1').fill('12, 5th Cross');
            await page.locator('#c-pincode').fill('560038');
        }
        await page.getByRole('radio', { name: /Cash on delivery/i }).check();
        await page.getByRole('button', { name: 'Place order' }).click();

        await expect(page.getByRole('heading', { name: /Thank you/ })).toBeVisible();
        await shot(page, testInfo, '18-order-confirmed');

        await page.getByRole('link', { name: 'View order' }).click();
        await expect(page.getByRole('heading', { name: /ORD-/ })).toBeVisible();

        const download = page.waitForEvent('download');
        await page.getByRole('link', { name: 'Download invoice' }).click();
        const file = await download;
        expect(file.suggestedFilename()).toMatch(/\.pdf$/);
    });

    test('wishlist and compare pages list the saved product', async ({ page }, testInfo) => {
        await loginCustomer(page);
        await page.goto('/laptops/acer-aspire-5');
        await page.getByRole('button', { name: 'Save' }).click();
        await page.waitForLoadState('networkidle');

        await page.goto('/account/wishlist');
        await expect(page.locator('main a[href*="/laptops/acer-aspire-5"]').first()).toBeVisible();
        await shot(page, testInfo, '19-wishlist');

        await page.goto('/compare');
        await expect(page.locator('h1').first()).toBeVisible();
    });

    test('buyback quote wizard requests a free pickup', async ({ page }, testInfo) => {
        await loginCustomer(page);
        await page.goto('/sell/quote');

        await page.getByRole('button', { name: 'Laptop', exact: true }).click();
        await page.getByRole('button', { name: 'Dell', exact: true }).click();
        await page.getByRole('button', { name: /Latitude 5420/ }).first().click();

        await expect(page.getByRole('heading', { name: 'Condition questionnaire' })).toBeVisible();
        const selects = page.locator('select[id^="q-"]');
        for (let i = 0; i < await selects.count(); i++) {
            await selects.nth(i).selectOption({ index: 1 });
        }
        await page.getByRole('button', { name: 'Continue', exact: true }).click();

        await page.locator('#s-name').fill('E2E Seller');
        await page.locator('#s-phone').fill('9876543212');
        await page.locator('#s-address').fill('9, Church Street');
        await page.locator('#s-pincode').fill('560001');
        await page.locator('#s-slot').selectOption({ index: 1 });
        await page.getByRole('button', { name: 'Request free pickup' }).click();

        await expect(page.getByRole('heading', { name: 'Pickup requested' })).toBeVisible();
        await shot(page, testInfo, '20-buyback-requested');
    });

    test('household scrap pickup wizard books a pickup with an estimate', async ({ page }, testInfo) => {
        await loginCustomer(page);
        await page.goto('/e-waste/schedule-pickup');

        const qty = page.locator('input[type="number"]').first();
        await qty.fill('5');
        await qty.blur();
        await expect(page.getByText('Estimated payout')).toBeVisible();
        await expect(page.locator('.text-3xl').filter({ hasText: '₹900' })).toBeVisible();

        await page.locator('#p-name').fill('E2E Scrap');
        await page.locator('#p-phone').fill('9876543213');
        await page.locator('#p-address').fill('44, Richmond Road');
        await page.locator('#p-pincode').fill('560025');
        await page.locator('#p-slot').selectOption({ index: 1 });
        await page.getByRole('button', { name: 'Confirm pickup' }).click();

        await expect(page.getByRole('heading', { name: 'Pickup scheduled' })).toBeVisible();
        await shot(page, testInfo, '21-scrap-booked');
    });

    test('business e-waste quote uploads an asset list', async ({ page }, testInfo) => {
        await page.goto('/e-waste/business');

        await page.locator('#b-company').fill('E2E Industries Pvt Ltd');
        await page.locator('#b-gstin').fill('29ABCDE1234F1Z5');
        await page.locator('#b-contact').fill('E2E Manager');
        await page.locator('#b-phone').fill('9876543214');
        await page.locator('#b-email').fill('it@e2e.example');
        await page.locator('#b-items').fill('40 laptops, 12 monitors');
        await page.locator('#b-qty').fill('~250 kg');
        await page.locator('#b-att').setInputFiles({
            name: 'asset-list.csv',
            mimeType: 'text/csv',
            buffer: Buffer.from('serial,model\nABC123,Dell 5420\n'),
        });
        await page.getByRole('checkbox', { name: /data-destruction/i }).check();
        await page.getByRole('button', { name: 'Request quote' }).click();

        await expect(page.getByText(/quotation|quote/i).first()).toBeVisible();
    });

    test('rewards, referral sharing, data export and deletion request work', async ({ page }, testInfo) => {
        await loginCustomer(page);

        await page.goto('/account/referrals');
        await expect(page.getByText(/referral|points/i).first()).toBeVisible();
        await shot(page, testInfo, '22-referrals');

        const exportResponse = await page.request.get('/account/data-export');
        expect(exportResponse.status()).toBe(200);
        expect(exportResponse.headers()['content-disposition'] ?? '').toContain('.json');

        await page.goto('/account/profile');
        page.once('dialog', (dialog) => dialog.accept());
        await page.getByRole('button', { name: /deletion/i }).click();
        await expect(page.getByText(/Deletion requested/i)).toBeVisible();
    });

    test('language switch persists across account pages', async ({ page }) => {
        await loginCustomer(page);
        await page.locator('a[href$="/language/hi"]').first().click();
        await page.waitForLoadState('networkidle');
        await expect(page.locator('html')).toHaveAttribute('lang', 'hi');

        await page.goto('/account/orders');
        await expect(page.locator('html')).toHaveAttribute('lang', 'hi');
        await expect(page.locator('a[href$="/language/en"]').first()).toBeVisible();
    });
});
