// Renders out/share/*.html into 1200x630 JPG link preview cards.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

(async () => {
  const dir = path.join(__dirname, 'out', 'share');
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1200, height: 630 }, deviceScaleFactor: 1 });
  for (const f of fs.readdirSync(dir).filter((n) => n.endsWith('.html'))) {
    await page.goto('file://' + path.join(dir, f));
    await page.evaluate(() => document.fonts.ready);
    const out = path.join(dir, f.replace('.html', '.jpg'));
    await page.screenshot({ path: out, type: 'jpeg', quality: 88 });
    console.log(f, fs.statSync(out).size);
  }
  await browser.close();
})();
