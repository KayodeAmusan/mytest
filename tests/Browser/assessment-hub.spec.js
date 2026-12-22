import { createHmac, randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

test.describe.configure({ mode: 'serial' });

const activeSession = '11111111-1111-4111-8111-111111111111';
const encode = (value) => Buffer.from(typeof value === 'string' ? value : JSON.stringify(value)).toString('base64url');
const launchToken = (intent = 'dashboard') => {
    const now = Math.floor(Date.now() / 1000);
    const header = encode({ alg: 'HS256', typ: 'JWT', kid: 'playwright-school' });
    const payload = encode({
        iss: 'playwright-school', tenant: 'playwright-school', aud: 'auracle-tutorial-hub',
        sub: 'playwright-student', role: 'student', intent,
        context: { class_ref: 'JSS3', brand: { school_name: 'Best Solution School', primary_color: '#10B981', secondary_color: '#2563EB' } },
        iat: now, exp: now + 60, nonce: randomUUID(),
    });
    const signature = createHmac('sha256', 'playwright-signing-secret-1234567890').update(`${header}.${payload}`).digest('base64url');
    return `${header}.${payload}.${signature}`;
};

async function login(page, intent = 'dashboard') {
    await page.goto(`/school/launch?token=${encodeURIComponent(launchToken(intent))}`);
    await expect(page).not.toHaveURL(/school\/launch/);
}

function watchBrowserErrors(page) {
    const errors = [];
    page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });
    page.on('pageerror', (error) => errors.push(error.message));
    return errors;
}

test('public landing page is useful, indexable and responsive', async ({ page, request }) => {
    const errors = watchBrowserErrors(page);
    await page.goto('/');
    await expect(page).toHaveTitle(/MyTest by Auracle.*WAEC, JAMB & NECO/);
    await expect(page.getByRole('heading', { name: /Prepare with purpose/ })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Sign in to practise' })).toHaveAttribute('href', /\/login$/);
    await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', /Practise WAEC, JAMB and NECO/);
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /mytest\.auracle\.ng\/$/);
    const schema = JSON.parse(await page.locator('script[type="application/ld+json"]').textContent());
    expect(schema['@graph'].map((entry) => entry['@type'])).toEqual(expect.arrayContaining(['Organization', 'WebApplication', 'FAQPage']));
    await expect(page.getByText('What is MyTest by Auracle?')).toBeVisible();

    for (const viewport of [{ width: 320, height: 700 }, { width: 768, height: 1024 }, { width: 1440, height: 900 }]) {
        await page.setViewportSize(viewport);
        const metrics = await page.evaluate(() => ({ width: window.innerWidth, scroll: document.documentElement.scrollWidth }));
        expect(metrics.scroll).toBeLessThanOrEqual(metrics.width);
    }
    const robots = await request.get('/robots.txt');
    expect(await robots.text()).toContain('Sitemap: https://mytest.auracle.ng/sitemap.xml');
    const sitemap = await request.get('/sitemap.xml');
    expect(sitemap.headers()['content-type']).toContain('application/xml');
    expect(await sitemap.text()).toContain('<loc>https://mytest.auracle.ng/</loc>');
    expect(errors).toEqual([]);
});

test('operator sign-in and integrations are polished and responsive', async ({ page }) => {
    const errors = watchBrowserErrors(page);
    for (const viewport of [{ width: 320, height: 700 }, { width: 768, height: 1024 }, { width: 1440, height: 900 }]) {
        await page.setViewportSize(viewport);
        await page.goto('/operator/login');
        await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
        await expect(page.getByLabel('Email address')).toBeVisible();
        const metrics = await page.evaluate(() => ({ width: window.innerWidth, scroll: document.documentElement.scrollWidth }));
        expect(metrics.scroll).toBeLessThanOrEqual(metrics.width);
    }

    await page.getByLabel('Email address').fill('operator@mytest.test');
    await page.getByLabel('Password').fill('PlaywrightPass1!');
    await page.getByRole('button', { name: 'Sign in to operations' }).click();
    await expect(page).toHaveURL(/\/operator$/);
    await page.getByRole('link', { name: 'Integrations', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Integrations' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'ALOC' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Flutterwave' })).toBeVisible();

    await page.setViewportSize({ width: 320, height: 700 });
    const integrationMetrics = await page.evaluate(() => ({ width: window.innerWidth, scroll: document.documentElement.scrollWidth }));
    expect(integrationMetrics.scroll).toBeLessThanOrEqual(integrationMetrics.width);
    expect(errors).toEqual([]);
});

test('independent learner registration is accessible and responsive', async ({ page }) => {
    const errors = watchBrowserErrors(page);
    for (const viewport of [{ width: 320, height: 700 }, { width: 768, height: 1024 }, { width: 1440, height: 1000 }]) {
        await page.setViewportSize(viewport);
        await page.goto('/register');
        await expect(page.getByRole('heading', { name: 'Start practising' })).toBeVisible();
        await expect(page.getByLabel('Learner email address')).toBeVisible();
        await expect(page.getByLabel(/Parent\/guardian email/)).toBeVisible();
        const metrics = await page.evaluate(() => ({ width: window.innerWidth, scroll: document.documentElement.scrollWidth }));
        expect(metrics.scroll).toBeLessThanOrEqual(metrics.width);
        const undersizedControls = await page.locator('input, button').evaluateAll((controls) => controls
            .filter((control) => {
                const rect = control.getBoundingClientRect();
                return rect.width > 0 && rect.height > 0 && control.type !== 'checkbox' && rect.height < 44;
            }).map((control) => ({ id: control.id, height: control.getBoundingClientRect().height })));
        expect(undersizedControls).toEqual([]);
    }
    expect(errors).toEqual([]);
});

test('practice UI is responsive without overflow across supported viewports', async ({ page }) => {
    const errors = watchBrowserErrors(page);
    await login(page, 'practice');
    await page.goto(`/student/practice/${activeSession}`);
    await expect(page.getByRole('heading', { name: 'Mathematics' })).toBeVisible();

    for (const viewport of [{ width: 320, height: 700 }, { width: 375, height: 812 }, { width: 768, height: 1024 }, { width: 1024, height: 768 }, { width: 1440, height: 900 }]) {
        await page.setViewportSize(viewport);
        const metrics = await page.evaluate(() => ({ width: window.innerWidth, scroll: document.documentElement.scrollWidth }));
        expect(metrics.scroll).toBeLessThanOrEqual(metrics.width);
        if (viewport.width < 900) {
            await expect(page.getByRole('button', { name: 'Open navigation' })).toBeVisible();
        } else {
            await expect(page.getByRole('navigation', { name: 'Primary navigation' })).toBeVisible();
        }
    }
    expect(errors).toEqual([]);
});

test('student can complete a sitting and receives a real result', async ({ page }) => {
    const errors = watchBrowserErrors(page);
    await login(page, 'practice');
    await page.goto(`/student/practice/${activeSession}`);
    const html = await page.locator('html').textContent();
    expect(html).not.toContain('correctAnswer');

    await page.getByRole('radio', { name: 'B 4' }).check();
    await page.getByRole('button', { name: 'Save and next' }).click();
    await expect(page.getByText('Read this short passage carefully before answering.')).toBeVisible();
    await page.getByRole('radio', { name: 'B Long' }).check();
    await page.getByRole('button', { name: 'Save and next' }).click();
    await page.getByRole('radio', { name: 'C 5' }).check();
    page.once('dialog', (dialog) => dialog.accept());
    await page.getByRole('button', { name: 'Finish and submit' }).click();

    await expect(page).toHaveURL(/student\/results\//);
    await expect(page.getByRole('heading', { name: 'Mathematics result' })).toBeVisible();
    await expect(page.getByText('67%', { exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Topic performance' })).toBeVisible();
    expect(errors).toEqual([]);
});

test('history, trend and study guidance remain available after submission', async ({ page }) => {
    const errors = watchBrowserErrors(page);
    await login(page, 'dashboard');
    await expect(page.getByText('1 day', { exact: true })).toBeVisible();
    await expect(page.getByText('Sessions completed')).toBeVisible();
    await expect(page.getByText('Review linear equations', { exact: false })).toBeVisible();
    await page.getByRole('link', { name: 'History' }).first().click();
    await expect(page.getByRole('heading', { name: 'See how your work is changing' })).toBeVisible();
    await expect(page.locator('.history-card')).toHaveCount(2);
    expect(errors).toEqual([]);
});
