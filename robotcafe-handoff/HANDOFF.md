# Handoff: Robot Cafe (Strikingly) to WordPress on Hostinger

Owner: Nicolas. Source: https://robotcafe.mystrikingly.com/ (also robotcafe.ca, registered at GoDaddy). Target: a new WordPress site on his Hostinger Premium plan, repo `RobotCafe/robotcafe` (ask before creating; default private).
This is the same job as gianteye.ca (see the other handoff). Use the `wix-to-wordpress-migration` skill for the general rules; they apply here with Strikingly in place of Wix. Add a Lessons log entry when done.

## Hard rules
- Never deploy to or overwrite an existing live site on the plan. slowocean.ca is live: do not touch it. Build on a NEW site with a free temporary subdomain.
- Name the exact domain to Nicolas and wait for a yes before any deploy, delete or DNS change.
- No passwords or tokens in chat or git. Application Password goes in a gitignored `.env`.
- Self-host every image. After import, no `strikinglycdn.com` URLs may remain in content.
- Keep the Strikingly site live until at least 2 weeks after cutover.

## Site inventory (checked 2026-12-06)
Two pages only.
- **Home** (`/`), single scrolling page with these sections, in order:
  1. Hero: "ROBOT CAFE". Heading "Custom Fabrication and Prototyping Studio". Text: comprehensive services including CAD/CAM design, laser cutting, CNC machining, 3D printing and 3D scanning; innovative solutions for diverse client needs; prototypes, unique components, full-scale projects. Button "EMAIL FOR ENGRAVING IDEAS" (anchor to contact). Tagline "WE (heart emoji) ROBOTS".
  2. "Services at a glance" ("email for more information"): Laser Cutting; Laser Engraving/Etching; 3D Printing; Large Format 3D Printing; CNC Engraving; CNC 2D and 3D Milling. Each has a short blurb. Re-read them from the live page with a real browser; copy the text exactly.
  3. "ABOUT ROBOT CAFE": design studio focused on innovative uses of digital manufacturing; consumer goods, art and design; helping clients create novel products and services; "we craft exceptional bespoke items".
  4. "REQUEST A QUOTE - ASK US ABOUT OUR SERVICES" / "ask us anything": form with Name, Email, Message, Submit. Also a Google Map embed (location query was empty in the embed URL, so ask Nicolas whether to show a map and where).
- **Gallery** (`/gallery`): heading "Gallery", subheading "Photos from our past projects", about 96 uncaptioned photos.
- Menu: Home, Gallery, Services (`/#2`), Contact (`/#4`), Community (external: https://www.instagram.com/uwin3dp/).
- Drop: "This website is built with Strikingly" footer, cookie banner (WordPress needs its own consent only if a plugin sets cookies), blurred Strikingly stock background.
- Images: `manifest.txt` (`section|order|id.ext`): 9 on home (the first, a 1200x630 PNG, is likely the social preview image; the second is likely the hero or logo; confirm visually) and 96 in the gallery. Order is page order. Total 105 unique.

## Phase 1: download the images (Nicolas's computer)
The cloud sandbox cannot reach the image host. Run on his machine: `python download_images.py` (stdlib only, 6 threads, resumable). It first tries the original upload (the URL without the resize segment) and falls back to the 1920 px copy; the summary line says how many originals it got. If every file falls back to the resized copy, report that to Nicolas: originals may be gone, and 1920 px is then the best available. Check `download_log.txt` for failures. Gitignore `images/`; back them up outside git.

## Phase 2: crawl the text
Use Playwright (or the built-in browser) on `https://robotcafe.mystrikingly.com/` and `/gallery`, wait for network idle, scroll to the bottom, then save to `content/site.json`: per page, ordered section headings and text, image ids in order, links, embeds. Strikingly renders with JavaScript; a plain fetch may miss sections. Take desktop and phone screenshots into `reference/` for the design match.

## Phase 3: WordPress build
- New site on a temporary Hostinger subdomain; install WordPress via the Hostinger connector or hPanel.
- Keep it light: a block theme (for example Twenty Twenty-Five) or a small custom child theme; no page builder.
- Pages: Home (hero, services grid, about, quote form), Gallery, Contact if split out. Menu: Home, Gallery, Services, Contact, Community (external link, new tab).
- Services: a custom post type `service` with title, blurb and order is nice for later edits, or plain block patterns; pick the simpler for Nicolas to edit and tell him which.
- Gallery: import all images to the media library, order by page order, build a core Gallery block with lightbox, or a custom post type `project` if Nicolas wants captions later. Add alt text: generic until Nicolas adds captions (do not invent project facts).
- Quote form: a form plugin or a small custom form with spam protection (honeypot plus rate limit), sending to Nicolas's email. Ask him for the destination address; it is not shown on the old site. Send a test message and confirm it arrives (check spam).
- Login: Nicolas gets an admin account; he adds gallery images from Media and edits the text in the page editor.
- Plugins: only what is needed (form, backups, SEO if wanted). Record versions.

## Phase 4: import
Idempotent script (REST API with Application Password in `.env`, or WP-CLI if SSH works). Store the original image id as hidden meta; skip if already imported. Verify counts: 105 images in the library, gallery shows 96 in order.

## Phase 5: check
Compare against `reference/` screenshots on desktop and phone. Test the form. Page speed: gallery images should be resized by WordPress (confirm the 2560 px limit and that thumbnails are generated). No `strikinglycdn.com` or `strikingly.com` strings left in content.

## Phase 6: GitHub
Create `RobotCafe/robotcafe` (ask: public or private). Commit theme/plugin code, importer, crawler, manifest, `content/site.json`, README, `.env.example`, `reference/`. Not images, not `.env`.

## Phase 7: cutover (only with an explicit yes from Nicolas)
1. Ask where the DNS is managed. The domain is registered at GoDaddy; check whether the nameservers or records point to Strikingly.
2. Strikingly custom domains may need to be disconnected on the Strikingly side before the domain can point elsewhere; Nicolas does this in his Strikingly dashboard.
3. Lower the DNS TTL, add robotcafe.ca (and www) to the new Hostinger site, wait for SSL, then change the A record (or nameservers) at GoDaddy. Test both `robotcafe.ca` and `www`.
4. Redirects: the old site only has `/` and `/gallery`, so keep those URLs the same. `/#2` and `/#4` anchors can map to `/#services` and `/#contact`.
5. Keep Strikingly alive for 2+ weeks. Do not cancel it without Nicolas's say-so. Keep the gianteye.ca "RobotCafe" menu link pointing at robotcafe.ca.

## Open questions for Nicolas
- Which email receives quote requests? Show a map, and where?
- Add captions or project names to the 96 gallery photos later?
- Public or private repo?
- Is the Strikingly plan paid, and when does it renew?
- Does a business email on robotcafe.ca exist at GoDaddy (changing DNS can break it)? Check MX records before cutover and keep them.

## Definition of done
Site live on robotcafe.ca over HTTPS, matches the old content, form delivers, Nicolas can log in and add a gallery photo and edit text, code in the repo, originals backed up, Strikingly kept for the overlap, skill Lessons log updated.
