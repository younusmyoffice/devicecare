import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll } from './helpers';

test('Hindi navigation is operable by keyboard on a narrow phone', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 800 });
    await page.goto('/language/hi');
    await page.goto('/repair/book');
    await expect(page.locator('html')).toHaveAttribute('lang', 'hi');
    const menu = page.getByRole('button', { name: 'मेन्यू खोलें या बंद करें' });
    await expect(menu).toHaveAttribute('aria-expanded', 'false');
    await menu.focus();
    await page.keyboard.press('Enter');
    await expect(menu).toHaveAttribute('aria-expanded', 'true');
    await expect(page.locator('#mobile-nav')).toBeVisible();
    await expectNoHorizontalScroll(page);
    await page.keyboard.press('Space');
    await expect(page.locator('#mobile-nav')).toBeHidden();
    await expect(menu).toBeFocused();
});

test('install icons decode at their advertised sizes on the same origin', async ({ page }) => {
    await page.goto('/');
    const response = await page.request.get('/manifest.webmanifest');
    expect(response.ok()).toBeTruthy();
    const manifest = await response.json();
    expect(manifest.icons.length).toBeGreaterThanOrEqual(2);
    for (const icon of manifest.icons) {
        const url = new URL(icon.src, page.url());
        expect(url.origin).toBe(new URL(page.url()).origin);
        const size = await page.evaluate(async src => {
            const img = new Image();
            img.src = src;
            await img.decode();
            return [img.naturalWidth, img.naturalHeight].join('x');
        }, url.href);
        expect(size).toBe(icon.sizes);
    }
});
