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
import { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { chromium } from 'playwright';

const PORT = Number(process.env.LH_PORT ?? 8897);
const BASE = `http://127.0.0.1:${PORT}`;
const OUT = 'storage/lighthouse';
const php = existsSync('./bin/php') ? './bin/php' : 'php';
const TARGETS = { performance: 90, accessibility: 95, 'best-practices': 95, seo: 95 };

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
    // A single-threaded dev server serialises Lighthouse's parallel requests and
    // produces wildly different scores run to run; workers keep measurement stable.
    { env: { ...process.env, APP_DEBUG: 'false', LOG_LEVEL: 'error', PHP_CLI_SERVER_WORKERS: '6', FEATURE_SHOP: 'true', FEATURE_BUYBACK: 'true', FEATURE_SCRAP: 'true', BUSINESS_GST_REGISTERED: 'true' }, stdio: 'ignore', detached: true },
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

const RUNS = Number(process.env.LH_RUNS ?? 3);
const median = (values) => {
    const sorted = [...values].sort((a, b) => a - b);
    return sorted[Math.floor(sorted.length / 2)];
};

const ONLY = process.env.LH_PAGES?.split(',').map((page) => page.trim()).filter(Boolean);

for (const [name, path] of Object.entries(PAGES)) {
    if (ONLY && !ONLY.includes(name)) continue;
    // Lighthouse scores vary run to run; the documented practice is to report a
    // median. Each page is measured RUNS times and the median run is kept.
    const runs = [];

    for (let run = 0; run < RUNS; run++) {
        const dir = `${OUT}/run${run + 1}`;
        mkdirSync(dir, { recursive: true });
        const base = `${dir}/${name}`;
        execFileSync('npx', [
            'lighthouse', BASE + path,
            '--quiet', '--output=json', '--output=html', `--output-path=${base}`,
            '--only-categories=performance,accessibility,best-practices,seo',
            '--chrome-flags=--headless=new --no-sandbox',
        ], { env: { ...process.env, CHROME_PATH: chromePath }, stdio: 'inherit' });

        const report = JSON.parse(readFileSync(`${base}.report.json`, 'utf8'));
        runs.push({
            base,
            report,
            html: readFileSync(`${base}.report.html`, 'utf8'),
            scores: Object.fromEntries(
                Object.keys(TARGETS).map((cat) => [cat, Math.round((report.categories[cat]?.score ?? 0) * 100)]),
            ),
        });
    }

    const summaryFor = {};
    const ranges = {};

    for (const cat of Object.keys(TARGETS)) {
        const values = runs.map((run) => run.scores[cat]);
        summaryFor[cat] = median(values);
        ranges[cat] = [Math.min(...values), Math.max(...values)];
        // repair-booking is deliberately noindex (transactional), so its SEO score is not a target.
        if (summaryFor[cat] < TARGETS[cat] && !(name === 'repair-booking' && cat === 'seo')) failed = true;
    }

    const chosen = runs.find((run) => run.scores.performance === summaryFor.performance) ?? runs[0];
    writeFileSync(`${OUT}/${name}.report.json`, JSON.stringify(chosen.report));
    writeFileSync(`${OUT}/${name}.report.html`, chosen.html);
    for (let run = 0; run < RUNS; run++) {
        try { rmSync(`${OUT}/run${run + 1}`, { recursive: true, force: true }); } catch { /* already gone */ }
    }

    summary[name] = summaryFor;
    summary[name].range = ranges;
    console.log(name.padEnd(16), JSON.stringify(summaryFor));
}

writeFileSync(`${OUT}/summary.json`, JSON.stringify({ measuredAt: new Date().toISOString(), targets: TARGETS, pages: summary }, null, 2));
stop();
process.exit(failed ? 1 : 0);
