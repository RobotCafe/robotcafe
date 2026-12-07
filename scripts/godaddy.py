"""Read-only GoDaddy API helper. Reads GODADDY_TOKEN from ../.env (never printed).
Usage: python scripts/godaddy.py GET /v1/domains/robotcafe.ca
Only GET is allowed here: changes go through a separate, explicit step after the owner says yes."""
import json, os, sys, urllib.request, urllib.error

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
env = {}
for line in open(os.path.join(ROOT, ".env"), encoding="utf-8"):
    line = line.strip()
    if line and not line.startswith("#") and "=" in line:
        k, v = line.split("=", 1)
        env[k.strip()] = v.strip()
TOKEN = env["GODADDY_TOKEN"]


def call(method, path):
    if method != "GET":
        raise SystemExit("read-only helper: only GET")
    req = urllib.request.Request("https://api.godaddy.com" + path, method="GET", headers={
        "Authorization": "Bearer " + TOKEN, "Accept": "application/json", "User-Agent": "site-dns-check/1.0"})
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            return r.status, json.loads(r.read() or b"null")
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace")
        try:
            body = json.loads(body)
        except ValueError:
            body = body[:300]
        return e.code, body


PRIVATE = ("authCode", "contactAdmin", "contactRegistrant", "contactTech", "contactBilling")


def redact(data):
    """Never print contact details or the transfer code."""
    if isinstance(data, dict):
        return {k: ("[hidden]" if k in PRIVATE else redact(v)) for k, v in data.items()}
    if isinstance(data, list):
        return [redact(x) for x in data]
    return data


if __name__ == "__main__":
    status, data = call(sys.argv[1].upper(), sys.argv[2])
    data = redact(data)
    print(status)
    print(json.dumps(data, indent=1)[:4000])
