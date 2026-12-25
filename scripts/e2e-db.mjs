// The server, launch probes and reset command must use the same TCP endpoint.
import { execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';

const port = process.env.E2E_DB_PORT ?? '3306';
const mysql = existsSync('/Applications/XAMPP/xamppfiles/bin/mysql')
    ? '/Applications/XAMPP/xamppfiles/bin/mysql' : 'mysql';

function checkTarget() {
    if (process.env.E2E_DISPOSABLE !== '1' || !/^\d{1,5}$/.test(port) || +port < 1 || +port > 65535) {
        throw new Error('Set E2E_DISPOSABLE=1 and E2E_DB_PORT to a disposable local MySQL server only.');
    }
}

export function databaseEnv(launch = false) {
    checkTarget();
    const prefix = process.env.MDS_ISOLATED === '1' ? 'mydeviceservice' : 'devicecare';
    return {
        DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1', DB_PORT: port, DB_SOCKET: '', DB_URL: '',
        DB_DATABASE: prefix + (launch ? '_launch_e2e' : '_e2e'),
        DB_USERNAME: process.env.DB_USERNAME || 'root',
        DB_PASSWORD: process.env.DB_PASSWORD || '',
    };
}

export function query(args) {
    checkTarget();
    return execFileSync(mysql, ['--no-defaults', '--protocol=tcp', '-h127.0.0.1', '-P', port,
        '-u', process.env.DB_USERNAME || 'root', ...args], {
        encoding: 'utf8', env: { ...process.env, MYSQL_PWD: process.env.DB_PASSWORD || '' },
    });
}
