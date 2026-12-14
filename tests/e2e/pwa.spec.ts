import { expect, test } from '@playwright/test';

test.describe('PWA', () => {
    test('ships an installable manifest, registers the worker and falls back offline', async ({ page, context, request, browserName }) => {
        test.setTimeout(90_000);

        const manifestResponse = await request.get('/manifest.webmanifest');
        expect(manifestResponse.ok()).toBeTruthy();
        expect(manifestResponse.headers()['content-type']).toContain('manifest+json');
        const manifest = await manifestResponse.json();
        expect(manifest.name).toBeTruthy();
        expect(manifest.display).toBe('standalone');
        expect(manifest.start_url).toContain('/');
        expect(manifest.icons.length).toBeGreaterThanOrEqual(2);
        expect(manifest.icons.map((icon: { sizes: string }) => icon.sizes)).toEqual(
            expect.arrayContaining(['192x192', '512x512']),
        );

        const worker = await request.get('/sw.js');
        expect(worker.ok()).toBeTruthy();
        const source = await worker.text();
        expect(source).toContain("const CACHE = 'mydeviceservice-v2'");
        expect(source).not.toContain('devicecare-v1');
        expect(manifest.name.toLowerCase()).toContain('mydeviceservice');

        await page.goto('/');
        await expect(page.locator('link[rel="manifest"]')).toHaveAttribute('href', /\/manifest\.webmanifest$/);

        // The storefront registers its worker only on production builds, so the
        // local E2E server registers the shipped worker explicitly here.
        const scope = await page.evaluate(async () => {
            const registration = await navigator.serviceWorker.register('/sw.js');
            await navigator.serviceWorker.ready;
            return registration.scope;
        });
        expect(scope).toContain('127.0.0.1');
        await page.reload();
        await page.waitForFunction(() => !!navigator.serviceWorker.controller, undefined, { timeout: 20_000 });

        // Firefox's Playwright offline emulation does not disable worker network
        // requests on localhost. Keep this regression visible; actual server-loss
        // verification is documented in PROGRESS.md.
        test.fail(browserName === 'firefox', 'Firefox localhost worker offline emulation returns network 404; real server-loss fallback verified');
        await context.setOffline(true);
        await page.goto(`/offline-probe-${Date.now()}`);
        await expect(page.getByRole('heading', { name: "You're offline" })).toBeVisible();
        await expect(page.getByText(/connection|internet/i).first()).toBeVisible();
        await context.setOffline(false);
    });
});
