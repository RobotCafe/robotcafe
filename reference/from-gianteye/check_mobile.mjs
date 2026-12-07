// Phone check of the live site: menu, tile focus, tap ripple. Screenshots to reference/check/.
// Usage: node tools/check_mobile.mjs [ip]   (ip pins gianteye.ca, for when local DNS is stale)
import { chromium, devices } from 'playwright';
import { mkdirSync } from 'fs';
const ip = process.argv[2];
const out = 'reference/check/';
mkdirSync(out, { recursive: true });
const b = await chromium.launch({ args: ip ? ['--host-resolver-rules=MAP gianteye.ca ' + ip] : [] });
const ctx = await b.newContext({ ...devices['iPhone 13'] });
const p = await ctx.newPage();
const errs = [];
p.on('pageerror', e => errs.push(e.message));
p.on('console', m => m.type() === 'error' && errs.push(m.text()));
await p.goto('https://gianteye.ca/', { waitUntil: 'load' });
await p.waitForTimeout(1500);

await p.tap('.nav-toggle');
await p.waitForTimeout(900);
console.log('menu:', await p.evaluate(() => ({ open: document.querySelector('.site-header').classList.contains('open'), label: document.querySelector('.nav-toggle').textContent, locked: document.documentElement.classList.contains('ge-menu-open') })));
await p.screenshot({ path: out + 'm-menu.jpg', quality: 80 });
await p.tap('.nav-toggle');
await p.waitForTimeout(500);

await p.evaluate(() => window.scrollTo(0, 700));
await p.waitForTimeout(1600);
console.log('focus:', await p.evaluate(() => [...document.querySelectorAll('.in-focus span')].map(s => s.textContent)), await p.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--mx')));
await p.screenshot({ path: out + 'm-focus.jpg', quality: 80 });

// tap ripple on a non-link spot
const cdp = await ctx.newCDPSession(p);
await cdp.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x: 195, y: 420 }] });
await cdp.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
await p.waitForTimeout(180);
console.log('ripples:', await p.evaluate(() => document.querySelectorAll('.ge-ripple').length));
await p.screenshot({ path: out + 'm-ripple.jpg', quality: 80 });
console.log('errors:', errs);
await b.close();
