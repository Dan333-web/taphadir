# Prompt untuk GitHub Copilot (agent mode) di VS Code

Buka folder `taphadir` di VS Code, buka Copilot Chat → mode **Agent**, lalu tempel prompt di bawah.
Ganti bagian `[TUGAS]` dengan perubahan yang Anda mau.

---

Kamu membantu mengembangkan **TapHadir**, aplikasi web presensi mahasiswa berbasis RFID untuk Politeknik Manahijul Huda (Prodi TRPL). Baca `README.md` dulu.

## Konteks sistem
- Mahasiswa menempelkan KTM (RFID 13,56 MHz, MIFARE) ke **USB RFID Desktop Reader** yang bekerja sebagai keyboard (mengetik UID + Enter). Tidak ada perangkat IoT.
- Alur: KTM → reader → halaman `kiosk.php` (input tersembunyi selalu fokus) → `assets/js/kiosk.js` mengirim UID ke `api/tap.php` → PHP memvalidasi & menyimpan ke MySQL → dashboard.
- **JavaScript hanya meneruskan UID. Keputusan sah/tidaknya presensi hanya di server (`api/tap.php`).**
- Tiga peran (RBAC): `admin` (Super Admin: kelola mahasiswa, kelas, wali, kartu/UID, sesi, pengguna), `wali` (Wali Kelas: pantau kelas yang diampu, ubah status izin/sakit, laporan), `kiosk` (hanya `kiosk.php`).
- Presensi dicatat **per sesi/pertemuan** (`class_sessions`), satu mahasiswa hanya sekali per sesi (`UNIQUE(session_id, student_id)`).

## Aturan validasi tap-in (jangan diubah tanpa diminta)
1. UID kosong/tidak terbaca → minta tempel ulang (`empty`)
2. Tidak ada sesi aktif → tolak (`no_session`)
3. UID tidak terdaftar → tolak (`unregistered`)
4. Kartu/mahasiswa nonaktif → tolak (`inactive`)
5. Bukan peserta kelas sesi → tolak (`not_member`)
6. Sudah tercatat di sesi yang sama → tolak (`duplicate`)
7. Valid → simpan identitas, sesi, tanggal, **waktu server**, status → `success`
8. Gagal jaringan/server → kiosk menampilkan gagal; status berhasil baru muncul setelah server mengonfirmasi.
Semua tap (termasuk ditolak) dicatat di `tap_log`.

## Stack & konvensi
- PHP 8.3 tanpa framework, PDO + prepared statement, MySQL (Laragon). Tidak ada composer dependency.
- Struktur: halaman di root (`dashboard.php`, `students.php`, …), logika bersama di `includes/` (`db.php`, `auth.php` untuk RBAC, `helpers.php`, `layout.php`, `attendance.php`), API di `api/`, aset di `assets/`.
- Pola halaman: `require includes/bootstrap.php` → `require_role(...)` → tangani POST (verifikasi CSRF dengan `csrf_verify()`, flash + redirect) → query → `page_start()` … `page_end()`.
- Escape semua output dengan `h()`. Semua form POST wajib `csrf_field()`. Query hanya via `q()/all()/one()/val()/run()/insert()`.
- Wali Kelas hanya boleh mengakses data kelasnya (`scoped_class_ids()`, `can_access_class()`).
- Jaga SQL tetap portabel (tanpa fungsi khusus MySQL) agar `tests/e2e.py` (SQLite) tetap bisa jalan.
- Desain: gunakan kelas CSS yang sudah ada di `assets/css/app.css` (warna utama `#2457F5`, font Inter, kartu, badge, tabel, modal `<dialog>`). Responsif untuk HP.
- Bahasa antarmuka: Bahasa Indonesia.

## Cara uji
`TH_DRIVER=sqlite php setup.php && TH_DRIVER=sqlite php -S 127.0.0.1:8099` lalu `python3 tests/e2e.py`. Tambahkan skenario uji untuk setiap perubahan perilaku.

## [TUGAS]
(Tulis perubahan yang diinginkan. Contoh: "Tambahkan status 'terlambat' bila tap lebih dari 15 menit setelah jam mulai sesi, tampilkan di kiosk, kehadiran, dan laporan (huruf T). Perbarui tests/e2e.py.")

Sebelum mengubah banyak file, jelaskan rencanamu singkat. Setelah selesai, jalankan `php -l` pada file yang diubah dan uji end-to-end.
