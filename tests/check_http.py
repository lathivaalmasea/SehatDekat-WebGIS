"""Run against a disposable local database seeded with the checked-in snapshot."""
import json
import os
import re
import uuid
from http.cookiejar import CookieJar
from urllib.error import HTTPError
from urllib.parse import urlencode, urlsplit
from urllib.request import HTTPCookieProcessor, build_opener

base = os.environ.get("SEHATDEKAT_TEST_URL", "http://127.0.0.1:8175").rstrip("/")
assert urlsplit(base).hostname in ("localhost", "127.0.0.1", "::1")
browser = build_opener(HTTPCookieProcessor(CookieJar()))
token_re = re.compile(r'name="csrf" value="([0-9a-f]+)"')

def request(path, form=None, expected=200):
    try:
        response = browser.open(base + path, urlencode(form).encode() if form is not None else None, timeout=10)
    except HTTPError as error:
        response = error
    with response:
        body = response.read().decode()
        assert response.code == expected, (path, response.code, expected)
        return body

def dataset(query=""):
    return json.loads(request("/api/fasilitas.php" + query))["facilities"]

def token():
    return token_re.search(request("/admin/index.php")).group(1)

def admin(action, **values):
    return {"action": action, "csrf": token(), **values}

assert len(dataset()) == 155
assert len(dataset("?kategori_id=1")) == 12
assert len(dataset("?kategori_id=2")) == 18
assert len(dataset("?kategori_id=3")) == 125
assert len(dataset("?q=Puskesmas+Kraton")) == 1
assert all(item["wilayah_id"] == 7 for item in dataset("?wilayah_id=7"))
assert dataset("?q=__tidak_ada__") == []
request("/api/fasilitas.php?q[]=bad", expected=400)
request("/api/fasilitas.php", {}, expected=405)
request("/config/example.php", expected=404)
for page in ("index.php", "peta.php", "fasilitas-terdekat.php", "analisis.php", "persebaran.php", "detail.php"):
    assert "SehatDekat" in request("/" + page)
assert "Masuk ke Administrator" in request("/admin/index.php")
request("/admin/index.php", admin("facility"), expected=403)
request("/admin/index.php", {"action": "login", "csrf": "invalid"}, expected=403)
username = os.environ["SEHATDEKAT_TEST_USER"]
password = os.environ["SEHATDEKAT_ADMIN_PASSWORD"]
request("/admin/index.php", admin("login", username=username, password="invalid"), expected=401)
assert "Tambah fasilitas" in request("/admin/index.php", admin("login", username=username, password=password))
tag = "QA-" + uuid.uuid4().hex[:10]
fields = {"kategori_id": 2, "wilayah_id": 7, "latitude": -7.8119, "longitude": 110.3642}
record_id = None
category_id = None
category_name = tag + "-kategori"
try:
    request("/admin/index.php", admin("facility", nama=tag, **(fields | {"latitude": 91})), expected=422)
    assert dataset("?q=" + tag) == []
    request("/admin/index.php", admin("facility", nama=tag + "<QA>", **fields))
    row, = dataset("?q=" + tag)
    record_id = row["id"]
    html = request("/admin/index.php?edit=" + str(record_id))
    assert tag + "&lt;QA&gt;" in html and tag + "<QA>" not in html
    request("/admin/index.php", admin("facility", id=record_id, nama=tag + " revised", **fields))
    assert dataset("?id=" + str(record_id))[0]["nama"] == tag + " revised"
    request("/admin/index.php", admin("category", nama=category_name, warna="#334455"))
    categories = json.loads(request("/api/fasilitas.php"))["categories"]
    category_id = next(item["id"] for item in categories if item["nama"] == category_name)
    request("/admin/index.php", admin("category", id=category_id, nama=category_name + " revised", warna="#229977"))
    categories = json.loads(request("/api/fasilitas.php"))["categories"]
    assert any(item["id"] == category_id and item["warna"] == "#229977" for item in categories)
    request("/admin/index.php", admin("delete_category", id=2), expected=409)
finally:
    if record_id:
        request("/admin/index.php", admin("delete_facility", id=record_id))
    if category_id:
        request("/admin/index.php", admin("delete_category", id=category_id))
assert dataset("?q=" + tag) == []
assert "Masuk ke Administrator" in request("/admin/index.php", admin("logout"))
request("/admin/index.php", admin("delete_facility", id=record_id), expected=403)
print("LULUS koneksi, katalog, filter, validasi, login/logout, CSRF, escaping, CRUD, dan proteksi akses.")

