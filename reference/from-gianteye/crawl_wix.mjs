// Crawl the published GIANT EYE Wix site with a real browser and write content/site.json
// Usage: npm i playwright && npx playwright install chromium && node tools/crawl_wix.mjs
//
// Wix pages never go "network idle" (analytics etc. keep polling), so we wait for the
// load event plus a fixed settle time, scroll to trigger lazy images, then read the DOM.
// Runs CONCURRENCY pages in parallel and saves a full-page desktop screenshot of each.
import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = 'https://ndecosson.wixsite.com/gianteye';
const START = ['', '/about', '/cv', '/blog',
  '/portfolio-collections/public-light-sculptures',
  '/portfolio-collections/installations',
  '/portfolio-collections/digital-art'];
const CONCURRENCY = 4;
const SHOTS = 'reference/screenshots/desktop';

const norm = u => u.split('#')[0].split('?')[0].replace(/\/$/, '');
const seen = new Set();
const queue = START.map(p => norm(BASE + p));
queue.forEach(u => seen.add(u));
const pages = [];

fs.mkdirSync('content', { recursive: true });
fs.mkdirSync(SHOTS, { recursive: true });

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });

async function scrollAll(page) {
  await page.evaluate(async () => {
    await new Promise(resolve => {
      let y = 0;
      const t = setInterval(() => {
        window.scrollBy(0, 600); y += 600;
        if (y > document.body.scrollHeight + 600) { clearInterval(t); resolve(); }
      }, 300);
    });
  });
  await page.waitForTimeout(1500);
  await page.evaluate(() => window.scrollTo(0, 0));
}

async function crawl(url) {
  const page = await ctx.newPage();
  try {
    await page.goto(url, { waitUntil: 'load', timeout: 45000 });
    await page.waitForTimeout(3000);
    await scrollAll(page);
    const data = await page.evaluate((base) => {
      const orig = s => { const m = (s || '').match(/static\.wixstatic\.com\/media\/([A-Za-z0-9_]+~mv2\.[a-z0-9]+)/); return m ? m[1] : null; };
      const main = document.querySelector('main') || document.body;
      const imgs = [...main.querySelectorAll('img')].map(i => orig(i.currentSrc || i.src)).filter(Boolean);
      const bg = [...main.querySelectorAll('[style*="wixstatic"]')].map(e => orig(e.getAttribute('style'))).filter(Boolean);
      const links = [...document.querySelectorAll('a[href]')].map(a => ({ href: a.href, text: a.innerText.trim().slice(0, 80) }));
      return {
        title: document.title,
        headings: [...main.querySelectorAll('h1,h2,h3,h4')].map(h => ({ tag: h.tagName, text: h.innerText.trim() })),
        text: main.innerText.replace(/Skip to Main Content|This website was built on Wix\. Create yours today\.|Get Started/g, '').trim(),
        images: [...new Set([...imgs, ...bg])],
        iframes: [...document.querySelectorAll('iframe')].map(f => f.src).filter(Boolean),
        videos: [...document.querySelectorAll('video source, video')].map(v => v.currentSrc || v.src).filter(Boolean),
        links,
        internal: links.map(l => l.href).filter(h => h.startsWith(base + '/'))
      };
    }, BASE);
    const rel = url.replace(BASE, '') || '/';
    const shot = (rel === '/' ? 'home' : rel.slice(1).replace(/\//g, '__')) + '.png';
    await page.screenshot({ path: `${SHOTS}/${shot}`, fullPage: true });
    for (const l of data.internal) {
      const k = norm(l);
      if (!seen.has(k) && (/\/portfolio-collections\/|\/post\/|\/about|\/cv|\/blog/).test(k)) { seen.add(k); queue.push(k); }
    }
    console.log('ok', rel, data.images.length, 'images', data.iframes.length, 'iframes');
    return { path: rel, url, screenshot: shot, ...data };
  } finally {
    await page.close();
  }
}

async function worker() {
  while (queue.length) {
    const url = queue.shift();
    let result;
    for (let attempt = 1; attempt <= 2 && !result; attempt++) {
      try { result = await crawl(url); }
      catch (e) {
        console.log(`FAIL (attempt ${attempt})`, url, String(e).slice(0, 120));
        if (attempt === 2) result = { path: url.replace(BASE, '') || '/', url, error: String(e) };
      }
    }
    pages.push(result);
  }
}

// Workers exit when the queue is momentarily empty, so loop until nothing new was discovered.
while (queue.length) await Promise.all(Array.from({ length: CONCURRENCY }, worker));

pages.sort((a, b) => a.path.localeCompare(b.path));
fs.writeFileSync('content/site.json', JSON.stringify(pages, null, 2));
console.log('wrote content/site.json with', pages.length, 'pages,', pages.filter(p => p.error).length, 'errors');
await browser.close();
