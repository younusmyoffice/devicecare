#!/usr/bin/env node
/**
 * Prepares the throwaway E2E database so every Playwright run starts from the
 * same seeded state. Uses the machine-local PHP wrapper (intl is not in the
 * system PHP on this Mac).
 */
import { databaseEnv, query } from './e2e-db.mjs';
import { execSync } from 'node:child_process';
import { existsSync } from 'node:fs';

const launch = process.argv.includes('--launch');
const database = databaseEnv(launch);
const DB = database.DB_DATABASE;
const php = existsSync('./bin/php') ? './bin/php' : 'php';
const env = { ...process.env, ...database, APP_ENV: 'local',
    BRAND_EMAIL: 'contact@mydeviceservice.com', BRAND_SUPPORT_EMAIL: 'contact@mydeviceservice.com' };
const run = (command) => execSync(command, { stdio: 'inherit', env });

console.log(`[e2e] re-creating ${DB}`);
query(['-e', `DROP DATABASE IF EXISTS ${DB}; CREATE DATABASE ${DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`]);

console.log('[e2e] migrating and seeding');
run(`${php} artisan config:clear`);
run(`${php} artisan migrate --seed --no-interaction`);
if (launch) {
    run(php + ' artisan app:seed-repair-catalogue');
    run(php + ' artisan app:publish-legal-pages');
}
if (!launch) try { run(`${php} artisan storage:link --force`); } catch (e) { /* link may already exist */ }

console.log('[e2e] ready');
