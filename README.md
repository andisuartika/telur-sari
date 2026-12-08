# Telur Sari

Sistem penjualan telur: stok per batch pembelian, penjualan (tunai, transfer, tempo, cicilan),
catatan krat, telur retak, dan laporan laba.

## Menjalankan pertama kali

```bash
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d --wait   # MySQL 8.4 di Docker (database telur_sari dibuat otomatis)
php artisan migrate --seed
php artisan test
php artisan owner:buat email@anda.com --name="Nama Anda"   # buat akun pemilik (kata sandi ditanyakan)
npm install && npm run build
php artisan serve
```

Database memakai MySQL di Docker (`compose.yaml`; data tersimpan di volume `mysql_data`, hentikan dengan `docker compose down`). Atur `DB_*` di `.env` (bawaan: root tanpa kata sandi, database `telur_sari`). Tes otomatis tetap memakai SQLite in-memory.

## Status

- [x] Migration, model, service, seeder (master dari Excel), tes alur utama
- [x] Layout, login, dashboard (stok, piutang, grafik)
- [x] Master produk (satuan dinamis), supplier, pelanggan
- [x] Peran dan izin dinamis (RBAC), kelola pengguna
- [x] Pembelian, saldo awal, detail supplier
- [x] Penjualan, pembayaran pelanggan, detail pelanggan
- [x] Krat (di nota dan di luar nota), stok per batch, penyesuaian stok
- [x] Pengeluaran, laporan laba rugi dan arus kas, export Excel dan cetak/PDF
- [x] Struk thermal 58/80 mm untuk nota dan kwitansi pembayaran (cetak browser atau RawBT)
- [x] Ubah nota penjualan
- [x] Tagihan: umur piutang dan pengingat lewat WhatsApp

## Aturan penting

- Uang disimpan sebagai rupiah bulat, stok dalam satuan dasar produk (telur: butir, 1 kerat = 30 butir). Satuan dan isi kemasan diatur per produk.
- Satu baris penjualan = satu batch. Ambil dari dua batch berarti dua baris.
- Layar tidak boleh mengubah stok atau tagihan langsung. Selalu lewat `app/Services`:
  `PurchaseService`, `SaleService`, `PaymentService`, `StockService`, `TrayService`, `ExpenseService`, `ReportService`, `ReceiptService`.
- Pelanggaran aturan usaha dilempar sebagai `BusinessRuleException` (pesannya siap ditampilkan).
- Transaksi tidak dihapus, tetapi dibatalkan (`void`).
