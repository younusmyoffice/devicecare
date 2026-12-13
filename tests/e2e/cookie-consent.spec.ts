import { expect, test, type Page } from '@playwright/test';

const banner = (page: Page) => page.locator('#cookie-banner');

// First-visit state: no consent cookie.
test.use({ storageState: { cookies: [], origins: [] } });

test.describe('Cookie consent', () => {
    test('shows once, stores the choice for 12 months and stays hidden after reload', async ({ page }) => {
        await page.goto('/');

        await expect(banner(page)).toBeVisible();
        await expect(banner(page)).toHaveAttribute('role', 'dialog');
        await expect(page.getByRole('button', { name: 'Essential only' })).toBeVisible();

        await page.getByRole('button', { name: 'Accept all' }).click();
        await expect(banner(page)).toBeHidden();

        const cookie = (await page.context().cookies()).find((item) => item.name === 'cookie_consent');
        expect(cookie?.value).toBe('all');
        expect(cookie?.expires).toBeGreaterThan(Date.now() / 1000 + 330 * 24 * 3600);

        await page.reload();
        await expect(banner(page)).toBeHidden();
    });

    test('footer Cookie settings link reopens the banner', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('button', { name: 'Essential only' }).click();
        await expect(banner(page)).toBeHidden();

        await page.getByRole('button', { name: 'Cookie settings' }).click();
        await expect(banner(page)).toBeVisible();
        await expect(page.getByRole('button', { name: 'Accept all' })).toBeFocused();
    });

    test('essential-only blocks the optional-script gate', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('button', { name: 'Essential only' }).click();

        expect(await page.evaluate(() => (window as any).dcConsent.value())).toBe('essential');
        expect(await page.evaluate(() => (window as any).dcConsent.optionalAllowed())).toBe(false);
        expect(await page.evaluate(() => (window as any).dcConsent.loadOptionalScript('/optional-test.js'))).toBe(false);
        expect(await page.locator('script[src="/optional-test.js"]').count()).toBe(0);

        await page.getByRole('button', { name: 'Cookie settings' }).click();
        await page.getByRole('button', { name: 'Accept all' }).click();

        expect(await page.evaluate(() => (window as any).dcConsent.optionalAllowed())).toBe(true);
    });

    test('tablet visitors can dismiss the notice while support is available', async ({ page }) => {
        await page.setViewportSize({ width: 768, height: 900 });
        await page.goto('/');
        await expect(page.getByRole('button', { name: 'DeviceCare support' })).toBeVisible();
        await page.getByRole('button', { name: 'Essential only' }).click();
        await expect(banner(page)).toBeHidden();
    });

    test('fits 390 px and works in Hindi', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/');

        await expect(banner(page)).toBeVisible();
        const box = await banner(page).boundingBox();
        expect(box!.width).toBeLessThanOrEqual(390);
        expect(box!.x).toBeGreaterThanOrEqual(0);
        expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBeLessThanOrEqual(2);

        await page.getByRole('link', { name: 'हिं' }).click();
        await expect(banner(page)).toBeVisible();
        await expect(page.getByRole('button', { name: 'सभी स्वीकार करें' })).toBeVisible();
        await expect(page.getByRole('button', { name: 'केवल ज़रूरी' })).toBeVisible();
    });
});
