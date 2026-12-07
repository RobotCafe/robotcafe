"""Import the GIANT EYE Wix export into WordPress through the REST API.

    python scripts/import_site.py media      # upload images/, files/ (safe to re-run)
    python scripts/import_site.py content    # collections, artworks, posts, pages, settings
    python scripts/import_site.py verify     # counts, links, no wixstatic.com left
    python scripts/import_site.py all

Needs .env with WP_URL, WP_USER, WP_APP_PASSWORD and the GIANT EYE Core plugin active.
Matching is by Wix ID (media meta ge_wix_id) and by slug (posts, pages, artworks, terms),
so every phase can be run again: existing items are updated, never duplicated.
"""
import html
import json
import mimetypes
import os
import re
import sys
import threading
from concurrent.futures import ThreadPoolExecutor

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import wp  # noqa: E402

ROOT = wp.ROOT
CONTENT = os.path.join(ROOT, "content")
STATE = os.path.join(CONTENT, "wp_media_map.json")  # wix id -> attachment info (local cache, rebuilt from WP)
WIX_BASE = "https://ndecosson.wixsite.com/gianteye"

FOOTER = "Giant Eye is Interactive art, Installation Art and Public Sculpture designed and Fabricated by Nicolas de Cosson."
COLLECTIONS = [  # from the Wix Portfolio API, in Wix display order
    {"slug": "public-light-sculptures", "name": "Public Light Sculptures",
     "description": "Selection of public Light Sculptures.", "cover": "e2312682fed84ec88e424f4a6e9189e5"},
    {"slug": "installations", "name": "Installations",
     "description": "Selection of my gallery and festival Installations.", "cover": "a50f0ce08d9246f3af34b3be6cdd9ea2"},
    {"slug": "digital-art", "name": "Digital Performances",
     "description": "Digital Performance, Augmented Realities, Interactive 3D Bodies.", "cover": "b6b717839bd74838ac94bd23f9244692"},
]
# Non-image files hosted on Wix (Media Manager VIDEO / DOCUMENT), downloaded to files/.
EXTRA_FILES = [
    ("87c7b6d7ead4400e9348d46803827fe6", "87c7b6d7_0116.mp4", "0116.mp4 (home page video)"),
    ("525c4e09dfa9474c9c2107c4eaedd534", "525c4e09_blinking-iris.mp4", "Blinking iris video"),
    ("2337f99d60334384a55ade9475447bbc", "2337f99d_Art CV NdeC_2024 (1).pdf", "Art CV NdeC 2024"),
    ("7ea4496e97054ef6a636373dafd4c824", "7ea4496e_Art CV NdeC_2024.pdf", "Art CV NdeC 2024 (earlier copy)"),
]
HERO_VIDEO = "87c7b6d7ead4400e9348d46803827fe6"
HERO_POSTER = "b81d731c825c4c6db9abe6b359d6beba"   # sliver_iris_halftone_blueandYellow_edited.jpg
ABOUT_IMAGE = "2e8f411f560549dca7a092048e34107d"
CV_PDF = "2337f99d60334384a55ade9475447bbc"         # the copy the Wix CV page links to
TIMEZONE = "America/Vancouver"

_print_lock = threading.Lock()


def log(*a):
    with _print_lock:
        print(*a, flush=True)


def load(name):
    with open(os.path.join(CONTENT, name), encoding="utf-8") as fh:
        return json.load(fh)


def safe_name(s):
    s = re.sub(r"[^A-Za-z0-9._-]+", "-", s).strip("-")
    return re.sub(r"-{2,}", "-", s)


# --------------------------------------------------------------------------- media

def manifest():
    """[(wix_id, ext, folder, original_name, local_path)]"""
    out = []
    with open(os.path.join(ROOT, "manifest.txt"), encoding="utf-8") as fh:
        for line in fh:
            line = line.rstrip("\n")
            if not line:
                continue
            folder, ident, name = line.split("|", 2)
            h, ext = ident.split("~")
            stem = os.path.splitext(name)[0]
            local = os.path.join(ROOT, "images", folder,
                                 "{}_{}.{}".format(h[:8], re.sub(r'[<>:"/\\|?*\x00-\x1f]', "_", stem).strip(), ext))
            out.append((h, ext, folder, name, local))
    return out


def existing_media():
    """wix id -> media dict, from WordPress (meta ge_wix_id, or the id prefix in the file name)."""
    found = {}
    for m in wp.get_all("/wp/v2/media", context="edit", _fields="id,source_url,meta,media_details,title,mime_type,alt_text"):
        wid = (m.get("meta") or {}).get("ge_wix_id") or ""
        found_key = wid
        if not found_key:
            # Upload finished but the meta step did not: recover from the file name prefix.
            base = os.path.basename(m.get("source_url", ""))
            mm = re.match(r"([0-9a-f]{8})_", base)
            found_key = "prefix:" + mm.group(1) if mm else ""
        if found_key:
            found[found_key] = m
    return found


def media_info(m):
    sizes = (m.get("media_details") or {}).get("sizes") or {}
    pick = lambda *names: next((sizes[n]["source_url"] for n in names if n in sizes), m["source_url"])
    return {"id": m["id"], "full": m["source_url"], "large": pick("ge-large", "large", "full"),
            "mime": m.get("mime_type", "")}


def upload_one(wix_id, local, title, alt, have):
    if wix_id in have:
        return wix_id, media_info(have[wix_id]), "exists"
    pre = "prefix:" + wix_id[:8]
    if pre in have:  # uploaded earlier without meta
        m = have[pre]
    else:
        fname = safe_name(os.path.basename(local))
        ctype = mimetypes.guess_type(fname)[0] or "application/octet-stream"
        with open(local, "rb") as fh:
            data = fh.read()
        # No automatic retry: a retried upload can land twice. Re-running the phase is safe instead.
        m = wp.request("POST", "/wp/v2/media", raw=data, timeout=600, retries=1, headers={
            "Content-Type": ctype, "Content-Disposition": 'attachment; filename="{}"'.format(fname)})
    upd = {"title": title, "meta": {"ge_wix_id": wix_id}}
    if alt is not None:
        upd["alt_text"] = alt
    m2 = wp.post("/wp/v2/media/{}".format(m["id"]), upd)
    m.update({k: m2.get(k, m.get(k)) for k in ("source_url", "media_details", "mime_type")})
    return wix_id, media_info(m), "uploaded"


def alt_texts():
    """Alt text per image: the project or post it belongs to."""
    alts = {}
    for p in load("wix_portfolio.json"):
        for it in p["items"]:
            if it.get("img"):
                alts.setdefault(it["img"].split("~")[0], p["title"].strip())
        if p.get("cover"):
            alts.setdefault(p["cover"].split("~")[0], p["title"].strip())
    for p in load("wix_blog.json"):
        for b in p["blocks"]:
            ids = [b[1]] if b[0] == "img" else (b[1] if b[0] == "gallery" else [])
            for i in ids:
                alts.setdefault(i.split("~")[0], p["title"].strip())
    return alts


def phase_media(workers=3):
    have = existing_media()
    log("media already in WordPress:", len(have))
    alts = alt_texts()
    jobs = []
    for h, ext, folder, name, local in manifest():
        if not os.path.exists(local):
            log("MISSING LOCAL FILE", local)
            continue
        jobs.append((h, local, os.path.splitext(name)[0], alts.get(h, "")))
    for wid, fname, title in EXTRA_FILES:
        jobs.append((wid, os.path.join(ROOT, "files", fname), title, None))
    results, fails = {}, []

    def run(job):
        try:
            return upload_one(*job, have)
        except Exception as e:  # keep going, report at the end
            return job[0], None, "FAIL " + str(e)[:200]

    done = 0
    with ThreadPoolExecutor(max_workers=workers) as ex:
        for wid, info, status in ex.map(run, jobs):
            done += 1
            if info:
                results[wid] = info
            else:
                fails.append((wid, status))
            if status != "exists" or done % 50 == 0:
                log("{:>3}/{}  {:<8} {}".format(done, len(jobs), status[:8], wid))
    with open(STATE, "w", encoding="utf-8") as fh:
        json.dump(results, fh, indent=1)
    log("media done: {} ok, {} failed".format(len(results), len(fails)))
    for f in fails:
        log("  FAIL", f)
    return not fails


def media_map():
    if not os.path.exists(STATE):
        raise SystemExit("Run the media phase first.")
    with open(STATE, encoding="utf-8") as fh:
        return json.load(fh)


# --------------------------------------------------------------------------- helpers

def upsert(route, slug, data, extra_params=None):
    """Create or update the item with this slug at route (posts, pages, artwork)."""
    found = wp.get(route, slug=slug, status="publish,draft,private,pending,future", context="edit", **(extra_params or {}))
    if found:
        r = wp.post("{}/{}".format(route, found[0]["id"]), data)
        return r, "updated"
    r = wp.post(route, dict(data, slug=slug))
    return r, "created"


def text_to_html(text):
    """Plain text with blank lines between paragraphs -> <p> HTML."""
    text = (text or "").replace("\r", "").replace("​", "").replace("\xa0", " ")
    parts = [p.strip() for p in re.split(r"\n\s*\n", text) if p.strip()]
    return "\n".join("<p>{}</p>".format(html.escape(p).replace("\n", "<br>\n")) for p in parts)


def img_html(info, alt, caption=""):
    cap = "<figcaption>{}</figcaption>".format(html.escape(caption)) if caption else ""
    return ('<figure class="wp-block-image size-large"><a href="{full}"><img src="{large}" alt="{alt}" '
            'class="wp-image-{id}" loading="lazy"></a>{cap}</figure>').format(
        full=info["full"], large=info["large"], alt=html.escape(alt, quote=True), id=info["id"], cap=cap)


def blocks_to_html(blocks, mm, alt):
    out = []
    for b in blocks:
        kind = b[0]
        if kind == "p":
            if b[1].strip():
                out.append("<p>{}</p>".format(b[1]))
        elif kind in ("h1", "h2", "h3", "h4", "h5", "h6"):
            if not re.sub(r"<[^>]+>", "", b[1]).strip():
                continue
            # The post title is the page's h1, so Wix h1 -> h2, h2 -> h3, smaller stay h3+.
            level = 2 if kind == "h1" else (3 if kind == "h2" else max(3, int(kind[1])))
            txt = re.sub(r"^<strong>(.*)</strong>$", r"\1", b[1].strip())
            out.append("<h{0}>{1}</h{0}>".format(level, txt))
        elif kind in ("ul", "ol"):
            items = [i for i in b[1] if i.strip()]
            if items:
                out.append("<{0}>{1}</{0}>".format(kind, "".join("<li>{}</li>".format(i) for i in items)))
        elif kind == "quote":
            out.append("<blockquote><p>{}</p></blockquote>".format(b[1]))
        elif kind == "img":
            info = mm.get(b[1].split("~")[0])
            if info:
                out.append(img_html(info, b[3] or alt, b[2]))
            else:
                log("  WARNING image not uploaded:", b[1])
        elif kind == "gallery":
            figs = []
            for i in b[1]:
                info = mm.get(i.split("~")[0])
                if info:
                    figs.append(img_html(info, alt))
                else:
                    log("  WARNING gallery image not uploaded:", i)
            if figs:
                out.append('<figure class="wp-block-gallery has-nested-images columns-3 ge-gallery">{}</figure>'.format("".join(figs)))
        elif kind == "table":
            rows = b[1]
            if rows:
                head = "".join("<th>{}</th>".format(c) for c in rows[0])
                body = "".join("<tr>{}</tr>".format("".join("<td>{}</td>".format(c) for c in r)) for r in rows[1:])
                out.append('<figure class="wp-block-table"><table><thead><tr>{}</tr></thead><tbody>{}</tbody></table></figure>'.format(head, body))
        elif kind == "pre":
            out.append("<pre>{}</pre>".format(b[1]))
        elif kind == "hr":
            out.append("<hr>")
        elif kind == "video":
            out.append("<p>{}</p>".format(html.escape(b[1])))
        else:
            if b[1].strip():
                out.append("<p>{}</p>".format(b[1]))
    return "\n".join(out)


# --------------------------------------------------------------------------- content

def collection_page_order():
    """Artwork order as the Wix collection pages showed it (cover order on each page)."""
    site = {p["path"]: p for p in load("site.json")}
    port = load("wix_portfolio.json")
    order = {}
    for c in COLLECTIONS:
        page = site.get("/portfolio-collections/" + c["slug"], {})
        ids = [m.group(1) for m in (re.search(r"f0a456_([0-9a-f]{32})~mv2", x) for x in page.get("images", [])) if m]
        covers = {p["cover"].split("~")[0]: p["slug"] for p in port if c["slug"] in p["col"] and p.get("cover")}
        seq = []
        for i in ids:
            if i in covers and covers[i] not in seq:
                seq.append(covers[i])
        for p in sorted((p for p in port if c["slug"] in p["col"]), key=lambda p: p["sortOrder"]):
            if p["slug"] not in seq:
                seq.append(p["slug"])
        for n, slug in enumerate(seq):
            order[slug] = n
    return order


def phase_terms(mm):
    ids = {}
    existing = {t["slug"]: t for t in wp.get_all("/wp/v2/collection", context="edit")}
    for n, c in enumerate(COLLECTIONS):
        data = {"name": c["name"], "description": c["description"],
                "meta": {"ge_order": n + 1, "ge_cover": (mm.get(c["cover"]) or {}).get("id", 0)}}
        if c["slug"] in existing:
            t = wp.post("/wp/v2/collection/{}".format(existing[c["slug"]]["id"]), data)
            log("collection updated", c["slug"])
        else:
            t = wp.post("/wp/v2/collection", dict(data, slug=c["slug"]))
            log("collection created", c["slug"])
        ids[c["slug"]] = t["id"]
    return ids


def phase_artworks(mm, term_ids):
    order = collection_page_order()
    n_ok = 0
    for p in load("wix_portfolio.json"):
        items = sorted(p["items"], key=lambda i: i["s"])
        gallery, videos, tokens = [], [], []
        for it in items:
            if it.get("img"):
                info = mm.get(it["img"].split("~")[0])
                if not info:
                    log("  WARNING", p["slug"], "image not uploaded", it["img"])
                    continue
                gallery.append(info["id"])
                tokens.append("img:{}".format(info["id"]))
            elif it.get("vid"):
                tokens.append("vid:{}".format(len(videos)))
                videos.append(it["vid"])
        cover = mm.get((p.get("cover") or "").split("~")[0])
        featured = cover["id"] if cover else (gallery[0] if gallery else 0)
        data = {
            "title": p["title"].strip(),
            "content": text_to_html(p.get("desc", "")),
            "status": "draft" if p.get("hidden") else "publish",
            "collection": [term_ids[c] for c in p["col"] if c in term_ids],
            "featured_media": featured,
            "menu_order": order.get(p["slug"], 0),
            "date_gmt": (p.get("created") or "")[:19] or None,
            "meta": {
                "ge_details": [{"label": d[0], "text": d[1]} for d in p.get("details", [])],
                "ge_videos": videos,
                "ge_gallery": gallery,
                "ge_order": tokens,
                "ge_wix_slug": p["slug"],
            },
        }
        if not data["date_gmt"]:
            del data["date_gmt"]
        r, how = upsert("/wp/v2/artwork", p["slug"], data)
        n_ok += 1
        log("artwork {:<8} {:<32} {} images, {} videos  {}".format(how, p["slug"], len(gallery), len(videos), r["link"]))
    return n_ok


def phase_posts(mm):
    for p in load("wix_blog.json"):
        cover = mm.get((p.get("cover") or "").split("~")[0])
        data = {
            "title": p["title"].strip(),
            "content": blocks_to_html(p["blocks"], mm, p["title"].strip()),
            "excerpt": "",
            "status": "publish",
            "date_gmt": p["date"][:19],
            "featured_media": cover["id"] if cover else 0,
            "meta": {"ge_wix_slug": p["slug"]},
        }
        r, how = upsert("/wp/v2/posts", p["slug"], data)
        log("post {:<8} {:<36} {}".format(how, p["slug"], r["link"]))


def cv_html(mm):
    site = {p["path"]: p for p in load("site.json")}
    text = site["/cv"]["text"].replace("​", "").replace("\xa0", " ")
    lines = [l.strip() for l in text.split("\n")]
    out, para = [], []
    pdf = mm.get(CV_PDF)
    if pdf:
        out.append('<p><a href="{}">Download CV (PDF)</a></p>'.format(pdf["full"]))
    for l in lines:
        if not l or l in ("CV",):
            continue
        if l.endswith(":") and len(l) < 90:
            out.append("<h2>{}</h2>".format(html.escape(l.rstrip(":"))))
        else:
            out.append("<p>{}</p>".format(html.escape(l)))
    return "\n".join(out)


def about_html(mm):
    site = {p["path"]: p for p in load("site.json")}
    text = site["/about"]["text"]
    body = text.split("\n", 1)[1] if text.startswith("About") else text
    body = body.split("\nContact\n")[0]
    out = [text_to_html(body)]
    img = mm.get(ABOUT_IMAGE)
    if img:
        out.append(img_html(img, "Nicolas de Cosson, light sculpture"))
    out.append('<h2 id="contact">Contact</h2>')
    out.append('<p><a href="mailto:you@example.com">you@example.com</a><br>'
               '<a href="https://www.instagram.com/ndecosson">Instagram</a></p>')
    out.append("[gianteye_contact]")
    return "\n".join(out)


def phase_pages(mm):
    ids = {}
    hero = mm.get(HERO_POSTER)
    video = mm.get(HERO_VIDEO)
    r, how = upsert("/wp/v2/pages", "home", {
        "title": "Home", "content": "", "status": "publish",
        "featured_media": hero["id"] if hero else 0,
        "meta": {"ge_hero_video": video["id"] if video else 0},
    })
    ids["home"] = r["id"]
    log("page", how, "home")
    for slug, title, content in (("about", "About", about_html(mm)), ("cv", "CV", cv_html(mm)), ("blog", "Blog", "")):
        r, how = upsert("/wp/v2/pages", slug, {"title": title, "content": content, "status": "publish",
                                                "meta": {"ge_wix_slug": slug}})
        ids[slug] = r["id"]
        log("page", how, slug, r["link"])
    return ids


def phase_settings(page_ids):
    wp.post("/wp/v2/settings", {
        "title": "GIANT EYE",
        "description": FOOTER,
        "show_on_front": "page",
        "page_on_front": page_ids["home"],
        "page_for_posts": page_ids["blog"],
        "timezone": TIMEZONE,
        "default_comment_status": "closed",
        "default_ping_status": "closed",
    })
    log("settings updated (title, tagline, home page, blog page, timezone, comments off)")
    # Move WordPress's sample content to the trash (recoverable for 30 days).
    for route, slug in (("/wp/v2/posts", "hello-world"), ("/wp/v2/pages", "sample-page")):
        found = wp.get(route, slug=slug, context="edit")
        for f in found:
            wp.request("DELETE", "{}/{}".format(route, f["id"]))
            log("trashed sample", slug)


def phase_content():
    mm = media_map()
    term_ids = phase_terms(mm)
    phase_artworks(mm, term_ids)
    phase_posts(mm)
    page_ids = phase_pages(mm)
    phase_settings(page_ids)


# --------------------------------------------------------------------------- verify

def phase_verify():
    problems = []
    port = load("wix_portfolio.json")
    arts = {a["slug"]: a for a in wp.get_all("/wp/v2/artwork", context="edit", status="publish,draft")}
    for p in port:
        a = arts.get(p["slug"])
        if not a:
            problems.append("missing artwork " + p["slug"])
            continue
        want_i = sum(1 for i in p["items"] if i.get("img"))
        want_v = sum(1 for i in p["items"] if i.get("vid"))
        got_i, got_v = len(a["meta"].get("ge_gallery") or []), len(a["meta"].get("ge_videos") or [])
        if (want_i, want_v) != (got_i, got_v):
            problems.append("{}: images {}/{} videos {}/{}".format(p["slug"], got_i, want_i, got_v, want_v))
        old = "/portfolio-collections/{}/{}".format(p["col"][0], p["slug"])
        if not a["link"].rstrip("/").endswith(old):
            problems.append("{}: link {} does not match old path {}".format(p["slug"], a["link"], old))
    log("artworks in WordPress:", len(arts), "expected:", len(port))
    posts = wp.get_all("/wp/v2/posts", context="edit")
    pages = wp.get_all("/wp/v2/pages", context="edit")
    log("posts:", len(posts), " pages:", len(pages))
    for item in list(arts.values()) + posts + pages:
        raw = json.dumps(item)
        if "wixstatic.com" in raw or "wixsite.com" in raw or "usrfiles.com" in raw or "filesusr.com" in raw:
            problems.append("Wix URL left in " + item.get("slug", "?"))
        if "hostingersite.com" in raw:
            problems.append("temporary hostingersite.com URL left in " + item.get("slug", "?"))
    media = wp.get_all("/wp/v2/media", context="edit", _fields="id,meta")
    with_id = sum(1 for m in media if (m.get("meta") or {}).get("ge_wix_id"))
    log("media items:", len(media), " with Wix ID:", with_id, " expected:", len(manifest()) + len(EXTRA_FILES))
    if with_id < len(manifest()) + len(EXTRA_FILES):
        problems.append("media: {} of {} uploaded".format(with_id, len(manifest()) + len(EXTRA_FILES)))
    # redirects.csv: old Wix URL -> new path (most are identical)
    rows = ["old_url,new_path"]
    for p in port:
        a = arts.get(p["slug"])
        if a:
            rows.append("{}/portfolio-collections/{}/{},{}".format(WIX_BASE, p["col"][0], p["slug"], re.sub(r"^https?://[^/]+", "", a["link"])))
    for p in posts:
        rows.append("{}/post/{},{}".format(WIX_BASE, p["slug"], re.sub(r"^https?://[^/]+", "", p["link"])))
    for slug in ("about", "cv", "blog"):
        rows.append("{}/{},/{}/".format(WIX_BASE, slug, slug))
    for c in COLLECTIONS:
        rows.append("{}/portfolio-collections/{},/portfolio-collections/{}/".format(WIX_BASE, c["slug"], c["slug"]))
    with open(os.path.join(ROOT, "redirects.csv"), "w", encoding="utf-8", newline="\n") as fh:
        fh.write("\n".join(rows) + "\n")
    log("wrote redirects.csv with", len(rows) - 1, "rows")
    if problems:
        log("PROBLEMS:")
        for p in problems:
            log("  -", p)
    else:
        log("verify: all good")
    return not problems


if __name__ == "__main__":
    what = sys.argv[1] if len(sys.argv) > 1 else "help"
    if what == "media":
        sys.exit(0 if phase_media() else 1)
    elif what == "content":
        phase_content()
    elif what == "verify":
        sys.exit(0 if phase_verify() else 1)
    elif what == "all":
        ok = phase_media()
        phase_content()
        sys.exit(0 if (phase_verify() and ok) else 1)
    else:
        print(__doc__)
