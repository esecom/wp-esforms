// Screenshots für WordPress.org (siehe LIESMICH.md). Braucht das ddev-WordPress
// unter http://localhost:32951 und esForms lokal unter http://localhost:8123.
const { chromium } = require('playwright');
const wp = 'http://localhost:32951';
const esf = 'http://localhost:8123';
const out = __dirname + '/shots/';
const step = process.argv[2] || 'all';

(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 860 }, deviceScaleFactor: 1 });
  const page = await ctx.newPage();

  if (step === 'all' || step === 'wp') {
    await page.goto(wp + '/wp-login.php');
    await page.fill('#user_login', process.env.WP_USER);
    await page.fill('#user_pass', process.env.WP_PASS);
    await page.click('#wp-submit');
    await page.waitForURL(/wp-admin/);

    // Einstellungen
    await page.goto(wp + '/wp-admin/options-general.php?page=esecom-esforms');
    // Lokal heißt der Dienst „localhost“; im Bild steht die echte Adresse.
    await page.evaluate(() => document.querySelectorAll('.wrap p').forEach((p) => { p.innerHTML = p.innerHTML.replace(' on localhost.', ' on forms.esecom.de.'); }));
    await page.screenshot({ path: out + 'settings.png' });

    // Editor: Block auswählen
    await page.goto(wp + '/wp-admin/post.php?post=5&action=edit');
    await page.waitForTimeout(3000);
    const guide = page.locator('.edit-post-welcome-guide, .editor-welcome-guide');
    if (await guide.count()) { await page.keyboard.press('Escape'); await page.waitForTimeout(500); }
    const canvas = page.frameLocator('iframe[name="editor-canvas"]');
    await canvas.locator('.wp-block-esecom-esforms-form').click({ position: { x: 20, y: 20 } });
    await page.waitForTimeout(3000);
    await page.screenshot({ path: out + 'editor.png' });

    // Liste der Formulare aufklappen
    const combo = page.locator('.components-combobox-control input');
    await combo.click();
    await combo.fill('');
    await page.waitForTimeout(800);
    await page.screenshot({ path: out + 'editor-list.png' });

    // Website
    const pub = await browser.newContext({ viewport: { width: 1280, height: 1100 } });
    const w = await pub.newPage();
    await w.goto(wp + '/?page_id=5');
    await w.waitForTimeout(3000);
    await w.screenshot({ path: out + 'website.png' });
  }

  if (step === 'all' || step === 'esf') {
    const e = await (await browser.newContext({ viewport: { width: 1280, height: 860 } })).newPage();
    await e.goto(esf + '/login');
    const pw = e.getByText('Mit E-Mail und Passwort anmelden');
    if (await pw.count()) await pw.click();
    await e.fill('input[type=email]', process.env.ESF_USER);
    await e.fill('input[type=password]', process.env.ESF_PASS);
    await e.locator('form button').last().click();
    await e.waitForURL(/forms/);
    const q = new URLSearchParams({
      site: 'https://www.sunnyside-bakery.com',
      name: 'Sunny Side Bakery',
      return: 'https://www.sunnyside-bakery.com/wp-admin/options-general.php?page=esecom-esforms&esforms_connect=1',
      state: 'demo0000000000000000000000',
    });
    await e.goto(esf + '/wordpress/verbinden?' + q);
    await e.waitForTimeout(1000);
    await e.screenshot({ path: out + 'confirm.png' });
  }

  await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
