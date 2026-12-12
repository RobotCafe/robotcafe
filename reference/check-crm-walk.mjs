// Walk through the Workshop CRM in a local WordPress Playground and take screenshots.
import { chromium } from 'playwright';
import { generateKeyPairSync } from 'node:crypto';

const BASE = 'http://127.0.0.1:9400';
const OUT = process.argv[2];
const log = (...a) => console.log(...a);
const problems = [];

const browser = await chromium.launch({ channel: process.env.PW_CHANNEL || undefined });
const context = await browser.newContext({ viewport: { width: 1400, height: 1000 } });
const page = await context.newPage();
page.on('pageerror', (e) => problems.push('JS error: ' + e.message));
page.on('console', (m) => { if (m.type() === 'error') problems.push('console: ' + m.text()); });

async function go(path) {
	await page.goto(BASE + path, { waitUntil: 'load' });
	await check(path);
}
async function check(where) {
	const html = await page.content();
	for (const bad of ['Fatal error', 'Parse error', 'Warning:</b>', 'Notice:</b>', 'Deprecated:</b>', 'There has been a critical error']) {
		if (html.includes(bad)) {
			const i = html.indexOf(bad);
			problems.push(`${where}: ${html.slice(i, i + 300).replace(/<[^>]+>/g, '')}`);
		}
	}
}
async function shot(name) {
	await page.screenshot({ path: `${OUT}/${name}.png`, fullPage: true });
	log('shot', name);
}
async function saveRecord() {
	// The publish/update button on a post edit screen.
	const btn = page.locator('#publish');
	await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), btn.click()]);
	await check('after save ' + page.url());
}

// Log in (Playground's --login logs in on the first visit).
await go('/wp-admin/');

// 1. Settings: business details.
await go('/wp-admin/admin.php?page=wcrm-settings&tab=business');
await page.fill('#wcrm-owner_email', 'owner@example.com');
await page.fill('#wcrm-phone', '250 555 0100');
await page.fill('#wcrm-payment', 'e-Transfer to owner@example.com\nCash on pickup');
await Promise.all([page.waitForNavigation(), page.click('#submit')]);
await check('settings saved');
await shot('01-settings-business');
await go('/wp-admin/admin.php?page=wcrm-settings&tab=pricing');
await shot('02-settings-pricing');
await go('/wp-admin/admin.php?page=wcrm-settings&tab=calc_laser');
await shot('03-settings-laser-rates');

// 2. A lead typed in by hand (like a phone call).
await go('/wp-admin/post-new.php?post_type=wcrm_lead');
await page.fill('input[name="wcrm[name]"]', 'Denman Chocolate');
await page.fill('input[name="wcrm[email]"]', 'shop@example.com');
await page.fill('textarea[name="wcrm[message]"]', '3 piece engraving job on our wooden boxes, we supply the boxes');
await saveRecord();
await shot('04-lead');

// 3. Lead -> quote.
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('text=Make a quote')]);
await check('new quote');
const jobStart = await page.inputValue('input[name="wcrm[job]"]');
if (jobStart) problems.push('Job should start empty, got: ' + jobStart);
await page.fill('input[name="wcrm[job]"]', '3 piece engraving job');
const laser = 'fieldset[data-calc="laser"]';
await page.fill(`${laser} input[name="wcrm[inputs][pieces]"]`, '3');
await page.fill(`${laser} input[name="wcrm[inputs][machine_min]"]`, '10');
await page.fill(`${laser} input[name="wcrm[inputs][cleanup_min]"]`, '10');
await page.fill(`${laser} input[name="wcrm[inputs][setups]"]`, '2');
await page.selectOption(`${laser} select[name="wcrm[inputs][customer_material]"]`, 'yes');
await page.waitForSelector('.wcrm-live .total', { timeout: 15000 });
await page.waitForTimeout(1200);
const live = await page.locator('.wcrm-live').innerText();
log('LIVE PRICE:\n' + live);
// "What the client sees" must follow the form before saving (0.2.1).
const liveTotal = (live.match(/TOTAL \(CAD\)\s*\$[\d,.]+/) || [''])[0];
const unsaved = await page.locator('.wcrm-preview').innerText();
const unsavedTotal = (unsaved.match(/TOTAL \(CAD\)\s*\$[\d,.]+/) || [''])[0];
log('CLIENT VIEW BEFORE SAVE:', unsavedTotal, '| job shown:', unsaved.includes('3 piece engraving job'));
if (!liveTotal || unsavedTotal !== liveTotal) problems.push(`client view not live: "${unsavedTotal}" vs "${liveTotal}"`);
if (!unsaved.includes('3 piece engraving job')) problems.push('client view does not show the unsaved job');
await shot('05-quote-live');
await saveRecord();
const doc = await page.locator('.wcrm-preview').innerText();
log('SAVED QUOTE TOTAL LINE:', (doc.match(/TOTAL \(CAD\)\s*\$[\d,.]+/) || ['none'])[0]);
await shot('06-quote-saved');
const quoteUrl = page.url();

// 4. Small job: minimum on, then off; GST+PST ticked.
await page.fill(`${laser} input[name="wcrm[inputs][machine_min]"]`, '2');
await page.fill(`${laser} input[name="wcrm[inputs][cleanup_min]"]`, '0');
await page.fill(`${laser} input[name="wcrm[inputs][setups]"]`, '1');
await page.check('input[name="wcrm[opts][taxes][]"][value="0"]');
await page.check('input[name="wcrm[opts][taxes][]"][value="1"]');
await page.waitForTimeout(1500);
log('SMALL JOB, MINIMUM ON, TAX:\n' + (await page.locator('.wcrm-live').innerText()));
await page.uncheck('input[name="wcrm[opts][minimum_on]"]');
await page.waitForTimeout(1500);
log('SMALL JOB, MINIMUM OFF, TAX:\n' + (await page.locator('.wcrm-live').innerText()));
await shot('07-quote-minimum-off-tax');

// 5. Switch to the 3D printing calculator and add an extra line.
await page.selectOption('.wcrm-calc-select', 'print3d');
const p3 = 'fieldset[data-calc="print3d"]';
await page.fill(`${p3} input[name="wcrm[inputs][pieces]"]`, '2');
await page.fill(`${p3} input[name="wcrm[inputs][print_hrs]"]`, '4');
await page.fill(`${p3} input[name="wcrm[inputs][grams]"]`, '120');
await page.fill(`${p3} input[name="wcrm[inputs][post_min]"]`, '15');
await page.fill('input[name="wcrm[extra][0][desc]"]', 'Delivery to Courtenay');
await page.fill('input[name="wcrm[extra][0][unit]"]', '20');
await page.waitForTimeout(1500);
log('3D PRINT + DELIVERY:\n' + (await page.locator('.wcrm-live').innerText()));
// Back to the original laser quote values for the invoice test.
await page.selectOption('.wcrm-calc-select', 'laser');
await page.fill(`${laser} input[name="wcrm[inputs][machine_min]"]`, '10');
await page.fill(`${laser} input[name="wcrm[inputs][cleanup_min]"]`, '10');
await page.fill(`${laser} input[name="wcrm[inputs][setups]"]`, '2');
await page.check('input[name="wcrm[opts][minimum_on]"]');
await page.uncheck('input[name="wcrm[opts][taxes][]"][value="0"]');
await page.uncheck('input[name="wcrm[opts][taxes][]"][value="1"]');
await page.fill('input[name="wcrm[extra][0][desc]"]', '');
await page.fill('input[name="wcrm[extra][0][unit]"]', '');
await saveRecord();

// 6. Send (Playground has no mail server: expect a clear error notice, not a crash).
// A throwaway DKIM key for the test helper, which signs like robotcafe-core does on the site.
{
	const { privateKey } = generateKeyPairSync('rsa', { modulusLength: 1024, privateKeyEncoding: { type: 'pkcs8', format: 'pem' }, publicKeyEncoding: { type: 'spki', format: 'pem' } });
	await page.request.post(BASE + '/wp-admin/admin-post.php?action=wcrm_test_dkim_key', { form: { key: privateKey } });
}
page.once('dialog', (d) => d.accept());
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('.wcrm-send')]);
await check('after send');
log('SEND NOTICE:', (await page.locator('.notice').first().innerText().catch(() => 'none')).trim());
{
	// The message as built (test helper): HTML + plain text, Message-ID on the site, no stylesheet link.
	const back = page.url();
	await page.goto(BASE + '/wp-admin/admin-post.php?action=wcrm_test_last_mail');
	const mime = await page.innerText('body');
	const want = { 'multipart/alternative': /multipart\/alternative/i, 'text/plain part': /Content-Type: text\/plain/i, 'text/html part': /Content-Type: text\/html/i, 'Message-ID on site': /Message-ID: <[^@>]+@127\.0\.0\.1/i };
	for (const [k, re] of Object.entries(want)) if (!re.test(mime)) problems.push('mail: missing ' + k);
	if (/fonts\.googleapis/.test(mime)) problems.push('mail: has a Google Fonts link');
	log('MAIL CHECK:', Object.keys(want).filter((k) => want[k].test(mime)).join(', '));
	// No mailbox: the owner's address is the Reply-To, so replies do not bounce.
	if (!/^Reply-To: .*owner@example\.com/mi.test(mime)) problems.push('mail: no Reply-To to the owner (no SMTP)');
		// The site's own DKIM signature stays on mail sent by PHP mail.
		if (!/^DKIM-Signature:/mi.test(mime)) problems.push('mail: no DKIM signature (no SMTP)');
	// With "Send from" as an SMTP mailbox: no Reply-To (a free-mail Reply-To scores as spam), still a BCC copy.
	await page.goto(BASE + '/wp-admin/admin-post.php?action=wcrm_test_smtp_on');
	await page.goto(back);
	page.once('dialog', (d) => d.accept());
	await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('.wcrm-send')]);
	await check('after SMTP send');
	const replyNote = (await page.locator('.wcrm-send').locator('xpath=../following-sibling::p[1]').innerText()).trim();
	await page.goto(BASE + '/wp-admin/admin-post.php?action=wcrm_test_last_mail');
	const mime2 = await page.innerText('body');
	if (/^Reply-To:/mi.test(mime2)) problems.push('mail (SMTP): still has a Reply-To');
	if (!/^From: .*invoices@/mi.test(mime2)) problems.push('mail (SMTP): From is not the mailbox');
	if (!/multipart\/alternative/i.test(mime2)) problems.push('mail (SMTP): not multipart');
		// A sending service signs the mail itself and changes the body, so ours is dropped.
		if (/^DKIM-Signature:/mi.test(mime2)) problems.push('mail (SMTP service): still has our DKIM signature');
	log('SMTP MAIL:', (mime2.match(/^(From|Reply-To|To|Bcc):.*$/gmi) || []).join(' | '), '|| NOTE:', replyNote);
	await page.goto(back);
}
await shot('08-quote-after-send');

// 7. Quote -> invoice.
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('button[value="invoice"]')]);
await check('invoice');
log('INVOICE NOTICE:', (await page.locator('.notice').first().innerText().catch(() => 'none')).trim());
log('INVOICE TOTAL:', ((await page.locator('.wcrm-preview').innerText()).match(/TOTAL \(CAD\)\s*\$[\d,.]+/) || ['none'])[0]);
await shot('09-invoice');

// 8. Print view.
const printHref = await page.locator('a:has-text("Print / PDF")').getAttribute('href');
const printPage = await page.context().newPage();
await printPage.setViewportSize({ width: 900, height: 1100 });
await printPage.goto(printHref);
await printPage.screenshot({ path: `${OUT}/10-invoice-print.png`, fullPage: true });
log('shot 10-invoice-print');
await printPage.close();

// 9. Mark paid.
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.click('button[value="paid"]')]);
await check('paid');
await shot('11-invoice-paid');

// 10. Gmail link is built.
log('GMAIL LINK starts:', ((await page.locator('a:has-text("Open in Gmail")').getAttribute('href')) || '').slice(0, 90));

// 11. Lists, client, dashboard.
for (const [path, name] of [
	['/wp-admin/edit.php?post_type=wcrm_quote', '12-quotes-list'],
	['/wp-admin/edit.php?post_type=wcrm_invoice', '13-invoices-list'],
	['/wp-admin/edit.php?post_type=wcrm_client', '14-clients-list'],
	['/wp-admin/admin.php?page=wcrm', '15-dashboard'],
]) {
	await go(path);
	await shot(name);
}
// The client's history.
await go('/wp-admin/edit.php?post_type=wcrm_client');
await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.locator('a.row-title').first().click()]);
await check('client');
await shot('16-client');

// The quote again: status should be Invoiced.
await go(quoteUrl.replace(BASE, ''));
log('QUOTE STATUS NOW:', await page.locator('select[name="wcrm[status]"]').inputValue());

log('\nPROBLEMS:', problems.length ? '\n' + problems.join('\n') : 'none');
await browser.close();
