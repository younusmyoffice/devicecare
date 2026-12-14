#!/usr/bin/env node
/**
 * Prepares the throwaway E2E database so every Playwright run starts from the
 * same seeded state. Uses the machine-local PHP wrapper (intl is not in the
 * system PHP on this Mac).
 */
import { execSync } from 'node:child_process';
import { existsSync } from 'node:fs';

const launch = process.argv.includes('--launch');
// Fixed choices keep destructive setup limited to throwaway schemas.
const prefix = process.env.MDS_ISOLATED === '1' ? 'mydeviceservice' : 'devicecare';
const DB = prefix + (launch ? '_launch_e2e' : '_e2e');
const php = existsSync('./bin/php') ? './bin/php' : 'php';
const mysql = existsSync('/Applications/XAMPP/xamppfiles/bin/mysql')
    ? '/Applications/XAMPP/xamppfiles/bin/mysql'
    : 'mysql';

const env = { ...process.env, DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1', DB_PORT: '3306', DB_SOCKET: '', DB_URL: '', DB_DATABASE: DB, APP_ENV: 'local',
    BRAND_EMAIL: 'contact@mydeviceservice.com', BRAND_SUPPORT_EMAIL: 'contact@mydeviceservice.com' };
const run = (command) => execSync(command, { stdio: 'inherit', env });

console.log(`[e2e] re-creating ${DB}`);
run(`"${mysql}" -u root -e "DROP DATABASE IF EXISTS ${DB}; CREATE DATABASE ${DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`);

console.log('[e2e] migrating and seeding');
run(`${php} artisan config:clear`);
run(`${php} artisan migrate:fresh --seed --force`);
if (launch) {
    run(php + ' artisan app:seed-repair-catalogue');
    run(php + ' artisan app:publish-legal-pages');
}
if (!launch) try { run(`${php} artisan storage:link --force`); } catch (e) { /* link may already exist */ }

console.log('[e2e] ready');
