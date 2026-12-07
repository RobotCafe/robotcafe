"""Find gallery photos that look the same (re-uploads under a different id): difference hash on a
9x8 greyscale copy, after EXIF rotation. Prints groups; writes content/gallery_duplicates.txt.
Usage: python scripts/find_duplicates.py [max_distance=6]"""
import glob, itertools, os, sys
from PIL import Image, ImageOps
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
files = sorted(glob.glob(os.path.join(ROOT, "robotcafe-handoff", "images", "*", "*.*")))
def dhash(p, n=16):
    im = ImageOps.exif_transpose(Image.open(p)).convert("L").resize((n + 1, n))
    px = list(im.getdata()); return sum(1 << i for i in range(n * n) if px[(i // n) * (n + 1) + i % n] > px[(i // n) * (n + 1) + i % n + 1])
H = {f: dhash(f) for f in files}
lim = int(sys.argv[1]) if len(sys.argv) > 1 else 20
pairs = [(bin(H[a] ^ H[b]).count("1"), a, b) for a, b in itertools.combinations(files, 2)]
pairs = sorted(p for p in pairs if p[0] <= lim)
rel = lambda f: os.path.relpath(f, ROOT).replace("\\", "/").split("images/")[1]
out = [f"{d:3d}  {rel(a)}  ==  {rel(b)}" for d, a, b in pairs]
open(os.path.join(ROOT, "content", "gallery_duplicates.txt"), "w").write("# distance (0 = identical look, of 256 bits)  file == file\n" + "\n".join(out) + "\n")
print("\n".join(out)); print(len(files), "images,", len(pairs), "similar pairs")
