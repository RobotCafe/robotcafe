"""Download every distinct gallery image listed in content/gallery_order.txt that is not on disk yet.
Images live in robotcafe-handoff/images/gallery/ and are matched by Strikingly id (the part after the
NNN_ prefix), so files from the first download are reused. Tries the original, then the 1920 px copy.
Usage: python scripts/download_gallery.py"""
import concurrent.futures as cf, glob, os, urllib.request
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DIR = os.path.join(ROOT, "robotcafe-handoff", "images", "gallery")
BASE = "https://custom-images.strikinglycdn.com/res/hrscywv4p/image/upload/"
URLS = (("original", BASE + "3009731/{f}"), ("resized", BASE + "c_limit,fl_lossy,h_9000,w_1920,f_auto,q_auto/3009731/{f}"))
have = {os.path.basename(p).split("_", 1)[1].split(".")[0] for p in glob.glob(os.path.join(DIR, "*_*_*.*"))}
todo = []
for line in open(os.path.join(ROOT, "content", "gallery_order.txt")):
    if line.startswith("#") or "|first" not in line: continue
    pos, f = line.split("|")[:2]
    if f.split(".")[0] not in have: todo.append(f)
def job(f):
    out = os.path.join(DIR, "new_" + f)
    for label, tpl in URLS:
        for _ in range(3):
            try:
                req = urllib.request.Request(tpl.format(f=f), headers={"User-Agent": "Mozilla/5.0"})
                data = urllib.request.urlopen(req, timeout=60).read()
                open(out + ".part", "wb").write(data); os.replace(out + ".part", out)
                return f"ok {label} {len(data)} {f}"
            except Exception as e: err = e
    return f"FAIL {f} {err}"
with cf.ThreadPoolExecutor(6) as ex: res = list(ex.map(job, todo))
print("\n".join(r for r in res if not r.startswith("ok original")))
print(f"{len(todo)} to fetch: {sum(r.startswith('ok') for r in res)} ok ({sum(' original ' in r for r in res)} originals), {sum(r.startswith('FAIL') for r in res)} failed")
