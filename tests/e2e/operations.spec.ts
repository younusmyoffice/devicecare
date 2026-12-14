import { expect, test, type Page } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { loginStaff, shot } from './helpers';

/**
 * Writes in the Filament panels: product lifecycle, coupons, repair hand-over,
 * refunds, technician close-out, agent weighing/payout, buyback re-quote and
 * store-manager stock adjustments. One login per staff role keeps the Filament
 * login rate limiter happy while still exercising a real staff session.
 */

const dialog = (page: Page) => page.locator('.fi-modal-open .fi-modal-window');

async function openTableAction(page: Page, row: ReturnType<Page['locator']>, name: string) {
    await row.getByRole('button', { name, exact: true }).click();
    await expect(dialog(page)).toBeVisible();
}

async function submitDialog(page: Page) {
    await dialog(page).getByRole('button', { name: /^(Submit|Confirm)$/ }).click();
}

/** Filament's searchable select: press the trigger, then pick the option. */
async function pickSelectOption(page: Page, label: string, option: string) {
    await dialog(page).getByRole('button', { name: label }).click();
    await page.getByRole('option', { name: option, exact: true }).click();
}

/**
 * The seeded repair jobs are all assigned already; when this spec runs on its
 * own we first create an unassigned booking through the real storefront wizard.
 */
async function createBooking(page: Page) {
    await page.goto('/repair/book');
    await page.getByRole('button', { name: /^Laptop/ }).first().click();
    await page.getByRole('button', { name: 'Dell', exact: true }).click();
    await page.getByRole('button', { name: /Latitude/ }).first().click();
    await page.getByRole('button', { name: /Screen replacement/ }).first().click();
    await page.getByRole('button', { name: 'Continue', exact: true }).click();
    await page.getByRole('radio', { name: /doorstep/i }).first().check();
    await page.getByRole('button', { name: 'Continue', exact: true }).click();
    await page.locator('#pincode').fill('560038');
    await page.getByRole('button', { name: 'Check' }).click();
    await page.locator('#address1').fill('12, 5th Cross, Indiranagar');
    await page.getByRole('button', { name: 'Continue', exact: true }).click();
    await page.getByRole('radio').first().check({ force: true });
    await page.getByRole('button', { name: 'Continue', exact: true }).click();
    await page.locator('#name').fill('Ops Booking');
    await page.locator('#phone').fill('9876543213');
    await page.getByRole('button', { name: 'Send OTP' }).click();
    await page.locator('#otp').fill('123456');
    await page.getByRole('button', { name: 'Confirm booking' }).click();
    await expect(page.getByRole('heading', { name: 'Booking confirmed' })).toBeVisible();
}

test.describe('Admin operations', () => {
    test('create, edit and deactivate a product; create a coupon', async ({ page }, testInfo) => {
        test.setTimeout(240_000);
        await loginStaff(page, 'admin', 'admin');

        await page.goto('/admin/products/create');
        await page.locator('#form\\.slug').fill('e2e-flow-laptop');
        await page.locator('#form\\.title').fill('E2E Flow Laptop');
        await page.locator('#form\\.condition_type').selectOption('refurbished');
        await page.locator('#form\\.grade').selectOption('a');
        await page.locator('#form\\.warranty_months').fill('6');
        await page.locator('#form\\.price').fill('24999');
        await page.locator('#form\\.stock_qty').fill('3');
        const active = page.getByRole('switch', { name: /Is active/ });
        if (!(await active.isChecked())) await active.click();
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await page.waitForURL(/\/admin\/products\/[^/]+\/edit/, { timeout: 30_000 });
        await expect(page.locator('#form\\.title')).toHaveValue('E2E Flow Laptop');

        await page.locator('#form\\.price').fill('23999');
        await page.getByRole('button', { name: 'Save changes' }).click();
        await expect(page.getByText('Saved').first()).toBeVisible();
        await page.reload();
        await expect(page.locator('#form\\.price')).toHaveValue('23999');

        await active.click();
        await page.getByRole('button', { name: 'Save changes' }).click();
        await expect(page.getByText('Saved').first()).toBeVisible();
        await page.reload();
        await expect(page.getByRole('switch', { name: /Is active/ })).not.toBeChecked();
        await shot(page, testInfo, '60-admin-product-deactivated');

        await page.goto('/admin/coupons/create');
        await page.locator('#form\\.code').fill('E2EFLOW10');
        await page.locator('#form\\.value').fill('10');
        await page.locator('#form\\.min_order').fill('1000');
        await page.locator('#form\\.used_count').fill('0');
        const couponActive = page.getByRole('switch', { name: /Is active/ });
        if (!(await couponActive.isChecked())) await couponActive.click();
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await page.waitForURL(/\/admin\/coupons\/\d+\/edit/, { timeout: 30_000 });
        await expect(page.locator('#form\\.code')).toHaveValue('E2EFLOW10');
        await shot(page, testInfo, '61-admin-coupon-created');
    });

    test('assign a technician, hand over a ready repair and refund a paid order', async ({ page }, testInfo) => {
        test.setTimeout(240_000);
        await loginStaff(page, 'admin', 'admin');

        await page.goto('/admin/repair-jobs');
        if ((await page.locator('table tbody tr', { hasText: 'booked' }).count()) === 0) {
            await createBooking(page);
            await page.goto('/admin/repair-jobs');
        }
        const booked = page.locator('table tbody tr', { hasText: 'booked' }).first();
        await openTableAction(page, booked, 'Assign');
        await pickSelectOption(page, 'Technician', 'Ravi Kumar');
        await submitDialog(page);
        await expect(page.getByText('Technician assigned').first()).toBeVisible();
        await expect(page.locator('table tbody tr', { hasText: 'technician_assigned' })).toHaveCount(2);

        const ready = page.locator('table tbody tr', { hasText: 'ready' }).first();
        await openTableAction(page, ready, 'Deliver');
        await dialog(page).getByLabel('Customer hand-over code').fill('654321');
        await submitDialog(page);
        await expect(page.getByText('Device delivered').first()).toBeVisible();
        await expect(page.locator('table tbody tr', { hasText: 'delivered' })).toHaveCount(1);
        await shot(page, testInfo, '62-admin-repair-delivered');

        execFileSync('./bin/php', ['tests/e2e/fixtures/order-scenarios.php', '--seeded-refund'], {
            env: { ...process.env, DB_CONNECTION: 'mysql', DB_DATABASE: process.env.MDS_ISOLATED === '1' ? 'mydeviceservice_e2e' : 'devicecare_e2e', APP_ENV: 'testing' },
        });
        await page.goto('/admin/orders');
        const refund = page.locator('table tbody tr').filter({ has: page.getByRole('button', { name: 'Refund' }) }).first();
        await openTableAction(page, refund, 'Refund');
        await expect(dialog(page).getByLabel('Refund amount (paise)')).toHaveValue(/^[1-9]\d*$/);
        await dialog(page).getByLabel('Reason').fill('Approved full refund for the test order');
        await submitDialog(page);
        await expect(page.getByText('Refund initiated').first()).toBeVisible();
        await page.reload();
        await expect(page.getByText('refunded').first()).toBeVisible();
        await shot(page, testInfo, '63-admin-order-refunded');
    });
});

test.describe('Technician close-out', () => {
    test('updates a job status and uploads a before/after photo', async ({ page }, testInfo) => {
        test.setTimeout(180_000);
        await loginStaff(page, 'technician', 'technician');
        await page.goto('/technician/repair-jobs');

        const job = page.locator('table tbody tr').first();
        await openTableAction(page, job, 'Update status');
        await dialog(page).getByLabel('New status').selectOption({ label: 'Diagnosed' });
        await dialog(page).getByLabel('Note').fill('E2E: diagnosis complete, quote to follow.');
        await submitDialog(page);
        await expect(page.getByText('Repair status updated').first()).toBeVisible();

        const owned = page.locator('table tbody tr', { hasText: 'diagnosed' }).first();
        await openTableAction(page, owned, 'Photos');
        await dialog(page).locator('input[type="file"]').first().setInputFiles(path.resolve('tests/e2e/fixtures/frame-damage.png'));
        await expect(dialog(page).getByText('frame-damage.png').first()).toBeVisible();
        await submitDialog(page);
        await expect(page.getByText('Photos attached').first()).toBeVisible();
        await shot(page, testInfo, '64-technician-photo-uploaded');
    });
});

test.describe('Pickup agent close-out', () => {
    test('weighs and pays a scrap pickup, then re-quotes a buyback', async ({ page }, testInfo) => {
        test.setTimeout(180_000);
        await loginStaff(page, 'agent', 'agent');

        await page.goto('/agent/scrap-pickups');
        const pickup = page.locator('table tbody tr').first();
        await openTableAction(page, pickup, 'Weigh & pay');
        const qty = dialog(page).locator('input[type="number"]').first();
        await qty.fill('1.5');
        await dialog(page).getByLabel('UPI / cheque reference').fill('e2e-scrap-ref');
        await submitDialog(page);
        await expect(page.getByText('Pickup weighed and paid').first()).toBeVisible();
        await page.reload();
        await expect(page.locator('table tbody tr').first()).toContainText('paid');
        await shot(page, testInfo, '65-agent-scrap-paid');

        await page.goto('/agent/buyback-requests');
        const request = page.locator('table tbody tr').first();
        await openTableAction(page, request, 'Final offer');
        await dialog(page).getByLabel('Final offer (₹)').fill('8500');
        await dialog(page).getByLabel('Inspection notes').fill('E2E: battery health 82%, no panel damage.');
        await submitDialog(page);
        await expect(page.getByText('Final offer recorded').first()).toBeVisible();
        await page.reload();
        await expect(page.locator('table tbody tr').first()).toContainText('offer_final');
        await shot(page, testInfo, '66-agent-buyback-final-offer');
    });
});

test.describe('Store manager operations', () => {
    test('adds a part, records a stock adjustment and reads an order', async ({ page }, testInfo) => {
        test.setTimeout(180_000);
        await loginStaff(page, 'store', 'admin');

        await page.goto('/admin/parts/create');
        await page.locator('#form\\.name').fill('E2E Keyboard');
        await page.locator('#form\\.sku').fill('E2E-KB-01');
        await page.locator('#form\\.stock').fill('10');
        await page.locator('#form\\.min_stock').fill('2');
        await page.locator('#form\\.cost').fill('900');
        await page.locator('#form\\.price').fill('1400');
        const active = page.getByRole('switch', { name: /Is active/ });
        if (!(await active.isChecked())) await active.click();
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await page.waitForURL(/\/admin\/parts\/\d+\/edit/, { timeout: 30_000 });

        await page.goto('/admin/stock-movements/create');
        await page.getByRole('button', { name: 'Part' }).click();
        await page.getByRole('option', { name: 'E2E Keyboard', exact: true }).click();
        await page.locator('#form\\.type').fill('in');
        await page.locator('#form\\.qty').fill('5');
        await page.locator('#form\\.unit_cost').fill('900');
        await page.locator('#form\\.note').fill('E2E stock adjustment');
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await page.waitForURL(/\/admin\/stock-movements\/\d+\/edit/, { timeout: 30_000 });
        await expect(page.locator('#form\\.qty')).toHaveValue('5');
        await shot(page, testInfo, '67-store-stock-movement');

        await page.goto('/admin/orders');
        const orderRow = page.locator('table tbody tr').first();
        await expect(orderRow).toContainText('ORD-260001');
        await expect(orderRow).toContainText('delivered');
        await shot(page, testInfo, '68-store-orders');

        const users = await page.goto('/admin/users');
        expect(users?.status()).toBe(403);
    });
});
