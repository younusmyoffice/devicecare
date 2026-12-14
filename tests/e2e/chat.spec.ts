import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { CUSTOMER_PHONE, loginCustomer } from './helpers';

const seedYear = String(new Date().getFullYear()).slice(-2);
const repairCode = `RPR-${seedYear}0002`;
const orderCode = `ORD-${seedYear}0001`;

async function openChat(page: Page) {
    await page.getByRole('button', { name: 'Support' }).click();
    const chat = page.frameLocator('#support-dialog iframe');
    await expect(chat.getByRole('heading', { name: 'Support' })).toBeVisible();
    return chat;
}

test('opens chat on demand, checks a catalog price and hands off', async ({ page }) => {
    const requests: string[] = [];
    page.on('request', request => requests.push(new URL(request.url()).pathname));
    await page.goto('/');
    expect(requests).not.toContain('/support/chat');
    const chat = await openChat(page);
    const violations = (await new AxeBuilder({ page }).include('#support-dialog').analyze()).violations;
    expect(violations.filter(v => v.impact === 'serious' || v.impact === 'critical')).toEqual([]);
    await chat.getByLabel('Message', { exact: true }).fill('Laptop price');
    await chat.getByRole('button', { name: 'Send', exact: true }).click();
    await expect(chat.getByRole('log').getByRole('link').first()).toHaveAttribute('href', /\/laptops\//);
    await chat.getByRole('button', { name: 'Talk to a person' }).click();
    await expect(chat.getByText(/Your ticket TKT-/)).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#support-dialog')).not.toBeVisible();
});

test('verifies a guest phone before tracking a repair', async ({ page }) => {
    await page.goto('/');
    const chat = await openChat(page);
    await chat.getByText('Verify phone for tracking').click();
    await chat.getByLabel('Mobile number').fill(CUSTOMER_PHONE);
    await chat.getByRole('button', { name: 'Send verification code' }).click();
    await expect(chat.getByText('Enter the verification code.')).toBeVisible();
    await chat.getByLabel('Verification code', { exact: true }).fill('123456');
    await chat.getByRole('button', { name: 'Verify', exact: true }).click();
    await expect(chat.getByText('Phone verified.')).toBeVisible();
    await chat.getByLabel('Message', { exact: true }).fill(`Track ${repairCode}`);
    await chat.getByRole('button', { name: 'Send', exact: true }).click();
    await expect(chat.getByRole('log').locator('article').last()).toContainText(/quote_sent|approved/);
});

test('tracks an order from the customer account and saves the transcript', async ({ page }) => {
    await loginCustomer(page);
    const chat = await openChat(page);
    await chat.getByLabel('Message', { exact: true }).fill(`Track ${orderCode}`);
    await chat.getByRole('button', { name: 'Send', exact: true }).click();
    await expect(chat.getByRole('log').locator('article').last()).toContainText(/placed|confirmed|shipped|delivered/);
    await page.goto('/account/chats');
    await page.getByRole('link', {name: /Support ·/}).first().click();
    await expect(page.locator('article').nth(-2)).toContainText(`Track ${orderCode}`);
});

test('a slow Livewire download cannot erase the first chat message', async ({ page }) => {
    let release!: () => void;
    const blocked = new Promise<void>(resolve => { release = resolve; });
    await page.goto('/');
    await page.route(/livewire.*\.js/, async route => {
        if (route.request().frame().url().includes('/support/chat')) await blocked;
        await route.continue();
    });
    await page.getByRole('button', { name: 'Support' }).click();
    const frame = page.frameLocator('#support-dialog iframe');
    const input = frame.locator('#chat-message');
    try {
        await expect(input).toBeAttached();
        await expect(input).toBeHidden();
    } finally {
        release();
    }
    await input.fill('First message');
    await frame.getByRole('button', { name: 'Send', exact: true }).click();
    await expect(frame.getByRole('log')).toContainText('First message');
});

test('uses Hindi in chat', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('link', { name: 'हिं' }).click();
    await page.getByRole('button', { name: 'सहायता' }).click();
    const chat = page.frameLocator('#support-dialog iframe');
    await chat.getByLabel('संदेश').fill('नमस्ते');
    await expect(chat.getByLabel('संदेश')).toHaveValue('नमस्ते');
    await chat.getByRole('button', { name: 'भेजें', exact: true }).click();
    await expect(chat.getByRole('log')).toContainText('आपकी क्या सहायता');
});

test('resumes a guest chat after navigation and isolates a fresh browser session', async ({ page, browser }, testInfo) => {
    await page.goto('/');
    let chat = await openChat(page);
    if (testInfo.project.name === 'mobile') {
        const bounds = await page.getByRole('dialog', { name: 'Support', exact: true }).boundingBox();
        expect(bounds).toEqual({ x: 0, y: 0, ...page.viewportSize() });
    }
    await chat.getByLabel('Message', { exact: true }).fill('My guest chat');
    await chat.getByRole('button', { name: 'Send', exact: true }).click();
    await chat.getByRole('button', { name: 'Unhelpful', exact: true }).click();
    await expect(chat.getByRole('button', { name: 'Unhelpful', exact: true })).toHaveAttribute('aria-pressed', 'true');
    await page.goto('/faq');
    chat = await openChat(page);
    await expect(chat.getByRole('log')).toContainText('My guest chat');
    await expect(chat.getByRole('button', { name: 'Unhelpful', exact: true })).toHaveAttribute('aria-pressed', 'true');
    const other = await browser.newContext({ baseURL: testInfo.project.use.baseURL });
    try {
        const otherPage = await other.newPage();
        await otherPage.goto('/');
        await expect((await openChat(otherPage)).getByRole('log')).toBeEmpty();
    } finally {
        await other.close();
    }
    await chat.getByText('End and rate chat').click();
    await chat.getByRole('button', { name: '4 / 5' }).click();
    await expect(chat.getByLabel('Message', { exact: true })).toHaveCount(0);
});

