import { expect, test, type Page } from '@playwright/test';
import { createHmac } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { loginCustomer, loginStaff } from './helpers';

type Fixtures = { pending: string; pendingGateway: string; cancel: string; delivered: string; quote: string; warranty: string };
let records: Fixtures;

test.beforeAll(() => {
    const output = execFileSync('./bin/php', ['tests/e2e/fixtures/order-scenarios.php'], {
        encoding: 'utf8', env: { ...process.env, DB_CONNECTION: 'mysql', DB_DATABASE: process.env.MDS_ISOLATED === '1' ? 'mydeviceservice_e2e' : 'devicecare_e2e', APP_ENV: 'testing' },
    });
    records = JSON.parse(output.slice(output.indexOf('{')));
});

test('cashfree checkout rejects an unverified return, settles a signed webhook and cancels a pending order', async ({ browser, page }) => {
    await loginCustomer(page);
    await page.goto('/checkout/pay/' + records.pending);
    await expect(page.locator('script[src*="cashfree.com"]')).toHaveCount(0);
    await page.locator('#pay-now').click();
    await expect(page.getByText(/Payment is not complete yet/)).toBeVisible();
    await page.locator('#pay-now').click();
    await expect(page.getByText(/Payment is not complete yet/)).toBeVisible();

    const body = JSON.stringify({
        type: 'PAYMENT_SUCCESS_WEBHOOK',
        data: {
            order: { order_id: records.pendingGateway },
            payment: { cf_payment_id: 'cf_e2e_paid', payment_amount: 100.0 },
        },
    });
    const unsigned = await page.request.post('/webhooks/cashfree', { data: body });
    expect(unsigned.status()).toBe(400);
    await page.reload();
    await expect(page.locator('#pay-now')).toBeVisible();
    const webhook = await page.request.post('/webhooks/cashfree', {
        data: body,
        headers: {
            'Content-Type': 'application/json',
            'X-Webhook-Signature': createHmac('sha256', 'fake-secret').update(body).digest('hex'),
        },
    });
    expect(webhook.ok()).toBeTruthy();
    await page.goto('/checkout/pay/' + records.pending);
    await expect(page.getByRole('heading', { name: /Thank you/ })).toBeVisible();

    const staff = await browser.newPage();
    await loginStaff(staff, 'admin', 'admin');
    await orderAction(staff, records.cancel, 'Cancel order');
    await page.goto('/account/orders/' + records.cancel);
    await expect(page.getByText('Cancelled', { exact: true }).first()).toBeVisible();
    await staff.close();
});

async function orderAction(page: Page, code: string, label: string, fields?: (dialog: ReturnType<Page['locator']>) => Promise<void>) {
    await page.goto('/admin/orders');
    const search = page.locator('.fi-ta-search-field').getByRole('searchbox');
    await search.fill(code);
    await expect(page.locator('tbody tr')).toHaveCount(1);
    const row = page.locator('tbody tr').filter({ hasText: code }).first();
    await row.getByRole('button', { name: label, exact: true }).click();
    const dialog = page.locator('.fi-modal-open .fi-modal-window');
    if (fields) await fields(dialog);
    await dialog.getByRole('button', { name: /^(Submit|Confirm)$/ }).click();
    await expect(dialog).toHaveCount(0);
}

test('staff receive and inspect a customer return and settle two partial refunds', async ({ page, browser }) => {
    await loginCustomer(page);
    await page.goto('/account/orders/' + records.delivered);
    await page.getByRole('button', { name: 'Request return' }).click();
    const staff = await browser.newPage();
    await loginStaff(staff, 'admin', 'admin');
    await orderAction(staff, records.delivered, 'Approve return');
    await orderAction(staff, records.delivered, 'Receive return');
    await orderAction(staff, records.delivered, 'Inspect return', async dialog => {
        await dialog.getByLabel(/quantity passed/).fill('1');
    });
    for (const amount of [4000, 6000]) {
        await orderAction(staff, records.delivered, 'Refund', async dialog => {
            await dialog.getByLabel('Refund amount (paise)').fill(String(amount));
            await dialog.getByLabel('Reason').fill('Inspected customer return');
        });
        await page.reload();
        await expect(page.getByText(amount === 4000 ? /Partially refunded/i : /Razorpay.*Refunded/i).first()).toBeVisible();
    }
    await staff.close();
});

test('customer declines a repair quote, opens a warranty claim and purchases AMC', async ({ page }) => {
    await loginCustomer(page);
    await page.goto(records.quote);
    await page.getByRole('button', { name: 'Decline quote' }).click();
    await expect(page.getByText(/quote is closed|declined the quote/i).first()).toBeVisible();
    await page.goto('/account/repairs/' + records.warranty);
    await page.getByPlaceholder('Describe the issue').fill('Replacement display flickers during startup.');
    await page.getByRole('button', { name: 'Submit claim' }).click();
    await expect(page.getByText(/Warranty claim raised/i)).toBeVisible();
    await page.goto('/business/amc/essential-amc');
    await page.locator('#company').fill('mydeviceservice test customer');
    await page.getByRole('button', { name: /Confirm AMC/ }).click();
    await expect(page).toHaveURL(/\/account\/amc/);
    await expect(page.getByText(/is active until/i)).toBeVisible();
});
