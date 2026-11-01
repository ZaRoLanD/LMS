/* Capture d'écran du LMS via Playwright-core + Chrome/Edge local. */
const path = require('path');
const fs = require('fs');
const { chromium } = require('playwright-core');

const BASE = process.env.LMS_URL || 'http://127.0.0.1:8092';
const OUT = path.resolve(__dirname, '..', 'docs', 'screenshots');
const VIEWPORT = { width: 1440, height: 900 };
const MAX_HEIGHT = 1600;

function findChannel() {
  return process.env.LMS_BROWSER_CHANNEL || 'msedge';
}

/* Hauteur réellement occupée par le contenu : évite les bandes blanches en
 * bas des pages courtes et les tableaux coupés en bas des pages longues.
 * Les éléments fixes (bouton de thème) et les conteneurs plein écran
 * (sidebar en 100vh, wrappers) sont ignorés, mais leur contenu est mesuré. */
async function contentHeight(page) {
  return page.evaluate(() => {
    const inFixedLayer = (el) => {
      for (let node = el; node; node = node.parentElement) {
        if (getComputedStyle(node).position === 'fixed') {
          return true;
        }
      }
      return false;
    };
    let bottom = 0;
    for (const el of document.querySelectorAll('body *')) {
      const style = getComputedStyle(el);
      if (style.visibility === 'hidden' || style.display === 'none' || inFixedLayer(el)) {
        continue;
      }
      const rect = el.getBoundingClientRect();
      if (rect.height <= 0 || rect.height >= window.innerHeight - 2) {
        continue;
      }
      bottom = Math.max(bottom, rect.bottom + window.scrollY);
    }
    return Math.ceil(bottom);
  });
}

(async () => {
  const browser = await chromium.launch({
    channel: findChannel(),
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--force-device-scale-factor=1', '--hide-scrollbars'],
  });
  const ctx = await browser.newContext({ viewport: VIEWPORT, locale: 'fr-FR' });
  fs.mkdirSync(OUT, { recursive: true });

  /* Sans hauteur imposée, la capture est cadrée sur le contenu (pied de page
   * compris). Avec une hauteur, on garde une fenêtre de navigateur classique
   * qui montre toute la zone utile (cartes, tableau, pagination) sans les
   * grandes zones vides de la mise en page. */
  async function shot(page, name, options = {}) {
    await page.waitForTimeout(700);
    const height = options.height
      || Math.min(MAX_HEIGHT, Math.max(480, (await contentHeight(page)) + 24));
    await page.setViewportSize({ width: VIEWPORT.width, height });
    await page.waitForTimeout(250);
    await page.screenshot({ path: path.join(OUT, `${name}.png`), fullPage: !options.height });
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
  await shot(page, '02-tableau-de-bord', { height: 900 });

  // 3. Liste des livres (hauteur qui laisse voir la pagination en entier)
  await page.goto(`${BASE}/display-books.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot(page, '03-liste-des-livres', { height: 1120 });

  // 4. Emprunts en cours
  await page.goto(`${BASE}/issued-books.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot(page, '04-emprunts-en-cours', { height: 900 });

  // 5. Déconnexion admin, site public (portails étudiant / enseignant)
  await page.goto(`${BASE}/logout.php`, { waitUntil: 'networkidle', timeout: 30000 }).catch(() => {});
  await page.goto(`${BASE}/user/index.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await shot(page, '05-site-public');

  await browser.close();
  console.log('Terminé.');
})().catch((e) => { console.error(e); process.exit(1); });
