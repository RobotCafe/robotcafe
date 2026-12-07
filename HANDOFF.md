# Robot Café: start here

Written 2026-12-07 at the end of the gianteye.ca migration (Wix to WordPress on Hostinger, done).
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

## Where things stand (checked 2026-12-07)
**Hostinger** (account username and order id: `HOSTINGER_USERNAME`, `HOSTINGER_ORDER` in `.env`.
Premium plan: 3 website slots, all now used by slowocean.ca, gianteye.ca and robotcafe.ca)
- A robotcafe.ca website already exists (created 2026-12-07 06:22 UTC) with WordPress installed
  (installation id 31937285): theme Twenty Twenty-Five, admin login `admin`
  (Nicolas's email), address http://robotcafe.ca. CDN on, server cache off.
  SSL is "waiting for retry: domain challenge failed", which is expected until robotcafe.ca
  points to Hostinger. No temporary/preview domain is attached.
- **Reaching it before cutover:** Hostinger's server address is **86.38.202.62**
  (checked: `http://robotcafe.ca/` there returns the new WordPress, REST works).
  - `curl --resolve robotcafe.ca:80:86.38.202.62 http://robotcafe.ca/`
  - `scripts/wp.py` honours `WP_RESOLVE=86.38.202.62` (already in `.env`)
  - Playwright: `--host-resolver-rules=MAP robotcafe.ca 86.38.202.62`
  - Nicolas's browser: a hosts-file line `86.38.202.62 robotcafe.ca` (Notepad as administrator,
    `C:\Windows\System32\drivers\etc\hosts`), or a preview link from hPanel if one is offered.
  - Use http until SSL is issued. Anything typed over http (passwords) is unencrypted:
    change the password after cutover.
- To do: Nicolas creates his own admin account (on gianteye it is `ndecosson`) and an
  application password for the scripts (Users > Profile > Application Passwords), into `.env`.
  Consider removing or renaming the generic `admin` user afterwards.

**Domain robotcafe.ca** (registered at GoDaddy; locked; auto-renew; expires 2029-09-24)
- DNS is at GoDaddy (ns43/ns44.domaincontrol.com).
- `@` A = 15.197.225.128 and 3.33.251.168: GoDaddy's forwarding servers. GoDaddy forwarding
  sends robotcafe.ca (301) to https://robotcafe.mystrikingly.com/. `www` is a CNAME to `@`.
- **No MX records: there is no email on robotcafe.ca**, so a DNS change cannot break email.
- **Anti-spoofing at cutover:** the quote form will send mail from the Hostinger server, so when
  the A record moves, also add (with Nicolas's yes) the same records Hostinger gives gianteye.ca:
  `TXT @ "v=spf1 include:_spf.mail.hostinger.com ~all"` and `TXT _dmarc "v=DMARC1; p=none"`.
  Don't use `-all` / `p=reject` on a domain that sends form mail. Tighten only after a test
  message from the form reaches Gmail and passes the checks ("Show original").
- Backup of the zone: `content/dns/godaddy_robotcafe_zone_backup_2026-12-06.json`.
- Strikingly is reached through a forward, so it probably has no custom domain connected; check
  the Strikingly dashboard anyway.

## Cutover plan (recommended; confirm with Nicolas)
gianteye.ca moved its nameservers to Hostinger. GoDaddy then kept the old zone, and Nicolas's ISP
kept using it for days (the `/lander` flip-flop; gianteye CHANGELOG entries 9, 10, 16-18).
For robotcafe.ca, **keep DNS at GoDaddy** and change only the records:
1. Nicolas removes the forwarding in GoDaddy (Domain > robotcafe.ca > Forwarding). The token
   cannot do it: GoDaddy's forwarding API needs a customer id the token can't look up.
2. Then, with his yes: `@` A -> 86.38.202.62 (recheck the address first: `hosting_websites_list`
   / hPanel), keep `www` CNAME `@`, TTL 600.
3. Wait for Hostinger SSL (`hosting_websites_get-settings` until `ssl.status` is active), turn on
   the HTTPS redirect, switch WordPress to https (siteurl/home), retest.
4. With DNS at GoDaddy and A pointing straight at the server, the Hostinger CDN is not used.
   That's fine for a small site. Turn it off in Hostinger to avoid confusion, or move the
   nameservers later and fix GoDaddy's leftover zone the same day (`reference/from-gianteye/godaddy_fix_gianteye.py`).
5. Test from Nicolas's own Wi-Fi (`nslookup robotcafe.ca`, then load the site). He tests phone
   changes on that Wi-Fi: cell coverage is poor where he is.

## Tools in this folder
| Path | What |
|---|---|
| `scripts/wp.py` | WordPress REST client. Reads `.env`. Checks (without the password) that the site really is WordPress before sending credentials; `WP_RESOLVE` pins the address. |
| `scripts/hostinger_upload.py` | Uploads theme/plugin files through Hostinger's TUS upload URL (`hosting_files_generate-upload-url` with username + **robotcafe.ca**). After uploads run `hosting_cache_clear`. |
| `scripts/godaddy.py` | Read-only GoDaddy API helper (hides contacts and the transfer code). In Git Bash run with `MSYS_NO_PATHCONV=1`. |
| `robotcafe-handoff/download_images.py` | Downloads the 105 images (desktop agent's script). |
| `reference/from-gianteye/` | Working patterns from gianteye: `import_site.py` (idempotent importer), `crawl_wix.mjs` (Playwright crawler), `check_live.mjs` / `check_mobile.mjs` (browser checks), `design.php` + `site.js` + `DESIGN.md` (design settings system, cursor, glow, mobile effects), `godaddy_fix_gianteye.py` (DNS record PUT example). Adapt; don't run as is. |
| `.env` | Already has `WP_URL`, `WP_RESOLVE`, `GODADDY_TOKEN`, `QUOTE_EMAIL`, `HOSTINGER_USERNAME`, `HOSTINGER_ORDER`; fill `WP_USER`, `WP_APP_PASSWORD`. Gitignored: private details live here, not in the public repo. |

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
- Show a map, and where?
- Strikingly plan: paid? renewal date?
- Captions or project names for the 96 gallery photos, now or later?
- How will he reach wp-admin before cutover: hosts-file line, or an hPanel preview link?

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
- The GoDaddy token is account-wide: delete it in GoDaddy when the robotcafe.ca DNS work is done.
