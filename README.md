# AYE Bouquet & Gift Pati

Aplikasi web katalog publik dan sistem manajemen toko buket (pesanan, stok bahan baku, produk, kategori, diskon & promo, pengumuman toko, keuangan kas, kelola user, serta rekomendasi AI budget) untuk **AYE Bouquet & Gift — Wedarijaksa, Pati**.

## Prasyarat

* PHP `^8.3` (ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`)
* Composer
* Laravel Herd / Laragon / PHP built-in server (`php artisan serve`)

## Cara Menjalankan Proyek Setelah `git clone`

1. **Masuk ke folder proyek & install dependensi PHP:**
   ```bash
   cd aye-bouquet
   composer install
   ```

2. **Buat file konfigurasi `.env` & generate application key:**
   ```bash
   # Windows (Command Prompt)
   copy .env.example .env

   # macOS / Linux / Git Bash
   cp .env.example .env

   php artisan key:generate
   ```

3. **Buat file database SQLite kosong:**
   ```bash
   # Windows (Command Prompt)
   type nul > database\database.sqlite

   # Windows (PowerShell)
   New-Item -ItemType File -Path database/database.sqlite -Force

   # macOS / Linux / Git Bash
   touch database/database.sqlite
   ```

4. **Jalankan migrasi & seeder data awal (kategori, produk contoh, akun login):**
   ```bash
   php artisan migrate --seed
   ```

5. **Hubungkan folder `storage` ke `public` agar foto produk tampil:**
   ```bash
   php artisan storage:link
   ```

6. **Jalankan aplikasi:**
   * Jika memakai **Laravel Herd**: taruh folder `aye-bouquet` di folder `Herd`, lalu buka `http://aye-bouquet.test`.
   * Jika tanpa Herd: jalankan `php artisan serve`, lalu buka `http://127.0.0.1:8000`.

## Akun Login Bawaan (`/login`)

Setelah menjalankan `php artisan migrate --seed`, Anda dapat login untuk menguji seluruh fitur admin:

| Peran | Username | Email | Password |
|---|---|---|---|
| **Owner** | `yosy` | `owner@ayebouquet.com` | `password` |
| **Karyawan** | `siti` | `siti@ayebouquet.com` | `password` |

## Catatan Tambahan

* **Fitur AI (Rekomendasi Budget & Deskripsi Produk)**: Untuk memakai API Groq secara live, isi `GROQ_API_KEY=` di file `.env` (minta kunci API dari owner secara terpisah, jangan di-commit ke GitHub). Jika kosong, fitur tetap berjalan dengan fallback.
* **Menjalankan Automated Test**:
  ```bash
  php artisan test
  ```
