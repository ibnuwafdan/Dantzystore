# Dantzy Store — Sistem Top Up Game (Laravel Sandbox)

Situs top up game otomatis dengan alur transaksi end-to-end (guest checkout, cek nickname, payment gateway sandbox, idempotensi callback, antrean supplier H2H, notifikasi WhatsApp log/mock, dan dashboard admin). Seluruh layanan eksternal berjalan pada **Mode Demo (`APP_MODE=demo`)** tanpa transaksi uang sungguhan.

## Arsitektur Sistem

```
Browser Pembeli ─▶ Web Publik (Blade + Tailwind CSS) ──┐
Browser Admin   ─▶ Panel Admin (Produk, Laporan, CMS) ─┼─▶ MySQL / SQLite
                                                       │
Callback Gateway (HMAC + IP Whitelist) ────────────────┤
   └─▶ TransactionService (Row Lock + event_key) ──────┼─▶ Queue Worker (ProcessSupplierOrderJob)
                                                       │      └─▶ SupplierGatewayInterface (Sandbox)
Scheduler (Cron)                                       │
   ├─▶ transactions:expire (kedaluwarsa 60 menit)      │
   └─▶ transactions:poll-pending (polling Diproses)    └─▶ WhatsappGatewayInterface (Log Driver)
```

## Cara Menjalankan Secara Lokal

1. Pastikan PHP 8.2+, Composer, dan Node.js sudah terpasang.
2. Salin `.env.example` atau gunakan `.env` yang sudah tersedia (`APP_MODE=demo`, `DB_CONNECTION=sqlite`).
3. Jalankan migrasi dan seeder data demo:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Build aset frontend:
   ```bash
   npm install && npm run build
   ```
5. Jalankan server lokal (dan opsional queue worker / scheduler):
   ```bash
   php artisan serve
   php artisan queue:work
   php artisan schedule:work
   ```
6. Buka `http://127.0.0.1:8000` di browser.

## Kredensial Admin Demo

- **URL:** `/admin`
- **Super Admin:** `admin@dantzystore.test` / `password`
- **Operator:** `operator@dantzystore.test` / `password`

## Skenario Demo & Pengujian

1. **Top Up Pembeli Tamu:** Pilih *Mobile Legends* di beranda → masukkan ID `12345678` Zone `2024` (nickname muncul otomatis) → pilih nominal & metode QRIS → isi WhatsApp `081234567890` → **Beli Sekarang**.
2. **Simulasi Pembayaran & Callback:** Klik **Simulasikan Pembayaran di Simulator** pada halaman invoice (atau buka `/simulator`), lalu jalankan skenario:
   - *Pembayaran Valid → Supplier Sukses*
   - *Kirim Callback Ganda (Uji Idempotensi)* — memastikan 0 pengiriman ganda
   - *Kirim Callback Signature Salah* — ditolak dengan HTTP 403 dan tercatat
   - *Pembayaran Valid → Supplier Pending* — status menjadi `Diproses`, tidak auto-refund
3. **Skenario ID Khusus Sandbox:**
   - ID berakhiran `999` → memicu respons supplier `Pending` (`Diproses`).
   - ID berakhiran `000` → memicu respons supplier `Gagal` (dapat di-retry atau di-refund oleh admin).
   - ID `invalid` / `00000` → gagal cek nickname dan tombol beli tetap nonaktif.

## Menjalankan Tes Otomatis

```bash
php artisan test
```
