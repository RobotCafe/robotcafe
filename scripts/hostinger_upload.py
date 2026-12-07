"""Upload files to a Hostinger website's public_html via its TUS upload URL.

Usage:
  HS_URL=... HS_AUTH=... HS_REST=... python scripts/hostinger_upload.py <local_dir> <remote_dir> [file ...]

Get HS_URL / HS_AUTH / HS_REST from the Hostinger API operation
hosting_files_generate-upload-url (username + domain) -- that call fixes WHICH
website receives the files, so check the domain there. Uploads every file under
<local_dir> (or only the listed files) to public_html/<remote_dir>/..., overwriting.
"""
import os
import sys
import urllib.request
import urllib.parse


def upload(base, auth, rest, local_path, remote_rel):
    data = open(local_path, "rb").read()
    url = base.rstrip("/") + "/" + urllib.parse.quote(remote_rel) + "?override=true"
    common = {"X-Auth": auth, "X-Auth-Rest": rest, "Tus-Resumable": "1.0.0"}
    r = urllib.request.Request(url, method="POST", headers={**common, "Upload-Length": str(len(data)), "Upload-Offset": "0"})
    with urllib.request.urlopen(r, timeout=120) as resp:
        if resp.status not in (200, 201):
            raise RuntimeError(f"create {remote_rel}: HTTP {resp.status}")
    if data:
        r = urllib.request.Request(url, method="PATCH", data=data, headers={
            **common, "Content-Type": "application/offset+octet-stream", "Upload-Offset": "0"})
        with urllib.request.urlopen(r, timeout=300) as resp:
            if resp.status not in (200, 204):
                raise RuntimeError(f"patch {remote_rel}: HTTP {resp.status}")
            off = resp.headers.get("Upload-Offset")
            if off is not None and int(off) != len(data):
                raise RuntimeError(f"{remote_rel}: uploaded {off} of {len(data)} bytes")
    return len(data)


def main():
    base, auth, rest = os.environ["HS_URL"], os.environ["HS_AUTH"], os.environ["HS_REST"]
    local_dir, remote_dir = sys.argv[1], sys.argv[2].strip("/")
    only = sys.argv[3:]
    files = []
    for root, _, names in os.walk(local_dir):
        for n in names:
            p = os.path.join(root, n)
            rel = os.path.relpath(p, local_dir).replace(os.sep, "/")
            if only and rel not in only:
                continue
            files.append((p, remote_dir + "/" + rel))
    for p, remote in sorted(files):
        n = upload(base, auth, rest, p, remote)
        print(f"ok {n:>7}  public_html/{remote}")


if __name__ == "__main__":
    main()
