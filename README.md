# Telur Sari

Sistem penjualan telur: stok per batch pembelian, penjualan (tunai, transfer, tempo, cicilan),
catatan krat, telur retak, dan laporan laba.

## Menjalankan pertama kali

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan test
php artisan tinker   # buat akun pemilik (halaman login menyusul bersama template)
php artisan serve
```

Tampilan admin menyusul memakai template sendiri.

Database lokal memakai SQLite. Untuk hosting, ganti `DB_*` di `.env` ke MySQL.

## Status

- [x] Migration, model, service, seeder (master dari Excel), tes alur utama
- [ ] Layar admin (template sendiri): master, pembelian, penjualan, pembayaran, krat, penyesuaian stok, laporan
- [ ] Cetak nota thermal (opsional)
- [ ] Login pemilik

## Aturan penting

- Uang disimpan sebagai rupiah bulat, stok dalam butir. 1 kerat = 30 butir (`EGGS_PER_TRAY`).
- Satu baris penjualan = satu batch. Ambil dari dua batch berarti dua baris.
- Layar tidak boleh mengubah stok atau tagihan langsung. Selalu lewat `app/Services`:
  `PurchaseService`, `SaleService`, `PaymentService`, `StockService`, `ReportService`.
- Pelanggaran aturan usaha dilempar sebagai `BusinessRuleException` (pesannya siap ditampilkan).
- Transaksi tidak dihapus, tetapi dibatalkan (`void`).
