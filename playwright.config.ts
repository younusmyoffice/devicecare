import { defineConfig, devices } from '@playwright/test';

const PORT = Number(process.env.E2E_PORT ?? 8898);
const baseURL = `http://127.0.0.1:${PORT}`;

export default defineConfig({
    testDir: './tests/e2e',
    timeout: 90_000,
    expect: { timeout: 12_000 },
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    reporter: [
        ['list'],
        ['html', { outputFolder: 'storage/e2e-report', open: 'never' }],
    ],
    use: {
        baseURL,
        // Returning visitors have already chosen. The cookie-consent spec
        // overrides this with an empty state to test the first visit.
        storageState: {
            cookies: [{
                name: 'cookie_consent',
                value: 'essential',
                domain: '127.0.0.1',
                path: '/',
                expires: -1,
                httpOnly: false,
                secure: false,
                sameSite: 'Lax',
            }],
            origins: [],
        },
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'off',
        actionTimeout: 15_000,
    },
    projects: [
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
        {
            name: 'desktop',
            use: { ...devices['Desktop Chrome'], viewport: { width: 1366, height: 768 } },
        },
        {
            name: 'mobile',
            use: { ...devices['Desktop Chrome'], viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true },
        },
    ],
    webServer: {
        command: `bash -c 'cd public && ../bin/php -d display_errors=0 -d error_reporting=0 -S 127.0.0.1:${PORT} -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'`,
        url: `${baseURL}/up`,
        reuseExistingServer: false,
        stdout: 'ignore',
        stderr: 'ignore',
        timeout: 120_000,
        env: {
            APP_ENV: 'local',
            APP_DEBUG: 'true',
            APP_URL: baseURL,
            OTP_DRIVER: 'log',
            MAIL_MAILER: 'array',
            BRAND_EMAIL: 'contact@mydeviceservice.com',
            BRAND_SUPPORT_EMAIL: 'contact@mydeviceservice.com',
            PAYMENT_MODE: 'fake',
            SMS_DRIVER: 'log',
            WHATSAPP_DRIVER: 'log',
            DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1', DB_PORT: process.env.E2E_DB_PORT ?? '3306', DB_SOCKET: '', DB_URL: '',
            DB_DATABASE: process.env.MDS_ISOLATED === '1' ? 'mydeviceservice_e2e' : 'devicecare_e2e',
            API_ENABLED: 'false',
            // The E2E suite covers every service; launch flags are exercised in Pest.
            FEATURE_REPAIRS: 'true',
            FEATURE_AMC: 'true',
            FEATURE_MOBILE_REPAIR: 'true',
            FEATURE_DOORSTEP_REPAIR: 'true',
            FEATURE_SHOP: 'true',
            FEATURE_BUYBACK: 'true',
            FEATURE_SCRAP: 'true',
            BUSINESS_GST_REGISTERED: 'true',
            E2E_MODE: '1',
            AI_ENABLED: 'true',
            AI_DRIVER: 'fake',
            AI_DAILY_BUDGET_PAISE: '100',
            OTP_SEND_LIMIT: '50',
        },
    },
});
