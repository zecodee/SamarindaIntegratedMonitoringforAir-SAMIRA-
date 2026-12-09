window.SAMIRA_CONTENT = 
{
 "HARDWARE_SPECS": [
  {
   "id": "mq135",
   "name": "Sensor Gas MQ-135",
   "category": "Detektor Kualitas Udara",
   "role": "Membaca konsentrasi gas pencemar di udara terbuka (NH₃, NOₓ, benzena, asap, dan CO₂).",
   "summary": "Elemen pemanas SnO₂ pada MQ-135 mengubah resistansi saat terpapar gas polutan, menghasilkan pembacaan kadar gas analog yang diakuisisi oleh ESP32 dan diklasifikasikan ke kategori Baik, Sedang, Tidak Sehat, hingga Berbahaya.",
   "specs": [
    {
     "label": "Tegangan Kerja",
     "value": "5V DC"
    },
    {
     "label": "Target Gas",
     "value": "NH₃, NOₓ, CO₂, Asap"
    },
    {
     "label": "Antarmuka",
     "value": "Analog Output (AOUT)"
    },
    {
     "label": "Ambang Kategori",
     "value": (() => { const t = window.SAMIRA_CONFIG && window.SAMIRA_CONFIG.AQ_THRESHOLDS; return t ? [t.moderate, t.unhealthy, t.dangerous].join(" / ") : "100 / 300 / 500"; })()
    }
   ],
   "pinMapping": "VCC → 5V (VIN ESP32) · GND → GND · AOUT → Pin GPIO34 (ADC1 ESP32)"
  },
  {
   "id": "dht22",
   "name": "Sensor DHT22 (AM2302)",
   "category": "Suhu & Kelembapan",
   "role": "Mengukur suhu ambient (°C) dan kelembapan relatif (% RH) sebagai parameter iklim mikro Samarinda.",
   "summary": "Kondisi tropis lembap khas tepian Sungai Mahakam memengaruhi persebaran polutan. DHT22 mengirim pembacaan suhu dan kelembapan digital ke ESP32 setiap siklus 8 detik.",
   "specs": [
    {
     "label": "Rentang Suhu",
     "value": "-40°C s.d. 80°C (±0.5°C)"
    },
    {
     "label": "Rentang Kelembapan",
     "value": "0 – 100% RH (±2%)"
    },
    {
     "label": "Protokol",
     "value": "Single-Wire Digital"
    },
    {
     "label": "Interval Rekam",
     "value": "Setiap 8 detik"
    }
   ],
   "pinMapping": "VCC → 3.3V (ESP32) · DATA → GPIO4 (Digital) + Pull-up 10kΩ · GND → GND"
  },
  {
   "id": "esp32",
   "name": "Mikrokontroler ESP32",
   "category": "Pemrosesan & Transmisi WiFi",
   "role": "Mengakuisisi data sensor MQ-135 dan DHT22, menyusun paket data, dan mengirimkannya lewat WiFi terenkripsi.",
   "summary": "Node lapangan SAMIRA ditenagai langsung oleh mikrokontroler ESP32 berprosesor dual-core dengan modul WiFi terintegrasi, sehingga pembacaan sensor langsung diteruskan ke server backend Laravel melalui Cloudflare Tunnel.",
   "specs": [
    {
     "label": "Konektivitas",
     "value": "WiFi 802.11 b/g/n (2.4 GHz)"
    },
    {
     "label": "Resolusi ADC",
     "value": "12-bit (GPIO34)"
    },
    {
     "label": "Media Rangkai",
     "value": "Breadboard + Kabel Jumper"
    },
    {
     "label": "Jalur Kirim",
     "value": "Cloudflare Tunnel Terenkripsi"
    }
   ],
   "pinMapping": "GPIO34 ← AOUT MQ-135 · GPIO4 ← DATA DHT22 · Rail Daya 3.3V / 5V & GND"
  }
 ],
 "PIPELINE_STAGES": [
  {
   "step": 1,
   "id": "acquire",
   "title": "Perangkat IoT (MQ-135, DHT22 & ESP32)",
   "layer": "Sensor Lapangan & Mikrokontroler ESP32",
   "description": "Sensor MQ-135 membaca kadar gas udara dan DHT22 membaca suhu serta kelembapan. Kedua data tersebut diakuisisi langsung oleh mikrokontroler ESP32.",
   "detailLabel": "GPIO34 (Analog MQ-135) & GPIO4 (Digital DHT22)",
   "protocolNote": "Akuisisi Sensor Real-Time · Interval 60 Detik",
   "flowHighlight": "MQ-135 + DHT22 → ESP32 (Mikrokontroler)"
  },
  {
   "step": 2,
   "id": "tunnel-ingest",
   "title": "Pengiriman Data via Cloudflare Tunnel",
   "layer": "ESP32 WiFi → Cloudflare Tunnel → Backend Laravel",
   "description": "ESP32 mengirimkan data kualitas udara ke server backend Laravel melalui koneksi WiFi dan jalur Cloudflare Tunnel yang aman.",
   "detailLabel": "Transmisi Terenkripsi · Akses Terverifikasi",
   "protocolNote": "Cloudflare Tunnel Gateway (Enkripsi End-to-End)",
   "flowHighlight": "ESP32 → Cloudflare Tunnel → REST API Laravel"
  },
  {
   "step": 3,
   "id": "laravel-backend",
   "title": "Backend Laravel (Server Sistem & MySQL)",
   "layer": "REST API · Panel Admin · Basis Data MySQL",
   "description": "Server Laravel mengelola layanan REST API untuk penyaluran data, menyimpan rekaman historis ke basis data MySQL, serta menyediakan panel admin pengelolaan sistem.",
   "detailLabel": "Pengolahan Data Real-Time & Historis Terpusat",
   "protocolNote": "Server Sistem Laravel + Penyimpanan MySQL",
   "flowHighlight": "REST API Laravel · Panel Admin · Basis Data MySQL"
  },
  {
   "step": 4,
   "id": "public-frontend",
   "title": "Akses Publik & Dasbor Masyarakat",
   "layer": "Cloudflare Tunnel → Frontend Publik → Masyarakat",
   "description": "Cloudflare Tunnel menyediakan akses publik ke antarmuka web SAMIRA sehingga masyarakat Samarinda dapat melihat skala kualitas udara dan grafik pemantauan secara terbuka.",
   "detailLabel": "Skala Kota Samarinda · Grafik Filterisasi · Peta Node",
   "protocolNote": "Publikasi Terbuka untuk Warga Kota Samarinda",
   "flowHighlight": "Cloudflare Tunnel → Frontend Publik → Masyarakat Samarinda"
  }
 ],
 "SYSTEM_SECURITY_HIGHLIGHTS": [
  {
   "id": "separation",
   "title": "Pemisahan Akses Publik & Panel Admin",
   "summary": "Masyarakat hanya mengakses data visualisasi kualitas udara yang bersifat terbuka, sedangkan konfigurasi sistem dan manajemen node terisolasi di panel admin Laravel.",
   "badge": "Arsitektur Dua Lapis"
  },
  {
   "id": "tunnel",
   "title": "Enkripsi Jalur via Cloudflare Tunnel",
   "summary": "Komunikasi antara perangkat ESP32, server Laravel lokal, dan antarmuka publik dilalui melalui Cloudflare Tunnel terenkripsi tanpa membuka port jaringan secara langsung.",
   "badge": "Zero-Trust Tunnel"
  },
  {
   "id": "calibration",
   "title": "Standar Kategori Kualitas Udara Kota",
   "summary": "Nilai pembacaan MQ-135 diterjemahkan ke empat kategori standar SAMIRA (Baik, Sedang, Tidak Sehat, Berbahaya) dengan agregasi rata-rata seluruh perangkat aktif.",
   "badge": "4 Rentang Ambang"
  },
  {
   "id": "persistence",
   "title": "Sinkronisasi Data Real-Time & Historis",
   "summary": "Backend Laravel mengolah aliran pembacaan terbaru setiap 8 detik dan rangkuman historis untuk menampilkan tren harian, bulanan, hingga tahunan secara cepat.",
   "badge": "Siklus 8 Detik"
  }
 ],
 "RD_PROTOTYPING_PHASES": [
  {
   "step": "01",
   "title": "Identifikasi Masalah",
   "summary": "Identifikasi masalah dan tujuan penelitian, serta menganalisis kebutuhan sistem dalam bentuk fungsional maupun non-fungsional.",
   "deliverable": "Penentuan titik lokasi observatorium kualitas udara"
  },
  {
   "step": "02",
   "title": "Perancangan Perangkat ESP32 & Arsitektur",
   "summary": "Integrasi sensor MQ-135 dan DHT22 pada mikrokontroler ESP32 serta perancangan alur layanan REST API Laravel dan basis data MySQL.",
   "deliverable": "Rancangan rangkaian ESP32 & alur sistem terintegrasi"
  },
  {
   "step": "03",
   "title": "Pembangunan Prototipe & Panel Admin",
   "summary": "Pengembangan backend admin Laravel, konektivitas Cloudflare Tunnel terenkripsi, serta dasbor sebagai pusat kendali internal administrator untuk mengelola seluruh operasional sistem secara aman.",
   "deliverable": "Layanan data real-time & manajemen sistem terpusat"
  },
  {
   "step": "04",
   "title": "Pengujian Black Box & Kalibrasi Sensor",
   "summary": "Validasi konsistensi pembacaan gas, suhu, kelembapan, kestabilan pengiriman 8 detik sekali dari ESP32, dan akurasi kategori udara.",
   "deliverable": "Verifikasi toleransi sensor & keandalan antarmuka publik"
  },
  {
   "step": "05",
   "title": "Evaluasi Masyarakat Samarinda",
   "summary": "Pengukuran tingkat keterbacaan skala kualitas udara dan manfaat informasi lingkungan melalui survei partisipatif warga.",
   "deliverable": "Umpan balik publik untuk perluasan jaringan pemantau kota"
  }
 ],
 "SAMIRA_TEAM": [
  {
   "id": 1,
   "name": "Riaz Ramadhan Al Fattah",
   "initials": "RRAF",
   "photoUrl": "assets/team/iot.png",
   "role": "IoT Hardware & Node Engineer",
   "division": "IoT Engineer",
   "affiliation": "Universitas Mulawarman · Sistem Informasi",
   "focus": "Merakit node sensor MQ-135 & DHT22 berbasis mikrokontroler ESP32 serta melakukan kalibrasi pembacaan lapangan."
  },
  {
   "id": 2,
   "name": "Zefri Al Rizqullah",
   "initials": "ZAR",
   "photoUrl": "assets/team/backend.png",
   "role": "Project Leader & Backend Engineering",
   "division": "Backend",
   "affiliation": "Universitas Mulawarman · Sistem Informasi",
   "focus": "Merancang REST API Laravel, panel administrator, integrasi Cloudflare Tunnel, dan pengelolaan basis data MySQL."
  },
  {
   "id": 3,
   "name": "Khairul Ikhsan",
   "initials": "KI",
   "photoUrl": "assets/team/frontend.jpg",
   "role": "Frontend & Data Visualization Developer",
   "division": "Frontend",
   "affiliation": "Universitas Mulawarman · Sistem Informasi",
   "focus": "Membangun antarmuka publik SAMIRA, visualisasi skala kualitas udara Samarinda, grafik filterisasi, dan peta lokasi."
  },
  {
   "id": 4,
   "name": "Rasya Aditya Ramadani",
   "initials": "RAR",
   "photoUrl": "assets/team/jurnal1.jpg",
   "role": "Penyusun Metode & Analisis Lingkungan",
   "division": "Tim Riset & Jurnal",
   "affiliation": "Universitas Mulawarman · Sistem Informasi",
   "focus": "Menyusun metodologi R&D Prototyping, analisis dampak kualitas udara Samarinda, serta keselarasan target SDGs."
  },
  {
   "id": 5,
   "name": "Rifaa Zainul Arifin",
   "initials": "RZA",
   "photoUrl": "assets/team/jurnal2.jpg",
   "role": "Peneliti Pengujian & Validasi Data",
   "division": "Tim Riset & Jurnal",
   "affiliation": "Universitas Mulawarman · Sistem Informasi",
   "focus": "Mengelola uji Black Box, validasi konsistensi pembacaan sensor, serta penyusunan instrumen survei evaluasi warga."
  },
  {
   "id": 6,
   "name": "Yahya Jailani",
   "initials": "YJ",
   "photoUrl": "assets/team/jurnal3.jpeg",
   "role": "Penulis Jurnal & Dokumentasi Ilmiah",
   "division": "Tim Riset & Jurnal",
   "affiliation": "Universitas Mulawarman · Sistem Informasi",
   "focus": "Menyusun manuskrip jurnal ilmiah SAMIRA, dokumentasi teknis penelitian, serta publikasi hasil evaluasi masyarakat."
  }
 ],
 "SDG_GOALS": [
  {
   "number": "SDG 03",
   "title": "Kehidupan Sehat dan Sejahtera",
   "description": "Menyediakan peringatan dini paparan polusi udara dan asap agar warga rentan dapat melindungi kesehatan pernapasan."
  },
  {
   "number": "SDG 11",
   "title": "Kota dan Permukiman Berkelanjutan",
   "description": "Mendukung transformasi Samarinda menjadi Smart & Green City berbasis data pemantauan lingkungan yang terbuka untuk publik."
  },
  {
   "number": "SDG 13",
   "title": "Penanganan Perubahan Iklim",
   "description": "Merekam tren historis kualitas gas udara, suhu, dan kelembapan mikro untuk mendukung mitigasi polusi dan karhutla daerah."
  }
 ],
 "SAMIRA_YOUTUBE_CONFIG": {
  "videoUrl": "https://youtu.be/L-H234R3oGY",
  "channelUrl": "https://youtu.be/L-H234R3oGY",
  "totalDurationLabel": "08:29"
 },
 "VIDEO_DOCUMENTATION_CHAPTERS": [
  {
   "id": "intro",
   "number": "01",
   "timestamp": "00:00",
   "startSeconds": 0,
   "division": "Gambaran Umum",
   "title": "Pengenalan Proyek SAMIRA & Urgensi di Samarinda",
   "description": "Latar belakang pemantauan kualitas udara di Kota Samarinda, arsitektur terbuka, dan identitas Pesut Mahakam.",
   "highlights": [
    "Konteks kualitas udara Mahakam",
    "Akses terbuka untuk warga"
   ]
  },
  {
   "id": "iot-esp32",
   "number": "02",
   "timestamp": "01:15",
   "startSeconds": 75,
   "division": "Divisi IoT (ESP32)",
   "title": "Perakitan Perangkat Keras: ESP32, MQ-135 & DHT22",
   "description": "Koneksi pin sensor MQ-135 dan DHT22 ke mikrokontroler ESP32 serta pembacaan data polutan udara secara real-time.",
   "highlights": [
    "Koneksi GPIO34 & GPIO4 ESP32",
    "Kalibrasi gas, suhu & kelembapan"
   ]
  },
  {
   "id": "backend-tunnel",
   "number": "03",
   "timestamp": "02:45",
   "startSeconds": 165,
   "division": "Divisi Backend",
   "title": "Backend Laravel, MySQL & Cloudflare Tunnel",
   "description": "Alur pengiriman data dari ESP32 melalui jalur Cloudflare Tunnel terenkripsi, server REST API Laravel, dan panel admin.",
   "highlights": [
    "Layanan REST API Laravel",
    "Jalur terenkripsi Cloudflare Tunnel"
   ]
  },
  {
   "id": "frontend-live",
   "number": "04",
   "timestamp": "04:10",
   "startSeconds": 250,
   "division": "Frontend & Evaluasi",
   "title": "Skala Udara, Grafik Tren & Peta Sebaran Samarinda",
   "description": "Tur dasbor publik SAMIRA mulai dari rata-rata skala kualitas udara kota, grafik harian–tahunan, hingga peta lokasi.",
   "highlights": [
    "Skala udara kota real-time",
    "Grafik harian hingga tahunan"
   ]
  }
 ],
 "SURVEY_EVALUATION_PILLARS": [
  {
   "id": "scale",
   "step": "01",
   "title": "Kejelasan Skala Kualitas Udara",
   "questionPreview": "Seberapa mudah warna, simbol kategori (Baik hingga Berbahaya), dan anjuran aktivitas dipahami dalam sekali lihat?",
   "impact": "Membantu menyempurnakan penyajian peringatan dini bagi warga rentan dan keluarga."
  },
  {
   "id": "chart",
   "step": "02",
   "title": "Keterbacaan Grafik & Peta Sebaran",
   "questionPreview": "Apakah grafik tren harian, bulanan, tahunan serta penanda lokasi perangkat di Samarinda sudah informatif dan nyaman digunakan?",
   "impact": "Menjadi acuan tim Frontend dalam meningkatkan kelancaran navigasi di perangkat desktop maupun ponsel."
  },
  {
   "id": "utility",
   "step": "03",
   "title": "Manfaat Informasi bagi Aktivitas Harian",
   "questionPreview": "Sejauh mana informasi kualitas udara real-time SAMIRA membantu keputusan olahraga, perjalanan, dan kewaspadaan kabut asap?",
   "impact": "Menjadi data utama laporan penelitian ilmiah serta rencana penambahan titik pemantauan baru di Samarinda."
  }
 ]
};
