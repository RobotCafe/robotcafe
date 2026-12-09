// Workshop CRM, second check in a local WordPress Playground (see check-crm-walk.mjs):
// a lead made the way a website form does (with a file), the private file download,
// the private folder refusing web access, and a drop-in calculator (examples/cnc-calculator.php).
import { chromium } from 'playwright';

const BASE = 'http://127.0.0.1:9400';
const OUT = process.argv[2];
const problems = [];
const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1400, height: 1000 } });
const page = await context.newPage();
page.on('pageerror', (e) => problems.push('JS error: ' + e.message));
const check = async (where) => {
	const html = await page.content();
	for (const bad of ['Fatal error', 'Warning:</b>', 'Notice:</b>', 'Deprecated:</b>', 'critical error']) {
		if (html.includes(bad)) problems.push(where + ': ' + bad);
	}
};

await page.goto(BASE + '/wp-admin/', { waitUntil: 'load' });

// 1. A form hands in a lead with a file.
const res = await page.request.get(BASE + '/wp-admin/admin-post.php?action=wcrm_test_lead');
const made = await res.json();
console.log('lead made:', made.lead > 0 ? 'yes, id ' + made.lead : 'NO');

// 2. Dashboard lists it; the lead shows the file and the new-client badge.
await page.goto(BASE + '/wp-admin/admin.php?page=wcrm', { waitUntil: 'load' });
await check('dashboard');
console.log('dashboard new leads:', (await page.locator('.wcrm-stats div').first().innerText()).replace(/\s+/g, ' '));
await page.goto(made.link, { waitUntil: 'load' });
await check('lead');
await page.screenshot({ path: `${OUT}/20-lead-from-form.png`, fullPage: true });

// 3. The file downloads for the admin...
const [download] = await Promise.all([page.waitForEvent('download'), page.click('a:has-text("Download logo.svg")')]);
const stream = await download.createReadStream();
let body = '';
for await (const chunk of stream) body += chunk;
console.log('download as admin:', download.suggestedFilename(), body.includes('<svg') ? 'content OK' : 'WRONG CONTENT');

// ...and the private folder refuses everyone else (logged-out request).
const anon = await browser.newContext();
const priv = await anon.request.get(BASE + '/wp-content/uploads/wcrm-private/');
console.log('private folder, logged out: HTTP', priv.status(), (await priv.text()).length, 'bytes');
const dl = await anon.request.get(BASE + '/wp-admin/admin-post.php?action=wcrm_file&lead=' + made.lead + '&i=0', { maxRedirects: 0 });
console.log('file link, logged out: HTTP', dl.status());
await anon.close();
console.log('(Playground runs PHP without Apache, so .htaccess is not used here; on Hostinger LiteSpeed reads it.)');

// 4. Make a quote from it with the drop-in CNC calculator.
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('text=Make a quote')]);
const options = await page.locator('.wcrm-calc-select option').allInnerTexts();
console.log('calculators offered:', options.join(' | '));
await page.selectOption('.wcrm-calc-select', 'cnc');
const cnc = 'fieldset[data-calc="cnc"]';
await page.fill(`${cnc} input[name="wcrm[inputs][pieces]"]`, '60');
await page.fill(`${cnc} input[name="wcrm[inputs][machine_min]"]`, '90');
await page.fill(`${cnc} input[name="wcrm[inputs][material_cost]"]`, '45');
await page.waitForTimeout(1500);
console.log('CNC live price:\n' + (await page.locator('.wcrm-live').innerText()));
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('#publish')]);
await check('cnc quote saved');
await page.screenshot({ path: `${OUT}/21-cnc-quote.png`, fullPage: true });

// 5. The CNC rate card has its own settings tab.
await page.goto(BASE + '/wp-admin/admin.php?page=wcrm-settings&tab=calc_cnc', { waitUntil: 'load' });
await check('cnc settings');
console.log('CNC settings tab:', await page.locator('.nav-tab-active').innerText());

console.log('\nPROBLEMS:', problems.length ? '\n' + problems.join('\n') : 'none');
await browser.close();
