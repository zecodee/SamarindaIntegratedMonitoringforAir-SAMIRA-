<div align="center">

<img src="frontend/assets/logo.png" alt="Logo SAMIRA" width="170" />

# SAMIRA
### Samarinda Integrated Monitoring for Air

**Pantau kualitas udara Kota Samarinda secara real-time — dari sensor di lapangan sampai layar di genggaman warga.**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-database-4479A1?logo=mysql&logoColor=white)
![ESP32](https://img.shields.io/badge/IoT-ESP32-E7352C?logo=espressif&logoColor=white)
![JavaScript](https://img.shields.io/badge/Frontend-HTML%20%C2%B7%20CSS%20%C2%B7%20JS-F7DF1E?logo=javascript&logoColor=black)
![Leaflet](https://img.shields.io/badge/Peta-OpenStreetMap-199900?logo=leaflet&logoColor=white)
![Cloudflare](https://img.shields.io/badge/Akses-Cloudflare%20Tunnel-F38020?logo=cloudflare&logoColor=white)

`Smart Environmental Monitoring for a Sustainable Samarinda`

**Green City** · **Smart City** · **Internet of Things**

</div>

---

## 🌿 Apa itu SAMIRA?

**SAMIRA** adalah sistem pemantauan kualitas udara berbasis **Internet of Things (IoT)** yang mengintegrasikan **perangkat sensor, jaringan internet, backend, database, dan dashboard web**. Hasil pengukuran kondisi udara di beberapa titik di Kota Samarinda disajikan secara berkala dan dapat dilihat siapa saja lewat browser — **tanpa perlu memasang aplikasi atau membuat akun**.

### Kenapa proyek ini dibuat?

Samarinda adalah ibu kota Provinsi Kalimantan Timur dengan aktivitas lalu lintas, perdagangan, dan industri yang tinggi, serta berdekatan dengan kawasan pertambangan. Semua itu berpotensi menurunkan kualitas udara, sementara **informasi kualitas udara yang mudah diakses masyarakat secara berkala masih terbatas**.

SAMIRA hadir untuk menjawabnya:

| | Sebelum SAMIRA | Dengan SAMIRA |
| --- | --- | --- |
| **Pengukuran** | Tidak ada pengukuran terjadwal di lokasi studi | Sensor membaca kondisi udara **setiap 60 detik** |
| **Penyimpanan data** | Tidak tersimpan | Tersimpan di MySQL dan **diagregasi per jam** |
| **Akses informasi** | Terbatas bagi publik | Website publik, **bisa dibuka kapan saja** |
| **Pengelolaan** | Manual | **Panel admin** untuk lokasi, perangkat, dan konfigurasi |

> Logo SAMIRA berupa pesut bernuansa hijau yang menyerupai pesut Mahakam, dikelilingi motif angin dan daun — melambangkan udara bersih dan kota yang hijau.

---

## ✨ Fitur Utama

### 🌐 Untuk Masyarakat (Website Publik)

- **Skala kualitas udara real-time** — gauge setengah lingkaran dengan kategori *Baik / Sedang / Tidak Sehat / Berbahaya* beserta rekomendasi kondisi saat ini.
- **Suhu & kelembapan** Kota Samarinda terkini.
- **Grafik interaktif** dengan periode yang bisa diganti: **Langsung · Harian · Bulanan · Tahunan**, dan pilihan metrik (kualitas udara, kadar gas, suhu, kelembapan).
- **Peta lokasi** stasiun pemantauan (OpenStreetMap) lengkap dengan nilai terbaru di tiap titik.
- **Riwayat pengukuran** per stasiun.
- **Penjelasan proyek**, dokumentasi perangkat IoT & cara kerjanya, arsitektur sistem, serta profil tim.
- **Tautan survei** untuk umpan balik pengguna.
- Tampilan **responsif dan animatif**, bertema budaya & lingkungan Samarinda.

### 🛠️ Untuk Administrator (Panel Admin)

- Dasbor ringkasan: kualitas udara terkini, perangkat daring, grafik tren, status perangkat.
- **CRUD lokasi dan perangkat IoT**, termasuk penerbitan token perangkat.
- Memantau data pengukuran, riwayat, dan **data agregat per jam**.
- **Kalibrasi ambang** kategori kualitas udara dan batas waktu perangkat dianggap *offline*.
- Dokumentasi API interaktif dan manajemen akun (peran *admin* / *viewer*).

### 📡 Untuk Perangkat IoT

- Mengirim data lewat **HTTP POST** dengan **Bearer token** unik per perangkat.
- Data divalidasi ketat (format & rentang nilai) sebelum disimpan.
- Pembatasan laju **10 permintaan/menit** per alamat IP.

---

## 🔄 Bagaimana Cara Kerjanya?

Alurnya sederhana — lima langkah dari udara sampai layar:

```mermaid
flowchart LR
    A["🌫️ Sensor<br/>MQ-135 + DHT22"] --> B["📟 ESP32<br/>baca & kirim tiap 60 detik"]
    B -- "HTTP POST + Bearer token" --> C["⚙️ Backend Laravel<br/>validasi & simpan"]
    C --> D[("🗄️ MySQL<br/>data mentah + agregat per jam")]
    D --> E["🔌 REST API (GET)"]
    E --> F["🌐 Website Publik"]
    C --> G["🛠️ Panel Admin"]
    H(["☁️ Cloudflare Tunnel"]) -. "akses internet" .- C
    H -. "akses internet" .- F
    F --> I(["👥 Masyarakat"])
```

1. **Sensor membaca udara.** MQ-135 membaca indikator gas/kualitas udara; DHT22 mengukur suhu dan kelembapan.
2. **ESP32 mengirim data.** Mikrokontroler membaca kedua sensor, memformatnya menjadi JSON, dan mengirimnya ke server setiap 60 detik.
3. **Backend memvalidasi & menyimpan.** Token dicek (salah → `401`), data dicek (tidak valid → `422`), lalu disimpan dan diagregasi per jam.
4. **Cloudflare Tunnel membuka akses.** Server Laravel yang berjalan di lingkungan lokal bisa diakses dari internet tanpa konfigurasi jaringan rumit.
5. **Frontend menampilkan.** Website mengambil data lewat REST API dan menyajikannya sebagai skala, grafik, peta, dan riwayat.

<details>
<summary><b>Alur lengkap sistem (klik untuk membuka)</b></summary>

```mermaid
flowchart TD
    S([Perangkat menyala]) --> W{WiFi<br/>terhubung?}
    W -- Tidak --> R[Hubungkan ulang WiFi] --> W
    W -- Ya --> RD[Baca MQ-135 & DHT22]
    RD --> J[Format data JSON]
    J --> P[Kirim POST ke API]
    P --> T{Token<br/>valid?}
    T -- Tidak --> E401[Respons 401 Unauthorized]
    T -- Ya --> V{Data<br/>valid?}
    V -- Tidak --> E422[Respons 422 Validation Error]
    V -- Ya --> AG[Simpan + agregasi per jam]
    AG --> DB[(Database)]
    DB --> FE[Frontend GET data → tampilkan]
    P -. "ulangi tiap 60 detik" .-> RD
```

</details>

---

## 📍 Titik Pemantauan

Tiga stasiun dipilih agar mewakili tiga karakter kawasan yang berbeda di Samarinda:

| Kode Perangkat | Lokasi | Karakter Kawasan |
| --- | --- | --- |
| `SAMARINDA-001` | **Tepian Pandan** | Waterfront di tepi Sungai Mahakam — mewakili **ruang terbuka publik** |
| `SAMARINDA-002` | **Kawasan Kampus Gunung Kelua** | Zona hijau kampus — **pembanding kawasan rimbun** |
| `SAMARINDA-003` | **Kawasan Pasar Pagi** | Zona padat aktivitas ekonomi dan **lalu lintas** |

---

## 🎚️ Membaca Skala Kualitas Udara

Sensor **MQ-135** mengirim **nilai ADC mentah (0–65535)**, bukan satuan polutan standar seperti µg/m³. Karena itu SAMIRA menggunakan **indikator kategori yang dikalibrasi sendiri**, terinspirasi pengelompokan pada ISPU, bukan angka ISPU resmi.

| Kategori | Arti singkat |
| --- | --- |
| 🟢 **Baik** | Udara bersih dan aman untuk aktivitas luar ruang |
| 🟡 **Sedang** | Dapat diterima; kelompok sensitif perlu waspada |
| 🟠 **Tidak Sehat** | Kurangi aktivitas berat di luar ruangan |
| 🔴 **Berbahaya** | Hindari aktivitas luar ruangan |

Ambang kategori dapat diatur admin lewat menu **Pengaturan**. Nilai bawaan di backend: **Sedang = 100, Tidak Sehat = 300, Berbahaya = 500**, dan perangkat dianggap *offline* bila tidak mengirim data selama **3 menit**.

---

## 🧰 Tech Stack

### Ringkasan

| Lapisan | Teknologi | Peran dalam SAMIRA |
| --- | --- | --- |
| **Perangkat keras** | ESP32, MQ-135, DHT22 | Mengukur dan mengirim data udara |
| **Backend** | Laravel 13 · PHP 8.3+ | REST API + panel admin |
| **Autentikasi** | Token perangkat (Bearer, disimpan sebagai hash) · sesi login admin | Mengamankan pengiriman data & panel |
| **Database** | MySQL | Menyimpan lokasi, perangkat, pengukuran, agregat |
| **Frontend publik** | HTML · CSS · JavaScript (ES Modules) | Website informasi tanpa framework berat |
| **Peta** | Leaflet + OpenStreetMap | Peta stasiun |
| **Animasi** | GSAP + ScrollTrigger · Lenis | Animasi interaktif & smooth scroll |
| **Aset panel admin** | Vite · Tailwind CSS 4 · Chart.js | Tampilan dan grafik panel admin |
| **Akses publik** | Cloudflare Tunnel | Membuka server lokal ke internet |
| **Hosting frontend** | Vercel (`vercel.json`) | Deploy website statis |

### Kenapa memilih teknologi ini?

<details open>
<summary><b>📡 Perangkat IoT</b></summary>

| Komponen | Fungsi | Alasan dipilih |
| --- | --- | --- |
| **ESP32** | Mikrokontroler dual-core dengan WiFi terintegrasi | Murah, hemat daya, tidak butuh modul WiFi tambahan |
| **MQ-135** | Sensor gas (NH₃, NOₓ, benzena, asap, CO₂) | Cocok untuk indikator kualitas udara terbuka secara umum |
| **DHT22** | Sensor suhu & kelembapan | Akurat untuk parameter iklim mikro, mudah diintegrasikan |

</details>

<details open>
<summary><b>⚙️ Backend & Database</b></summary>

- **Laravel** — struktur rapi, validasi bawaan, *rate limiting*, penjadwalan tugas, dan ekosistem matang untuk membangun REST API sekaligus panel admin dalam satu aplikasi.
- **MySQL** — relasional, cocok untuk data berelasi (lokasi → perangkat → pengukuran) dan query agregasi.
- **Tugas terjadwal** `samira:aggregate-hourly` meringkas data mentah per jam (rata-rata, min, maks) agar grafik jangka panjang **cepat dan ringan**.

</details>

<details open>
<summary><b>🎨 Frontend</b></summary>

- **HTML, CSS, JavaScript murni (ES Modules)** — tanpa framework, jadi ringan, mudah dipelajari, dan mudah di-*deploy* sebagai situs statis.
- **Leaflet + OpenStreetMap** — peta gratis dan *open source*, tanpa kunci API.
- **GSAP, ScrollTrigger, Lenis** — animasi dan scroll halus untuk pengalaman interaktif.
- **Font:** Bricolage Grotesque, Plus Jakarta Sans, dan JetBrains Mono.
- **Palet warna** hijau-teal bernuansa alam, selaras dengan tema *Green City*.

</details>

<details>
<summary><b>🧪 Tools pendukung tim</b></summary>

GitHub · VS Code · Draw.io · LucidChart · Canva (desain) · Cloudflare Tunnel (`cloudflared`)

</details>

---

## 🗂️ Struktur Repositori

```
samira/
├── backend/                 # Laravel: REST API + Panel Admin
│   ├── app/
│   │   ├── Console/Commands/    # samira:aggregate-hourly, samira:simulate
│   │   ├── Http/Controllers/    # Api/ (publik & perangkat) dan Admin/
│   │   ├── Http/Requests/       # Validasi input
│   │   └── Services/            # Logika pengukuran & agregasi
│   ├── database/                # Migrasi & seeder (data demo)
│   ├── resources/views/admin/   # Halaman panel admin
│   └── routes/                  # api.php, web.php, console.php
│
├── frontend/                # Website publik (statis)
│   ├── index.html
│   ├── css/                 # Gaya tampilan
│   ├── js/
│   │   ├── config.js            # ⚙️ Alamat API & pengaturan (ubah di sini)
│   │   ├── api.js               # Klien REST API
│   │   ├── app.js               # Pengendali utama halaman
│   │   ├── map.js               # Peta OpenStreetMap (Leaflet)
│   │   └── content.js           # Teks, tim, dan dokumentasi perangkat
│   ├── assets/              # Logo, foto tim, gambar arsitektur & perangkat
│   └── vercel.json          # Konfigurasi deploy
│
└── README.md
```

---

## 🗄️ Basis Data (ERD)

Lima tabel saling terhubung:

```mermaid
erDiagram
    LOCATIONS ||--o{ DEVICES : "memiliki"
    DEVICES ||--o{ SENSOR_READINGS : "mengirim"
    DEVICES ||--o{ SENSOR_READINGS_HOURLY : "diringkas menjadi"

    LOCATIONS {
        bigint id PK
        varchar location_name
        text address
        decimal latitude
        decimal longitude
        text description
    }
    DEVICES {
        bigint id PK
        bigint location_id FK
        varchar device_code UK
        varchar device_name
        varchar api_token_hash
        boolean is_active
    }
    SENSOR_READINGS {
        bigint id PK
        bigint device_id FK
        int gas_value
        decimal temperature
        decimal humidity
        timestamp recorded_at
    }
    SENSOR_READINGS_HOURLY {
        bigint id PK
        bigint device_id FK
        datetime period_start
        decimal gas_avg_min_max
        decimal temperature_avg_min_max
        decimal humidity_avg_min_max
        int total_readings
    }
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
    }
```

| Tabel | Fungsi |
| --- | --- |
| `locations` | Titik pemantauan beserta koordinat |
| `devices` | Perangkat IoT, kode unik, dan **hash** token autentikasi |
| `sensor_readings` | Data mentah dari perangkat |
| `sensor_readings_hourly` | Agregasi per jam (sumber grafik jangka menengah/panjang) |
| `users` | Akun panel admin |

---

## 🔌 REST API

Basis URL: `https://<domain-tunnel-anda>/api`

| Method | Endpoint | Untuk | Fungsi |
| --- | --- | --- | --- |
| `POST` | `/sensor-data` | 📡 Perangkat IoT | Mengirim data sensor *(butuh Bearer token)* |
| `GET` | `/sensor-data/latest` | 🌐 Frontend | Data sensor terbaru |
| `GET` | `/sensor-data/history?per_page=10` | 🌐 Frontend | Riwayat pengukuran |
| `GET` | `/sensor-data/chart?start_date=…&end_date=…` | 🌐 Frontend | Data grafik per periode |
| `GET` | `/sensor-data/summary` | 🌐 Frontend | Ringkasan statistik |
| `GET` | `/system/status` | 🌐 Frontend | Status ONLINE/OFFLINE perangkat |
| `GET` | `/locations` | 🌐 Frontend | Daftar lokasi pemantauan |

### Contoh: perangkat mengirim data

```bash
curl -X POST https://<domain-tunnel>/api/sensor-data \
  -H "Authorization: Bearer <TOKEN_PERANGKAT>" \
  -H "Content-Type: application/json" \
  -d '{
    "device_code": "SAMARINDA-001",
    "gas_value": 420,
    "temperature": 30.5,
    "humidity": 72.0,
    "recorded_at": "2026-12-09T12:30:00+08:00"
  }'
```

**Aturan validasi**

| Field | Aturan |
| --- | --- |
| `device_code` | wajib, teks, maks. 50 karakter |
| `gas_value` | wajib, bilangan bulat **0 – 65535** |
| `temperature` | wajib, angka **−40 – 80** (°C) |
| `humidity` | wajib, angka **0 – 100** (%) |
| `recorded_at` | wajib, tanggal/waktu valid |

**Kode respons:** `401` token tidak valid · `422` data tidak valid · `429` melebihi 10 permintaan/menit.

### Contoh: frontend mengambil data

```bash
curl https://<domain-tunnel>/api/sensor-data/latest
curl "https://<domain-tunnel>/api/sensor-data/chart?start_date=2026-11-20&end_date=2026-11-21"
```

> Dokumentasi interaktif lengkap (contoh permintaan & respons) tersedia di panel admin pada menu **Dokumentasi API** (`/admin/api`).

---

## 🛠️ Panel Admin

Diakses di **`/admin`** pada backend. Berisi **delapan menu utama**:

| Menu | Fungsi |
| --- | --- |
| **Dasbor** | Ringkasan kualitas udara, suhu, kelembapan, perangkat daring, grafik tren (live / 24 jam / 7 hari / 30 hari) |
| **Perangkat IoT** | Kelola kode, nama, lokasi, status, dan **token perangkat** (token hanya tampil sekali saat diterbitkan) |
| **Lokasi Pengujian** | Kelola titik pemantauan, alamat, deskripsi, dan koordinat untuk peta publik |
| **Data Pengukuran** | Data mentah dengan filter perangkat, rentang tanggal, dan kategori |
| **Agregat per Jam** | Ringkasan min / rata-rata / maks per jam dan jumlah sampel |
| **Dokumentasi API** | Rujukan endpoint untuk tim IoT & frontend |
| **Pengaturan** | Kalibrasi ambang kategori & batas waktu *offline* |
| **Pengguna** | Kelola akun admin/viewer (viewer hanya bisa membaca) |

---

## 🚀 Menjalankan Proyek

### Prasyarat

PHP **8.3+** · Composer · Node.js & npm · MySQL · [`cloudflared`](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/downloads/) (untuk akses dari luar jaringan lokal)

### 1) Backend (Laravel)

```bash
cd backend

composer install
npm install

# salin .env lalu atur koneksi MySQL (mis. DB_DATABASE=dbsamira)
cp .env.example .env

php artisan key:generate
php artisan migrate:fresh --seed     # buat tabel + data demo
php artisan serve                    # http://127.0.0.1:8000
```

Di terminal lain, jalankan penjadwal agar agregasi per jam berjalan:

```bash
php artisan schedule:work
```

**Mau lihat data mengalir tanpa perangkat asli?** Jalankan simulator:

```bash
php artisan samira:simulate                          # semua perangkat, tiap 60 detik
php artisan samira:simulate --interval=10            # kirim tiap 10 detik
php artisan samira:simulate --device=SAMARINDA-001   # hanya satu perangkat
php artisan samira:simulate --count=20               # berhenti setelah 20 kiriman
```

### 2) Buka akses internet dengan Cloudflare Tunnel

```bash
cloudflared tunnel --url http://localhost:8000
```

Salin alamat `https://xxxx.trycloudflare.com` yang muncul. **API Anda berada di `<alamat>/api`.**

> ℹ️ Alamat *quick tunnel* gratis **berubah setiap kali di-restart**. Untuk alamat tetap, gunakan *Named Tunnel* dengan domain sendiri.

### 3) Frontend (website publik)

Buka `frontend/js/config.js`, lalu isi alamat API:

```js
window.SAMIRA_CONFIG = {
  API_BASE_URL: "https://xxxx.trycloudflare.com/api",
  // ...
};
```

Jalankan secara lokal (karena memakai ES Modules, gunakan server — bukan klik dua kali pada file):

```bash
cd frontend
npx serve .            # atau: python3 -m http.server 5500
```

Atau deploy ke **Vercel** (folder `frontend`, tanpa *build step*).

**Tips cepat:** untuk mencoba alamat API baru tanpa mengubah kode, buka
`https://<situs-anda>/?api=https://alamat-baru.trycloudflare.com/api`.
Tambahkan `?api=reset` untuk membatalkannya.

### Pemecahan masalah

| Gejala | Kemungkinan penyebab & solusi |
| --- | --- |
| Status terus "Menghubungkan ke server…" | Tunnel mati atau alamat di `config.js` sudah usang. Cek `<alamat>/api/system/status` di browser — harus berupa JSON. Setelah 3 kali gagal, website menampilkan alamat API & alasannya. |
| Data tidak muncul tapi API bisa dibuka | Hard refresh (Ctrl/Cmd + Shift + R) dan pastikan `API_BASE_URL` berakhiran `/api`. |
| Semua perangkat tampil *offline* | Perangkat belum mengirim data lebih dari 3 menit terakhir. Jalankan `samira:simulate` untuk uji. |
| Peta kosong | Periksa koneksi internet (ubin peta dimuat dari OpenStreetMap). Alasan kegagalan tertulis di kotak peta dan console. |

---

## 🔬 Metodologi Penelitian

SAMIRA dikembangkan dengan metode **Research and Development (R&D)** dan model **Prototyping**, karena tujuan utamanya adalah **menghasilkan dan menguji sebuah produk** — sistem monitoring kualitas udara IoT yang terintegrasi dari pengukuran hingga penyajian data. Prototyping cocok untuk sistem yang menggabungkan perangkat keras dan lunak karena setiap komponen bisa diuji dan disesuaikan bertahap.

```mermaid
flowchart LR
    A["1️⃣ Communication"] --> B["2️⃣ Quick Plan"] --> C["3️⃣ Modeling"] --> D["4️⃣ Construction"] --> E["5️⃣ Deployment,<br/>Delivery & Feedback"]
    E -- "belum sesuai kebutuhan" --> A
    E -- "sesuai" --> F(["✅ Prototipe SAMIRA"])
```

| Tahap | Yang dikerjakan |
| --- | --- |
| **1. Communication** | Identifikasi masalah & tujuan, analisis kebutuhan fungsional dan non-fungsional |
| **2. Quick Plan** | Rencana awal; menentukan kebutuhan perangkat keras (ESP32, MQ-135, DHT22) dan lunak (Laravel, MySQL, frontend web) |
| **3. Modeling** | Arsitektur sistem, Use Case Diagram, ERD, flowchart, dan rancangan antarmuka |
| **4. Construction** | Merakit & memprogram perangkat IoT, membangun backend + database, membuat website publik dan panel admin |
| **5. Deployment & Feedback** | Pengujian **Black Box**, **Integration**, kinerja & pembacaan sensor, serta kuesioner **System Usability Scale (SUS)** — ambang kelayakan SUS ≥ 68 |

---

## 🌍 Dukungan terhadap SDGs

| SDG | Kontribusi SAMIRA |
| --- | --- |
| **SDG 3 — Kehidupan Sehat dan Sejahtera** | Informasi kualitas udara membantu warga menghindari paparan udara buruk yang berisiko bagi pernapasan |
| **SDG 11 — Kota dan Permukiman yang Berkelanjutan** | Data lingkungan terbuka untuk mendukung konsep *Smart City* dan *Green City* Samarinda |
| **SDG 13 — Penanganan Perubahan Iklim** | Pemantauan berkelanjutan sebagai dasar kesadaran dan pengambilan keputusan lingkungan |

---

## 👥 Tim Pengembang

Dikerjakan oleh mahasiswa **Program Studi Sistem Informasi, Fakultas Teknik, Universitas Mulawarman, Samarinda**.

| Nama | Peran | Fokus |
| --- | --- | --- |
| **Zefri Al Rizqullah** | Project Leader & Backend Engineering | REST API Laravel, panel admin, integrasi Cloudflare Tunnel, database MySQL |
| **Khairul Ikhsan** | Frontend & Data Visualization Developer | Antarmuka publik, skala kualitas udara, grafik filter, peta lokasi |
| **Riaz Ramadhan Al Fattah** | IoT Hardware & Node Engineer | Merakit node MQ-135 & DHT22 berbasis ESP32 dan kalibrasi lapangan |
| **Rasya Aditya Ramadani** | Penyusun Metode & Analisis Lingkungan | Metodologi R&D Prototyping, analisis dampak udara, keselarasan SDGs |
| **Rifaa Zainul Arifin** | Peneliti Pengujian & Validasi Data | Uji Black Box, validasi konsistensi sensor, instrumen survei |
| **Yahya Jailani** | Penulis Jurnal & Dokumentasi Ilmiah | Manuskrip jurnal, dokumentasi teknis, publikasi hasil evaluasi |

**Pembimbing akademik (turut sebagai penulis makalah):** Dyna Marisa Khairina · Muhammad Zulfariansyah

---

<div align="center">

**SAMIRA** · Smart Environmental Monitoring for a Sustainable Samarinda

© 2026 Tim SAMIRA — Program Studi Sistem Informasi, Universitas Mulawarman

*Udara bersih untuk Samarinda yang hijau* 🌱

</div>
