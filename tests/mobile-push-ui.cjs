const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');

(async () => {
    const browser = await chromium.launch({ headless: true, channel: 'msedge' });
    try {
        for (const width of [390, 1440]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            await page.addInitScript(() => localStorage.setItem('wha_story_api_token', 'ui-test-only'));
            let sent = 0;
            await page.route('**/api/v1/**', route => {
                const request = route.request();
                if (request.url().includes('/auth/me')) return route.fulfill({ json: { user: { name: 'أدمن تجريبي', role: 'admin', is_admin: true } } });
                if (request.method() === 'POST') {
                    const body = request.postDataJSON();
                    assert.equal(body.title, 'تنبيه اختباري');
                    sent++;
                    return route.fulfill({ status: 202, json: { campaign: { id: 1 } } });
                }
                return route.fulfill({ json: { configured: true, enabled_devices: 3, campaigns: { data: [], current_page: 1, last_page: 1 } } });
            });
            await page.goto('http://127.0.0.1:8107/admin/mobile-notifications');
            await page.locator('#push-title').fill('تنبيه اختباري');
            await page.locator('#push-body').fill('هذا إشعار تجريبي لمعاينة النص العربي.');
            await page.screenshot({ path: `storage/app/mobile-push-admin-${width}.png`, fullPage: true });
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), true, 'Horizontal overflow');
            await page.getByRole('button', { name: 'إرسال للجميع', exact: true }).click();
            assert.equal(sent, 0, 'Submission must await confirmation');
            await page.getByRole('button', { name: 'إرسال للجميع', exact: true }).last().click();
            await page.waitForFunction(() => document.querySelector('#push-title').value === '');
            assert.equal(sent, 1);
            await page.close();
        }
        console.log('PASS: desktop/mobile Arabic preview, no horizontal overflow, confirmation before sending, one request.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
