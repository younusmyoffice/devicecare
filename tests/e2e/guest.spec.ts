import { test, expect } from '@playwright/test';
import { expectNoHorizontalScroll, openMenu, shot } from './helpers';

test.describe('Guest storefront', () => {
    test('home page renders the full storefront and installs as an app', async ({ page }, testInfo) => {
        await page.goto('/');

        await expect(page.getByRole('heading', { level: 1 }).first()).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Install our app' })).toBeVisible();
        await expect(page.locator('link[rel="manifest"]')).toHaveCount(1);
        await expect(page.getByRole('heading', { name: 'Repair what you own' })).toBeVisible();

        await expectNoHorizontalScroll(page);
        await shot(page, testInfo, '01-home');
    });

    test('city picker switches the service city', async ({ page }) => {
        await page.goto('/');
        await page.locator('#city-picker').selectOption('mumbai');
        await page.waitForLoadState('networkidle');

        await expect(page.locator('#city-picker')).toHaveValue('mumbai');
    });

    test('every header menu link opens a working page', async ({ page }, testInfo) => {
        const links = [
            ['Repair', '/repair'],
            ['Buy Laptops', '/laptops'],
            ['Sell Device', '/sell'],
            ['Scrap Rates', '/scrap-rates'],
            ['Business', '/business'],
            ['Blog', '/blog'],
        ];

        for (const [label, path] of links) {
            await page.goto('/');
            await openMenu(page);
            await page.locator(`header a[href$="${path}"]:visible, nav a[href$="${path}"]:visible`).first().click();
            await expect(page).toHaveURL(new RegExp(path.replace('/', '\\/')));
            await expect(page.locator('h1').first()).toBeVisible();
            await shot(page, testInfo, `02-menu-${path.replaceAll('/', '-')}`);
        }
    });

    test('product search filters the catalogue', async ({ page }) => {
        await page.goto('/laptops');
        await expect(page.locator('#f-q')).toBeVisible();
        await page.locator('#f-q').fill('MacBook');
        await page.waitForLoadState('networkidle');

        await expect(page).toHaveURL(/q=MacBook/i);
        await expect(page.getByText(/laptops listed/i)).toBeVisible();
        const titles = page.locator('article h3');
        await expect(titles.first()).toContainText(/MacBook/i);
        for (const title of await titles.allTextContents()) {
            expect(title).toMatch(/MacBook/i);
        }
    });

    test('scrap rate card shows city rates', async ({ page }, testInfo) => {
        await page.goto('/scrap-rates');

        await expect(page.getByRole('heading', { name: 'Scrap rate card' })).toBeVisible();
        await expect(page.locator('table')).not.toHaveCount(0);
        await expect(page.locator('text=/₹[\\d,]+/').first()).toBeVisible();
        await shot(page, testInfo, '03-scrap-rates');
    });

    test('customer can track a booking with code and phone', async ({ page }, testInfo) => {
        await page.goto('/track');
        await page.locator('#t-code').fill('RPR-260001');
        await page.locator('#t-phone').fill('9000000004');
        await page.getByRole('button', { name: 'Track', exact: true }).click();
        await page.waitForLoadState('networkidle');

        await expect(page.getByRole('heading', { name: 'RPR-260001' })).toBeVisible();
        await expect(page.getByText('Timeline')).toBeVisible();
        await expect(page.locator('ol li').first()).toBeVisible();
        await shot(page, testInfo, '04-track');
    });

    test('tracking refuses the wrong phone number', async ({ page }) => {
        await page.goto('/track');
        await page.locator('#t-code').fill('RPR-260001');
        await page.locator('#t-phone').fill('9111111111');
        await page.getByRole('button', { name: 'Track', exact: true }).click();
        await page.waitForLoadState('networkidle');

        await expect(page.locator('.error')).toContainText('does not match this booking');
        await expect(page.locator('#t-phone')).toBeVisible();
    });

    test('contact form validates and submits', async ({ page }) => {
        await page.goto('/contact');

        await page.getByRole('button', { name: 'Send message' }).click();
        await expect(page.locator('#c-name')).toBeFocused();

        await page.locator('#c-name').fill('E2E Tester');
        await page.locator('#c-phone').fill('9876501234');
        await page.locator('#c-email').fill('e2e@example.com');
        await page.locator('#c-subject').fill('Repair enquiry');
        await page.locator('#c-message').fill('My laptop hinge is broken. Can you quote?');
        await page.getByRole('button', { name: 'Send message' }).click();

        await expect(page.getByText('Thanks for reaching out.')).toBeVisible();
    });

    test('public content pages render', async ({ page }, testInfo) => {
        const pages = [
            ['/about', 'about'],
            ['/faq', 'faq'],
            ['/reviews', 'reviews'],
            ['/e-waste', 'ewaste'],
            ['/e-waste/household', 'ewaste-household'],
            ['/e-waste/business', 'ewaste-business'],
            ['/business', 'business'],
            ['/become-a-partner', 'partner'],
            ['/privacy-policy', 'privacy'],
            ['/terms', 'terms'],
        ];

        for (const [path, name] of pages) {
            const response = await page.goto(path);
            expect(response?.status(), `${path} should be 200`).toBe(200);
            await expect(page.locator('h1').first()).toBeVisible();
            await expectNoHorizontalScroll(page);
            await shot(page, testInfo, `05-page-${name}`);
        }
    });

    test('Hindi booking flow completes and tracks in Hindi', async ({ page }, testInfo) => {
        test.setTimeout(120_000);
        await page.goto('/');
        await page.getByRole('link', { name: 'हिं' }).click();
        await page.waitForLoadState('networkidle');

        await page.getByRole('button', { name: 'ठीक है' }).click();
        await expect(page.getByRole('dialog', { name: 'कुकी सहमति' })).toHaveCount(0);
        await page.goto('/repair/book');
        await expect(page.getByRole('heading', { name: 'आप क्या ठीक कराना चाहेंगे?' })).toBeVisible();
        await page.getByRole('button', { name: /^Laptop/ }).first().click();
        await page.getByRole('button', { name: 'Dell', exact: true }).click();
        await page.getByRole('button', { name: /Latitude/ }).first().click();
        await page.getByRole('button', { name: /Screen replacement/ }).first().click();
        await page.getByRole('button', { name: 'जारी रखें' }).click();

        await expect(page.getByRole('heading', { name: 'हम इसे कैसे ठीक करें?' })).toBeVisible();
        await page.getByRole('radio').first().check();
        await page.getByRole('button', { name: 'जारी रखें' }).click();

        await page.locator('#pincode').fill('560038');
        await page.getByRole('button', { name: 'जांचें' }).click();
        await page.locator('#address1').fill('12, 5th Cross, Indiranagar');
        await page.getByRole('button', { name: 'जारी रखें' }).click();

        const slot = page.locator('label').filter({ has: page.getByRole('radio') }).first();
        await slot.click();
        await expect(slot.getByRole('radio')).toBeChecked();
        await page.getByRole('button', { name: 'जारी रखें' }).click();

        await page.locator('#name').fill('Hindi E2E');
        await page.locator('#phone').fill('9876543212');
        await page.getByRole('button', { name: 'ओटीपी भेजें' }).click();
        await page.locator('#otp').fill('123456');
        await page.getByRole('button', { name: 'बुकिंग पक्की करें' }).click();

        await expect(page.getByRole('heading', { name: 'बुकिंग पक्की' })).toBeVisible();
        const code = (await page.locator('text=/RPR-\\d+/').first().innerText()).trim();
        expect(code).toMatch(/^RPR-/);
        await shot(page, testInfo, '06-hindi-booking');

        await page.getByRole('link', { name: 'मेरा रिपेयर ट्रैक करें' }).click();
        await expect(page.getByRole('heading', { name: code })).toBeVisible();
        await expect(page.getByText('टाइमलाइन')).toBeVisible();
    });

    test('language switcher translates the public site', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('link', { name: 'हिं' }).click();
        await page.waitForLoadState('networkidle');

        await expect(page.locator('html')).toHaveAttribute('lang', 'hi');
        await expect(page.getByRole('link', { name: 'Buy Laptops' })).toHaveCount(0);

        await page.locator('a[href$="/language/en"]').first().click();
        await page.waitForLoadState('networkidle');
        await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    });
});
