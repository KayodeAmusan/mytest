import { defineConfig, devices } from '@playwright/test';

const appKey = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
const database = new URL('./database/playwright.sqlite', import.meta.url).pathname.replace(/^\/(.:\/)/, '$1');

export default defineConfig({
    testDir: './tests/Browser',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    timeout: 30_000,
    expect: { timeout: 5_000 },
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL: 'http://127.0.0.1:3020',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    globalSetup: './tests/Browser/global-setup.js',
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=3020',
        url: 'http://127.0.0.1:3020/up',
        reuseExistingServer: false,
        timeout: 30_000,
        env: {
            APP_ENV: 'testing', APP_KEY: appKey, APP_DEBUG: 'false', APP_URL: 'https://mytest.auracle.ng',
            DB_CONNECTION: 'sqlite', DB_DATABASE: database, CACHE_STORE: 'database', SESSION_DRIVER: 'database',
            QUEUE_CONNECTION: 'sync', PAST_QUESTIONS_PROVIDER_ENABLED: 'false', PAST_QUESTIONS_PUBLIC_REGISTRATION: 'true',
        },
    },
});
