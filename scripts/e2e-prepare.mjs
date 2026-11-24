#!/usr/bin/env node
/**
 * Prepares the throwaway E2E database so every Playwright run starts from the
 * same seeded state. Uses the machine-local PHP wrapper (intl is not in the
 * system PHP on this Mac).
 */
import { execSync } from 'node:child_process';
import { existsSync } from 'node:fs';

const DB = 'devicecare_e2e';
const php = existsSync('./bin/php') ? './bin/php' : 'php';
const mysql = existsSync('/Applications/XAMPP/xamppfiles/bin/mysql')
    ? '/Applications/XAMPP/xamppfiles/bin/mysql'
    : 'mysql';

const env = { ...process.env, DB_DATABASE: DB, APP_ENV: 'local' };
const run = (command) => execSync(command, { stdio: 'inherit', env });

console.log(`[e2e] re-creating ${DB}`);
run(`"${mysql}" -u root -e "DROP DATABASE IF EXISTS ${DB}; CREATE DATABASE ${DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`);

console.log('[e2e] migrating and seeding');
run(`${php} artisan config:clear`);
run(`${php} artisan migrate:fresh --seed --force`);
try { run(`${php} artisan storage:link --force`); } catch (e) { /* link may already exist */ }

console.log('[e2e] ready');
