<?php

/*
|--------------------------------------------------------------------------
| Dokumentasi API SAMIRA
|--------------------------------------------------------------------------
| Sumber data halaman /admin/api — mendokumentasikan seluruh endpoint
| yang tersedia bagi perangkat IoT dan aplikasi frontend. Ubah di sini
| bila endpoint API ditambah/diubah, halaman dokumentasi menyesuaikan
| otomatis.
|
| Struktur tiap endpoint:
|   method   → HTTP verb
|   path     → path relatif basis URL
|   query    → contoh string kueri (tampilan, tanpa nilai contoh data)
|   summary  → satu kalimat kegunaan
|   note     → catatan penting (opsional)
|   params   → tabel parameter [nama, tipe & aturan, keterangan]
|   returns  → tabel field respons [field, tipe, keterangan]
|   status   → kode sukses
*/

return [

    'base_note' => 'Seluruh endpoint diakses melalui basis URL backend, mis. ' . env('APP_URL', 'http://127.0.0.1:8000') . '/api',

    'auth' => [
        'title' => 'Autentikasi Perangkat',
        'description' => 'Endpoint pengiriman data (POST) wajib menyertakan dua kredensial: device_code sebagai bagian dari body, dan token perangkat pada header Authorization Bearer. Token diterbitkan dari halaman Perangkat IoT pada panel admin dan hanya ditampilkan sekali — backend menyimpan hash-nya, bukan token aslinya.',
        'headers' => [
            ['Authorization', 'wajib', 'Nilai berformat "Bearer {token}" — token perangkat yang diterbitkan panel admin.'],
            ['Content-Type', 'wajib', 'application/json — seluruh pengiriman dibaca sebagai JSON.'],
            ['Accept', 'disarankan', 'application/json — memastikan respons berupa JSON.'],
        ],
        'rules' => [
            'Token salah atau device_code tidak cocok → respons 401.',
            'Perangkat belum pernah terdaftar → respons 401 (Perangkat tidak ditemukan).',
            'Lebih dari 10 permintaan per menit dari satu alamat IP → respons 429.',
        ],
    ],

    'groups' => [

        [
            'anchor' => 'pengiriman-data',
            'title' => 'Pengiriman Data (Perangkat IoT)',
            'description' => 'Endpoint bagi perangkat sensor untuk mengirim hasil pengukuran. Dibatasi 10 permintaan per menit per alamat IP — atur interval kirim perangkat sekitar satu kali per menit.',
            'endpoints' => [

                [
                    'method' => 'POST',
                    'path' => '/api/sensor-data',
                    'summary' => 'Simpan satu pengukuran baru ke basis data historis.',
                    'params' => [
                        ['device_code', 'string, wajib', 'Kode perangkat terdaftar — sekaligus dipakai untuk autentikasi.'],
                        ['gas_value', 'integer 0–65535, wajib', 'Bacaan mentah sensor gas (nilai ADC).'],
                        ['temperature', 'number −40 s.d. 80, wajib', 'Suhu lingkungan dalam °C.'],
                        ['humidity', 'number 0–100, wajib', 'Kelembapan relatif dalam %.'],
                        ['recorded_at', 'datetime, wajib', 'Waktu pengukuran di sisi perangkat (zona waktu server).'],
                    ],
                    'returns' => [
                        ['success', 'boolean', 'Selalu true bila data tersimpan.'],
                        ['message', 'string', 'Konfirmasi penyimpanan.'],
                        ['data.id', 'integer', 'ID baris pengukuran yang baru dibuat.'],
                        ['data.device_code', 'string', 'Echo kode perangkat pengirim.'],
                        ['data.gas_value', 'integer', 'Nilai gas yang tersimpan.'],
                        ['data.temperature', 'number', 'Suhu yang tersimpan.'],
                        ['data.humidity', 'number', 'Kelembapan yang tersimpan.'],
                        ['data.recorded_at', 'datetime', 'Waktu pengukuran yang tersimpan.'],
                    ],
                    'status' => 201,
                ],
            ],
        ],

        [
            'anchor' => 'pembacaan-data',
            'title' => 'Pembacaan Data (Publik / Frontend)',
            'description' => 'Endpoint GET untuk aplikasi web frontend menampilkan kondisi udara terkini, riwayat, grafik, dan ringkasan statistik. Tanpa autentikasi.',
            'endpoints' => [

                [
                    'method' => 'GET',
                    'path' => '/api/sensor-data/latest',
                    'summary' => 'Pengukuran terbaru dari seluruh jaringan sensor.',
                    'params' => [],
                    'returns' => [
                        ['success', 'boolean', 'Selalu true.'],
                        ['data', 'object | null', 'null bila belum ada data sama sekali.'],
                        ['data.device_code / device_name', 'string', 'Identitas perangkat pengirim terbaru.'],
                        ['data.location', 'string', 'Nama lokasi penempatan perangkat.'],
                        ['data.gas_value / temperature / humidity', 'angka', 'Nilai pengukuran terakhir.'],
                        ['data.recorded_at', 'datetime', 'Waktu pengukuran terakhir.'],
                    ],
                    'status' => 200,
                ],

                [
                    'method' => 'GET',
                    'path' => '/api/sensor-data/history',
                    'query' => '?device_code=&start_date=&end_date=&per_page=',
                    'summary' => 'Riwayat pengukuran terpaginasi, dapat disaring.',
                    'params' => [
                        ['device_code', 'string, opsional', 'Saring satu perangkat tertentu.'],
                        ['start_date', 'Y-m-d, opsional', 'Rentang awal (inklusif).'],
                        ['end_date', 'Y-m-d, opsional', 'Rentang akhir (inklusif, ≥ awal).'],
                        ['per_page', 'integer 1–100, opsional', 'Baris per halaman (bawaan 50).'],
                    ],
                    'returns' => [
                        ['success', 'boolean', 'Selalu true.'],
                        ['data[]', 'array', 'Baris pengukuran terurut terbaru dulu.'],
                        ['data[].gas_value / temperature / humidity', 'angka', 'Nilai pengukuran.'],
                        ['data[].recorded_at', 'datetime', 'Waktu pengukuran.'],
                        ['data[].device', 'object', 'Perangkat + lokasi pengirim (nested).'],
                        ['pagination.current_page / last_page / total', 'angka', 'Info halaman aktif, jumlah halaman, total baris.'],
                    ],
                    'status' => 200,
                ],

                [
                    'method' => 'GET',
                    'path' => '/api/sensor-data/chart',
                    'query' => '?start_date=&end_date=&device_code=',
                    'summary' => 'Data grafik tren — resolusi menyesuaikan rentang tanggal.',
                    'params' => [
                        ['start_date', 'Y-m-d, wajib', 'Tanggal awal rentang.'],
                        ['end_date', 'Y-m-d, wajib', 'Tanggal akhir rentang (≥ awal).'],
                        ['device_code', 'string, opsional', 'Saring satu perangkat.'],
                    ],
                    'note' => 'Rentang 1 hari → data mentah per pengukuran. Rentang 2–31 hari → agregat per jam. Lebih dari 31 hari → agregat per hari (rata-rata berbobot).',
                    'returns' => [
                        ['success', 'boolean', 'Selalu true.'],
                        ['data[].period', 'datetime', 'Awal periode titik data (per pengukuran / per jam / per hari).'],
                        ['data[].gas_avg / gas_min / gas_max', 'angka', 'Rata-rata, minimum, dan maksimum gas pada periode.'],
                        ['data[].temperature_avg / temperature_min / temperature_max', 'angka', 'Statistik suhu pada periode.'],
                        ['data[].humidity_avg / humidity_min / humidity_max', 'angka', 'Statistik kelembapan pada periode.'],
                        ['data[].total_readings', 'integer', 'Jumlah pengukuran yang diringkas.'],
                    ],
                    'status' => 200,
                ],

                [
                    'method' => 'GET',
                    'path' => '/api/sensor-data/summary',
                    'query' => '?start_date=&end_date=&device_code=',
                    'summary' => 'Ringkasan statistik untuk rentang tanggal tertentu.',
                    'params' => [
                        ['start_date', 'Y-m-d, opsional', 'Rentang awal.'],
                        ['end_date', 'Y-m-d, opsional', 'Rentang akhir.'],
                        ['device_code', 'string, opsional', 'Saring satu perangkat.'],
                    ],
                    'returns' => [
                        ['success', 'boolean', 'Selalu true.'],
                        ['data.total_readings', 'integer', 'Jumlah pengukuran dalam rentang.'],
                        ['data.gas_avg / gas_min / gas_max', 'angka', 'Statistik gas keseluruhan rentang.'],
                        ['data.temperature_avg / temperature_min / temperature_max', 'angka', 'Statistik suhu keseluruhan rentang.'],
                        ['data.humidity_avg / humidity_min / humidity_max', 'angka', 'Statistik kelembapan keseluruhan rentang.'],
                    ],
                    'status' => 200,
                ],
            ],
        ],

        [
            'anchor' => 'status-sistem',
            'title' => 'Status Sistem & Titik Pantau',
            'description' => 'Informasi operasional jaringan sensor untuk halaman publik dan dashboard frontend.',
            'endpoints' => [

                [
                    'method' => 'GET',
                    'path' => '/api/system/status',
                    'summary' => 'Status seluruh perangkat (ONLINE / OFFLINE).',
                    'params' => [],
                    'note' => 'Perangkat dianggap ONLINE bila mengirim data dalam 3 menit terakhir — tidak ada sakelar manual; status mengikuti perangkat itu sendiri.',
                    'returns' => [
                        ['success', 'boolean', 'Selalu true.'],
                        ['data[]', 'array', 'Satu entri per perangkat terdaftar.'],
                        ['data[].device_code / device_name', 'string', 'Identitas perangkat.'],
                        ['data[].location', 'string', 'Nama lokasi penempatan.'],
                        ['data[].is_active', 'boolean', 'Status pendaftaran perangkat pada sistem.'],
                        ['data[].status', 'string', 'ONLINE atau OFFLINE.'],
                        ['data[].last_reading', 'datetime | null', 'Waktu pengiriman terakhir.'],
                    ],
                    'status' => 200,
                ],

                [
                    'method' => 'GET',
                    'path' => '/api/locations',
                    'summary' => 'Daftar lokasi pengujian beserta jumlah perangkatnya.',
                    'params' => [],
                    'returns' => [
                        ['success', 'boolean', 'Selalu true.'],
                        ['data[]', 'array', 'Satu entri per lokasi terdaftar.'],
                        ['data[].id', 'integer', 'ID lokasi.'],
                        ['data[].location_name', 'string', 'Nama lokasi pengujian.'],
                        ['data[].address', 'string | null', 'Alamat lengkap.'],
                        ['data[].latitude / longitude', 'string | null', 'Koordinat titik pantau.'],
                        ['data[].description', 'string | null', 'Karakteristik kawasan.'],
                        ['data[].devices_count', 'integer', 'Jumlah perangkat pada lokasi.'],
                    ],
                    'status' => 200,
                ],
            ],
        ],
    ],
];
