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
  API_BASE_URL: "https://fantasy-philip-regard-admit.trycloudflare.com/api",

  /* GOOGLE MAPS: isi kunci API (Maps JavaScript API) di sini. Kosong = otomatis memakai peta OpenStreetMap.
     Batasi kunci di Google Cloud Console: HTTP referrers (localhost, IP lokal, domain Vercel) agar tidak disalahgunakan.
     GOOGLE_MAP_ID: "DEMO_MAP_ID" cukup untuk uji; untuk gaya peta sendiri, buat Map ID di Cloud Console > Map Management. */
  GOOGLE_MAPS_API_KEY: "AIzaSyCuyHD70_8_PriaW6Z98CMT2ObY1UAFngg",
  GOOGLE_MAP_ID: "DEMO_MAP_ID",

  POLL_MS: 5000,            // seberapa sering memeriksa data baru (milidetik)
  POLL_HIDDEN_MS: 30000,    // saat tab tidak aktif
  REQUEST_TIMEOUT_MS: 8000, // batas waktu satu permintaan
  HISTORY_ROWS: 10,         // jumlah baris tabel pembacaan terbaru
  SURVEY_URL: "https://forms.gle/yRMHpGDiQVTjwYD4A", // tautan Google Form survei
  /* Link Instagram tiap creator (ganti username). Kunci = id anggota tim. Kosongkan "" untuk menyembunyikan tombolnya. */
  TEAM_INSTAGRAM: {
    1: "https://www.instagram.com/username_fajar/",
    2: "https://www.instagram.com/zefalriz/",
    3: "https://www.instagram.com/username_aisyah/",
    4: "https://www.instagram.com/username_nadia/",
    5: "https://www.instagram.com/username_bagas/",
    6: "https://www.instagram.com/username_aulia/"
  },
  YOUTUBE_URL: ""           // kosong = pakai tautan bawaan di content.js
};
