import { expect, type Page, type TestInfo } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import path from 'node:path';

export const CUSTOMER_PHONE = '9000000004';
export const STAFF = {
    support: { email: 'support-agent@example.test', password: 'password' },
    admin: { email: 'admin@devicecare.in', password: 'password' },
    technician: { email: 'technician@devicecare.in', password: 'password' },
    agent: { email: 'agent@devicecare.in', password: 'password' },
    store: { email: 'store@devicecare.in', password: 'password' },
};

export function projectName(testInfo: TestInfo): string {
    return testInfo.project.name;
}

/** Customer OTP login through the real form. */
export async function loginCustomer(page: Page, phone = CUSTOMER_PHONE) {
    await page.goto('/login');
    await page.locator('#phone').fill(phone);
    await page.getByRole('button', { name: 'Send OTP' }).click();
    await page.locator('#otp').waitFor({ state: 'visible' });
    await page.locator('#otp').fill('123456');
    await page.getByRole('button', { name: /Verify/ }).click();
    await page.waitForLoadState('networkidle');
    await expect(page).not.toHaveURL(/\/login/);
}

/** Empties the signed-in customer's cart so specs do not inherit each other's items. */
export async function clearCart(page: Page) {
    await page.goto('/cart');
    const remove = page.getByRole('button', { name: 'Remove' });
    for (let i = 0; i < 10 && (await remove.count()) > 0; i++) {
        await remove.first().click();
        await page.waitForLoadState('networkidle');
    }
}

/** Filament panel login (email + password) for admin, technician or agent. */
// One serial Playwright worker shares Filament's five logins per minute per IP.
// Pace real form submissions across panels, without changing server throttles.
const staffSubmissions: number[] = [];

export async function loginStaff(page: Page, who: keyof typeof STAFF, panel: 'admin' | 'technician' | 'agent') {
    await page.goto(`/${panel}/login`);
    await page.getByRole('textbox', { name: /Email address/ }).fill(STAFF[who].email);
    await page.getByRole('textbox', { name: /^Password/ }).fill(STAFF[who].password);
    if (staffSubmissions.length >= 5) {
        const remaining = staffSubmissions.shift()! + 61_000 - Date.now();
        if (remaining > 0) await new Promise(resolve => setTimeout(resolve, remaining));
    }
    staffSubmissions.push(Date.now());
    await page.getByRole('button', { name: /sign in/i }).click();
    await page.waitForURL((url) => !url.pathname.endsWith(`/${panel}/login`), { timeout: 30_000 });
    await page.waitForLoadState('networkidle');
}

/** Opens the mobile navigation drawer when the desktop nav is hidden. */
export async function openMenu(page: Page) {
    const burger = page.getByRole('button', { name: 'Toggle menu' });
    if (await burger.isVisible()) {
        await burger.click();
    }
}

/** Full-page screenshot into storage/e2e-screens/<project>/<name>.png. */
export async function shot(page: Page, testInfo: TestInfo, name: string) {
    const dir = path.join('storage', 'e2e-screens', projectName(testInfo));
    mkdirSync(dir, { recursive: true });
    await page.screenshot({ path: path.join(dir, `${name}.png`), fullPage: true });
}

/** Asserts the page did not produce a horizontal scrollbar (mobile layout guard). */
export async function expectNoHorizontalScroll(page: Page) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow, 'page should not scroll horizontally').toBeLessThanOrEqual(2);
}

/** Visible inline validation errors are styled with .error in this project. */
export async function expectInlineError(page: Page, text: string | RegExp) {
    await expect(page.locator('.error, [role="alert"]').filter({ hasText: text }).first()).toBeVisible();
}
