import { defineConfig } from '@playwright/test';
import { randomBytes, randomUUID } from 'node:crypto';
import path from 'node:path';

process.env.E2E_DATABASE ??= path.resolve('storage/app/private/browser-' + randomUUID() + '.sqlite');
process.env.E2E_PASSWORD ??= 'Test9!' + randomBytes(18).toString('hex');
const environment = {
    ...process.env, APP_ENV: 'testing', APP_URL: 'http://127.0.0.1:8014',
    DB_CONNECTION: 'sqlite', DB_DATABASE: process.env.E2E_DATABASE,
    INSTITUTION_LOGOS_PATH: process.env.E2E_DATABASE + '.logos',
    EMPLOYEE_PHOTOS_PATH: process.env.E2E_DATABASE + '.photos',
    PRODUCT_PHOTOS_PATH: process.env.E2E_DATABASE + '.products-photos',
    CACHE_STORE: 'array', SESSION_DRIVER: 'database', MAIL_MAILER: 'array', QUEUE_CONNECTION: 'sync',
};
export { environment };

export default defineConfig({
    testDir: './tests/Browser', testMatch: '*.spec.js', workers: 1, timeout: 45000,
    globalSetup: './tests/Browser/setup.js', reporter: 'list',
    use: { baseURL: environment.APP_URL, headless: true, viewport: { width: 1440, height: 1050 },
        launchOptions: { channel: process.env.E2E_BROWSER || 'chrome' }, screenshot: 'only-on-failure' },
});
