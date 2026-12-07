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

## How to keep this file
Add an entry for every change to the site, server, DNS or repo: what, why, and any problem with
its fix.
