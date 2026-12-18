# Kawan Mobil (Laravel)

> **"Kenali Mobilnya. Pahami Risikonya. Baru Beli."**

**Kawan Mobil** adalah web application pendamping keputusan membeli mobil bekas di Indonesia, dibangun dengan **Laravel 13 + Blade + Tailwind CSS v4 + Vite**.

## Fitur Utama

1. **Car Discovery (`/mobil`)** — Pencarian dan penyaringan berdasarkan merek, jenis bodi, tahun, rentang harga (dengan validasi `min > maks`), serta transmisi, lengkap dengan saran pelonggaran filter saat hasil kosong.
2. **Car Insight (`/mobil/{slug}`)** — Analisis mendalam 5 bagian (`01 Ringkasan`, `02 Plus & Minus`, `03 Penyakit Umum`, `04 Biaya Kepemilikan` dengan kalkulator jarak tempuh bulanan, `05 Kesimpulan`), pemilih varian, popover istilah teknis (`<x-term>`), dan penanda status data (`<x-data-tag>`).
3. **Car Comparison (`/bandingkan`)** — Perbandingan berdampingan maksimal 3 mobil dengan Compare Tray melayang, sorotan baris otomatis sesuai prioritas kebutuhan, dan kesimpulan kontekstual.
4. **Kawan AI (`/tanya` & `/api/tanya`)** — Konsultan otomotif dengan **Mode Demo** deterministik langsung tanpa API key, serta dukungan opsional **Google Gemini** atau **OpenAI** di sisi server.
5. **Inspection Checklist (`/checklist` & `/checklist/{slug}`)** — Checklist mandiri 9 kategori dengan penyisipan otomatis poin penyakit umum model terkait, penyimpanan multi-sesi di `localStorage`, dan ringkasan siap salin/bagikan.
6. **Tersimpan (`/tersimpan`)** & **Metodologi Data (`/metodologi`)**.

## Menjalankan Proyek Secara Lokal

```bash
composer install
npm install
npm run build
php artisan serve
```

Atau gunakan Laravel + Laragon langsung lewat virtual host `http://kawan-mobil.test`.

### Konfigurasi AI Eksternal (Opsional)

Edit `.env`:

```env
AI_PROVIDER=gemini
GEMINI_API_KEY=isi_api_key_anda
# atau OPENAI_API_KEY=isi_api_key_anda
```

Jika dikosongkan, Kawan AI otomatis berjalan dalam **Mode Demo** menggunakan katalog terkurasi lokal di `resources/data/`.

### Menjalankan Test

```bash
php artisan test
```
