"""Import Robot Café into WordPress through the REST API. Safe to re-run: everything is matched
(media by meta rc_source_id, pages by slug, services by rc_source_id) and updated, never duplicated.

    python scripts/import_site.py media      # resize + upload images (no retries: re-run instead)
    python scripts/import_site.py content    # pages, services, gallery
    python scripts/import_site.py settings   # title, front page, icon, quote email, timezone
    python scripts/import_site.py verify     # counts and leftover strikingly URLs
    python scripts/import_site.py all

Reads .env through scripts/wp.py (WP_URL, WP_USER, WP_APP_PASSWORD, WP_RESOLVE, QUOTE_EMAIL).
The text lives in content/text.py so it can be read and changed without touching this script.
"""
import io
import json
import os
import sys

from PIL import Image, ImageOps

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import wp  # noqa: E402

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
sys.path.insert(0, os.path.join(ROOT, "content"))
import text as T  # noqa: E402

IMG = os.path.join(ROOT, "robotcafe-handoff", "images")
MAP = os.path.join(ROOT, "content", "media_map.json")  # source id -> WordPress media (written by the media phase)
MAX = 2560  # WordPress's own "big image" limit
GALLERY_ALT = "Robot Café project photo"


def log(*a):
    print(*a, flush=True)


# --------------------------------------------------------------------------- media
def home_file(n):
    for f in os.listdir(os.path.join(IMG, "home")):
        if f.startswith(n + "_"):
            return os.path.join(IMG, "home", f)
    raise SystemExit("missing home image " + n)


def source_id(path):
    return os.path.basename(path).split("_", 1)[1].rsplit(".", 1)[0]


def wanted_media():
    """(source id, local path, title, alt) for every image the site uses, each once."""
    out, seen = [], set()

    def add(path, title, alt, sid=None):
        sid = sid or source_id(path)
        if sid not in seen:
            seen.add(sid)
            out.append((sid, path, title, alt))

    add(home_file("001"), "Robot Café robot", "Robot Café robot")
    add(home_file("001"), "Robot Café site icon", "", sid="site-icon")
    add(home_file("002"), "Laser engraving Garden Theatre", "")  # hero background: decorative
    for n, (title, alt) in zip(("003", "004", "005", "006", "007", "008"), [(s["title"], s["alt"]) for s in T.SERVICES]):
        add(home_file(n), title, alt)
    add(home_file("009"), "Engraved mandala panel", T.ABOUT_ALT)
    for line in open(os.path.join(ROOT, "content", "gallery_final.txt"), encoding="utf-8"):
        if line.startswith("#") or not line.strip():
            continue
        n, sid, rel = line.split("|")[:3]
        add(os.path.join(ROOT, rel), "Gallery " + n, GALLERY_ALT, sid=sid)
    return out


def prepare(sid, path):
    """Resize to at most 2560 px, apply the camera rotation and drop all metadata (GPS included)."""
    im = Image.open(path)
    im = ImageOps.exif_transpose(im)
    if sid == "site-icon":  # square, padded, for the browser tab
        side = max(im.size) + 80
        sq = Image.new("RGBA", (side, side), (0, 0, 0, 0))
        sq.paste(im.convert("RGBA"), ((side - im.width) // 2, (side - im.height) // 2))
        im = sq.resize((512, 512), Image.LANCZOS)
        buf = io.BytesIO()
        im.save(buf, "PNG", optimize=True)
        return buf.getvalue(), "rc-site-icon.png", "image/png"
    im.thumbnail((MAX, MAX), Image.LANCZOS)
    buf = io.BytesIO()
    see_through = False
    if im.mode in ("RGBA", "LA", "P"):
        a = im.convert("RGBA").getchannel("A")
        see_through = a.getextrema()[0] < 250  # some pixel is really transparent
    if see_through:
        im.save(buf, "PNG", optimize=True)
        return buf.getvalue(), "rc-{}.png".format(sid), "image/png"
    im.convert("RGB").save(buf, "JPEG", quality=86, optimize=True, progressive=True)
    return buf.getvalue(), "rc-{}.jpg".format(sid), "image/jpeg"


def media_info(m):
    sizes = (m.get("media_details") or {}).get("sizes") or {}
    pick = lambda *names: next((sizes[n]["source_url"] for n in names if n in sizes), m["source_url"])  # noqa: E731
    return {"id": m["id"], "full": m["source_url"], "medium_large": pick("medium_large", "large", "full")}


def existing_media():
    have = {}
    for m in wp.get_all("/wp/v2/media", context="edit", _fields="id,source_url,meta,media_details,mime_type"):
        sid = (m.get("meta") or {}).get("rc_source_id")
        if sid:
            have[sid] = m
        else:  # uploaded earlier but the meta write failed: recognise it by file name
            base = m["source_url"].rsplit("/", 1)[-1]
            if base.startswith("rc-"):
                have.setdefault("name:" + base.split(".")[0].replace("-scaled", "")[3:], m)
    return have


def phase_media():
    have = existing_media()
    log("media already in WordPress:", sum(1 for k in have if not k.startswith("name:")))
    mm = json.load(open(MAP)) if os.path.exists(MAP) else {}
    todo = wanted_media()
    for i, (sid, path, title, alt) in enumerate(todo, 1):
        m = have.get(sid) or have.get("name:" + sid)
        state = "exists"
        if not m:
            data, fname, ctype = prepare(sid, path)
            # No automatic retry: a retried upload can land twice. Re-running the phase is safe.
            m = wp.request("POST", "/wp/v2/media", raw=data, timeout=600, retries=1, headers={
                "Content-Type": ctype, "Content-Disposition": 'attachment; filename="{}"'.format(fname)})
            state = "uploaded {} KB".format(len(data) // 1024)
        if (m.get("meta") or {}).get("rc_source_id") != sid or state != "exists":
            m2 = wp.post("/wp/v2/media/{}".format(m["id"]), {"title": title, "alt_text": alt, "meta": {"rc_source_id": sid}})
            m.update({k: m2.get(k, m.get(k)) for k in ("source_url", "media_details")})
        mm[sid] = media_info(m)
        log("{:3d}/{} {} {}".format(i, len(todo), sid, state))
        json.dump(mm, open(MAP, "w"), indent=1)  # after every file, so a stop loses nothing
    log("media done:", len(mm))


def media_map():
    if not os.path.exists(MAP):
        raise SystemExit("Run the media phase first.")
    return json.load(open(MAP))


# --------------------------------------------------------------------------- blocks
def esc(s):
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


def h(text, level=2):
    attrs = "" if level == 2 else ' {{"level":{}}}'.format(level)
    return '<!-- wp:heading{0} -->\n<h{1} class="wp-block-heading">{2}</h{1}>\n<!-- /wp:heading -->'.format(attrs, level, esc(text))


def p(text):
    return "<!-- wp:paragraph -->\n<p>{}</p>\n<!-- /wp:paragraph -->".format(esc(text))


def buttons(items):
    out = []
    for label, href, outline in items:
        if outline:
            out.append('<!-- wp:button {{"className":"is-style-outline"}} -->\n<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="{}">{}</a></div>\n<!-- /wp:button -->'.format(href, esc(label)))
        else:
            out.append('<!-- wp:button -->\n<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{}">{}</a></div>\n<!-- /wp:button -->'.format(href, esc(label)))
    return '<!-- wp:buttons -->\n<div class="wp-block-buttons">' + "\n\n".join(out) + "</div>\n<!-- /wp:buttons -->"


def ul(items):
    li = "\n\n".join("<!-- wp:list-item -->\n<li>{}</li>\n<!-- /wp:list-item -->".format(esc(i)) for i in items)
    return '<!-- wp:list -->\n<ul class="wp-block-list">' + li + "</ul>\n<!-- /wp:list -->"


def columns(cols):
    inner = "\n\n".join('<!-- wp:column -->\n<div class="wp-block-column">' + "\n\n".join(c) + "</div>\n<!-- /wp:column -->" for c in cols)
    return '<!-- wp:columns -->\n<div class="wp-block-columns">' + inner + "</div>\n<!-- /wp:columns -->"


def gallery(items):
    figs = []
    for m, alt in items:
        figs.append(
            '<!-- wp:image {{"id":{id},"sizeSlug":"medium_large","linkDestination":"media"}} -->\n'
            '<figure class="wp-block-image size-medium_large"><a href="{full}"><img src="{ml}" alt="{alt}" class="wp-image-{id}"/></a></figure>\n'
            "<!-- /wp:image -->".format(id=m["id"], full=m["full"], ml=m["medium_large"], alt=esc(alt).replace('"', "&quot;")))
    return ('<!-- wp:gallery {"columns":4,"linkTo":"media","sizeSlug":"medium_large"} -->\n'
            '<figure class="wp-block-gallery has-nested-images columns-4 is-cropped">' + "\n\n".join(figs) + "</figure>\n<!-- /wp:gallery -->")


def join(*blocks):
    return "\n\n".join(blocks)


# --------------------------------------------------------------------------- content
def upsert_page(slug, title, content, featured=0, order=0):
    found = wp.get("/wp/v2/pages", slug=slug, status="publish,draft,private,trash", context="edit")
    data = {"slug": slug, "title": title, "content": content, "status": "publish", "featured_media": featured, "menu_order": order}
    if found:
        r = wp.post("/wp/v2/pages/{}".format(found[0]["id"]), data)
        log("page updated", slug, r["id"])
    else:
        r = wp.post("/wp/v2/pages", data)
        log("page created", slug, r["id"])
    return r["id"]


def phase_content():
    mm = media_map()
    ids = {}
    ids["home"] = upsert_page("home", "Home", join(
        h(T.HOME["heading"], 1), p(T.HOME["text"]),
        buttons([(T.HOME["button"], "#contact", False), (T.HOME["button2"], "/gallery/", True)])),
        featured=mm[source_id(home_file("002"))]["id"], order=0)
    ids["services"] = upsert_page("services", "Services", join(h(T.SERVICES_INTRO["heading"]), *[p(x) for x in T.SERVICES_INTRO["text"]]), order=1)
    ids["ideas"] = upsert_page("ideas", "Ideas", join(
        h(T.IDEAS["heading"]), p(T.IDEAS["text"]),
        columns([[h(c["title"], 3), ul(c["items"])] for c in T.IDEAS["columns"]])), order=2)
    ids["about"] = upsert_page("about", "About", join(h(T.ABOUT["heading"]), *[p(x) for x in T.ABOUT["text"]]),
                               featured=mm[source_id(home_file("009"))]["id"], order=3)
    ids["contact"] = upsert_page("contact", "Contact", join(
        h(T.CONTACT["heading"]), p(T.CONTACT["text"]),
        "<!-- wp:shortcode -->\n[robotcafe_quote]\n<!-- /wp:shortcode -->"), order=4)
    gal = []
    for line in open(os.path.join(ROOT, "content", "gallery_final.txt"), encoding="utf-8"):
        if line.startswith("#") or not line.strip():
            continue
        gal.append((mm[line.split("|")[1]], GALLERY_ALT))
    ids["gallery"] = upsert_page("gallery", "Gallery", join(p(T.GALLERY_TEXT), gallery(gal)), order=5)
    log("gallery photos:", len(gal))

    # Services: matched by rc_source_id (the Strikingly image id of the tile).
    have = {(s.get("meta") or {}).get("rc_source_id"): s for s in wp.get_all("/wp/v2/service", context="edit", status="publish,draft,trash")}
    for i, (n, s) in enumerate(zip(("003", "004", "005", "006", "007", "008"), T.SERVICES)):
        sid = source_id(home_file(n))
        data = {"title": s["title"], "content": p(s["text"]), "status": "publish", "menu_order": i + 1,
                "featured_media": mm[sid]["id"], "meta": {"rc_source_id": sid}}
        if sid in have:
            wp.post("/wp/v2/service/{}".format(have[sid]["id"]), data)
            log("service updated", s["title"])
        else:
            wp.post("/wp/v2/service", data)
            log("service created", s["title"])

    # WordPress's sample content goes to the trash (restorable for 30 days).
    for route, slug in (("/wp/v2/pages", "sample-page"), ("/wp/v2/posts", "hello-world")):
        for it in wp.get(route, slug=slug, context="edit"):
            wp.request("DELETE", "{}/{}".format(route, it["id"]))
            log("trashed", slug)
    json.dump(ids, open(os.path.join(ROOT, "content", "page_ids.json"), "w"), indent=1)
    return ids


def phase_settings():
    mm = media_map()
    ids = json.load(open(os.path.join(ROOT, "content", "page_ids.json")))
    data = {
        "title": T.SITE["title"],
        "description": T.SITE["tagline"],
        "timezone": "America/Vancouver",
        "show_on_front": "page",
        "page_on_front": ids["home"],
        "rc_quote_email": wp.ENV.get("QUOTE_EMAIL", ""),
    }
    r = wp.post("/wp/v2/settings", data)
    log("settings:", {k: r.get(k) for k in ("title", "description", "show_on_front", "page_on_front", "timezone")},
        "quote email set:", bool(r.get("rc_quote_email")))
    try:
        r = wp.post("/wp/v2/settings", {"site_icon": mm["site-icon"]["id"]})
        log("site icon:", r.get("site_icon"))
    except wp.WPError as e:
        log("site icon not settable through REST here ({}); set it in Appearance > Customize > Site Identity".format(e.status))


def phase_verify():
    mm = media_map()
    media = wp.get_all("/wp/v2/media", context="edit", _fields="id,meta")
    tagged = [m for m in media if (m.get("meta") or {}).get("rc_source_id")]
    log("media in WordPress:", len(media), "| tagged:", len(tagged), "| expected:", len(wanted_media()), "| in map:", len(mm))
    dup = len(tagged) - len({m["meta"]["rc_source_id"] for m in tagged})
    log("duplicate uploads:", dup)
    bad = 0
    for route in ("/wp/v2/pages", "/wp/v2/service"):
        for it in wp.get_all(route, context="edit", status="publish"):
            raw = it["content"]["raw"]
            if "strikingly" in raw.lower():
                bad += 1
                log("strikingly URL left in", route, it["slug"])
    gal = wp.get("/wp/v2/pages", slug="gallery", context="edit")[0]["content"]["raw"]
    log("gallery images on the page:", gal.count("<!-- wp:image"), "| strikingly mentions:", bad)


if __name__ == "__main__":
    what = sys.argv[1] if len(sys.argv) > 1 else "all"
    if what in ("media", "all"):
        phase_media()
    if what in ("content", "all"):
        phase_content()
    if what in ("settings", "all"):
        phase_settings()
    if what in ("verify", "all"):
        phase_verify()
