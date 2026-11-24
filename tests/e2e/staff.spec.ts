import { expect, test, type Page } from '@playwright/test';
import { loginStaff, shot } from './helpers';

/** Filament resource folders → default kebab-case slugs (e.g. RepairJobs → repair-jobs). */
const ADMIN_RESOURCES = [
    'AmcContracts', 'AmcPlans', 'Areas', 'Banners', 'Brands', 'BusinessQuotes', 'BuybackBasePrices',
    'BuybackQuestionOptions', 'BuybackQuestions', 'BuybackRequests', 'Certificates', 'Cities',
    'ContactMessages', 'Coupons', 'DeviceCategories', 'DeviceModels', 'Enquiries', 'Faqs',
    'InventoryUnits', 'Invoices', 'NewsletterSubscribers', 'NotificationLogs', 'NotificationTemplates',
    'Orders', 'Pages', 'PartnerApplications', 'Parts', 'Payments', 'Payouts', 'Pincodes',
    'PostCategories', 'Posts', 'ProductUnits', 'Products', 'Purchases', 'RepairJobs', 'Reviews',
    'RewardTransactions', 'ScrapItems', 'ScrapPickups', 'ScrapRates', 'ServicePrices', 'Services',
    'Settings', 'StockMovements', 'Suppliers', 'Testimonials', 'TimeSlots', 'Users', 'WarrantyClaims',
].map((name) => name.replace(/([a-z0-9])([A-Z])/g, '$1-$2').toLowerCase());

const ADMIN_PAGES = ['branding-settings', 'bulk-data', 'bulk-media', 'payment-settings', 'reports'];

async function expectHealthy(page: Page) {
    await expect(page.locator('body')).not.toContainText(/Server Error|Whoops|Internal Server Error|SQLSTATE|Undefined (variable|array key)/);
}

test.describe('Admin panel', () => {
    test('dashboard, every resource list, create form and custom page load', async ({ page }, testInfo) => {
        test.setTimeout(600_000);
        await loginStaff(page, 'admin', 'admin');
        await expectHealthy(page);
        await shot(page, testInfo, '30-admin-dashboard');

        for (const slug of ADMIN_RESOURCES) {
            const res = await page.goto(`/admin/${slug}`);
            expect(res?.status(), `/admin/${slug}`).toBeLessThan(400);
            await expectHealthy(page);
        }
        for (const slug of ADMIN_PAGES) {
            const res = await page.goto(`/admin/${slug}`);
            expect(res?.status(), `/admin/${slug}`).toBeLessThan(400);
            await expectHealthy(page);
            await shot(page, testInfo, `31-admin-${slug}`);
        }

        await page.goto('/admin/repair-jobs');
        await shot(page, testInfo, '32-admin-repair-jobs');
        const res = await page.goto('/admin/products/create');
        expect(res?.status()).toBeLessThan(400);
        await shot(page, testInfo, '33-admin-product-create');
    });

    test('admin can open a repair job and an order record', async ({ page }) => {
        await loginStaff(page, 'admin', 'admin');
        for (const slug of ['repair-jobs', 'orders', 'scrap-pickups', 'buyback-requests']) {
            await page.goto(`/admin/${slug}`);
            const row = page.locator('table tbody tr a[href*="/admin/' + slug + '/"]').first();
            if (await row.count()) {
                await row.click();
                await page.waitForLoadState('networkidle');
                await expectHealthy(page);
                expect(page.url()).toContain(`/admin/${slug}/`);
            }
        }
    });

    test('bulk data page offers templates for import', async ({ page }) => {
        await loginStaff(page, 'admin', 'admin');
        await page.goto('/admin/bulk-data');
        await expect(page.getByText(/template/i).first()).toBeVisible();
    });
});

test.describe('Technician panel', () => {
    test('sees assigned jobs and can open one', async ({ page }, testInfo) => {
        await loginStaff(page, 'technician', 'technician');
        await expectHealthy(page);
        await shot(page, testInfo, '40-technician-dashboard');

        for (const slug of ['repair-jobs', 'amc-visits', 'parts']) {
            const res = await page.goto(`/technician/${slug}`);
            expect(res?.status(), slug).toBeLessThan(400);
            await expectHealthy(page);
        }
        await page.goto('/technician/repair-jobs');
        await shot(page, testInfo, '41-technician-jobs');
        const row = page.locator('table tbody tr a[href*="/technician/repair-jobs/"]').first();
        if (await row.count()) {
            await row.click();
            await page.waitForLoadState('networkidle');
            await expectHealthy(page);
            await shot(page, testInfo, '42-technician-job');
        }
    });

    test('cannot open the admin panel', async ({ page }) => {
        await loginStaff(page, 'technician', 'technician');
        const res = await page.goto('/admin');
        expect([403, 404]).toContain(res?.status());
    });
});

test.describe('Pickup agent panel', () => {
    test('sees pickups and buyback inspections', async ({ page }, testInfo) => {
        await loginStaff(page, 'agent', 'agent');
        await expectHealthy(page);
        await shot(page, testInfo, '50-agent-dashboard');

        for (const slug of ['scrap-pickups', 'buyback-requests']) {
            const res = await page.goto(`/agent/${slug}`);
            expect(res?.status(), slug).toBeLessThan(400);
            await expectHealthy(page);
            await shot(page, testInfo, `51-agent-${slug}`);
            const row = page.locator(`table tbody tr a[href*="/agent/${slug}/"]`).first();
            if (await row.count()) {
                await row.click();
                await page.waitForLoadState('networkidle');
                await expectHealthy(page);
            }
        }
    });

    test('cannot open the technician or admin panel', async ({ page }) => {
        await loginStaff(page, 'agent', 'agent');
        for (const panel of ['/admin', '/technician']) {
            const res = await page.goto(panel);
            expect([403, 404]).toContain(res?.status());
        }
    });
});
