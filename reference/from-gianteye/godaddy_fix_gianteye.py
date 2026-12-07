"""One-off: make GoDaddy's leftover DNS zone for gianteye.ca agree with Hostinger.
Approved by Nicolas on 2026-12-06. Touches gianteye.ca only. Backup of the previous records:
content/dns/godaddy_gianteye_zone_backup_2026-12-06.json"""
import json, sys, os, urllib.request, urllib.error
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from godaddy import TOKEN

DOMAIN = "gianteye.ca"
CHANGES = [  # (type, name, records)
    ("CNAME", "www", [{"data": "www.gianteye.ca.cdn.hstgr.net", "ttl": 3600}]),          # was the old Wix site
    ("A", "@", [{"data": "147.79.72.178", "ttl": 600}, {"data": "88.223.87.19", "ttl": 600}]),  # was "Parked" (/lander)
    ("NS", "@", [{"data": "aurora.dns-parking.com", "ttl": 3600}, {"data": "nebula.dns-parking.com", "ttl": 3600}]),  # was GoDaddy's
]
for typ, name, recs in CHANGES:
    req = urllib.request.Request(f"https://api.godaddy.com/v1/domains/{DOMAIN}/records/{typ}/{name}", method="PUT",
                                 data=json.dumps(recs).encode(), headers={"Authorization": "Bearer " + TOKEN,
                                 "Content-Type": "application/json", "Accept": "application/json", "User-Agent": "gianteye-dns-fix/1.0"})
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            print(typ, name, "->", r.status)
    except urllib.error.HTTPError as e:
        print(typ, name, "-> FAILED", e.code, e.read().decode("utf-8", "replace")[:300])
