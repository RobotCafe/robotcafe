// Crawl robotcafe.mystrikingly.com in a VISIBLE Chrome window (headless is blocked with 403 by
// Strikingly's CloudFront). Writes content/site.json and reference/screenshots/{desktop,phone}/.
// Usage: node scripts/crawl_strikingly.mjs
import { chromium, devices } from 'playwright';
import fs from 'node:fs';

const BASE = 'https://robotcafe.mystrikingly.com';
const PAGES = ['/', '/gallery'];
fs.mkdirSync('content', { recursive: true });
for (const d of ['desktop', 'phone']) fs.mkdirSync(`reference/screenshots/${d}`, { recursive: true });

const browser = await chromium.launch({ headless: false });

async function scrollAll(page) {
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight + 800; y += 500) {
      window.scrollTo(0, y); await new Promise(r => setTimeout(r, 350));
    }
  });
  await page.waitForTimeout(2000);
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.waitForTimeout(500);
}

const out = [];
for (const [kind, opts] of [['desktop', { viewport: { width: 1440, height: 900 } }], ['phone', devices['iPhone 13']]]) {
  const ctx = await browser.newContext(kind === 'phone' ? { ...opts, userAgent: undefined } : opts);
  for (const path of PAGES) {
    const page = await ctx.newPage();
    const res = await page.goto(BASE + path, { waitUntil: 'load', timeout: 60000 });
    console.log(kind, path, 'status', res.status());
    await page.waitForTimeout(4000);
    await scrollAll(page);
    const name = path === '/' ? 'home' : path.slice(1);
    await page.screenshot({ path: `reference/screenshots/${kind}/${name}.png`, fullPage: true });
    if (kind === 'desktop') {
      const data = await page.evaluate(() => {
        const imgId = s => { const m = (s || '').match(/\/(\d+_\d+\.(?:png|jpe?g|gif|webp))/i); return m ? m[1] : null; };
        const secs = [...document.querySelectorAll('.s-section, li.slide, .slide')].filter(e => !e.parentElement.closest('.s-section, li.slide, .slide'));
        const read = root => ({
          id: root.id || null,
          classes: root.className && root.className.toString().slice(0, 120),
          headings: [...root.querySelectorAll('h1,h2,h3,h4,h5,h6')].map(h => ({ tag: h.tagName, text: h.innerText.trim() })).filter(h => h.text),
          text: root.innerText.trim(),
          images: [...new Set([...root.querySelectorAll('img')].map(i => imgId(i.currentSrc || i.src))
            .concat([...root.querySelectorAll('[style*="background"]')].map(e => imgId(e.getAttribute('style')))).filter(Boolean))],
          links: [...root.querySelectorAll('a[href]')].map(a => ({ href: a.getAttribute('href'), text: a.innerText.trim().slice(0, 80) })),
          buttons: [...root.querySelectorAll('button, input[type=submit]')].map(b => b.innerText || b.value),
          fields: [...root.querySelectorAll('input, textarea, select')].map(f => ({ type: f.type, name: f.name, placeholder: f.placeholder, label: f.labels && f.labels[0] ? f.labels[0].innerText.trim() : null })),
        });
        const meta = n => document.querySelector(`meta[name="${n}"], meta[property="${n}"]`)?.content || null;
        return {
          title: document.title, description: meta('description'), ogImage: meta('og:image'), ogTitle: meta('og:title'),
          sectionCount: secs.length,
          sections: secs.map(read),
          whole: read(document.body),
          iframes: [...document.querySelectorAll('iframe')].map(f => f.src).filter(Boolean),
        };
      });
      out.push({ path, url: BASE + path, ...data });
      console.log('  sections', data.sectionCount, 'images', data.whole.images.length, 'iframes', data.iframes.length);
    }
    await page.close();
  }
  await ctx.close();
}
fs.writeFileSync('content/site.json', JSON.stringify(out, null, 2));
console.log('wrote content/site.json');
await browser.close();
