/* Klasifikasi kualitas udara — ambang sinkron dengan tabel `settings` backend (100 / 300 / 500). */
export const TH = { moderate: 100, unhealthy: 300, dangerous: 500, scaleMax: 600 };
export const BANDS = [
  { key: 'Baik', min: 0, max: 99, range: '0 – 99', symbol: '●', accent: '#3E8E7E', arc: '#A9CDB8',
    advice: 'Kualitas udara Kota Samarinda berada pada tingkat bersih dan aman bagi kesehatan pernapasan warga.',
    activity: 'Aman dan ideal untuk aktivitas luar ruang di ruang publik serta kawasan tepian sungai.' },
  { key: 'Sedang', min: 100, max: 299, range: '100 – 299', symbol: '◆', accent: '#B67B3E', arc: '#C4A68A',
    advice: 'Kualitas udara dapat diterima; kelompok sangat sensitif sebaiknya memperhatikan keluhan pernapasan ringan.',
    activity: 'Aktivitas luar ruangan tetap dapat dilakukan dengan tetap memantau pembaruan berkala.' },
  { key: 'Tidak Sehat', min: 300, max: 499, range: '300 – 499', symbol: '■', accent: '#B44D38', arc: '#DC806C',
    advice: 'Paparan polutan meningkat dan berisiko menimbulkan iritasi saluran napas bagi anak, lansia, dan masyarakat umum.',
    activity: 'Gunakan masker pelindung saat beraktivitas di jalan raya serta kurangi olahraga luar ruang.' },
  { key: 'Berbahaya', min: 500, max: Infinity, range: '500+', symbol: '✖', accent: '#8A2E1E', arc: '#B44D38',
    advice: 'Peringatan dini: konsentrasi gas pencemar sangat tinggi dan berbahaya bagi sistem pernapasan dan kardiovaskular.',
    activity: 'Hindari seluruh aktivitas luar ruang, tutup ventilasi terbuka, dan ikuti imbauan resmi DLH/BPBD Samarinda.' },
];
export const classify = (gas) => {
  const g = Number.isFinite(gas) ? Math.max(0, Math.round(gas)) : 0;
  return BANDS.find((b) => g >= b.min && g <= b.max) || BANDS[3];
};
/* Gas mentah MQ-135 -> indeks ISPU (0–50 / 51–100 / 101–200 / 201+). */
export function aqi(gas) {
  const g = Number.isFinite(gas) ? Math.max(0, gas) : 0;
  if (g < TH.moderate) return Math.round((g / TH.moderate) * 50);
  if (g < TH.unhealthy) return Math.round(51 + ((g - TH.moderate) / (TH.unhealthy - TH.moderate)) * 49);
  if (g < TH.dangerous) return Math.round(101 + ((g - TH.unhealthy) / (TH.dangerous - TH.unhealthy)) * 99);
  return Math.round(201 + (g - TH.dangerous) * 0.5);
};
export const ppm = (gas) => Math.round(380 + Math.max(0, gas) * 2.8);
export const frac = (gas) => Math.max(0, Math.min(1, gas / TH.scaleMax));
