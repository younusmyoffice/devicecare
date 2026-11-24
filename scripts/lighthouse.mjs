#!/usr/bin/env node
/**
 * Lighthouse (mobile preset) on the key storefront pages.
 * Starts a production-like local server (APP_DEBUG=false, cached config/views)
 * on port 8897, runs Lighthouse with Playwright's Chromium, writes HTML/JSON
 * reports to storage/lighthouse/ and a summary to storage/lighthouse/summary.json.
 *
 * Usage: npm run lighthouse   (exit code 1 if any target is missed)
 */
import { execFileSync, spawn } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { chromium } from 'playwright';

const PORT = Number(process.env.LH_PORT ?? 8897);
const BASE = `http://127.0.0.1:${PORT}`;
const OUT = 'storage/lighthouse';
const php = existsSync('./bin/php') ? './bin/php' : 'php';
const TARGETS = { performance: 85, accessibility: 90, 'best-practices': 90, seo: 95 };

const PAGES = {
    home: '/',
    'laptop-listing': '/laptops',
    'product-detail': process.env.LH_PRODUCT ?? '/laptops/dell-latitude-5420',
    'repair-booking': '/repair/book',
    'scrap-rates': '/scrap-rates',
};

mkdirSync(OUT, { recursive: true });

const server = spawn(
    'bash',
    ['-c', `cd public && ../${php.replace('./', '')} -d display_errors=0 -S 127.0.0.1:${PORT} -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`],
    { env: { ...process.env, APP_DEBUG: 'false', LOG_LEVEL: 'error' }, stdio: 'ignore', detached: true },
);

const stop = () => { try { process.kill(-server.pid); } catch { /* already gone */ } };
process.on('exit', stop);

async function waitUp() {
    for (let i = 0; i < 60; i++) {
        try { if ((await fetch(`${BASE}/up`)).ok) return; } catch { /* not yet */ }
        await new Promise((r) => setTimeout(r, 500));
    }
    throw new Error('server did not start');
}

await waitUp();
// Warm caches so the first audit is not penalised by cold compilation.
for (const path of Object.values(PAGES)) { await fetch(BASE + path).catch(() => {}); }

const chromePath = chromium.executablePath();
const summary = {};
let failed = false;

for (const [name, path] of Object.entries(PAGES)) {
    const base = `${OUT}/${name}`;
    execFileSync('npx', [
        'lighthouse', BASE + path,
        '--quiet', '--output=json', '--output=html', `--output-path=${base}`,
        '--only-categories=performance,accessibility,best-practices,seo',
        '--chrome-flags=--headless=new --no-sandbox',
    ], { env: { ...process.env, CHROME_PATH: chromePath }, stdio: 'inherit' });

    const report = JSON.parse(readFileSync(`${base}.report.json`, 'utf8'));
    summary[name] = {};
    for (const [cat, min] of Object.entries(TARGETS)) {
        const score = Math.round((report.categories[cat]?.score ?? 0) * 100);
        summary[name][cat] = score;
        // repair-booking is deliberately noindex (transactional), so its SEO score is not a target.
        if (score < min && !(name === 'repair-booking' && cat === 'seo')) failed = true;
    }
    console.log(name.padEnd(16), JSON.stringify(summary[name]));
}

writeFileSync(`${OUT}/summary.json`, JSON.stringify({ measuredAt: new Date().toISOString(), targets: TARGETS, pages: summary }, null, 2));
stop();
process.exit(failed ? 1 : 0);
