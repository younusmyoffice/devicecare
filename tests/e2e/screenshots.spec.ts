import { expect, test, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
import { expectNoHorizontalScroll, loginStaff } from './helpers';

/**
 * Visual review captures: every public page plus the admin, technician and
 * agent dashboards at phone, tablet and desktop widths. Files land in
 * storage/screenshots/<width>/ and are reviewed by hand before release.
 */
const WIDTHS = [375, 768, 1440];

const PUBLIC_PAGES: Array<[string, string]> = [
    ['home', '/'],
    ['repair', '/repair'],
    ['repair-booking', '/repair/book'],
    ['repair-laptop', '/repair/laptop'],
    ['laptops', '/laptops'],
    ['product', '/laptops/dell-latitude-5420'],
    ['cart', '/cart'],
    ['scrap-rates', '/scrap-rates'],
    ['sell', '/sell'],
    ['sell-quote', '/sell/quote'],
    ['ewaste', '/e-waste'],
    ['ewaste-household', '/e-waste/schedule-pickup'],
    ['ewaste-business', '/e-waste/business'],
    ['login', '/login'],
    ['track', '/track'],
    ['faq', '/faq'],
    ['contact', '/contact'],
    ['about', '/about'],
    ['business', '/business'],
    ['blog', '/blog'],
    ['blog-post', '/blog/how-to-check-a-refurbished-laptop-before-buying'],
    ['partner', '/become-a-partner'],
];

function safe(name: string): string {
    return name.replaceAll('/', '-').replaceAll(' ', '-');
}

async function capture(page: Page, width: number, name: string) {
    const dir = path.join('storage', 'screenshots', String(width));
    mkdirSync(dir, { recursive: true });
    await page.setViewportSize({ width, height: width < 500 ? 844 : 900 });
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    const response = await page.goto(name);
    expect(response?.status()).toBe(200);
    await page.waitForLoadState('networkidle');
    await expectNoHorizontalScroll(page);
    await page.screenshot({ path: path.join(dir, `${safe(name)}.png`), fullPage: true, style: 'article { content-visibility: visible !important; }' });
}

test.describe('Visual screenshots', () => {
    test('public pages at every width', async ({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'desktop', 'Visual captures run once, at three widths inside the test');
        test.setTimeout(600_000);
        for (const width of WIDTHS) {
            for (const [label, url] of PUBLIC_PAGES) {
                await capture(page, width, url);
                // Filename collisions are avoided by the URL slug; label kept for readability.
                void label;
            }
        }
    });

    test('panel dashboards at every width', async ({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'desktop', 'Visual captures run once, at three widths inside the test');
        test.setTimeout(600_000);

        // Sign in once per panel and resize the signed-in session: Filament allows
        // five login attempts per minute per IP, so re-authenticating at each width
        // would throttle the staff specs that run next.
        for (const [who, panel, name] of [
            ['admin', 'admin', 'admin-dashboard'],
            ['technician', 'technician', 'technician-dashboard'],
            ['agent', 'agent', 'agent-dashboard'],
        ] as const) {
            await page.setViewportSize({ width: WIDTHS[2], height: 900 });
            await loginStaff(page, who, panel);

            for (const width of WIDTHS) {
                await page.setViewportSize({ width, height: 900 });
                await page.goto(`/${panel}`);
                await page.waitForLoadState('networkidle');
                const dir = path.join('storage', 'screenshots', String(width));
                mkdirSync(dir, { recursive: true });
                await page.screenshot({ path: path.join(dir, `${name}.png`), fullPage: true });
            }

            // Log out so the next panel starts from a clean session.
            await page.context().clearCookies();
        }
    });
});
