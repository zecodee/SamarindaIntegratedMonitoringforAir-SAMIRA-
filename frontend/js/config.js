/* ==========================================================================
   SAMIRA — KONFIGURASI FRONTEND
   Satu-satunya file yang perlu Anda ubah untuk menyambungkan ke backend.
   ========================================================================== */
window.SAMIRA_CONFIG = {
  /* >>> GANTI DI SINI <<<
     Alamat dasar REST API Laravel, WAJIB diakhiri "/api" tanpa garis miring penutup.
     Contoh produksi (Cloudflare Tunnel): "https://samira-api.domainanda.com/api"
     Contoh lokal (hanya untuk uji di komputer sendiri): "http://127.0.0.1:8000/api"
     Catatan: situs di Vercel (HTTPS) hanya bisa memanggil API ber-HTTPS. */
  API_BASE_URL: "https://gorgeous-ratios-henderson-result.trycloudflare.com/api",

  /* GOOGLE MAPS: isi kunci API (Maps JavaScript API) di sini. Kosong = otomatis memakai peta OpenStreetMap.
     Batasi kunci di Google Cloud Console: HTTP referrers (localhost, IP lokal, domain Vercel) agar tidak disalahgunakan.
     GOOGLE_MAP_ID: "DEMO_MAP_ID" cukup untuk uji; untuk gaya peta sendiri, buat Map ID di Cloud Console > Map Management. */
  GOOGLE_MAPS_API_KEY: "AIzaSyCuyHD70_8_PriaW6Z98CMT2ObY1UAFngg",
  GOOGLE_MAP_ID: "DEMO_MAP_ID",

  /* Galeri "Foto Asli" perangkat (urutan sama dengan titik komponen di js/device.js). Ganti src/title bila memakai foto lain. */
  DEVICE_PHOTOS: [
    { src: "assets/device/foto-1.jpg", title: "Tampak atas" },
    { src: "assets/device/foto-2.jpg", title: "Tampak depan" },
    { src: "assets/device/foto-3.jpg", title: "Tampak sensor" }
  ],
  /* >>> ATURAN SKALA KUALITAS UDARA (Baik / Sedang / Tidak Sehat / Berbahaya) <<<
     Berdasarkan nilai gas MQ-135 (suhu & kelembapan tidak ikut dihitung). Aturannya sama dengan backend (<=):
       Baik         : gas <= moderate
       Sedang       : gas <= unhealthy
       Tidak Sehat  : gas <= dangerous
       Berbahaya    : gas >  dangerous
     scaleMax = ujung kanan skala/gauge (hanya tampilan). Samakan 3 ambang dengan halaman Pengaturan admin Laravel,
     karena API tidak mengirim ambang. Syarat: moderate < unhealthy < dangerous < scaleMax. */
  AQ_THRESHOLDS: { moderate: 600, unhealthy: 1000, dangerous: 1500, scaleMax: 1800 },

  POLL_MS: 5000,            // seberapa sering memeriksa data baru (milidetik)
  POLL_HIDDEN_MS: 30000,    // saat tab tidak aktif
  REQUEST_TIMEOUT_MS: 8000, // batas waktu satu permintaan
  HISTORY_ROWS: 10,         // jumlah baris tabel pembacaan terbaru
  SURVEY_URL: "https://forms.gle/yRMHpGDiQVTjwYD4A", // tautan Google Form survei
  /* Link Instagram tiap creator (ganti username). Kunci = id anggota tim. Kosongkan "" untuk menyembunyikan tombolnya. */
  TEAM_INSTAGRAM: {
    1: "https://www.instagram.com/_riazs/",
    2: "https://www.instagram.com/zefalriz/",
    3: "https://www.instagram.com/kairulll.i/",
    4: "https://www.instagram.com/rasyaaditya10_/",
    5: "https://www.instagram.com/rifazainul_02/",
    6: "https://www.instagram.com/yhyzaiini.13/"
  },
  YOUTUBE_URL: ""           // kosong = pakai tautan bawaan di content.js
};
