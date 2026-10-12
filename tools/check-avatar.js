/* Vérification visuelle : avatar initiale sur le tableau de bord. */
const path = require('path');
const fs = require('fs');
const { chromium } = require('playwright-core');

const BASE = process.env.LMS_URL || 'http://127.0.0.1:8092';
const OUT = path.resolve(__dirname, '..', 'docs', 'screenshots');

(async () => {
  const browser = await chromium.launch({
    channel: process.env.LMS_BROWSER_CHANNEL || 'msedge',
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--force-device-scale-factor=1'],
  });
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 768 }, locale: 'fr-FR' });
  const page = await ctx.newPage();

  await page.goto(`${BASE}/login.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await page.fill('input[name="username"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('button[type="submit"], input[type="submit"]');
  await page.waitForLoadState('networkidle', { timeout: 30000 }).catch(() => {});
  await page.waitForTimeout(700);
  fs.mkdirSync(OUT, { recursive: true });
  await page.screenshot({ path: path.join(OUT, '06-verification-avatar.png') });
  console.log('OK 06-verification-avatar —', page.url());

  await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
