// Only run against a freshly seeded synthetic demo. Output stays outside Git for review.
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
import assert from 'node:assert/strict';

assert.equal(process.env.SYNTHETIC_DEMO, '1', 'Confirm a fresh demo with SYNTHETIC_DEMO=1');
const port = Number(process.env.DEMO_PORT ?? 8997);
assert.ok(Number.isInteger(port) && port > 0 && port <= 65535);
const baseURL = 'http://127.0.0.1:' + port;
const dir = 'storage/screenshots/gallery';
mkdirSync(dir, { recursive: true });
const browser = await chromium.launch();
try {
    const page = await browser.newPage({ baseURL, viewport: { width: 1366, height: 860 } });
    await page.route('**/*', route => new URL(route.request().url()).origin === baseURL ? route.continue() : route.abort());
    await page.context().addCookies([{url:baseURL, name:'cookie_consent', value:'essential'}]);
    const capture = async (name, path) => {
        const response = await page.goto(path, {waitUntil:'networkidle'});
        assert.equal(response.status(), 200, path);
        assert.equal(new URL(page.url()).pathname, path);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        await page.screenshot({path:dir+'/'+name+'.jpg',quality:81,animations:'disabled'});
        console.log(name);
    };
    for (const [name,path] of Object.entries({
        home:'/', booking:'/repair/book', listing:'/laptops', detail:'/laptops/dell-latitude-5420',
        quote:'/sell/quote', pickup:'/e-waste/schedule-pickup',
    })) await capture(name,path);
    await page.setViewportSize({width:390,height:844});
    await capture('mobile','/repair/book');
    await page.setViewportSize({width:1366,height:860});
    await page.goto('/login');
    await page.locator('#phone').fill('9000000004');
    await page.getByRole('button',{name:'Send OTP'}).click();
    await page.locator('#otp').fill('123456');
    await page.getByRole('button',{name:/Verify/}).click();
    await page.waitForURL(url => !url.pathname.endsWith('/login'));
    await capture('customer','/account');
    for (const role of ['admin','technician','agent']) {
        await page.context().clearCookies();
        await page.goto('/'+role+'/login');
        await page.getByRole('textbox',{name:/Email address/}).fill(role+'@devicecare.in');
        await page.getByRole('textbox',{name:/^Password/}).fill('password');
        await page.getByRole('button',{name:/sign in/i}).click();
        await page.waitForURL(url => !url.pathname.endsWith('/login'));
        const view = {admin:'/admin', technician:'/technician/repair-jobs', agent:'/agent/scrap-pickups'};
        await capture(role,view[role]);
        if (role === 'admin') await capture('inventory','/admin/inventory-units');
    }
} finally {
    await browser.close();
}
