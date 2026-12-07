// Quick visual check of the live site: screenshots plus JS errors.
// Usage: node tools/check_live.mjs [ip]   (ip pins gianteye.ca, for when local DNS is stale)
import { chromium } from 'playwright';
import { mkdirSync } from 'fs';
const ip = process.argv[2];
const out = 'reference/check/';
mkdirSync(out, { recursive: true });
const b = await chromium.launch({ args: ip ? ['--host-resolver-rules=MAP gianteye.ca ' + ip] : [] });
const errs = [];
const watch = p => { p.on('pageerror', e => errs.push(e.message)); p.on('console', m => m.type() === 'error' && errs.push(m.text())); };

const p = await b.newPage({ viewport: { width: 1440, height: 900 } });
watch(p);
await p.goto('https://gianteye.ca/', { waitUntil: 'load' });
await p.waitForTimeout(1500);
await p.screenshot({ path: out + 'home-top.jpg', quality: 80 });
await p.mouse.wheel(0, 1100);
await p.waitForTimeout(1200);
await p.screenshot({ path: out + 'home-scrolled.jpg', quality: 80 });
const card = p.locator('.collection-card').first();
const cb = await card.boundingBox();
await p.mouse.move(100, 400);
await p.mouse.move(cb.x + cb.width * 0.85, cb.y + cb.height * 0.5, { steps: 4 });
await p.waitForTimeout(60);
console.log('cursor moving:', await p.evaluate(() => document.querySelector('.ge-cursor').style.transform));
await p.screenshot({ path: out + 'cursor-moving.jpg', quality: 80 });
await p.waitForTimeout(1200);
console.log('cursor settled:', await p.evaluate(() => document.querySelector('.ge-cursor').style.transform));
console.log('vars:', await p.evaluate(() => ['--scroll', '--top', '--mx', '--my'].map(v => v + '=' + document.documentElement.style.getPropertyValue(v)).join(' ')));
console.log('fonts:', await p.evaluate(() => [...new Set([...document.querySelectorAll('h1,h2,.site-title,.collection-card span')].map(e => getComputedStyle(e).fontFamily))].join(' | ')));

await p.goto('https://gianteye.ca/portfolio-collections/installations/', { waitUntil: 'load' });
await p.waitForTimeout(1800);
await p.screenshot({ path: out + 'collection.jpg', quality: 80 });

const m = await b.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
watch(m);
await m.goto('https://gianteye.ca/', { waitUntil: 'load' });
await m.waitForTimeout(1500);
await m.screenshot({ path: out + 'mobile.jpg', quality: 80 });
console.log('errors:', errs);
await b.close();
