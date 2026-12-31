const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({ headless: true, channel: process.env.PLAYWRIGHT_CHANNEL || 'msedge' });
    try {
        const page = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true });
        page.on('pageerror', error => console.error('Page error:', error.message));
        await page.addInitScript(() => localStorage.setItem('wha_story_api_token', 'test-only'));
        await page.route('**/api/v1/**', route => route.fulfill({
            contentType: 'application/json',
            body: JSON.stringify({ user: { name: 'مستخدم تجريبي', role: 'user' }, data: [], sessions: [], schedules: [], total: 0 }),
        }));
        await page.goto('http://127.0.0.1:8106/dashboard');
        await page.locator('[data-mobile-navigation] a').first().waitFor();
        await page.evaluate(() => {
            window.navigationFrames = [];
            window.requestAnimationFrame = callback => { window.navigationFrames.push(callback); return 1; };
        });
        let requests = 0;
        let release;
        const held = new Promise(resolve => { release = resolve; });
        await page.route('**/scheduled-statuses', async route => {
            requests++;
            await held;
            await route.continue();
        });
        const tab = page.locator('[data-mobile-navigation] a[href="/scheduled-statuses"]');
        await tab.click({ noWaitAfter: true });
        await page.waitForFunction(() => document.querySelector('[data-mobile-navigation]').getAttribute('aria-busy') === 'true');
        assert.equal(await tab.evaluate(el => el.classList.contains('is-active')), true);
        await tab.dispatchEvent('click', { button: 0 });
        await tab.dispatchEvent('click', { button: 0 });
        assert.equal(await page.evaluate(() => window.navigationFrames.length), 1, 'Repeated taps must schedule only one navigation');
        await page.screenshot({ path: 'storage/app/navigation-pending.png', fullPage: true });
        await page.evaluate(() => {
            window.navigationFrames.shift()();
            window.navigationFrames.shift()();
        });
        for (let attempt = 0; requests === 0 && attempt < 30; attempt++) await page.waitForTimeout(100);
        assert.equal(requests, 1, 'Repeated taps must not start duplicate navigation');
        release();
        await page.waitForURL('**/scheduled-statuses');
        await page.waitForLoadState('domcontentloaded');
        assert.equal(await page.locator('[data-mobile-navigation]').getAttribute('aria-busy'), null);
        await page.goBack();
        await page.waitForURL('**/dashboard');
        assert.equal(await page.locator('[data-mobile-navigation]').getAttribute('aria-busy'), null);
        console.log('PASS: immediate tab feedback, duplicate tap suppression, completed navigation and back reset.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
