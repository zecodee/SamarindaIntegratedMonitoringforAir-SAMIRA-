# SAMIRA Frontend (native HTML/CSS/JS)

Tanpa build, tanpa framework. Semua data sensor diambil dari API backend dan diperbarui live (polling 5 detik).

## 1. Pasang alamat API
Buka `js/config.js`, ubah:

    API_BASE_URL: "https://api.domain-anda.com/api"

(harus berakhir `/api`, tanpa garis miring penutup). Untuk uji cepat tanpa edit file: buka `index.html?api=https://alamat-api/api` (disimpan di browser; hapus dengan `?api=reset`).

Opsi lain di file yang sama: `POLL_MS`, `HISTORY_ROWS`, `SURVEY_URL`, `YOUTUBE_URL`.

## 2. Deploy ke Vercel
1. Push folder ini ke GitHub (root repo = isi folder ini), atau `npx vercel` dari folder ini.
2. Framework Preset: **Other**, Build Command kosong, Output Directory `.`
3. Deploy.

## 3. Backend harus disesuaikan
- **CORS**: salin `backend-patch/config/cors.php` ke `config/cors.php`, set `CORS_ALLOWED_ORIGINS=https://nama-project.vercel.app` di `.env`, lalu `php artisan config:clear`.
- **HTTPS**: situs Vercel (HTTPS) hanya bisa memanggil API HTTPS. Backend lokal bisa diekspos dengan `cloudflared tunnel --url http://127.0.0.1:8000`, lalu pakai URL `https://...trycloudflare.com/api`.
- **Data perangkat**: nama `location_name` pada `/api/system/status` harus sama dengan yang ada di `/api/locations` (dipakai untuk mencocokkan koordinat peta).

## 4. Uji lokal
    python3 -m http.server 8080   # lalu buka http://localhost:8080
Backend: `php artisan serve` dan `php artisan samira:simulate`.

## Struktur
- `js/api.js` pemanggilan API · `js/app.js` state & polling · `js/hero.js` gauge skala · `js/chart.js` chart live · `js/map.js` peta · `js/content.js` teks statis (tim, dokumentasi, dll.)

Hanya konten editorial (tim, penjelasan, dokumentasi) yang statis; seluruh angka sensor dari API.

## Desain & animasi (khusus kualitas udara)
- `js/atmos.js`: aliran angin interaktif di hero (partikel mengikuti kadar gas live, bisa "ditiup" kursor), warna ambient `--aq` mengikuti kategori udara, pesut melompat di atas gauge setiap ada data baru, gelombang pemisah section yang mengalir saat digulir, judul muncul kata demi kata.
- `css/culture.css`: gaya tambahan; `js/motif.js`: ubin motif pinggiran.
- Tidak ada foto eksternal; semua visual dibuat dari kode dan logo SAMIRA.

## Google Maps
1. Google Cloud Console: aktifkan **Maps JavaScript API**, buat API key.
2. Isi `GOOGLE_MAPS_API_KEY` di `js/config.js`. `GOOGLE_MAP_ID` boleh tetap `DEMO_MAP_ID` (untuk gaya peta sendiri, buat Map ID di Map Management).
3. **Batasi key** (Application restrictions → HTTP referrers): `http://localhost:*`, `http://192.168.x.x:*`, `https://domain-vercel-anda.vercel.app/*`. Key frontend selalu terlihat publik, jadi pembatasan ini wajib.
4. Bila key kosong/ditolak/gagal dimuat, peta otomatis memakai OpenStreetMap (Leaflet).

## Animasi (Lenis, GSAP, Motion)
`js/fx.js`: Lenis (gulir halus), GSAP + ScrollTrigger (masuk hero, reveal bertahap, paralaks, tombol magnetik), Motion (transisi panel, pegas tekan). Dimuat dari CDN (cdnjs / jsDelivr); bila gagal, situs tetap jalan dengan animasi CSS.

## Instagram tim creator
Ubah `TEAM_INSTAGRAM` di `js/config.js` (kunci = id anggota). Isi `""` untuk menyembunyikan tombol. Nilai awal masih placeholder `username_...`.

## Penting: buka lewat server, bukan klik dua kali `index.html` (file://), karena memakai ES module.
