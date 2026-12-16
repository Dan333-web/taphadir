# TapHadir – Sistem Presensi Mahasiswa Berbasis RFID

Aplikasi web presensi tap-in KTM (RFID 13,56 MHz) untuk Politeknik Manahijul Huda.
PHP 8 + MySQL tanpa framework, jadi **tidak perlu `composer install`**. Tinggal taruh di Laragon dan jalan.

Alur sesuai rancangan: `KTM → USB RFID Reader → halaman Kiosk (browser) → api/tap.php (PHP) → MySQL → Dashboard`.
JavaScript hanya meneruskan UID. **Keputusan sah/tidaknya presensi 100% di server.**

## Pasang di Laragon (±3 menit)

1. Salin folder `taphadir` ke `C:\laragon\www\`.
2. Buka Laragon, klik **Start All** (Apache + MySQL harus menyala).
3. Buka **Terminal** Laragon (tombol Terminal), lalu jalankan:
   ```
   cd C:\laragon\www\taphadir
   php setup.php
   ```
   Ini membuat database `taphadir`, semua tabel, dan data contoh (12 mahasiswa TRPL 3A, 6 TRPL 3B, kartu, sesi, riwayat presensi).
   Mau reset total? `php setup.php --force`
4. Buka **http://localhost/taphadir/** (atau http://taphadir.test bila auto virtual host Laragon aktif).

| Peran | Email | Kata sandi |
|---|---|---|
| Super Admin | admin@taphadir.test | admin123 |
| Wali Kelas | wali@taphadir.test | wali123 |
| Kiosk Absensi | kiosk@taphadir.test | kiosk123 |

Password MySQL Laragon default kosong. Bila berbeda, ubah `config.php`.

## Cara demo (urutan presentasi yang disarankan)

1. Login **Super Admin** → Dashboard → tunjukkan Data Mahasiswa, Kartu RFID, Sesi Presensi.
2. **Sesi Presensi** → Buat Sesi (kelas TRPL 3B) → **Mulai**.
3. Buka **Mode Kiosk** (atau login akun kiosk di laptop kelas). Tempelkan KTM ke reader.
   Tanpa reader? Ketik UID lalu Enter. UID demo ada di bawah.
4. Tunjukkan semua status: berhasil, **duplikat** (tap 2x), **kartu tidak dikenal**, **kartu nonaktif**, **bukan peserta kelas**.
5. Login **Wali Kelas** → Dashboard (angka naik otomatis), Kehadiran (ubah izin/sakit), **Laporan Rekap** → Excel (CSV) / Cetak PDF.

UID demo (kelas TRPL 3A, sesi aktif): `04A35F1C` Ahmad · `04B7218E` Alya · `04E23B77` Dimas (belum tap) · `041A926B` Gina · `042CE835` Hilman
Kartu **nonaktif**: `04087ED3` (Farhan) · UID **tidak terdaftar**: `04AAAAAA` · kartu **kelas lain**: `046A8D34`

## Mendaftarkan UID kartu

1. Login sebagai **Super Admin** → buka menu **Kartu RFID**.
2. Pilih pemilik kartu. USB RFID reader akan mengetik UID RFID mentah ke kolom; Web NFC Android membaca teks NDEF ke kolom.
3. Jika tidak memakai reader, ketik UID/kode kartu yang sudah diketahui (boleh dengan pemisah; aplikasi menghapus pemisah dan mengubahnya ke huruf besar). Jangan masukkan NIM atau nomor yang tercetak di kartu.
4. Pilih status **Aktif**, lalu klik **Simpan Kartu**. Pastikan UID/kode unik dan tidak terdaftar pada mahasiswa lain.

USB RFID reader plug-and-play biasanya bekerja seperti keyboard. Format UID dapat berbeda antar-reader (misalnya hex `04A35F1C` atau desimal `0012345678`), jadi daftarkan dan gunakan kartu dengan reader yang sama. Nilai NDEF Text adalah kode kartu buatan aplikasi, bukan UID fisik; jangan mencampur kedua metode untuk kartu yang sama.

## Absensi di kiosk

1. Admin membuat sesi di menu **Sesi Presensi** lalu klik **Mulai**.
2. Login dengan akun Kiosk, buka **Mode Kiosk**, dan pastikan sesi yang benar tampil.
3. Dengan USB RFID reader, tempelkan KTM. Tanpa reader, ketik UID yang sudah terdaftar di kolom manual lalu klik **Kirim UID**.
4. Tunggu konfirmasi di layar. Jika kartu tidak dikenali, nonaktif, atau bukan peserta sesi, minta admin memeriksa menu **Kartu RFID**, status mahasiswa, dan kelas sesi.

### Menggunakan NFC pada handphone

Menu **Kartu RFID** dan **Mode Kiosk** menyediakan tombol **Baca/Scan dengan NFC HP**. Fitur ini menggunakan Web NFC untuk membaca **NDEF Text**, bukan UID fisik kartu. Gunakan Android dengan NFC aktif dan browser berbasis Chromium yang mendukung Web NFC (misalnya Chrome). iPhone dan browser tanpa Web NFC tidak didukung.

1. Pastikan kartu/tag mendukung NDEF dan dapat ditulis. Dengan aplikasi penulis tag NFC, tulis satu **Text record UTF-8** berisi kode unik, misalnya `TH2301001A` (tanpa label seperti `UID:`). Jangan gunakan NIM, nama, atau nomor cetak.
2. Buka aplikasi melalui **HTTPS** di HP, izinkan akses NFC, lalu pilih **Kartu RFID**. Pilih pemilik, tekan **Baca dengan NFC HP**, dekatkan kartu, pastikan teks yang terbaca benar, lalu klik **Simpan Kartu**.
3. Admin membuka atau membuat sesi dan menekan **Mulai**. Buka **Mode Kiosk**, tekan **Scan dengan NFC HP**, izinkan akses bila diminta, lalu dekatkan kartu. Kode NDEF yang dibaca harus sama dengan kode yang didaftarkan.

HTTP pada alamat IP LAN (misalnya `http://192.168.1.23`) bukan koneksi aman dan biasanya memblokir Web NFC. Gunakan HTTPS dengan sertifikat yang dipercaya HP; `localhost` hanya pengecualian untuk perangkat yang menjalankan situs itu sendiri. Jika kartu KTM tidak NDEF, tidak bisa ditulis, atau HP/browser tidak mendukung fitur ini, gunakan USB RFID reader atau input kode manual.

Karena isi NDEF adalah teks yang dapat disalin, fitur ini adalah alternatif demonstrasi, bukan autentikasi kartu fisik. Kode unik harus dicatat di database untuk mahasiswa yang benar; aplikasi web tidak mendapatkan UID perangkat keras kartu dari Web NFC.

## Diakses dari HP / perangkat lain (WiFi yang sama)

1. Komputer Laragon dan HP harus di **WiFi yang sama**.
2. Cari IP komputer: buka CMD → `ipconfig` → lihat **IPv4 Address** (mis. `192.168.1.23`).
3. Di HP buka `http://192.168.1.23/taphadir/`.
4. Kalau tidak bisa dibuka: izinkan **port 80** di Windows Firewall (Windows Defender Firewall → Allow an app → Apache HTTP Server → centang Private), dan pastikan Apache Laragon menyala.
5. Tampilan sudah responsif (menu geser di HP).

## Fitur

- **Kiosk**: tap-in, 5 hasil jelas (berhasil / duplikat / tidak dikenal / nonaktif / gagal server), progress kehadiran, daftar tap terakhir, pilih sesi bila ada lebih dari satu.
- **Validasi server**: UID kosong, tidak terdaftar, kartu/mahasiswa nonaktif, bukan peserta kelas, sesi tidak aktif, duplikasi (dijaga juga oleh `UNIQUE(session_id, student_id)` di database), waktu memakai jam server.
- **RBAC 3 peran**: Super Admin (semua), Wali Kelas (hanya kelas yang diampu: dashboard, kehadiran, laporan), Kiosk (hanya halaman presensi).
- **Super Admin**: CRUD mahasiswa, kelas & wali, kartu/UID (ganti kartu otomatis menonaktifkan kartu lama), sesi presensi (draft → mulai → tutup), pengguna & peran.
- **Kehadiran & Laporan**: filter, ubah status manual (izin/sakit/alpa), rekap matriks per pertemuan, ekspor CSV (buka di Excel), cetak/PDF.
- **Audit log** semua tap (termasuk yang ditolak) di tabel `tap_log`, tampil di dashboard.

## Keamanan (catatan sesuai artikel)

- UID hanya **pengenal**, bukan bukti autentikasi kuat; UID bisa disalin (kloning). Kontrol tambahan yang sudah ada: sesi harus aktif, audit log, dan wali bisa mengoreksi manual. Untuk skala besar pertimbangkan pengawasan petugas dan evaluasi risiko kloning UID.
- Query memakai prepared statement, kata sandi di-hash (`password_hash`), form dilindungi token CSRF, sesi login memakai cookie `HttpOnly`, percobaan login salah dibatasi.
- **Sebelum dipublikasikan online**: hapus `setup.php`, ganti semua kata sandi demo, pakai HTTPS, dan set password MySQL.

## Struktur folder

```
taphadir/
├─ config.php            pengaturan database & aplikasi
├─ database.sql          skema MySQL
├─ setup.php             pembuat database + data contoh
├─ login.php  logout.php  index.php
├─ kiosk.php             halaman kiosk (tap-in)
├─ api/tap.php           validasi & simpan presensi (inti sistem)
├─ api/feed.php          penyegaran angka kiosk
├─ dashboard.php  students.php  classes.php  cards.php
├─ sessions.php  attendance.php  reports.php  users.php
├─ includes/             db, auth (RBAC), helper, layout, ikon
├─ assets/css|js         tampilan + skrip kiosk
└─ tests/e2e.py          uji otomatis (70 skenario)
```

## Pengujian

Skenario black-box dari artikel sudah diuji otomatis (`tests/e2e.py`, 70 pemeriksaan: KTM terdaftar pada sesi aktif, UID tidak terdaftar, kartu sama 2x, UID tidak lengkap, akses di luar peran, CSRF, sesi belum mulai/sudah ditutup, dll).
Uji otomatis berjalan memakai SQLite agar bisa dijalankan tanpa MySQL, sedangkan aplikasi aslinya memakai MySQL. Tabel dan query dibuat portabel.
**Belum diuji pada MySQL Laragon dan reader fisik Anda**, jadi coba alurnya sekali sebelum presentasi.

## Pemecahan masalah

| Gejala | Solusi |
|---|---|
| "SQLSTATE[HY000] [2002]" | MySQL Laragon belum menyala → Start All |
| "Unknown database taphadir" | Jalankan `php setup.php` |
| `php` tidak dikenal di terminal | Pakai Terminal dari tombol Laragon, atau buka `http://localhost/taphadir/setup.php?confirm=1` di browser |
| Kiosk tidak merespons kartu | Klik halaman kiosk sekali; cek reader mengetik angka di Notepad; daftarkan ulang kartu lewat menu Kartu RFID |
| Kartu "tidak dikenali" padahal sudah didaftarkan | Format UID berbeda antar reader → daftarkan memakai reader yang sama |
