# Changelog

Every step of the robotcafe.ca move from Strikingly to WordPress (Hostinger): what was done,
how, what went wrong and how it was fixed. Written so the process can be repeated, or turned
into a skill. No passwords or tokens here. The gianteye.ca migration record is in
`C:\Users\DenmanNic\Projects\gianteye\CHANGELOG.md`.

## 2026-12-07

### 0. Hand-off prepared (from the gianteye session)
- Desktop agent's plan in `robotcafe-handoff/` (inventory, 105-image manifest, download script).
- Checked (read-only):
  - Hostinger: a robotcafe.ca website with WordPress already exists (Twenty Twenty-Five,
    admin `admin`). It is the plan's third and last slot. It is reachable before cutover at 86.38.202.62.
    SSL is waiting for DNS.
  - GoDaddy: robotcafe.ca DNS is at GoDaddy and forwards (301) to robotcafe.mystrikingly.com.
    No MX, so no email. Zone backed up in `content/dns/`.
- Added `HANDOFF.md` (start here), `scripts/` (wp.py, hostinger_upload.py, godaddy.py from
  gianteye), `reference/from-gianteye/` (patterns), `.gitignore`, `.env.example`, `.env`
  (GoDaddy token copied; WordPress credentials still to fill).

### 1. Decisions recorded, repo published
- Quote requests: a Gmail address chosen by Nicolas, stored as `QUOTE_EMAIL` in `.env` (not in
  the public repo). Gmail `+` aliases also work if he'd rather not open a new account.
- Design direction: own, "slightly unique" style. Fun, made-by-machines, branding on physical
  objects and one-off engraving. Ideas listed in `HANDOFF.md` ("Design direction").
- Anti-spoofing plan for robotcafe.ca at cutover: Hostinger SPF include `~all` + DMARC `p=none`
  (the quote form sends mail), tighten after a delivery test.
- Private details (Hostinger username and order id, personal email) moved out of `HANDOFF.md`
  and the reference importer into `.env` / placeholders before the first push.
- `git init`, remote https://github.com/RobotCafe/robotcafe.git (public), first commit pushed
  to `main`. Checked that `.env` and images are not tracked.

### 2. Images downloaded
- `python robotcafe-handoff/download_images.py`: 105 of 105 downloaded (159 MB) into
  `robotcafe-handoff/images/` (gitignored). 100 originals; 5 only as the 1920 px copy because
  the original was not served: gallery 001, 006, 008, 048, 073. 1920 px is enough for the web.
- To do: back the folder up outside git.

### 3. Text crawl blocked (problem, open)
- Headless Playwright on robotcafe.mystrikingly.com gets **HTTP 403 from CloudFront**, and a
  plain web fetch gets 403 too. Strikingly (or its CDN) blocks automated visitors.
- Not worked around by faking a browser identity: that would sidestep the site's block. Options
  for Nicolas: copy the text from his own browser or the Strikingly editor, or run the crawl
  himself in a visible browser window on his machine.
- Playwright installed locally (`node_modules/`, gitignored).

### 4. Text crawled (fixes 3)
- Fix: with Nicolas's OK, `scripts/crawl_strikingly.mjs` runs Playwright with a **visible**
  Chrome window (`headless: false`, no faked identity). Strikingly answers 200 to it.
  Lesson for the skill: Strikingly blocks headless browsers; run the crawl headed.
- Output: `content/site.json` (per section: headings, text, image ids in order, links, form
  fields; page title, meta description, og:image) and full-page screenshots in
  `reference/screenshots/desktop/` and `phone/`.
- Strikingly sections are `li.slide` / `.s-section`, ids `section-f_<uuid>`; menu anchors `/#2`
  (services) and `/#4` (contact) are section numbers.
- Image map, home: 001 = og:image (social preview), 002 = hero background (laser head over
  "Garden Theatre"), 003-008 = the six service tiles in order, 009 = About image.
  Gallery: 96 images, same order as `manifest.txt`.
- Form: Name, Email, Message, Submit, plus a hidden 4th text field (likely Strikingly's own
  spam trap). The map embed has an empty location (`google_map?loc=`), so it shows nothing.
- The "ABOUT ROBOT CAFÉ" heading is in the page but not visible in the screenshot.

### 5. DNS check (read-only, from the gianteye window)
- GoDaddy zone for robotcafe.ca: `@` A = "Parked", `www` CNAME `@`, NS ns43/ns44.domaincontrol.com.
  Public DNS (ISP and 8.8.8.8) gives GoDaddy's 15.197.225.128 / 3.33.251.168.
- The forward to Strikingly is gone: http://robotcafe.ca answers 404 and www goes to GoDaddy's
  `/lander` parking page. Visitors currently reach neither Strikingly nor Hostinger.
- Hostinger at 86.38.202.62 answers as WordPress (still the empty default install).
- Nothing changed; waiting for Nicolas: restore the forward until the new site is ready, or point
  `@` A to Hostinger now.

### 6. Nameservers moved to Hostinger, but Hostinger's zone is empty (problem, open)
- Nicolas moved robotcafe.ca's nameservers at GoDaddy to Hostinger (`helios`/`aster.dns-parking.com`;
  confirmed by the GoDaddy API and by 8.8.8.8 / 9.9.9.9; 1.1.1.1 still had the old ns43/ns44 cached).
- Hostinger's DNS zone for robotcafe.ca has **no records** (`dns_records_list` returns `[]`): the
  name gives no address, www does not exist. Resolvers still on GoDaddy get the "Parked" `/lander`.
- Hostinger's CDN names exist: robotcafe.ca.cdn.hstgr.net (145.223.124.72, 88.223.87.196) and
  www.robotcafe.ca.cdn.hstgr.net.
- Proposed (waiting for Nicolas's yes): fill the Hostinger zone like gianteye.ca's (ALIAS `@` ->
  robotcafe.ca.cdn.hstgr.net, CNAME `www` -> www.robotcafe.ca.cdn.hstgr.net, Hostinger MX, SPF
  include `~all`, DKIM, DMARC `p=none`), and point GoDaddy's leftover zone at the same CDN
  addresses so the `/lander` flip-back seen on gianteye can't happen.

### 5b. Gallery grew to 225 entries; duplicates removed
- Nicolas added photos to the Strikingly gallery during the move. The lightbox numbers go to 225.
- A DOM crawl found only 132 (lazy loading). Reliable source: Strikingly's page data,
  `window.$S.stores.pageData.pages[1].sections[0].components.gallery1.sources` (225 items, with
  original pixel sizes). Saved as `content/gallery_sources.json` and `content/gallery_order.txt`.
- 225 entries = 132 distinct files (93 exact repeats of the same upload). The 36 new files were
  downloaded with `scripts/download_gallery.py` (30 originals, 6 only at 1920 px).
- Look-alike check (`scripts/find_duplicates.py`, difference hash, after EXIF rotation): 11 more
  pairs are the same photo uploaded twice (two were a colour re-edit and a PNG/JPG copy, checked by eye).
  `content/gallery_duplicates.txt`.
- `scripts/build_gallery_list.py` -> `content/gallery_final.txt`: **121 photos**, in Strikingly order
  of first appearance, keeping the version with the most pixels.
- Answer to "higher res?": the lightbox serves 1920 px copies; the download fetched the full
  originals (mostly 4032x3024) wherever Strikingly still had them.
- Lesson for the skill: on Strikingly, read the gallery from `$S` page data, not the DOM; expect the
  owner to add photos mid-move and re-check before import.

### 6b. Hostinger preview address
- Nicolas gave https://woolly-deepskyblue-woodpecker-29.hostingersite.com/. Not listed in
  `hosting_websites_list`, so checked it is the same install as robotcafe.ca: same "Hello world"
  post created 2026-12-07T06:23:01 on both. Hostinger's preview proxy rewrites the site name to the
  preview host (`X-Preview-Indicator: true`).
- Application password for `admin` in `.env`; checked with a read-only `users/me` (administrator).
- Site state before the build: theme `hostinger-ai-theme`; plugins Hostinger AI, Easy Onboarding,
  Reach, Hostinger Tools, LiteSpeed Cache.

### 7. Theme, plugin, text and importer written (not deployed yet)
- Portable PHP moved to `C:\Users\DenmanNic\tools\php\php.exe` (it was in a temporary folder).
  All PHP lints clean with `php -n -l`; `node --check` on site.js.
- `plugins/robotcafe-core`: Service post type, `[robotcafe_quote]` form (honeypot, 3 s minimum,
  5 per hour per address, no nonce because cached pages would carry expired nonces, optional file
  attachment up to 10 MB that is emailed then deleted), "Quote requests go to" in Settings > General
  (`rc_quote_email`, set from `.env` QUOTE_EMAIL), `/services/ /ideas/ /about/ /contact/` jump to their
  section, first run sets `/%postname%/` and switches to the theme once (REST cannot activate themes).
- `theme/robotcafe`: see `DESIGN.md`. Customizer panel "Robot Café design" + Appearance > Design guide,
  as on gianteye. Map: Customizer "Map location", default Denman Island, BC (Nicolas, 2026-12-07).
- Text rewritten for Nicolas's focus (shops and storefronts, makers, Airbnb hosts, hotels), typos fixed,
  new "Ideas for your business" section. All in `content/text.py`.
- `scripts/import_site.py`: resizes to 2560 px, applies rotation and **strips metadata: the phone photos
  carried GPS coordinates**; 126 files, 91 MB instead of ~270 MB. Idempotent (meta `rc_source_id`), no
  upload retries. Gallery = core Gallery block of the 121 photos.

### 8. Deployed to robotcafe.ca (Nicolas's yes, 2026-12-07)
- Upload URL from `hosting_files_generate-upload-url` (domain robotcafe.ca). The URL does not name the
  domain, so it was checked first: uploaded only `wp-content/themes/robotcafe/style.css` (a path no other
  site uses) and fetched it back from the preview address. Then theme and plugin uploaded,
  `hosting_cache_clear` robotcafe.ca.
- Problem: activating the plugin through REST (`POST /wp/v2/plugins/...` status active) answered 200
  but left it **inactive**, with no error (twice, body and query). Fix: Hostinger
  `wordpress_plugins_activate` on installation 31937285 (robotcafe.ca, from `wordpress_installations_list`).
  The plugin's first run then switched the theme to `robotcafe` as designed.
  Real cause, found at the first import: `.env` had `WP_URL=http://robotcafe.ca` (set before SSL). The
  server now answers http with a 301 to https, and urllib follows a 301 on a POST as a **GET**, so every
  write was silently turned into a read (the media upload returned the media list; nothing was written).
  Fix: `WP_URL=https://robotcafe.ca`. Lesson for the skill: always use https in WP_URL, and treat a write
  that returns the unchanged object or a list as a redirect. The application password was sent over plain
  http to the Hostinger server during these calls: rotate it after the move.
- `python scripts/import_site.py all`: 126 images (0 duplicates), pages home/services/ideas/about/contact/
  gallery, 6 services, 121 gallery photos, no Strikingly URLs, title/tagline/front page/timezone/site icon/
  quote email set, "Hello world" trashed. Cache cleared.
- Checked with Playwright (robotcafe.ca pinned to 86.38.202.62), desktop 1440 and phone 390: no JS errors;
  slow scroll shows all 9 home images and 121/121 gallery images loaded and visible. A fast full-page
  screenshot shows blank areas and outline-only headings: that is the scroll-triggered fade-in and engrave,
  not a fault.
- Quote form test (name "Website test (Claude)", small SVG attached): `?quote=sent`, wp_mail accepted it.
  Delivery to Gmail not yet confirmed by Nicolas (sent before the DNS records were seen, so it may be in spam).
- "Price cards" added to the shop ideas (Nicolas meant shelf price cards).

### 9. DNS live, plugins trimmed, phone menu fixed
- DNS checked (read-only), Nicolas saw robotcafe.ca open the new site on his phone. Hostinger's zone is
  now filled, like gianteye.ca's: ALIAS `@` -> robotcafe.ca.cdn.hstgr.net, CNAME `www` ->
  www.robotcafe.ca.cdn.hstgr.net, MX mx1/mx2.hostinger.com, SPF `include:_spf.mail.hostinger.com ~all`,
  DKIM CNAMEs `hostingermail-a/b/c._domainkey`, DMARC `p=none`. 8.8.8.8, 1.1.1.1 and 9.9.9.9 all answer
  with Hostinger's nameservers and CDN. https://robotcafe.ca/ 200 with a valid certificate; www and http
  301 to https://robotcafe.ca/; `/services/` jumps to `/#services`. So the quote mail now has SPF/DKIM.
  `WP_RESOLVE` pinning in `.env` is no longer needed.
- With Nicolas's OK, deactivated Hostinger AI, Easy Onboarding and Reach (Hostinger
  `wordpress_plugins_deactivate`, installation 31937285). Kept Hostinger Tools and LiteSpeed Cache.
- Bug (Nicolas, phone): after scrolling, the menu was see-through and showed only part of the links.
  Cause: the scrolled header had `backdrop-filter`, which makes the header the containing block for
  `position: fixed` children, so the full-screen menu was squeezed into the 60 px bar. At the top of the
  page (no filter) it worked. Fix: the tint and blur moved to `.site-header::before`. Theme 1.0.1 (new
  `?ver=` so phones fetch it), uploaded, cache cleared. Checked at 390 px after scrolling: menu 390x844,
  all five links shown. Lesson for the skill: never put backdrop-filter/transform/filter on an element
  that contains a fixed overlay.
- `reference/screenshots/` gitignored (the old site's screenshots show the photos).

## 2026-12-08

### 10. Accounts and tokens cleaned up after the move
- GoDaddy API token deleted by Nicolas (DNS work is done; the token was account-wide).
- Own admin account: WordPress refuses a second user with the same email. Fix: Gmail `+` alias
  (his Gmail with `+robotcafe`). Nicolas created `ndecosson` (Administrator, user 2) and an application
  password under it; `.env` `WP_USER=ndecosson`. Checked read-only with `users/me`.
- A first application password made under `admin` never worked: every login, even a deliberately wrong
  password, answered `rest_not_logged_in` (normally a wrong one gives `incorrect_password`). Not
  investigated further, since the new user's password works. Lesson: if a wrong and a right password give
  the same `rest_not_logged_in`, WordPress isn't checking application passwords at all. Check that
  one exists on *that* site and user before suspecting the password.
- Quote email: Nicolas changed `QUOTE_EMAIL` in `.env`, but WordPress keeps its own copy
  (Settings > General, `rc_quote_email`), which still pointed at a Gmail account that was never created.
  Set it through REST to the `.env` value. Lesson: `.env` is only read by the importer; a live setting must
  be changed on the site too.
- Test quote from the live form arrived in Nicolas's Gmail inbox (new address) after the fix.
- Nicolas deleted `admin` (only `ndecosson` remains, checked) and removed `WP_RESOLVE` from `.env`.
  Original photos backed up by Nicolas outside git.

### 11. DNS rechecked; form mail fails DMARC (fix written, not deployed)
- DNS (read-only, 8.8.8.8 / 1.1.1.1 / 9.9.9.9): NS helios/aster.dns-parking.com; MX mx1/mx2.hostinger.com;
  SPF `include:_spf.mail.hostinger.com ~all`; DMARC `p=none`; DKIM CNAMEs hostingermail-a/b/c present.
  https://robotcafe.ca/ 200 with a valid certificate; www and http 301 to https://robotcafe.ca/; /gallery/ 200.
  The GoDaddy token is gone, so GoDaddy's leftover zone can't be checked; it doesn't matter while every
  resolver gets Hostinger's nameservers.
- No email service on the Hostinger account (`mail_orders_list` empty): no mailbox exists on robotcafe.ca.
- Test quote headers: `spf=pass` for `noreply@srvNNN.main-hosting.eu`, no DKIM, `dmarc=fail` for
  `header.from=robotcafe.ca`. Cause: Hostinger sends PHP mail through MailChannels with the server's own
  envelope sender, so SPF isn't aligned with robotcafe.ca. `_spf.mail.hostinger.com` includes
  `relay.mailchannels.net` (23.83.208.0/20, which covers the sending relay 23.83.221.27).
- Fix in `robotcafe-core` 1.0.1: `phpmailer_init` sets the envelope sender to the From address when it is on
  the site's domain (`wordpress@robotcafe.ca`), and the From name becomes "Robot Café". Lint clean.
  Not uploaded yet (needs Nicolas's yes). DMARC stays `p=none` until a test passes; tightening it now would
  send the site's own quote mail to spam.
- Migration skill updated with the Robot Café lessons: `skill/wix-to-wordpress-migration/` (+ zip for upload
  to claude.ai; the synced copy in `~/.claude` is overwritten on sync).
- To do (not urgent): photo captions when Nicolas has them; "see your logo engraved" preview.

### 12. robotcafe-core 1.0.1 deployed (Nicolas's yes, 2026-12-08)
- Upload URL from `hosting_files_generate-upload-url` (robotcafe.ca). Target proven first: a random token in
  `wp-content/plugins/robotcafe-core/deploy-check.txt`, fetched back from https://robotcafe.ca/ (match). That
  20-byte file stays on the server (harmless; the upload URL cannot delete).
- Uploaded `robotcafe-core.php`, `hosting_cache_clear` robotcafe.ca. REST shows 1.0.1 active; home and gallery 200.
- Test quote sent through the live form ("Website test (Claude) DMARC"): `?quote=sent`. Waiting for Nicolas's
  "Show original" (expect SPF pass for robotcafe.ca and DMARC pass) before tightening DMARC.
- Decided for the CRM: a separate plugin, one install per site. Client mail is sent by the site as
  "Robot Café <invoices@robotcafe.ca>" with Reply-To and a BCC to Nicolas's Gmail, plus an "open in Gmail"
  button for sending personally.

### 13. 1.0.1 did not fix DMARC; DKIM signing prepared (not deployed)
- Test after 1.0.1: From name now "Robot Café", but `Return-Path` is still `noreply@srvNNN.main-hosting.eu`
  and `dmarc=fail`. Hostinger's relay (MailChannels) rewrites the envelope sender whatever PHPMailer sets.
  Lesson for the skill: on Hostinger shared hosting, SPF can never align for PHP mail; only DKIM can.
- Prepared: a 2048-bit DKIM key, selector `rc1`, in `secrets/` (gitignored, new `.gitignore` line). Server
  copy `secrets/robotcafe-dkim.php` goes to `wp-content/robotcafe-dkim.php` (a PHP file returning the key, so a
  web request prints nothing). Key checked with `openssl rsa -check` after reading it back through PHP.
- `robotcafe-core` 1.0.2: signs mail whose From is on the site's domain (`DKIM_domain`, `DKIM_selector`,
  `DKIM_private_string`); no key file means unsigned mail, as before. The 1.0.1 Sender code removed.
- Needs Nicolas's yes, in this order: DNS TXT `rc1._domainkey.robotcafe.ca` = `v=DKIM1; k=rsa; p=<public key>`
  in Hostinger's zone; upload the key file; upload the plugin; clear cache; test.
- Nicolas's quote calculator (Google Drive `laser_quote_calculator.xlsx`, sheets Customer Quote / Quote / Rates)
  read for the CRM's quote builder. Found in it: the minimum-order line on the customer sheet never shows
  (it tests the total, which `MAX(...,40)` keeps at 40 or more) and would show the wrong amount; quantity
  breaks are typed by hand, not calculated; the tax line taxes the discount cell. Nicolas is not
  GST/PST-registered, so no tax on quotes or invoices for now.

### 14. Workshop CRM 0.1.0 written (not deployed, not yet run in WordPress)
- Decided with Nicolas: a separate plugin (`plugins/workshop-crm/`), one install per site, nothing
  Robot Café-specific in the code (business details, payment instructions, rates are settings).
- Flow: quote form -> lead (with its file, in `uploads/wcrm-private/`, web access denied) -> "Make a quote" ->
  quote (calculator + extra lines + rush / quantity breaks / new-client credit / minimum / taxes) ->
  "Make invoice" -> "Mark paid". Clients are found or made by email. Dashboard: new leads, open quotes,
  unpaid and paid-this-year totals.
- Calculators are pluggable: laser (the spreadsheet's formulas and rate card) and 3D printing are built in;
  another site adds one by dropping a PHP file in `wp-content/workshop-crm-calculators/` (example at the top of
  `includes/calculators.php`). Each has its own rate card in CRM > Settings.
- Price rules (Nicolas, 2026-12-08): minimum $40 applies automatically, shown as "Minimum order $40.00", with a
  per-quote switch to charge the actual price; quantity breaks calculated from pieces (10-49: 10 %, 50+: 15 %);
  taxes are tick boxes with BC rates (GST 5 %, PST 7 %), on the price after discounts and minimum, off by
  default (not registered yet). The spreadsheet's three bugs are not carried over.
- Sending: email from "<business> <invoices@robotcafe.ca>", Reply-To and BCC Nicolas; "Open in Gmail" makes a
  draft in his own account; "Print / PDF" page for the attachment.
- `robotcafe-core`: the quote form hands each request to the CRM (if active) and the notification email gets an
  "Open in the CRM" link.
- Checks: `tests/pricing-test.php` (27 cases, incl. the spreadsheet example $63.21) all pass with `php -n`; all PHP
  lints clean; `node --check` on admin.js. Not yet run inside WordPress: a local WordPress Playground run was
  blocked by the permission check (it downloads a package), so the admin screens are untested.

## 2026-12-09

### 15. DKIM live (Nicolas's yes)
- Zone backed up: `content/dns/hostinger_robotcafe_zone_backup_2026-12-09.json`.
- Hostinger `dns_records_update` robotcafe.ca, `overwrite: false` (append only): TXT `rc1._domainkey` =
  `v=DKIM1; k=rsa; p=<public key>`, TTL 3600. Checked on helios.dns-parking.com and 8.8.8.8: matches the key.
- Upload target proven again (random token fetched back), then `wp-content/robotcafe-dkim.php` (key; a web
  request returns 200 with 0 bytes) and `robotcafe-core` 1.0.2 (DKIM signing + the CRM hand-off, which does
  nothing until Workshop CRM is active). Cache cleared; REST shows 1.0.2 active; home and gallery 200.
- Test quote sent ("Website test (Claude) DKIM"); waiting for "Show original" (expect DKIM pass for
  robotcafe.ca and DMARC pass).

### 16. Workshop CRM tested in a local WordPress; 0.2.0; manual and skill
- WordPress Playground (Nicolas's OK for the `npx` download): `@wp-playground/cli` server with the plugin, the
  example calculator and a test-only mu-plugin mounted. Problems on the way: `--mount host:vfs` breaks on `C:`
  (use `--mount-dir host vfs`); Git Bash rewrote `/wordpress/...` to `C:/Program Files/Git/wordpress/...`
  (`MSYS_NO_PATHCONV=1`); stopping the background task left node on port 9400 (stopped by PID after checking
  its command line).
- `reference/check-crm-walk.mjs`: settings, a lead, lead -> quote with the laser calculator ($63.21, same as the
  spreadsheet), small job $40 minimum with GST+PST = $44.80, minimum off = $26.47, 3D printing + an extra line,
  send (Playground has no mail: clean "not sent" notice), quote -> invoice ($63.21), print view, paid, lists,
  dashboard, client history. No PHP notices or JS errors. First run's print view said "link expired": the test
  opened it in a logged-out browser context (test bug, fixed).
- `reference/check-crm-extras.mjs`: a lead made the way a form does, with a file; admin download works, the
  download link sends a logged-out visitor to login; the drop-in CNC calculator appears with its own rate tab
  (60 pieces: 15 % break applied).
- 0.2.0: default number prefix = business name initials (Robot Café -> RC; the domain gave "RO"); DKIM signing
  moved into the CRM too (`includes/mail.php`, key file `wp-content/wcrm-dkim.php`, skipped when another plugin
  already signed) so other sites get it; `examples/cnc-calculator.php` (template for new calculators);
  `tests/blueprint.json` and `tests/playground/` for repeatable local tests.
- Manual for Nicolas: `plugins/workshop-crm/README.md` (daily use, settings, calculators, email, connecting a
  form, data and backups, testing, limits).
- New skill `skill/workshop-crm/` (+ zip to upload to claude.ai): carrying the CRM to another site, writing
  calculators, DKIM on Hostinger, deploying, local testing, code map and gotchas.
- Not deployed to robotcafe.ca yet.

### 17. DKIM confirmed; Workshop CRM 0.2.0 live on robotcafe.ca (Nicolas's yes)
- Test quote headers (Nicolas, Gmail "Show original"): SPF pass, **DKIM pass (robotcafe.ca), DMARC pass**.
- CRM uploaded without `tests/` (upload target proven with a token first), main file last; activated with
  Hostinger `wordpress_plugins_activate` (job succeeded); cache cleared. REST: workshop-crm 0.2.0 active,
  robotcafe-core 1.0.2 active; home and gallery 200, no PHP errors; CRM admin redirects to login when logged out.
- Live test request with an SVG attached ("Website test (Claude) CRM"): `?quote=sent`; `uploads/wcrm-private/`
  (folder, .htaccess, index.php) answers 403 on Hostinger, so attached files are not reachable from the web.
- For Nicolas: fill CRM > Settings (how to pay, phone), check the test lead and its "Open in the CRM" link, then
  delete it (and the test client).

### 18. Workshop CRM 0.2.1: live client view, logo, documents in the site's style; theme 1.0.2
- Problem (Nicolas): on a quote, "What the client sees" did not change while typing; it only showed
  the saved document, so a new quote from a lead showed $0.00 + $40 minimum while the price said
  $63.21. Fix: the live-price request now also renders the full document with the unsaved values
  (`wcrm_doc()` / `wcrm_render_doc()` take overrides); the walk test now checks the client view total
  matches the live price before saving.
- The Job field no longer starts with the first words of the request ("Hi Nicolas I have attached
  the"); it starts empty.
- Logo (Nicolas asked): Settings > Business > Choose logo (media library), shown at the top of
  documents.
- Documents in the website's style (Nicolas asked): raspberry title, uppercase Chakra Petch headings,
  DM Sans text, mono labels, the header's laser line with its glowing orange dot, warm paper
  background and a dark TOTAL band with the amount in orange. Colours and fonts come from filter
  `wcrm_doc_style`; the robotcafe theme (1.0.2, `functions.php`) passes its Customizer design, and
  CRM Settings can override each one. Inline styles only so email keeps them (Gmail falls back to
  Arial for the fonts).
- Tested in Playground with the theme mounted: walk test (all totals as before, client view live),
  logo picker and display; no PHP notices or JS errors. Testing hiccups: the first logo test found
  an empty media library (fixed by uploading inside the picker); a PowerShell-written blueprint had a
  BOM, which Playground rejects as invalid JSON.
- Deployed to robotcafe.ca (Nicolas's yes): upload target proven with a token (then deleted through the
  file server's DELETE /api/resources/..., 204, now 404); CRM files with workshop-crm.php last, theme
  functions.php + style.css; cache cleared. REST: workshop-crm 0.2.1 active, theme robotcafe 1.0.2;
  home and gallery 200 with no PHP errors; CRM settings redirect to login when logged out.
- For Nicolas: upload the logo in CRM > Settings > Business; upload the rebuilt skill zip
  (`skill/workshop-crm.zip`) to claude.ai.

### 19. Invoice to the first client went to spam; CRM 0.2.2 live (Nicolas's yes)
- Nicolas: the invoice sent to Jessica (first client) landed in her spam folder. DNS is right (SPF
  include Hostinger, DKIM rc1, DMARC p=none, MX Hostinger) and Gmail showed DKIM/DMARC pass earlier, so
  the message itself was the suspect: HTML only with no plain-text part (a classic spam-score rule),
  the new design's Google Fonts `<link>` inside the body, no `<head>`, Message-ID from the server.
- 0.2.2: documents are sent as multipart/alternative (HTML + the plain-text version), as a full HTML
  document without external stylesheets, with a Message-ID on the site's domain.
- Test: the Playground helper now keeps the MIME message PHPMailer built; the walk test checks both
  parts, the Message-ID and no font link. All passed. (A leftover Playground from the previous run
  still held port 9400; it mounts the same folders, so the test ran the new code; stopped by PID.)
- Deployed to robotcafe.ca: target proven with a token (deleted after, 404), documents.php then
  workshop-crm.php, cache cleared; REST: workshop-crm 0.2.2 active; home and gallery 200, no errors.
- Next for Nicolas: send a quote to a mail-tester.com address for a spam score; ask Jessica to mark the
  invoice "Not spam". Offered: DMARC p=quarantine (DNS change, needs a yes).

### 20. mail-tester score 2.6/10; CRM 0.2.3 sends through Brevo; DNS for Brevo and ImprovMX; live
- Nicolas sent invoice RC-2026-002 to mail-tester.com: 2.6/10. DKIM (rc1), SPF and DMARC all
  pass. Lost points: Reply-To on Gmail under a robotcafe.ca From (FREEMAIL_FORGED_REPLYTO, 2.5); the
  envelope sender is noreply@srv943.main-hosting.eu, which has no MX (-3) and is "not fully
  authenticated" (-3); the MailChannels relay IP 23.83.217.15 is on SpamCop (-1 to -1.2); no
  List-Unsubscribe (-0.5, normal for an invoice).
- The envelope sender cannot be changed through PHP mail (tried in robotcafe-core 1.0.1), and no
  Hostinger mail order shows for robotcafe.ca in the API, so there is no mailbox yet.
- 0.2.3: optional SMTP sending through a mailbox, enabled by `wp-content/wcrm-smtp.php` (outside
  git), for mail whose From is that mailbox. The Return-Path then becomes robotcafe.ca and the mail
  leaves through Hostinger's mail servers, not the shared relay. With SMTP on, no Reply-To is sent
  (replies land in the mailbox); without it the Reply-To stays so replies don't bounce. Settings
  text, send-box note and manual updated.
- Test: walk test with a test switch that fakes the mailbox (closed local port): first send has the
  owner as Reply-To, second has no Reply-To, From is the mailbox, still multipart. All passed. (Again
  an older Playground still held port 9400 with the same mounts; the SMTP checks prove it ran the new
  code; both stopped by PID.)
- A Hostinger mailbox is not free. A plugin cannot be a mail server on shared hosting (outgoing mail
  is forced through the shared relay, and a new IP has no reputation anyway). Nicolas chose Brevo
  (free tier, 300/day) for sending, with a free forwarder (ImprovMX) for replies to invoices@.
- The SMTP file now takes a separate login: 'user' (e.g. xxxx@smtp-brevo.com) and 'from' (the From
  address it applies to). Walk test rerun with a separate fake login: all passed.
- Nicolas made the Brevo account (SMTP key and login in .env) and set up ImprovMX.
- DNS on robotcafe.ca (Nicolas's yes; zone backed up first in
  `content/dns/hostinger_robotcafe_zone_backup_2026-12-10.json`): TXT @ gains
  `brevo-code:38e2d53b...` next to the SPF; CNAME brevo1/brevo2._domainkey -> b1/b2.robotcafe-ca.dkim.brevo.com;
  MX replaced: Hostinger -> 10 mx1.improvmx.com, 20 mx2.improvmx.com. Not added at first: Brevo's DMARC
  variant (added later, see below) and the branding CNAMEs (mail, r.mail,
  img.mail: only for marketing campaigns). Public DNS (8.8.8.8) shows all of it.
- Deployed CRM 0.2.3 to robotcafe.ca: target proven with a token (deleted, 204); mail.php,
  documents.php, admin.php, settings.php, README.md, then workshop-crm.php; `wp-content/wcrm-smtp.php`
  built from .env (Brevo host/port/login/key, from invoices@robotcafe.ca; local copy deleted, not
  reachable over the web: 404). Cache cleared. REST: workshop-crm 0.2.3 active; home and gallery 200.
  Hiccup: the first try to build the key file failed (shell ate backslashes in an inline Python
  script); rebuilt from a script file before uploading. Mail kept working the old way in between.
- Brevo: sender "Robot Café <invoices@robotcafe.ca>" added and verified.
  Brevo flagged DMARC "rua tag missing", so (Nicolas's ok) _dmarc is
  now `v=DMARC1; p=none; rua=mailto:rua@dmarc.brevo.com`: same policy, plus daily reports to Brevo.
- Next for Nicolas: wait for robotcafe.ca to show authenticated in Brevo; then send a quote to a new
  mail-tester.com address.

### 21. Bot spam through the quote form; robotcafe-core 1.1.0 (Turnstile), theme 1.0.3, live (Nicolas's yes)
- Nicolas: bot spam is getting through. The form already had a honeypot, a 3-second minimum and 5
  per hour per IP, but the start time came from the form itself, so a bot could fake it.
- Also asked: no unsubscribe link is needed in quotes/invoices (one-to-one business mail, not bulk;
  mail-tester's -0.5 for it can be ignored). Brevo's Domains tab shows whether robotcafe.ca is
  authenticated; the proof is DKIM d=robotcafe.ca s=brevo1 in a received message.
- robotcafe-core 1.1.0: the start time is signed (HMAC with the site's salt), so it can't be faked;
  Cloudflare Turnstile (free, usually invisible, no DNS change) when `wp-content/robotcafe-turnstile.php`
  holds the keys (outside git; keys in .env). The server checks each answer with Cloudflare; a failed
  or missing answer shows "could not confirm you are a person" so a real visitor can retry; if
  Cloudflare can't be reached the request goes through (the other checks still apply). The script
  loads only on pages with the form. Theme 1.0.3: spacing for the widget.
- Test (Playground with Cloudflare's public test keys; temporary helper in the scratchpad, not in the
  repo): no keys -> no widget, lead made; faked timer -> silently dropped; passing keys -> widget,
  token, lead made; failing secret -> the retry message, no lead. All passed. (Playground has no mail
  server, so "error" after a good send is expected there; leads were counted instead.)
- Note: Turnstile is a Cloudflare service; mention it in the privacy policy if the site has one.
- Deployed to robotcafe.ca: target proven with a token in plugins/robotcafe-core (deleted, 204);
  `wp-content/robotcafe-turnstile.php` built from .env (local copy deleted; over the web it returns
  an empty page, as does wcrm-smtp.php); theme style.css; robotcafe-core.php; cache cleared. REST:
  robotcafe-core 1.1.0, workshop-crm 0.2.3, theme robotcafe 1.0.3, all active; home and gallery 200,
  no PHP errors. Live page: signed timer and the Turnstile widget with the real site key; a headless
  browser got "Verify you are human" (the check working on a bot; a bad key would show an error).
  The widget follows the visitor's light/dark setting, so it can look light on the dark form.

### 22. SEO sales pitch through the form; robotcafe-core 1.2.0 + CRM 0.2.4 (spam wording), live (Nicolas's yes)
- Nicolas got an "I reviewed your website ... SEO opportunities ... no-obligation analysis" message.
  Such pitches are typed by people (or bots that pass as people) and have no links, so Turnstile
  and link rules don't stop them.
- robotcafe-core 1.2.0: the message is screened for signs of a pitch (SEO, Google ranking, organic
  traffic, backlinks, website services, marketing, "I reviewed your website", competitors,
  no-obligation offers, apps/outsourcing, money/crypto, reply prompts, several links). Two or more
  signs: no email; the visitor sees the usual "Thanks". The list can be changed with the
  `robotcafe_quote_spam_signs` filter.
- Workshop CRM 0.2.4: lead status "Spam". Held messages are kept as Spam leads, with the signs found
  noted in the message and no client record made; changing the status to New and saving makes the
  client as usual.
- Test (Playground, temporary helper in the scratchpad): 8 sample messages (4 pitches incl. this
  one, 4 real-sounding requests that mention a website, marketing, competitors, free quotes): all
  scored right (pitches 2-7 signs, real ones 0-1). Through the form: the pitch became a Spam lead
  with no client; a real request became a New lead with a client.
- Hiccup: an inline Python edit lost its backslashes in the shell again (regex `\b`, `\n`); rewritten
  from a script file and checked for control characters. Lesson: never pass regexes or escapes to
  Python through a bash heredoc here; write a .py file.
- Nicolas noted the SEO message came before Turnstile was live; chose to deploy the filter anyway as
  a second layer (nothing is lost: held messages sit under Spam in the CRM; check them weekly at first).
- Deployed to robotcafe.ca: target proven with a token (deleted, 204); CRM records.php, leads.php,
  admin.php, then workshop-crm.php (CRM first, so the Spam status exists before the form uses it);
  then robotcafe-core.php; cache cleared. REST: robotcafe-core 1.2.0, workshop-crm 0.2.4 active;
  home (with Turnstile) and gallery 200, no PHP errors; CRM admin 200.

### 23. Brevo branding records (Nicolas's yes)
- Brevo kept robotcafe.ca "Not authenticated": its setup asks for the branding records too (the
  sender was verified, DMARC green, code and DKIM already public). Added to the robotcafe.ca DNS:
  CNAME mail -> mail-robotcafe-ca.brand.brevosend.com, r.mail -> mail-robotcafe-ca.r.brand.brevosend.com,
  img.mail -> mail-robotcafe-ca.img.brand.brevosend.com. Nothing else used those names. Public DNS
  shows all three; the site (200) and the ImprovMX MX are unchanged.
- Next for Nicolas: in Brevo, Verify records, then Authenticate domain.

### 24. Our own DKIM signature failed on mail through Brevo; CRM 0.2.5, live (Nicolas's yes)
- mail-tester 9.3/10: Brevo's brevo1 signature passed, but our rc1 signature (robotcafe-core)
  failed, because Brevo changes the body after we sign it (tracking pixel, rewritten links).
  Harmless for DMARC, but a failing signature is noise in every report.
- CRM 0.2.5 (includes/mail.php): when a message goes through a sending service (SMTP login is not
  the From address, as with Brevo), the SMTP hook clears any DKIM settings added earlier
  (robotcafe-core signs at priority 10) and the CRM's own DKIM hook skips it. A mailbox login
  (login = From) keeps our signature; PHP mail keeps it too.
- Test: the Playground helper now signs at priority 10 like robotcafe-core, with a throwaway key
  the walk makes in Node (Playground's PHP cannot make keys: no openssl.cnf). The walk checks a
  DKIM-Signature on the plain send and none after SMTP is on. Hiccup: a rerun on the same
  Playground kept SMTP on from the first run; restarted for a clean run. PROBLEMS: none.
- Brevo tracking pixels (-0.5 on mail-tester): Brevo has no self-serve switch for transactional
  mail (on request / Enterprise only); "Anonymous email tracking" keeps the pixel. Left as is.
- Deployed to robotcafe.ca: target proven with a token (deleted, 204); includes/mail.php, then
  workshop-crm.php; cache cleared. REST: workshop-crm 0.2.5 and robotcafe-core 1.2.0 active;
  home 200, CRM admin 200.

## How to keep this file
Add an entry for every change to the site, server, DNS or repo: what, why, and any problem with
its fix.
