import assert from 'node:assert/strict';
import test from 'node:test';

test('browser database selection fails closed and ignores application coordinates', async () => {
    delete process.env.E2E_DISPOSABLE;
    const { databaseEnv } = await import('../scripts/e2e-db.mjs');
    assert.throws(() => databaseEnv(), /E2E_DISPOSABLE/);
    Object.assign(process.env, { E2E_DISPOSABLE: '1', MDS_ISOLATED: '0', DB_HOST: 'invalid.test',
        DB_DATABASE: 'not_disposable', DB_PORT: '12345', DB_SOCKET: 'unexpected', DB_URL: 'unexpected' });
    const db = databaseEnv();
    assert.equal(db.DB_HOST, '127.0.0.1');
    assert.equal(db.DB_PORT, process.env.E2E_DB_PORT ?? '3306');
    assert.equal(db.DB_SOCKET, '');
    assert.equal(db.DB_URL, '');
    assert.equal(db.DB_DATABASE, 'devicecare_e2e');
    assert.equal(databaseEnv(true).DB_DATABASE, 'devicecare_launch_e2e');
    process.env.MDS_ISOLATED = '1';
    assert.equal(databaseEnv().DB_DATABASE, 'mydeviceservice_e2e');
    process.env.E2E_DB_PORT = '65536';
    const invalid = await import('../scripts/e2e-db.mjs?invalid');
    assert.throws(() => invalid.databaseEnv(), /E2E_DB_PORT/);
});
