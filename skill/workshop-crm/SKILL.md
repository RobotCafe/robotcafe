---
name: "workshop-crm"
description: "Use when adding a CRM, quoting or invoicing to a small business's WordPress site (leads from a contact form, quotes with a pricing calculator, invoices, paid), when writing a new pricing calculator (laser, 3D printing, CNC, vinyl, any trade), when making a site's form mail pass DMARC on Hostinger shared hosting with DKIM, or when carrying the Workshop CRM from robotcafe.ca over to another web project."
---

# Workshop CRM: install, extend, carry over

Workshop CRM is a WordPress plugin built for robotcafe.ca (Dec 2026): website request -> **lead**
-> **quote** (priced by a pluggable calculator) -> **invoice** -> **paid**, all private in wp-admin.
One install per site; nothing site-specific in the code.

- Source of truth: `plugins/workshop-crm/` in the RobotCafe repo
  (`C:\Users\DenmanNic\Projects\RobotCafe`, GitHub `RobotCafe/robotcafe`, public).
- The owner's manual is the plugin's `README.md`: daily use, settings, calculators, email, testing.
  Read it before changing anything, and point the owner to it rather than re-explaining.
- Copy the plugin into the new project; do not edit Robot Café's copy for another site. If several
  sites end up using it, propose moving it to its own repository.

## Rules
- Before any upload, DNS change or delete on a live site: name the exact domain in plain words and
  wait for a yes. The Hostinger account holds several live sites (slowocean.ca must never be touched).
- Secrets (application passwords, DKIM private keys) only in gitignored places: `.env`, `secrets/`.
  Personal details (owner email, phone, e-Transfer address) go in CRM > Settings on the site, never in code.
- Keep the project's `CHANGELOG.md` up to date at every step (the owner asked for this on every project).
- Commit or push only when asked. Before committing to a public repo, check the staged diff for
  private keys, emails and phone numbers.

## Carrying it over to a new site
1. **Ask first** (the answers are settings, not code): business name and tagline, number prefix
   (initials, e.g. RC), who receives replies (owner email), "send from" address on the site's
   domain (e.g. invoices@domain), how clients pay, quote validity and terms, minimum order,
   rush %, quantity breaks, which taxes (BC: GST 5 %, PST 7 %; off unless registered), and which
   calculators the trade needs (get the owner's spreadsheet or price list if there is one).
2. **Copy** `plugins/workshop-crm/` into the project's `plugins/`. Remove nothing; `tests/` is not
   uploaded (see step 6).
3. **Calculators**: the built-ins are laser and 3D printing. For another trade, copy
   `examples/cnc-calculator.php`, change `id()`, `label()`, `rates()`, `inputs()`, `lines()` (and
   optionally `terms()`), and keep it in the project as `calculators/<id>.php`; it is uploaded to
   `wp-content/workshop-crm-calculators/`. If the owner has a spreadsheet, read its formulas (not
   just the values: unzip the .xlsx and read `xl/worksheets/*.xml`) and reproduce them exactly;
   check for spreadsheet bugs and tell the owner (robotcafe's had three: a minimum line that could
   never show, typed-in quantity breaks, tax on the discount cell).
4. **Price tests**: add the owner's worked example to `tests/pricing-test.php` (or a copy for the
   new calculator) and run `php -n tests/pricing-test.php`. The totals must match their spreadsheet
   to the cent before going further.
5. **Connect the site's contact form**: in the site plugin's form handler, after validation, call
   `wcrm_capture_lead()` inside `if ( function_exists( 'wcrm_capture_lead' ) )` and append
   `wcrm_admin_link( $lead_id )` to the notification email (example in README section 5 and in
   robotcafe-core's `robotcafe_quote_handle()`). Hand over attachments before deleting temp files.
6. **Test locally** in WordPress Playground (section "Local testing" below). Click through lead ->
   quote -> invoice -> paid and the new calculator; no PHP notices, no JS errors; look at the
   screenshots (dashboard, quote, print view).
7. **Deploy** (with the owner's yes, naming the domain): upload the plugin folder and calculator
   files (see "Deploying on Hostinger"), activate the plugin with Hostinger
   `wordpress_plugins_activate` (REST activation can answer 200 and do nothing), clear the cache,
   check the site still loads.
8. **Settings on the live site**: fill CRM > Settings with the step-1 answers (the owner can do it,
   or through wp-admin with them). Check the prefix: the default is the business name's initials.
   Logo: Settings > Business > Choose logo. Look: give the site's theme a `wcrm_doc_style` filter
   returning its accent, highlight, ink, paper, dark colours and head_font/body_font (Google Fonts
   names), as robotcafe's `functions.php` does, so documents match the site; Settings fields
   override it. Keep documents to inline styles and tables (email clients drop the rest).
9. **Email**: set up DKIM (next section), then send one test quote to the owner and check
   "Show original": DKIM pass, DMARC pass.
10. **Hand over**: walk the owner through README section 1, and record everything in CHANGELOG.md.

## Email that passes DMARC on Hostinger shared hosting
Hostinger sends PHP mail through MailChannels and **rewrites the envelope sender** to
`noreply@srvNNN.main-hosting.eu`, whatever PHPMailer's `Sender` says (tried on robotcafe: no effect).
So SPF can never align with the site's domain; mail reaches inboxes but `dmarc=fail`. Only DKIM fixes it.
1. Generate a key locally into a gitignored folder:
   `openssl genrsa -out secrets/dkim-<sel>.private.pem 2048` and
   `openssl rsa -in ... -pubout -outform DER | base64 -w0 > secrets/dkim-<sel>.public.b64`.
2. Write the server key file `wcrm-dkim.php`: `<?php defined( 'ABSPATH' ) || exit; return array( 'selector' => '<sel>', 'key' => '<PEM>' );`.
   Windows: the PEM has CRLF line endings; strip `\r` before writing, then read it back through
   PHP and pipe it to `openssl rsa -check -noout` ("RSA key ok"). The portable PHP has no OpenSSL
   extension, so check with the openssl command, not PHP.
3. Back up the DNS zone (`dns_records_list` -> JSON in `content/dns/`), then with a yes add
   TXT `<sel>._domainkey` = `v=DKIM1; k=rsa; p=<public>` using `dns_records_update` with
   `overwrite: false` (append only). Check it on the zone's own nameserver and on 8.8.8.8.
4. Upload the key file to `wp-content/` (a web request must return 0 bytes), clear the cache,
   send a test, read "Show original". Then DMARC can be tightened (`p=quarantine`) if the owner wants.
The plugin's `includes/mail.php` signs any message whose From is on the site's domain, unless
another plugin already signed it. Selector names: robotcafe uses `rc1`; pick a new one per site.

## Deploying on Hostinger
- Upload URL: `hosting_files_generate-upload-url` (username from `.env`, the site's domain). The URL
  does **not** name the domain: prove the target by uploading a random token to a path only that
  site has (e.g. `wp-content/plugins/<site-plugin>/deploy-check.txt`) and fetching it back from the
  domain. Only then upload, with `scripts/hostinger_upload.py <local_dir> <remote_dir> [files]`.
- Upload a newly required file before the file that requires it. Lint first: portable PHP at
  `C:\Users\DenmanNic\tools\php\php.exe -n -l`, `node --check` for JS.
- After uploading: `hosting_cache_clear`, then check the home page and the REST plugin list
  (`/wp/v2/plugins`: version and `active`).
- `WP_URL` in `.env` must be https: an http->https 301 turns REST POSTs into GETs silently.

## Local testing (WordPress Playground)
- `npx --yes @wp-playground/cli@latest server --port=9400 --mount-dir <plugin> /wordpress/wp-content/plugins/workshop-crm --mount-dir <plugin>\examples /wordpress/wp-content/workshop-crm-calculators --mount-dir <plugin>\tests\playground /wordpress/wp-content/mu-plugins --blueprint=<plugin>/tests/blueprint.json --login`
- Windows + Git Bash: set `MSYS_NO_PATHCONV=1`, or `/wordpress/...` becomes `C:/Program Files/Git/wordpress/...`;
  use `--mount-dir <host> <vfs>` (not `--mount host:vfs`, which breaks on `C:`). Run it with
  `run_in_background` and wait for "Ready!". Stopping the background task can leave node holding the
  port: find it with `Get-NetTCPConnection -LocalPort 9400` and stop it only if its command line
  contains `wp-playground`.
- Checks: `node reference/check-crm-walk.mjs <shots dir>` (settings, lead, quote with live price,
  minimum on/off, taxes, 3D printing, send, invoice, print, paid, lists, dashboard) and
  `node reference/check-crm-extras.mjs <shots dir>` (form lead with file, private download, drop-in
  calculator). Use one browser context so the print page shares the login.
- Expected in Playground: "not sent" after Send (no mail server); `.htaccess` is not used (no
  Apache), so check private-folder protection on the real host instead.
- `tests/playground/wcrm-test-helper.php` makes a test lead; it must never be uploaded to a site.

## How the code is laid out
| File | Does |
|---|---|
| `includes/pricing.php` | `wcrm_price()`: subtotal -> rush -> quantity break (by pieces) -> credit -> minimum -> taxes on the price. Pure PHP, tested alone. |
| `includes/calculators.php` | `WCRM_Calculator` base class, laser + 3D printing, registry (`wcrm_calculators()`: built-ins, drop-in folder, `wcrm_calculators` filter). |
| `includes/settings.php` | Options `wcrm_settings` and `wcrm_rates`, settings page with a tab per calculator. |
| `includes/records.php` | Private post types `wcrm_client`, `wcrm_lead`, `wcrm_quote`, `wcrm_invoice`; meta `_wcrm_*`; numbering (option counters per year); `wcrm_compute()` stores the result so sent documents never change. |
| `includes/leads.php` | `wcrm_capture_lead()`, private files in `uploads/wcrm-private/`, admin-only download. |
| `includes/documents.php` | One inline-styled layout for email, print and preview; `wcrm_send_doc()` (From the site domain, Reply-To and BCC the owner); Gmail compose link. |
| `includes/mail.php` | DKIM signing. |
| `includes/admin.php` | Menu, dashboard, edit screens, live preview (`wp_ajax_wcrm_preview`), save handler and the Send-box actions. |

Gotchas already fixed, keep them fixed:
- `save_post` for CRM types only acts when `$_POST['post_ID']` is the record being saved: making an
  invoice inside a quote's save fires `save_post` with the quote's fields still in `$_POST`.
- Titles are set with a direct `$wpdb->update` (`wcrm_set_title()`), not `wp_update_post`, to avoid
  re-entering `save_post`.
- The CRM menu is registered at `admin_menu` priority 9, before WordPress hangs the post type lists under it.
- Hidden calculator fieldsets are `disabled`, so only the chosen calculator's inputs are posted.

## Lessons log
- 2026-12-09 (robotcafe.ca, v0.1-0.2): built from the owner's laser spreadsheet; 27 price tests
  incl. the spreadsheet's own example ($63.21); full click-through in Playground with no errors.
  DKIM was needed because Hostinger rewrites the envelope sender. A background `npx` download
  needed the owner's explicit OK.
