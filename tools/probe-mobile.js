/* Sonde : affiche largeur du document et éléments les plus larges d'une page.
 * Usage : node tools/probe-mobile.js "shared/registration.php?role=student" */
const { chromium } = require('playwright-core');

const BASE = process.env.LMS_URL || 'http://127.0.0.1:8090';
const WIDTH = parseInt(process.env.LMS_WIDTH || '390', 10);
const target = process.argv[2] || 'login.php';

(async () => {
  const browser = await chromium.launch({
    channel: process.env.LMS_BROWSER_CHANNEL || 'msedge',
    headless: true,
    args: ['--no-sandbox', '--force-device-scale-factor=1'],
  });
  const ctx = await browser.newContext({
    viewport: { width: WIDTH, height: 844 },
    isMobile: true,
    hasTouch: true,
    deviceScaleFactor: 2,
  });
  const page = await ctx.newPage();
  await page.route('**/*', (route) =>
    route.request().url().startsWith(BASE) ? route.continue() : route.abort());

  await page.goto(`${BASE}/${target}`, { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(500);

  const info = await page.evaluate(() => {
    const vw = window.innerWidth;
    const rows = [];
    for (const el of document.querySelectorAll('body *')) {
      const s = getComputedStyle(el);
      if (s.display === 'none' || s.visibility === 'hidden') continue;
      const r = el.getBoundingClientRect();
      if (!r.width || !r.height) continue;
      const overflow = Math.max(r.right - vw, -r.left, r.width - vw);
      if (overflow > 1) {
        rows.push({
          sel: el.tagName.toLowerCase() + (el.id ? '#' + el.id : '')
            + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/).slice(0, 3).join('.') : ''),
          left: Math.round(r.left),
          right: Math.round(r.right),
          width: Math.round(r.width),
          pos: s.position,
          overflow: Math.round(overflow),
        });
      }
    }
    rows.sort((a, b) => b.overflow - a.overflow);
    return {
      url: location.href,
      vw,
      scrollW: document.documentElement.scrollWidth,
      bodyW: document.body.scrollWidth,
      rows: rows.slice(0, 12),
    };
  });

  console.log(JSON.stringify(info, null, 2));
  await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
