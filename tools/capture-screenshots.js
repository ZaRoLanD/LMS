/* Capture d'écran du LMS via Playwright-core + Chrome/Edge local. */
const path = require('path');
const fs = require('fs');
const { chromium } = require('playwright-core');

const BASE = process.env.LMS_URL || 'http://127.0.0.1:8092';
const OUT = path.resolve(__dirname, '..', 'docs', 'screenshots');

function findChannel() {
  return process.env.LMS_BROWSER_CHANNEL || 'msedge';
}

(async () => {
  const browser = await chromium.launch({
    channel: findChannel(),
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--force-device-scale-factor=1'],
  });
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 768 }, locale: 'fr-FR' });
  fs.mkdirSync(OUT, { recursive: true });

  async function shot(page, name) {
    await page.waitForTimeout(700);
    await page.screenshot({ path: path.join(OUT, `${name}.png`), fullPage: false });
    console.log(`OK ${name}`);
  }

  // 1. Page de connexion du panneau bibliothécaire
  const page = await ctx.newPage();
  await page.goto(`${BASE}/login.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot(page, '01-connexion-bibliothecaire');

  // 2. Connexion admin -> tableau de bord
  await page.fill('input[name="username"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('button[type="submit"], input[type="submit"]');
  await page.waitForLoadState('networkidle', { timeout: 30000 }).catch(() => {});
  console.log('URL après connexion:', page.url());
  await shot(page, '02-tableau-de-bord');

  // 3. Liste des livres
  await page.goto(`${BASE}/display-books.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot(page, '03-liste-des-livres');

  // 4. Emprunts en cours
  await page.goto(`${BASE}/issued-books.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot(page, '04-emprunts-en-cours');

  // 5. Déconnexion admin, connexion étudiant
  await page.goto(`${BASE}/logout.php`, { waitUntil: 'networkidle', timeout: 30000 }).catch(() => {});
  await page.goto(`${BASE}/user/index.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot(page, '05-site-public');

  await browser.close();
  console.log('Terminé.');
})().catch((e) => { console.error(e); process.exit(1); });
