#!/usr/bin/env python3
"""Download Robot Cafe images from Strikingly (Cloudinary). Stdlib only.
Run on the user's own computer: python download_images.py
Tries the ORIGINAL upload first (no resize segment), falls back to the 1920px copy.
Writes images/<section>/<NNN>_<id>.<ext> (NNN = page order) and download_log.txt."""
import os, sys, urllib.request, concurrent.futures as cf
BASE = "https://custom-images.strikinglycdn.com/res/hrscywv4p/image/upload/"
ORIG = BASE + "3009731/{id}"
RESIZED = BASE + "c_limit,fl_lossy,h_9000,w_1920,f_auto,q_auto/3009731/{id}"
HERE = os.path.dirname(os.path.abspath(__file__))
def get(url):
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
    with urllib.request.urlopen(req, timeout=60) as r:
        return r.read()
def job(line):
    section, n, ident = line.strip().split("|")
    out = os.path.join(HERE, "images", section, f"{n}_{ident}")
    if os.path.exists(out): return f"skip {out}"
    os.makedirs(os.path.dirname(out), exist_ok=True)
    for label, tpl in (("original", ORIG), ("resized", RESIZED)):
        for attempt in range(3):
            try:
                data = get(tpl.format(id=ident))
                with open(out + ".part", "wb") as f: f.write(data)
                os.replace(out + ".part", out)
                return f"ok {label} {len(data)} {out}"
            except Exception as e:
                err = str(e)
    return f"FAIL {ident} {err}"
lines = [l for l in open(os.path.join(HERE, "manifest.txt")) if l.strip()]
with cf.ThreadPoolExecutor(6) as ex: res = list(ex.map(job, lines))
open(os.path.join(HERE, "download_log.txt"), "w").write("\n".join(res))
print(f"{sum(r.startswith('ok') for r in res)} ok, {sum(r.startswith('skip') for r in res)} skipped, {sum(r.startswith('FAIL') for r in res)} failed")
print("originals:", sum(' original ' in r for r in res), "| resized fallback:", sum(' resized ' in r for r in res))
