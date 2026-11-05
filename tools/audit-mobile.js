/* Audit responsive du LMS : charge chaque page en largeur mobile, mesure les
 * débordements horizontaux et capture une image plein page.
 *
 * Usage :
 *   node tools/audit-mobile.js                 # 390x844 (iPhone 12/13/14)
 *   LMS_WIDTH=360 node tools/audit-mobile.js   # petits Android
 *   LMS_WIDTH=768 node tools/audit-mobile.js   # tablette
 *   LMS_ONLY=dashboard.php,display-books.php node tools/audit-mobile.js
 *   LMS_THEME=dark node tools/audit-mobile.js
 *
 * Sortie : un rapport texte et des captures dans docs/screenshots/mobile/.
 * Code de sortie 1 si au moins une page déborde horizontalement.
 */
const path = require('path');
const fs = require('fs');
const { chromium } = require('playwright-core');

const BASE = process.env.LMS_URL || 'http://127.0.0.1:8090';
const OUT = path.resolve(__dirname, '..', process.env.LMS_OUT || 'docs/screenshots/mobile');
const WIDTH = parseInt(process.env.LMS_WIDTH || '390', 10);
const HEIGHT = parseInt(process.env.LMS_HEIGHT || '844', 10);
const THEME = process.env.LMS_THEME || 'light';

/* Pages réelles du panneau bibliothécaire. Les scripts de traitement
 * (delete-book.php, approve.php, return.php…) ne rendent pas d'interface et
 * sont donc exclus : ils sont vérifiés par la chasse aux erreurs PHP. */
const ADMIN_PAGES = [
  'dashboard.php', 'profile.php', 'changepass.php',
  'all-student-info.php', 'all-teacher-info.php',
  'add-book.php', 'display-books.php',
  'student-issue-book.php', 'teacher-issue-book.php', 'issued-books.php',
  'return-book.php', 'st-return-book.php', 'tch-return-book.php',
  'add-student.php', 'add-teacher.php', 'members.php', 'view-users.php',
  'status.php', 'fine.php', 'requested-books.php',
  'send-to-student.php', 'send-to-teacher.php', 'update-details.php',
];

const SHARED_PAGES = [
  'shared/dashboard.php?role=student', 'shared/books.php?role=student',
  'shared/my-issued-books.php?role=student', 'shared/request-book.php?role=student',
  'shared/notifications.php?role=student', 'shared/profile.php?role=student',
  'shared/changepass.php?role=student',
];

const PUBLIC_PAGES = [
  'login.php', 'index.php', 'registration.php',
  'user/index.php', 'user/contactus.php',
  'shared/registration.php?role=student', 'shared/lost-password.php?role=student',
];

const only = process.env.LMS_ONLY ? process.env.LMS_ONLY.split(',') : null;
const keep = (p) => !only || only.some((o) => p.includes(o));

(async () => {
  const browser = await chromium.launch({
    channel: process.env.LMS_BROWSER_CHANNEL || 'msedge',
    headless: true,
    args: ['--no-sandbox', '--disable-dev-shm-usage', '--force-device-scale-factor=1'],
  });
  const ctx = await browser.newContext({
    viewport: { width: WIDTH, height: HEIGHT },
    locale: 'fr-FR',
    isMobile: WIDTH <= 991,
    hasTouch: WIDTH <= 991,
    deviceScaleFactor: parseInt(process.env.LMS_DPR || '2', 10),
  });
  fs.mkdirSync(OUT, { recursive: true });

  await ctx.addInitScript(`try { localStorage.setItem('lms-theme', '${THEME}'); } catch (e) {}`);

  const page = await ctx.newPage();

  // Les polices Google et autres ressources externes ralentissent l'audit
  // (et échouent hors ligne) : on les coupe, le rendu local est identique.
  await page.route('**/*', (route) => {
    const url = route.request().url();
    return url.startsWith(BASE) ? route.continue() : route.abort();
  });

  const measure = () => page.evaluate(() => {
    const vw = window.innerWidth;
    const doc = document.documentElement;

    // Élément dans un conteneur qui défile déjà horizontalement (tableau) ou
    // dans un carrousel qui rogne volontairement ses diapositives.
    const inScroller = (el) => {
      for (let n = el.parentElement; n && n !== document.body; n = n.parentElement) {
        if (n.classList && (n.classList.contains('owl-carousel')
            || n.classList.contains('slide-carousel')
            || n.classList.contains('owl-stage'))) {
          return true;
        }
        const s = getComputedStyle(n);
        if (/(auto|scroll)/.test(s.overflowX) && n.scrollWidth > n.clientWidth + 1) {
          return true;
        }
      }
      return false;
    };

    const offenders = [];
    for (const el of document.querySelectorAll('body *')) {
      const style = getComputedStyle(el);
      if (style.position === 'fixed' || style.display === 'none' || style.visibility === 'hidden') continue;
      const r = el.getBoundingClientRect();
      if (r.width === 0 || r.height === 0) continue;
      // Hors champ à gauche (tiroir de navigation fermé) : ce n'est pas un débordement.
      if (r.right < 1) continue;
      const overflow = Math.max(r.right - vw, r.width - vw);
      if (overflow > 1 && !inScroller(el)) {
        offenders.push({
          sel: el.tagName.toLowerCase()
            + (el.id ? '#' + el.id : '')
            + (el.className && typeof el.className === 'string'
              ? '.' + el.className.trim().split(/\s+/).slice(0, 3).join('.') : ''),
          overflow: Math.round(overflow),
        });
      }
    }
    // Déduplique par sélecteur en gardant le pire débordement.
    const worst = new Map();
    for (const o of offenders) {
      const prev = worst.get(o.sel);
      if (!prev || prev.overflow < o.overflow) worst.set(o.sel, o);
    }

    const interactive = Array.from(document.querySelectorAll('a, button, input[type=submit], [role=button]'))
      .filter((el) => {
        const r = el.getBoundingClientRect();
        const s = getComputedStyle(el);
        if (r.width === 0 || r.height === 0 || s.visibility === 'hidden') return false;
        // Un lien au fil du texte n'a pas besoin d'une cible de 44 px de haut.
        if (el.tagName === 'A' && s.display.includes('inline') && r.height < 28) return false;
        return r.height < 40 || r.width < 40;
      });

    return {
      scrollW: doc.scrollWidth,
      vw,
      // Sur mobile, le panneau latéral ne doit pas pousser le contenu sous la ligne de flottaison.
      contentTop: (() => {
        const c = document.querySelector('.content');
        return c ? Math.round(c.getBoundingClientRect().top + window.scrollY) : 0;
      })(),
      smallText: (() => {
        let n = 0;
        for (const el of document.querySelectorAll('body p, body td, body th, body li, body label, body span')) {
          if (el.children.length === 0 && el.textContent.trim() && parseFloat(getComputedStyle(el).fontSize) < 12) n++;
        }
        return n;
      })(),
      smallTargets: interactive.length,
      smallTargetsList: interactive.slice(0, 6).map((el) => {
        const r = el.getBoundingClientRect();
        return `${el.tagName.toLowerCase()}${el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/)[0] : ''} ${Math.round(r.width)}x${Math.round(r.height)}`;
      }),
      top: [...worst.values()].sort((a, b) => b.overflow - a.overflow).slice(0, 5),
    };
  });

  const results = [];

  async function audit(url, label, shot) {
    await page.goto(`${BASE}/${url}`, { waitUntil: 'domcontentloaded', timeout: 15000 }).catch(() => {});
    await page.waitForTimeout(250);
    const m = await measure();
    let file = '';
    if (shot) {
      file = path.join(OUT, `${String(results.length + 1).padStart(2, '0')}-${label.replace(/[^a-z0-9]+/gi, '-').toLowerCase()}.png`);
      await page.screenshot({ path: file, fullPage: true });
    }
    results.push({ url, label, ...m, file });
    const flag = (m.scrollW > WIDTH + 1 || m.vw > WIDTH + 1 || m.top.length ? 'DÉBORDE' : 'ok     ');
    console.log(`${flag} ${String(m.scrollW).padStart(4)}px  contenu à ${String(m.contentTop).padStart(4)}px  ${label}`);
    for (const o of m.top) console.log(`         ${o.sel}  +${o.overflow}px`);
  }

  // --- panneau bibliothécaire (connecté)
  const login = async (user, pass) => {
    await page.goto(`${BASE}/login.php`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="username"]', user);
    await page.fill('input[name="password"]', pass);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => {}),
      page.click('button[type="submit"], input[type="submit"]'),
    ]);
  };

  if (ADMIN_PAGES.filter(keep).length) {
    await login(process.env.LMS_ADMIN || 'admin', process.env.LMS_ADMIN_PASS || 'admin');
    for (const p of ADMIN_PAGES.filter(keep)) await audit(p, `admin-${p}`, true);
  }

  // --- portail étudiant : compte de démonstration (voir project.sql)
  if (SHARED_PAGES.filter(keep).length) {
    await page.goto(`${BASE}/logout.php`, { waitUntil: 'domcontentloaded' }).catch(() => {});
    await page.goto(`${BASE}/shared/index.php?role=student`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="username"]', process.env.LMS_STUDENT || 'mamun22');
    await page.fill('input[name="password"]', process.env.LMS_STUDENT_PASS || '123456');
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }).catch(() => {}),
      page.click('button[type="submit"], input[type="submit"]'),
    ]);
    for (const p of SHARED_PAGES.filter(keep)) await audit(p, p, true);
  }

  // --- pages publiques (session fermée)
  await page.goto(`${BASE}/logout.php`, { waitUntil: 'domcontentloaded' }).catch(() => {});
  for (const p of PUBLIC_PAGES.filter(keep)) await audit(p, `public-${p}`, true);

  await browser.close();

  /* Une page est refusée si elle défile horizontalement OU si du contenu est
   * rogné par un ancêtre en overflow:hidden (le débordement invisible). */
  const bad = results.filter((r) => r.scrollW > WIDTH + 1 || r.layoutWidth > WIDTH + 1 || r.top.length > 0);
  const report = {
    viewport: `${WIDTH}x${HEIGHT}`,
    theme: THEME,
    pages: results.length,
    overflowing: bad.length,
    details: results.map((r) => ({
      page: r.url,
      scrollWidth: r.scrollW,
      layoutWidth: r.vw,
      offenders: r.top,
      smallText: r.smallText,
      smallTargets: r.smallTargets,
      smallTargetsList: r.smallTargetsList,
    })),
  };
  fs.writeFileSync(path.join(OUT, 'rapport.json'), JSON.stringify(report, null, 2));
  console.log(`\n${bad.length} page(s) sur ${results.length} débordent ou sont rognées en ${WIDTH}px.`);
  process.exit(bad.length ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(2); });
