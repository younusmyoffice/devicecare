import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { clearCart, loginCustomer, shot } from './helpers';

/**
 * axe-core accessibility scan. Fails on serious and critical violations only;
 * minor and moderate findings stay visible in the report but do not block.
 */
async function expectAccessible(page: Page, label: string) {
    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'])
        .analyze();

    const blocking = results.violations.filter((violation) => violation.impact === 'serious' || violation.impact === 'critical');

    const summary = blocking.map((violation) => ({
        id: violation.id,
        impact: violation.impact,
        help: violation.help,
        nodes: violation.nodes.map((node) => node.target.join(' ')).slice(0, 6),
    }));

    expect(blocking, `${label}: ${JSON.stringify(summary, null, 2)}`).toEqual([]);
}

const PUBLIC_PAGES: Array<[string, string]> = [
    ['home', '/'],
    ['repair', '/repair'],
    ['repair booking', '/repair/book'],
    ['repair category', '/repair/laptop'],
    ['laptop listing', '/laptops'],
    ['product detail', '/laptops/dell-latitude-5420'],
    ['cart', '/cart'],
    ['scrap rates', '/scrap-rates'],
    ['sell device', '/sell'],
    ['buyback quote', '/sell/quote'],
    ['e-waste', '/e-waste'],
    ['household pickup', '/e-waste/schedule-pickup'],
    ['business e-waste', '/e-waste/business'],
    ['login', '/login'],
    ['track', '/track'],
    ['faq', '/faq'],
    ['contact', '/contact'],
    ['about', '/about'],
    ['business', '/business'],
    ['blog', '/blog'],
    ['terms', '/terms'],
    ['privacy', '/privacy-policy'],
    ['refund policy', '/refund-policy'],
    ['warranty policy', '/warranty'],
    ['shipping policy', '/shipping-policy'],
    ['cancellation policy', '/cancellation-policy'],
];

test.describe('Accessibility (axe-core)', () => {
    for (const [name, path] of PUBLIC_PAGES) {
        test(`public page is accessible: ${name}`, async ({ page }, testInfo) => {
            await page.goto(path);
            await expectAccessible(page, name);
            await shot(page, testInfo, `a11y-${name.replaceAll(' ', '-')}`);
        });
    }

    test('account dashboard and order pages are accessible', async ({ page }, testInfo) => {
        await loginCustomer(page);
        for (const [name, path] of [
            ['account dashboard', '/account'],
            ['account orders', '/account/orders'],
            ['account repairs', '/account/repairs'],
            ['account addresses', '/account/addresses'],
            ['account profile', '/account/profile'],
        ] as Array<[string, string]>) {
            await page.goto(path);
            await expectAccessible(page, name);
            await shot(page, testInfo, `a11y-${name.replaceAll(' ', '-')}`);
        }
    });

    test('checkout is accessible once the cart has an item', async ({ page }, testInfo) => {
        await loginCustomer(page);
        await clearCart(page);
        await page.goto('/laptops/dell-latitude-5420');
        await page.getByRole('button', { name: 'Add to cart' }).first().click();
        await page.waitForLoadState('networkidle');
        await page.goto('/checkout');
        await expectAccessible(page, 'checkout');
        await shot(page, testInfo, 'a11y-checkout');
    });

    test('skip link and keyboard focus reach the main landmark', async ({ page, browserName }) => {
        await page.goto('/');
        await page.waitForLoadState('networkidle');
        await page.keyboard.press(browserName === 'webkit' ? 'Alt+Tab' : 'Tab');
        const skip = page.getByRole('link', { name: /skip to content/i }).first();
        await expect(skip).toBeFocused();
        await page.keyboard.press('Enter');
        await page.waitForLoadState('networkidle');
        await expect(page.locator('#main, main').first()).toBeVisible();
    });
});
