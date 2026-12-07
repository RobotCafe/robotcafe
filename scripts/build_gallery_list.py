"""Build content/gallery_final.txt: the gallery as it will be imported.
Order = first appearance in Strikingly's gallery (content/gallery_order.txt). Each photo once:
exact repeats (same Strikingly id) and look-alike re-uploads (content/gallery_duplicates.txt,
checked by eye) collapse to one, keeping the file with the most pixels.
Usage: python scripts/build_gallery_list.py"""
import glob, os
from PIL import Image
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
IMG = os.path.join(ROOT, "robotcafe-handoff", "images")
files = {}
for p in glob.glob(os.path.join(IMG, "*", "*.*")):
    files.setdefault(os.path.basename(p).split("_", 1)[1].rsplit(".", 1)[0], []).append(p)  # id -> paths
ident = lambda rel: rel.split("/")[-1].split("_", 1)[1].rsplit(".", 1)[0]
parent = {}
def find(a):
    while parent.get(a, a) != a: a = parent[a]
    return a
for line in open(os.path.join(ROOT, "content", "gallery_duplicates.txt")):
    if line.startswith("#") or not line.strip(): continue
    a, b = line.split()[1], line.split()[3]
    parent[find(ident(a))] = find(ident(b))
order = []
for line in open(os.path.join(ROOT, "content", "gallery_order.txt")):
    if line.startswith("#"): continue
    i = line.split("|")[1].rsplit(".", 1)[0]
    if i not in order: order.append(i)
px = lambda i: max(Image.open(p).size[0] * Image.open(p).size[1] for p in files[i])
groups, out = {}, []
for i in order: groups.setdefault(find(i), []).append(i)
done = set()
for i in order:
    g = find(i)
    if g in done: continue
    done.add(g)
    members = groups[g]
    best = max(members, key=lambda m: (px(m), -members.index(m)))
    p = sorted(files[best], key=len)[0]
    w, h = Image.open(p).size
    note = ("dup of " + ",".join(m for m in members if m != best)) if len(members) > 1 else ""
    out.append(f"{len(out)+1:03d}|{best}|{os.path.relpath(p, ROOT).replace(os.sep, '/')}|{w}x{h}|{note}")
open(os.path.join(ROOT, "content", "gallery_final.txt"), "w").write(
    "# Gallery to import, in order. n|strikingly id|local file|pixels|duplicates dropped\n" + "\n".join(out) + "\n")
print(len(out), "photos;", sum(1 for o in out if o.endswith("|") is False and "dup of" in o), "had duplicates")
