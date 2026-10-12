/* Vérification visuelle : avatar sur les pages Profil (admin + étudiant). */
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
  fs.mkdirSync(OUT, { recursive: true });

  const admin = await ctx.newPage();
  await admin.goto(`${BASE}/login.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await admin.fill('input[name="username"]', 'admin');
  await admin.fill('input[name="password"]', 'admin');
  await admin.click('button[type="submit"], input[type="submit"]');
  await admin.waitForLoadState('networkidle', { timeout: 30000 }).catch(() => {});
  await admin.goto(`${BASE}/profile.php`, { waitUntil: 'networkidle', timeout: 30000 });
  await admin.waitForTimeout(600);
  await admin.screenshot({ path: path.join(OUT, '07-verification-avatar-profil.png') });
  console.log('OK profil admin');

  // Portail étudiant
  const stu = await ctx.newPage();
  await stu.goto(`${BASE}/user/index.php`, { waitUntil: 'networkidle', timeout: 30000 });
  // Clique sur « Connexion » puis connexion étudiante si le formulaire existe.
  await stu.fill('input[name="username"], input[name="email"]', 'mamun22').catch(() => {});
  await stu.fill('input[name="password"]', '123456').catch(() => {});
  await stu.click('button[type="submit"], input[type="submit"]').catch(() => {});
  await stu.waitForLoadState('networkidle', { timeout: 30000 }).catch(() => {});
  console.log('URL étudiant:', stu.url());
  await stu.waitForTimeout(600);
  await stu.screenshot({ path: path.join(OUT, '08-verification-avatar-etudiant.png') });
  console.log('OK portail étudiant');

  await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
