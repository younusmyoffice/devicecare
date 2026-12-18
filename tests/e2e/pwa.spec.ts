import { expect, test } from '@playwright/test';
import { createConnection, createServer, type Socket } from 'node:net';
import { once } from 'node:events';

// Firefox keeps localhost available to service workers in Playwright offline mode.
// Forward the actual storefront over a disposable loopback port so the test can
// disconnect that origin without interrupting the shared PHP server.
async function disconnectableOrigin(baseURL: string) {
    const upstream = new URL(baseURL);
    if (upstream.hostname !== '127.0.0.1') throw new Error('Expected the loopback test server');
    const sockets = new Set<Socket>();
    const server = createServer(client => {
        const backend = createConnection(Number(upstream.port), upstream.hostname);
        for (const socket of [client, backend]) {
            sockets.add(socket);
            socket.on('error', () => socket.destroy());
            socket.once('close', () => {
                sockets.delete(socket);
                (socket === client ? backend : client).destroy();
            });
        }
        client.pipe(backend).pipe(client);
    });
    server.listen(0, '127.0.0.1');
    await once(server, 'listening');
    const address = server.address();
    if (!address || typeof address === 'string') throw new Error('Expected a TCP port');

    return {
        url: 'http://127.0.0.1:' + address.port,
        async disconnect() {
            if (!server.listening) return;
            const closed = once(server, 'close');
            server.close();
            for (const socket of sockets) socket.destroy();
            await closed;
        },
    };
}

test.describe('PWA', () => {
    test('ships an installable manifest, registers the worker and falls back offline', async ({ page, context, request, browserName, baseURL }) => {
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

        const relay = browserName === 'firefox' ? await disconnectableOrigin(baseURL!) : undefined;
        const origin = relay?.url ?? baseURL!;
        try {
            await page.goto(origin + '/');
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

            await relay?.disconnect();
            await context.setOffline(true);
            const offline = await page.goto(`${origin}/offline-probe-${Date.now()}`);
            expect(offline?.fromServiceWorker()).toBe(true);
            await expect(page.getByRole('heading', { name: "You're offline" })).toBeVisible();
            await expect(page.getByText(/connection|internet/i).first()).toBeVisible();
        } finally {
            await relay?.disconnect();
            await context.setOffline(false);
        }
    });
});

test('mobile install prompt leaves the support launcher usable', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.addInitScript(() => Object.defineProperty(navigator, 'userAgent', {
        value: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile',
    }));
    await page.goto('/repair/book');
    await expect(page.locator('#pwa-install-ios')).toBeVisible();
    await expect(page.locator('#pwa-install')).toBeVisible();
    const launcher = page.getByRole('button', { name: 'Support', exact: true });
    const banner = await page.locator('#pwa-install').boundingBox();
    const button = await launcher.boundingBox();
    expect(banner && button && (banner.y >= button.y + button.height ||
        banner.y + banner.height <= button.y)).toBe(true);
    await launcher.click();
    await expect(page.getByRole('dialog', { name: 'Support', exact: true })).toBeVisible();
});
