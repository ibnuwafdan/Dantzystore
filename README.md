# Dantzy Store — Sistem Top Up Game (Laravel)

Platform web top up game otomatis berbasis **Laravel, Blade, dan Tailwind CSS** dengan alur transaksi *end-to-end*: katalog & pencarian game, cek nickname otomatis, *guest checkout*, mode akun pembeli (deposit & pembayaran saldo), verifikasi *callback* berbasis HMAC + idempotensi antrean, notifikasi WhatsApp melalui adapter, serta dashboard pengelola dan pelaporan keuangan.

## Fitur Utama

- **Storefront Pembeli:** Katalog game populer, filter kategori, tema terang/gelap, halaman produk 4 langkah, kalkulator estimasi harga, halaman cek status invoice otomatis, leaderboard pembeli, dan ulasan terverifikasi.
- **Mode Pembeli (Member):** Registrasi & login (`/masuk`, `/daftar`), tingkatan harga member (*Public*, *Reseller*, *VIP*), deposit saldo dompet, riwayat mutasi saldo, dan pembayaran instan menggunakan saldo akun.
- **Keandalan Transaksi & Keamanan:**
  - Validasi *signature* HMAC & IP *whitelist* pada endpoint callback pembayaran.
  - Idempotensi berbasis `event_key` unik dan *row-level locking* (`lockForUpdate`) untuk mencegah pengiriman ganda.
  - Antrean pengiriman supplier (*Queue Job*) dengan mekanisme *retry* untuk galat jaringan, serta *scheduler* untuk kedaluwarsa invoice dan pemantauan status `Diproses`.
  - *Rate limiting* pada cek nickname, pembuatan transaksi, dan percobaan login pengelola.
- **Dashboard Pengelola:** Ringkasan omzet & profit harian, peringatan saldo supplier menipis, pengaturan margin produk (satuan maupun massal), monitoring transaksi (*retry* & *refund* terkontrol), laporan harian dengan ekspor CSV, CMS banner & metode bayar, serta *audit log*.

## Arsitektur Sistem

```
Browser Pembeli ─▶ Web Publik (Blade + Tailwind CSS) ──┐
Browser Admin   ─▶ Panel Pengelola (Produk, Laporan) ──┼─▶ MySQL / SQLite
                                                       │
Callback Gateway (HMAC + IP Whitelist) ────────────────┤
   └─▶ TransactionService (Row Lock + event_key) ──────┼─▶ Queue Worker (ProcessSupplierOrderJob)
                                                       │      └─▶ SupplierGatewayInterface
Scheduler (Cron)                                       │
   ├─▶ transactions:expire (batas waktu invoice)       │
   └─▶ transactions:poll-pending (polling Diproses)    └─▶ WhatsappGatewayInterface
```

## Cara Menjalankan Secara Lokal

1. Pastikan PHP 8.2+, Composer, dan Node.js sudah terpasang.
2. Instal dependensi backend dan frontend:
   ```bash
   composer install
   npm install && npm run build
   ```
3. Salin `.env.example` menjadi `.env`, buat *application key*, lalu atur konfigurasi lokal Anda (`SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`, `PAYMENT_CALLBACK_SECRET`, `SUPPLIER_CALLBACK_SECRET`):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Jalankan migrasi dan *seeder* awal:
   ```bash
   php artisan migrate --seed
   ```
5. Jalankan server pengembangan (serta *queue worker* dan *scheduler* bila diperlukan):
   ```bash
   php artisan serve
   php artisan queue:work
   php artisan schedule:work
   ```
6. Buka `http://127.0.0.1:8000` di browser.

## Catatan Keamanan & Privasi

- File `.env`, database SQLite lokal (`database/*.sqlite*`), file log, serta kunci privat dikecualikan dari repositori melalui [.gitignore](.gitignore) dan [database/.gitignore](database/.gitignore).
- Kredensial pengelola dan *secret key* gateway **tidak disimpan** di kode sumber maupun dokumentasi publik; seluruh nilai sensitif dikonfigurasi melalui environment variable `.env`.

## Menjalankan Tes Otomatis

```bash
php artisan test
```
