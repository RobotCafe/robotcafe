// Visible browser: save the gallery page HTML and Strikingly's embedded page data for inspection.
import { chromium } from 'playwright';
import fs from 'node:fs';
const b = await chromium.launch({ headless: false });
const p = await b.newPage({ viewport: { width: 1440, height: 900 } });
await p.goto('https://robotcafe.mystrikingly.com/gallery', { waitUntil: 'load', timeout: 60000 });
await p.waitForTimeout(5000);
const scratch = process.argv[2];
fs.writeFileSync(scratch + '/gallery.html', await p.content());
const keys = await p.evaluate(() => Object.keys(window).filter(k => /state|data|page|strik|\$S/i.test(k)));
console.log('window keys:', keys.join(', '));
const st = await p.evaluate(() => { try { return JSON.stringify(window.__PRELOADED_STATE__ || window.$S || null); } catch (e) { return String(e); } });
fs.writeFileSync(scratch + '/state.json', st || 'null');
await b.close();
