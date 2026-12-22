import { execFileSync } from 'node:child_process';
import { closeSync, existsSync, openSync, unlinkSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

export default async function globalSetup() {
    const database = fileURLToPath(new URL('../../database/playwright.sqlite', import.meta.url));
    if (existsSync(database)) unlinkSync(database);
    closeSync(openSync(database, 'w'));
    const env = {
        ...process.env,
        APP_ENV: 'testing', APP_KEY: 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=', APP_DEBUG: 'false',
        DB_CONNECTION: 'sqlite', DB_DATABASE: database, CACHE_STORE: 'database', SESSION_DRIVER: 'database',
        QUEUE_CONNECTION: 'sync', PAST_QUESTIONS_PROVIDER_ENABLED: 'false',
    };
    execFileSync('php', ['artisan', 'migrate:fresh', '--force'], { env, stdio: 'inherit' });
    execFileSync('php', ['artisan', 'db:seed', '--class=Database\\Seeders\\BrowserTestSeeder', '--force'], { env, stdio: 'inherit' });
}
