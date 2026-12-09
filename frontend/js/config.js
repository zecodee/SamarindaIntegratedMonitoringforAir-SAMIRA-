/* ==========================================================================
   SAMIRA — KONFIGURASI FRONTEND
   ========================================================================== */
window.SAMIRA_CONFIG = {
  /* >>> GANTI DI SINI <<< */
  API_BASE_URL: "https://authentication-relationships-potato-feof.trycloudflare.com/api",
  /* GOOGLE MAPS: isi kunci API (Maps JavaScript API) di sini. Kosong = otomatis memakai peta OpenStreetMap.*/
  GOOGLE_MAPS_API_KEY: "AIzaSyCuyHD70_8_PriaW6Z98CMT2ObY1UAFngg",
  GOOGLE_MAP_ID: "DEMO_MAP_ID",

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
  /* Link Instagram tiap creator */
  TEAM_INSTAGRAM: {
    1: "https://www.instagram.com/_riazs/",
    2: "https://www.instagram.com/zefalriz/",
    3: "https://www.instagram.com/kairulll.i/",
    4: "https://www.instagram.com/rasyaaditya10_/",
    5: "https://www.instagram.com/rifazainul_02/",
    6: "https://www.instagram.com/yhyzaiini.13/"
  },

  YOUTUBE_URL: "https://youtu.be/L-H234R3oGY"
};
