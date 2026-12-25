// The server, launch probes and reset command must use the same TCP endpoint.
import { execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';

export const port = process.env.E2E_DB_PORT ?? '3306';
const mysql = existsSync('/Applications/XAMPP/xamppfiles/bin/mysql')
    ? '/Applications/XAMPP/xamppfiles/bin/mysql' : 'mysql';

export function query(args) {
    if (process.env.E2E_DISPOSABLE !== '1' || !/^\d{1,5}$/.test(port) || +port < 1 || +port > 65535) {
        throw new Error('Set E2E_DISPOSABLE=1 and E2E_DB_PORT to a disposable local MySQL server only.');
    }
    return execFileSync(mysql, ['--no-defaults', '--protocol=tcp', '-h127.0.0.1', '-P', port,
        '-u', process.env.DB_USERNAME || 'root', ...args], {
        encoding: 'utf8', env: { ...process.env, MYSQL_PWD: process.env.DB_PASSWORD || '' },
    });
}
