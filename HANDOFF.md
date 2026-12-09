# Robot Café: start here

Written 2026-12-07 at the end of the gianteye.ca migration; updated 2026-12-08 after the Robot Café move
(done). "Where things stand" and "TODO" are current; the rest is the original brief.
Read this first, then `robotcafe-handoff/HANDOFF.md` (the plan from the Claude desktop agent: site
inventory, image manifest, phases). Where the two differ, this file is newer.

## The job
Move Robot Café (https://robotcafe.mystrikingly.com/, shown at robotcafe.ca) from Strikingly to
WordPress on Hostinger, the same way gianteye.ca was moved: same content, same structure and
addresses (`/` and `/gallery`), every image self-hosted, and Nicolas can log in to add gallery
photos and edit text.

## Rules
- **Two live sites share this Hostinger account: slowocean.ca and gianteye.ca. Never deploy to,
  overwrite or delete anything on either.** A Hostinger upload URL is tied to one domain: generate it
  for robotcafe.ca only and read the domain back before every upload.
- Before any deploy, delete or DNS change, name the exact domain to Nicolas in plain words and
  wait for a yes.
- Secrets only in the gitignored `.env`, never in git. Nicolas has said this chat is private, but
  put tokens straight into `.env` anyway.
- Self-host every image: no `strikinglycdn.com` / `strikingly.com` URLs may remain.
- Keep Strikingly running for at least 2 weeks after cutover; cancel nothing without Nicolas.
- **Keep `CHANGELOG.md` up to date with every step, problem and fix as you go.** Nicolas asked for
  this explicitly: it is how the process becomes a reusable skill.

## Where things stand (checked 2026-12-08)
**The move is done.** https://robotcafe.ca/ is live on WordPress at Hostinger (installation id 31937285),
theme `robotcafe`, plugin `robotcafe-core`, valid SSL, www and http redirect to https://robotcafe.ca/.
Details of every step: `CHANGELOG.md`.

- **Login:** Nicolas's own administrator `ndecosson` (email: his Gmail `+robotcafe` alias). The generic
  `admin` user is deleted. Scripts use an application password of `ndecosson` (`.env` `WP_USER`,
  `WP_APP_PASSWORD`). `WP_RESOLVE` pinning is gone: DNS is live.
- **DNS:** nameservers at Hostinger (helios/aster.dns-parking.com); the domain is still registered at
  GoDaddy (locked, auto-renew, expires 2029-09-24). Hostinger's zone: ALIAS `@` and CNAME `www` to the
  Hostinger CDN, MX mx1/mx2.hostinger.com, SPF `include:_spf.mail.hostinger.com ~all`, DKIM
  `hostingermail-a/b/c`, DMARC `p=none`. The GoDaddy API token is deleted; `scripts/godaddy.py` needs a new
  one if ever used again.
- **Email:** no mailbox exists on robotcafe.ca (no Hostinger mail order). Quote requests go to the address
  in WordPress Settings > General > "Quote requests go to" (kept equal to `.env` `QUOTE_EMAIL`; the importer
  copies it, the site keeps its own copy). Delivery tested 2026-12-08: inbox.
- **DMARC fails** on form mail (Hostinger's envelope sender is the server, not robotcafe.ca). Fix written in
  `robotcafe-core` 1.0.1 (`phpmailer_init` Sender), **not deployed yet**. After deploy: send a test, check
  "Show original" for SPF pass + DMARC pass, then consider DMARC `p=quarantine`.
- Plugins: robotcafe-core, Hostinger Tools, LiteSpeed Cache (Hostinger AI, Easy Onboarding, Reach deactivated).
- Original photos: backed up by Nicolas outside git.
- Strikingly: keep until at least **2026-12-21**; cancel nothing without Nicolas.

## Deploying a change
1. Lint (`C:\Users\DenmanNic\tools\php\php.exe -n -l <file>`), bump the theme/plugin version.
2. With Nicolas's yes: `hosting_files_generate-upload-url` for **robotcafe.ca**, upload with
   `scripts/hostinger_upload.py`, then `hosting_cache_clear` robotcafe.ca.
3. Check in a browser (desktop and phone width) and record it in `CHANGELOG.md`.

## TODO
- Check the DKIM test quote ("Show original": DKIM + DMARC pass), then consider DMARC `p=quarantine`.
- Deploy Workshop CRM 0.2.0 to robotcafe.ca (tested locally, see CHANGELOG 16), fill CRM > Settings
  (prefix RC, e-Transfer address, cash on pickup), and check `uploads/wcrm-private/` refuses web access.
- Upload `skill/workshop-crm.zip` to claude.ai.
- Upload `skill/wix-to-wordpress-migration.zip` to claude.ai (replaces the synced skill).
- After 2026-12-21: decide about the Strikingly plan (paid? renewal date?).
- Gallery captions, when Nicolas has them (don't invent them).
- "See your logo engraved" preview: type a word or upload a logo, preview it on wood/acrylic, send it with
  the quote request.
- CRM manual: `plugins/workshop-crm/README.md`. Carrying it to another site: skill `skill/workshop-crm/`.

## Tools in this folder
| Path | What |
|---|---|
| `scripts/wp.py` | WordPress REST client. Reads `.env`. Checks (without the password) that the site really is WordPress before sending credentials; `WP_RESOLVE` pins the address (no longer needed). |
| `scripts/hostinger_upload.py` | Uploads theme/plugin files through Hostinger's TUS upload URL (`hosting_files_generate-upload-url` with username + **robotcafe.ca**). After uploads run `hosting_cache_clear`. |
| `scripts/godaddy.py` | Read-only GoDaddy API helper (hides contacts and the transfer code). In Git Bash run with `MSYS_NO_PATHCONV=1`. The token was deleted 2026-12-08: needs a new one. |
| `robotcafe-handoff/download_images.py` | Downloads the 105 images (desktop agent's script). |
| `reference/from-gianteye/` | Working patterns from gianteye: `import_site.py` (idempotent importer), `crawl_wix.mjs` (Playwright crawler), `check_live.mjs` / `check_mobile.mjs` (browser checks), `design.php` + `site.js` + `DESIGN.md` (design settings system, cursor, glow, mobile effects), `godaddy_fix_gianteye.py` (DNS record PUT example). Adapt; don't run as is. |
| `.env` | `WP_URL` (https), `WP_USER`, `WP_APP_PASSWORD`, `QUOTE_EMAIL`, `HOSTINGER_USERNAME`, `HOSTINGER_ORDER`. Gitignored: private details live here, not in the public repo. |
| `skill/` | Source copy of the migration skill with the Robot Café lessons, and its zip for upload. |

The full gianteye project, with its step-by-step `CHANGELOG.md`, is at
`C:\Users\DenmanNic\Projects\gianteye` and on GitHub as `RobotCafe/gianteye`.

## Lessons from gianteye that apply here
- Strikingly, like Wix, renders with JavaScript: crawl with a real browser. Wait for `load` plus a
  few seconds and scroll; don't wait for "networkidle". Record text and image order per section.
- Content model: a small plugin for post types and fields (e.g. `service`, gallery order), a custom
  theme for the look. Post meta shows in REST only if the post type supports `custom-fields`.
  Set permalinks with `$wp_rewrite->set_permalink_structure()` and flush.
- Importer: store the source image id as meta on every upload; re-runs update, never duplicate.
  No automatic retry on media uploads (it made duplicates).
- Lint PHP before uploading (gianteye used a portable PHP: `php -n -l`). Upload a new file that
  another file requires before the file that requires it.
- `.env` values can contain spaces: parse with Python, never `source` it in a shell.
- After every upload: clear the Hostinger cache, then check in a browser with the address pinned.
- Contact/quote form: gianteye has a small honeypot + minimum-time form in its plugin
  (`[gianteye_contact]`, sends with `wp_mail` to the admin email); reuse the idea. Test delivery.

## What Nicolas likes (from gianteye)
- Plain-language explanations, a clear recommendation, and screenshots of what changed.
- Look and feel he asked for on gianteye: a negative-colour cursor that grows over links, with a
  slight wobble; an accent-colour header that fades to transparent and shifts as you scroll; a very
  subtle "light from within" background glow; rounded corners on images that open another page;
  sans-serif type (serifs were hard to read); a full-screen translucent phone menu, a tap ripple, tiles
  that light up as you scroll on phones, and press feedback. A Customizer panel plus a "Design guide"
  page so he can change colours, fonts and effects himself.

## Design direction (Nicolas, 2026-12-07)
Robot Café should feel **slightly unique**, not a copy of GIANT EYE. GIANT EYE is about *light coming
from within* (art). Robot Café is **a fun business that helps businesses with branding on physical
objects: custom engraving, one-offs, laser cutting, CNC, 3D printing.** Keep the same quality bar
and the same tools (Customizer settings + Design guide page, sans-serif type, phone-specific
effects, changelog), with a playful, made-by-machines character. Ideas to propose (pick 3 or 4 with Nicolas, keep it subtle):
- Cursor as a **laser dot** that leaves a short, fading scorch/engrave trail; grows into a
  crosshair/reticle over links.
- Headings that **engrave in**: the outline traces like a laser pass, then fills.
- A faint **CAD/blueprint grid** background, with tiny coordinates near the cursor.
- **Material** touches for sections (wood grain, acrylic edge glow, brushed/anodized metal), echoing what they engrave.
- Gallery tiles with a quick **scan line** when hovered (desktop) or centred on screen (phone).
- On phones: a tap leaves a tiny laser burn mark that fades; a full-screen menu like gianteye's, in Robot Café colours.
- Fun, useful extra: **"see your logo/text engraved"**: type a word, preview it on wood or acrylic,
  then send it with the quote request.
- Keep "WE ♥ ROBOTS" (from the old site); a small robot that blinks or waves would fit.

## Decided (2026-12-07)
- Quote requests go to the address in `.env` as `QUOTE_EMAIL` (kept out of the public repo).
  It is a Gmail address; if it is a new Gmail account, make sure it exists and can receive mail
  before testing the form. Gmail ignores dots in the name and supports `+` aliases
  (e.g. `name+robotcafe@gmail.com` lands in the same inbox).
- GitHub repo: **public**, https://github.com/RobotCafe/robotcafe.git (initial commit pushed:
  hand-off, scripts, references; never `.env` or images).
- Look: own style, see "Design direction".

## Open questions for Nicolas
- Strikingly plan: paid? renewal date?

## Elsewhere on the account (not part of this job; see gianteye CHANGELOG "Open items")
- ndecosson.ca: forwards to https://gianteye.ca (done by Nicolas, checked). Has `v=spf1 -all` and
  DMARC `p=reject` (no mail). Microsoft 365 leftovers (MX, autodiscover, email, lyncdiscover, msoid,
  sip, SRV) are locked by GoDaddy: "part of [o365]" (v3 API `IMMUTABLE_RECORD`), although no
  email product exists in the account. Fix: GoDaddy support, "remove the Office 365 DNS template
  from ndecosson.ca". Harmless meanwhile.
- starlightstriders.ca: parked (GoDaddy lander), no email. Proposed (needs Nicolas's yes):
  `TXT @ "v=spf1 -all"` and `TXT _dmarc "v=DMARC1; p=reject;"`, and a destination for the domain.
- gianteye.ca: Hostinger's standard email records (SPF include Hostinger `~all`, DKIM, DMARC `p=none`); left as is because its contact form sends mail.
- slowocean.ca: has active Titan email; off-limits.
- The GoDaddy token was deleted 2026-12-08.
