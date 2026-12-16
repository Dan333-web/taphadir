"""Uji end-to-end (black-box) TapHadir. Jalankan: TH_DRIVER=sqlite php -S 127.0.0.1:8099 lalu python3 tests/e2e.py"""
import re, json, sys, urllib.request, urllib.parse, http.cookiejar

BASE = "http://127.0.0.1:8099/"
ok = fail = 0
def check(name, cond, extra=""):
    global ok, fail
    if cond: ok += 1; print("  PASS", name)
    else: fail += 1; print("  FAIL", name, extra)

class Client:
    def __init__(s):
        s.cj = http.cookiejar.CookieJar()
        s.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(s.cj), NoRedirect())
    def req(s, path, data=None):
        d = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            r = s.op.open(urllib.request.Request(BASE + path, data=d)); return r.status, r.read().decode(), r.headers
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode(), e.headers
    def csrf(s, path):
        st, html, _ = s.req(path); m = re.search(r'name="_csrf" value="([^"]+)"|data-csrf="([^"]+)"', html); return m.group(1) or m.group(2)
    def login(s, email, pw):
        t = s.csrf("login.php"); return s.req("login.php", {"_csrf": t, "email": email, "password": pw})

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

def clean(name, html):
    bad = re.findall(r"(Warning|Notice|Deprecated|Fatal error|Parse error|Uncaught)[:\s]", html)
    check(f"{name}: tanpa error PHP", not bad, bad)

print("== Autentikasi & RBAC")
anon = Client()
st, _, h = anon.req("dashboard.php"); check("anon -> redirect login", st == 302 and "login.php" in h.get("Location", ""))
st, _, _ = anon.login("admin@taphadir.test", "salah"); check("login salah ditolak (200 + pesan)", st == 200)
adm = Client(); st, _, h = adm.login("admin@taphadir.test", "admin123"); check("admin login -> dashboard", st == 302 and "dashboard" in h["Location"])
wali = Client(); st, _, h = wali.login("wali@taphadir.test", "wali123"); check("wali login -> dashboard", st == 302 and "dashboard" in h["Location"])
kio = Client(); st, _, h = kio.login("kiosk@taphadir.test", "kiosk123"); check("kiosk login -> kiosk.php", st == 302 and "kiosk" in h["Location"])
st, _, _ = wali.req("students.php"); check("wali ke students.php = 403", st == 403)
st, _, _ = wali.req("users.php"); check("wali ke users.php = 403", st == 403)
st, _, _ = kio.req("dashboard.php"); check("kiosk ke dashboard = 403", st == 403)
st, _, _ = kio.req("reports.php"); check("kiosk ke reports = 403", st == 403)

print("== Halaman utama (admin)")
for p in ["dashboard.php", "students.php", "students.php?q=ahmad", "classes.php", "cards.php", "cards.php?q=04A3", "sessions.php", "attendance.php", "reports.php", "users.php", "kiosk.php"]:
    st, html, _ = adm.req(p); check(f"admin {p} = 200", st == 200); clean(p, html)
print("== Halaman wali")
for p in ["dashboard.php", "attendance.php", "reports.php"]:
    st, html, _ = wali.req(p); check(f"wali {p} = 200", st == 200); clean("wali " + p, html)

print("== Alur tap-in (kiosk)")
st, kiosk_html, _ = kio.req("kiosk.php"); csrf = re.search(r'data-csrf="([^"]+)"', kiosk_html).group(1)
sid = int(re.search(r'data-session="(\d+)"', kiosk_html).group(1)); check("kiosk menemukan sesi aktif", sid > 0)
def tap(c, uid, session=sid, token=None):
    st, body, _ = c.req("api/tap.php", {"uid": uid, "session_id": session, "_csrf": token or csrf}); return st, json.loads(body)
st, r = tap(kio, "04E23B77");  check("KTM terdaftar (belum tap) -> success", r["code"] == "success" and r["student"]["name"] == "Dimas Arya Pratama", r)
c1 = r["counter"]["present"]
st, r = tap(kio, "04E23B77");  check("kartu sama 2x -> duplicate (tidak ada presensi ganda)", r["code"] == "duplicate" and r["counter"]["present"] == c1, r)
st, r = tap(kio, "04e2-3b77"); check("UID huruf kecil/pemisah dinormalisasi -> duplicate", r["code"] == "duplicate", r)
st, r = tap(kio, "04C19D42");  check("mahasiswa yang sudah tap di data contoh -> duplicate", r["code"] == "duplicate", r)
st, r = tap(kio, "04AAAAAA");  check("UID tidak terdaftar -> unregistered", r["code"] == "unregistered", r)
st, r = tap(kio, "04087ED3");  check("kartu nonaktif -> inactive", r["code"] == "inactive", r)
st, r = tap(kio, "");          check("UID kosong -> empty", r["code"] == "empty", r)
st, r = tap(kio, "04");        check("UID terlalu pendek -> empty", r["code"] == "empty", r)
st, r = tap(kio, "046A8D34");  check("kartu kelas lain -> not_member", r["code"] == "not_member", r)
st, r = tap(kio, "04D56AF0", session=999999); check("sesi tidak ada -> no_session", r["code"] == "no_session", r)
st, r = tap(kio, "04D56AF0", token="salah"); check("CSRF salah -> 419", st == 419, (st, r))
st, body, _ = anon.req("api/tap.php", {"uid": "04D56AF0", "session_id": sid}); check("tap tanpa login -> 401", st == 401, (st, body))
st, body, _ = wali.req("api/tap.php", {"uid": "04D56AF0", "session_id": sid, "_csrf": csrf}); check("wali tidak boleh tap (403)", st == 403, (st, body))
st, r = tap(kio, "041A926B");  check("tap Gina -> success", r["code"] == "success", r)
st, body, _ = kio.req("api/feed.php?session_id=%d" % sid); fj = json.loads(body); check("feed menampilkan counter & recent", fj["ok"] and len(fj["recent"]) > 0)

print("== Manajemen data")
t = adm.csrf("students.php")
adm.req("students.php", {"_csrf": t, "action": "save", "id": "", "nim": "2301099", "name": "Uji Coba Baru", "email": "uji@x.id", "class_id": "1", "active": "1"})
st, html, _ = adm.req("students.php?q=Uji+Coba"); check("tambah mahasiswa", "Uji Coba Baru" in html)
adm.req("students.php", {"_csrf": t, "action": "save", "id": "", "nim": "2301099", "name": "Dobel NIM", "class_id": "1", "active": "1"})
st, html, _ = adm.req("students.php?q=Dobel"); check("NIM ganda ditolak", "Dobel NIM" not in html)
t = adm.csrf("cards.php")
st, _, _ = adm.req("cards.php", {"_csrf": t, "action": "register", "uid": "04:AA:BB:CC", "student_id": "13", "status": "aktif"})
st, html, _ = adm.req("cards.php?q=04AABBCC"); check("daftar kartu baru (UID dinormalisasi)", "04AABBCC" in html)
adm.req("cards.php", {"_csrf": t, "action": "register", "uid": "04AABBCC", "student_id": "14", "status": "aktif"})
st, html, _ = adm.req("cards.php?q=04AABBCC"); check("UID ganda ditolak (tetap 1 kartu)", html.count('<span class="mono strong">04AABBCC</span>') == 1)
# sesi: buat, mulai, tap, tutup
t = adm.csrf("sessions.php")
adm.req("sessions.php", {"_csrf": t, "action": "save", "id": "", "class_id": "2", "course": "Uji Sesi", "meeting_no": "", "session_date": "2026-12-11", "start_time": "08:00", "end_time": "10:00"})
st, html, _ = adm.req("sessions.php?class_id=2"); m = re.search(r'name="id" value="(\d+)"><button class="btn btn-primary btn-sm" name="action" value="start"', html); check("buat sesi (draft) + tombol Mulai", bool(m))
new_sid = int(m.group(1))
st, r = tap(kio, "047B9E45", session=new_sid); check("sesi draft menolak tap (no_session)", r["code"] == "no_session", r)
adm.req("sessions.php", {"_csrf": t, "action": "start", "id": new_sid})
st, r = tap(kio, "047B9E45", session=new_sid); check("setelah dimulai -> success", r["code"] == "success", r)
adm.req("sessions.php", {"_csrf": t, "action": "close", "id": new_sid})
st, r = tap(kio, "048CAF56", session=new_sid); check("sesi ditutup menolak tap", r["code"] == "no_session", r)
st, html, _ = adm.req("attendance.php?session_id=%d" % new_sid); check("sesi selesai: yang tak tap = Alpa", "Alpa" in html and "Hadir" in html)
# wali: ubah status manual
t = wali.csrf("attendance.php?session_id=%d" % sid)
st, _, h = wali.req("attendance.php", {"_csrf": t, "session_id": sid, "student_id": "5", "status": "izin"})
st, html, _ = wali.req("attendance.php?session_id=%d" % sid); check("wali ubah status -> Izin", "diubah menjadi Izin" in html or "Izin" in html)
st, html, _ = wali.req("attendance.php?session_id=%d" % new_sid); check("wali tidak bisa lihat sesi kelas lain (fallback ke kelasnya)", "Uji Sesi" not in html)
st, _, h = wali.req("attendance.php", {"_csrf": t, "session_id": new_sid, "student_id": "13", "status": "hadir"})
st, html, _ = wali.req("attendance.php"); check("wali tidak bisa ubah sesi kelas lain", "Perubahan tidak diizinkan" in html)
st, body, h = adm.req("reports.php?export=csv"); check("ekspor CSV rekap", st == 200 and "text/csv" in h.get("Content-Type", "") and "Bagas" in body)
st, body, h = adm.req("attendance.php?session_id=%d&export=csv" % sid); check("ekspor CSV presensi sesi", st == 200 and "text/csv" in h.get("Content-Type", ""))
st, html, _ = adm.req("dashboard.php"); clean("dashboard setelah aktivitas", html); check("dashboard memuat aktivitas tap", "Hadir" in html and "Tanpa sesi" in html)
st, _, _ = adm.req("logout.php"); st, _, h = adm.req("dashboard.php"); check("logout -> kembali ke login", st == 302)
print(f"\nHASIL: {ok} lulus, {fail} gagal"); sys.exit(1 if fail else 0)
