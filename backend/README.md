# SAMIRA — Backend & Panel Admin

**S**amarinda **I**ntegrated **M**onitoring for **A**ir — sistem pemantauan kualitas
udara berbasis Internet of Things untuk mendukung *Green City* Kota Samarinda.

Repositori ini adalah **backend** proyek: REST API untuk perangkat IoT dan aplikasi
frontend, serta **panel admin** untuk mengelola seluruh operasional sistem.
Website publik dikerjakan pada repositori frontend terpisah.

---

## Ringkasan Arsitektur

```
Perangkat IoT ──▶ POST /api/sensor-data (Bearer token)
                      │
                      ▼
                Validasi & Simpan ──▶ sensor_readings (mentah)
                      │
        (tiap jam :00) samira:aggregate-hourly
                      │
                      ▼
                sensor_readings_hourly ──▶ GET /api/* ──▶ Frontend publik
```

| Lapisan | Teknologi |
| --- | --- |
| Framework | Laravel 13, PHP ≥ 8.3 |
| Database | MySQL (default) / SQLite (demo) |
| Frontend admin | Blade + Tailwind CSS 4 + Chart.js, dibundel Vite |
| Otentikasi admin | Sesi (guard `web`) + peran `admin` / `viewer` |
| Otentikasi perangkat | `device_code` + token (hash bcrypt) via `AuthenticateDevice` |

## Palet Desain

| Warna | Kode | Peran |
| --- | --- | --- |
| Warm White | `#F4F4EF` | Latar halaman |
| Fresh Sage | `#A9CDB8` | Aksen lembut, border, status |
| Sand Tan | `#C4A68A` | Aksen hangat, suhu |
| Teal Leaf | `#3E8E7E` | Aksi utama, tautan, grafik gas |
| Deep Forest | `#123B36` | Sidebar, teks judul, kartu gelap |

Logo saat ini masih **dummy** (`public/images/mark.svg`) — ganti satu file tersebut
saat logo resmi tersedia; seluruh halaman menyesuaikan otomatis.

---

## Menjalankan Proyek

```bash
composer install
npm install

# salin .env, atur koneksi MySQL (DB_DATABASE=dbsamira), lalu:
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve            # http://127.0.0.1:8000
```

Aset admin sudah ter-build di `public/build`. Untuk mode pengembangan
(hot reload) jalankan `npm run dev` pada terminal terpisah.

### Akun Demo (hasil seeder)

| Akun | Email | Kata Sandi | Peran |
| --- | --- | --- | --- |
| Admin | `admin@samira.test` | `samira123` | Akses penuh |
| Viewer | `viewer@samira.test` | `samira123` | Hanya-baca |

> Ganti kata sandi ini sebelum sistem dipakai di luar lingkungan pengembangan.

Seeder juga membuat 3 lokasi pengujian, 3 perangkat (token perangkat
dicetak ke konsol saat seeding), pengukuran uji 3 hari, dan agregat per jam —
sehingga seluruh halaman langsung terisi data.

---

## Panel Admin (`/admin`)

| Halaman | Fungsi |
| --- | --- |
| **Dasbor** | KPI kualitas udara terkini + kategori, gauge skala gas, grafik tren 24 jam / 7 hari / 30 hari (per perangkat atau rata-rata kota), status perangkat, pipeline data — diperbarui otomatis tiap 60 detik. |
| **Perangkat IoT** | Pendaftaran, ubah, aktif/nonaktif, hapus. **Token autentikasi diterbitkan di sini dan hanya ditampilkan sekali** (dapat diterbitkan ulang). |
| **Lokasi Pengujian** | Titik pantau + koordinat (tautan Google Maps). Lokasi berperangkat tidak dapat dihapus. |
| **Data Pengukuran** | Riwayat mentah dengan filter (perangkat, tanggal, kategori), detail per baris (modal), hapus tunggal & massal. |
| **Agregat per Jam** | Ringkasan per jam hasil tugas terjadwal; dapat dijalankan manual. |
| **Dokumentasi API** | Rujukan interaktif seluruh endpoint (contoh permintaan/respons, tombol salin) — dipakai tim IoT & frontend. |
| **Pengguna** | Kelola akun panel dengan peran admin / viewer. |
| **Profil** | Identitas & ganti kata sandi sendiri. |
| **Pengaturan** | Kalibrasi ambang kategori gas (Baik/Sedang/Tidak Sehat/Berbahaya), batas waktu offline, nama instansi. |

Peran **viewer** dapat membaca seluruh data namun seluruh aksi tulis ditolak
middleware `admin.editor`.

## API Singkat

Dokumentasi lengkap dan interaktif tersedia di `/admin/api`. Ringkas:

| Method | Endpoint | Ket |
| --- | --- | --- |
| POST | `/api/sensor-data` | Kirim pengukuran (auth perangkat, 10 req/menit) |
| GET | `/api/sensor-data/latest` | Pengukuran terbaru |
| GET | `/api/sensor-data/history` | Riwayat (paginasi + filter) |
| GET | `/api/sensor-data/chart` | Grafik (mentah / per jam / per hari otomatis) |
| GET | `/api/sensor-data/summary` | Statistik rentang |
| GET | `/api/system/status` | Status ONLINE/OFFLINE perangkat |
| GET | `/api/locations` | Daftar lokasi + jumlah perangkat |

## Tugas Terjadwal

```bash
php artisan schedule:work   # mode pengembangan
```

`samira:aggregate-hourly` berjalan tiap jam :00, meringkas `sensor_readings`
menjadi `sensor_readings_hourly` (rata-rata berbobot, min, maks) — sumber data
grafik jangka menengah/panjang.

## Struktur Penting

```
app/
├── Console/Commands/AggregateSensorReadingsHourly.php
├── Http/
│   ├── Controllers/Admin/        # 10 controller panel admin
│   ├── Middleware/
│   │   ├── AuthenticateDevice.php    # (API, sudah ada)
│   │   └── EnsureAdminEditor.php     # guard peran viewer (baru)
│   └── Requests/                # validasi + pesan Indonesia
├── Models/                       # + Setting.php (baru)
└── Services/
    ├── SensorDataService.php    # (API, sudah ada)
    └── AirQualityService.php    # kategori gas terkalibrasi (baru)

config/samira_api.php             # sumber halaman dokumentasi API
database/seeders/                 # akun admin, lokasi, perangkat, data uji
resources/
├── css/app.css                   # design system SAMIRA (palet brand)
├── js/app.js                     # interaktivitas (toast, modal, chart, live)
└── views/
    ├── admin/                    # 14 halaman panel
    └── components/admin/         # komponen Blade (layout, ikon, kartu, dst.)

public/images/mark.svg            # logo dummy — ganti dengan logo resmi
```

## Catatan Perubahan (v1.1 — Panel Admin)

Ditambahkan di atas API yang sudah berjalan, **tanpa mengubah perilaku endpoint
API yang ada**:

1. Panel admin lengkap (login → 9 halaman pengelolaan) dengan peran admin/viewer.
2. Migrasi baru: `users.role` dan tabel `settings` — tidak mengubah tabel API.
3. Perbaikan portabilitas kecil pada `AggregateSensorReadingsHourly`:
   ekspresi `DATE_FORMAT` (khusus MySQL) diganti `SUBSTR` yang berjalan di
   MySQL/SQLite/PgSQL **dengan hasil identik** — memungkinkan pengujian
   lintas database.
4. `db_samira` (berkas SQLite lama yang tersimpan di root) sudah usang dan
   dihapus; database aktif mengikuti `.env` (MySQL).
5. Seeder `AdminAccountSeeder` + `SamiraDemoDataSeeder` dan normalisasi nama
   perangkat `SAMARINDA-001` agar data demo koheren.
6. Tombol "Panel Admin" pada halaman gerbang publik (`/`).

## Keamanan

- Token perangkat disimpan sebagai hash bcrypt; hanya ditampilkan sekali.
- Sesi admin di-regenerate saat login; login dibatasi 5 percobaan/menit.
- Seluruh form dilindungi CSRF; panel ditandai `noindex, nofollow`.
