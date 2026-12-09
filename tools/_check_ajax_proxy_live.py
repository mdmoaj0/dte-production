#!/usr/bin/env python3
import json
import ssl
import urllib.request

UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)
CTX = ssl.create_default_context()
BASE = "https://dtelite.wpenginepowered.com"


def fetch(path, method="GET", data=None, headers=None):
    h = {"User-Agent": UA, "Accept": "*/*"}
    if headers:
        h.update(headers)
    body = None
    if data is not None:
        body = data if isinstance(data, (bytes, bytearray)) else data.encode()
    req = urllib.request.Request(BASE + path, data=body, method=method, headers=h)
    try:
        with urllib.request.urlopen(req, timeout=45, context=CTX) as r:
            return r.status, r.geturl(), r.read()
    except Exception as e:  # noqa: BLE001
        code = getattr(e, "code", 0)
        b = b""
        if hasattr(e, "read"):
            try:
                b = e.read()
            except Exception:
                b = b""
        return code, str(e), b


def has_fatal(text: str) -> bool:
    low = text.lower()
    return (
        "failed opening required" in low
        or ("ajax-proxy.php" in low and ("fatal" in low or "critical error" in low))
        or "there has been a critical error on this website" in low
    )


rows = []

st, url, body = fetch("/")
t = body.decode("utf-8", "replace")
rows.append(("home", st, "Fail" if has_fatal(t) or st >= 500 else "Pass", "no fatal" if not has_fatal(t) else "FATAL"))

st, url, body = fetch("/get-started")
t = body.decode("utf-8", "replace")
has_form = "first_name" in t or "crm-form-host" in t or "DTE_ASSESSMENT_API" in t
rows.append(
    (
        "get-started",
        st,
        "Fail" if has_fatal(t) or st >= 500 or not has_form else "Pass",
        f"form={has_form}; fatal={has_fatal(t)}",
    )
)

st, url, body = fetch("/ajax/contact/scheduler?admin=false&scheduler=1&alias=booking")
t = body.decode("utf-8", "replace")
ok = '"type":"success"' in t.replace(" ", "") or "fr-scheduler" in t
rows.append(
    (
        "ajax/contact/scheduler",
        st,
        "Fail" if has_fatal(t) or st >= 500 else ("Pass" if ok else "Watch"),
        t[:220].replace("\n", " "),
    )
)

st, url, body = fetch("/ajax/franchise/locations")
t = body.decode("utf-8", "replace")
rows.append(
    (
        "ajax/franchise/locations",
        st,
        "Fail" if has_fatal(t) or st >= 500 else "Pass",
        t[:180].replace("\n", " "),
    )
)

payload = json.dumps(
    {
        "first_name": "TEST",
        "last_name": "AjaxProxyCheck",
        "email": "test.ajaxproxycheck@example.com",
        "phone": "5055550198",
        "zipcode": "87124",
        "message": "TEST confirm leads after WPE ajax-proxy alert",
        "source": "dtelite-check",
    }
).encode()
st, url, body = fetch(
    "/wp-json/dte/v1/form-submissions",
    method="POST",
    data=payload,
    headers={"Content-Type": "application/json"},
)
rows.append(("REST form-submissions", st, "Pass" if st in (200, 201) else "Fail", body[:220].decode("utf-8", "replace")))

st, url, body = fetch("/wp-admin/admin-ajax.php?action=heartbeat")
t = body.decode("utf-8", "replace")
rows.append(("admin-ajax heartbeat", st, "Fail" if has_fatal(t) or st >= 500 else "Pass", t[:120]))

st, url, body = fetch("/albuquerque/get-started")
t = body.decode("utf-8", "replace")
rows.append(
    (
        "abq/get-started",
        st,
        "Fail" if has_fatal(t) or st >= 500 else "Pass",
        f"fatal={has_fatal(t)}; vendasta={'crm-form-host' in t}",
    )
)

print("BASE", BASE)
for r in rows:
    print(f"{r[0]:28} HTTP {r[1]:<4} {r[2]:<5} {r[3]}")
