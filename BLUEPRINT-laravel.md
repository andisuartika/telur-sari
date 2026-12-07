# Blueprint Laravel: Telur Sari

Acuan utama proyek ini untuk manusia dan agent. Kalau ada konflik antara file ini dan kode, tanyakan dulu, jangan menebak.
Dokumen plan: https://claude.ai/artifact/MPFT1m7ZueBda3xrYcWigF

## 1. Tujuan

Sistem untuk UMKM penjual telur Telur Sari: mencatat pembelian dari supplier, stok per batch (harga modal tiap pembelian berbeda),
penjualan dengan harga sesuai kesepakatan (per butir atau per kerat), pembayaran tunai/transfer/tempo/cicilan,
krat, telur retak, dan laporan laba. Menggantikan pencatatan Excel.

## 2. Keputusan dari pemilik usaha

| Hal | Keputusan |
| --- | --- |
| Pengguna | Owner sendiri. Peran karyawan menyusul |
| Perangkat | PC, tablet atau HP. Diinput sore hari setelah transaksi |
| Internet | Cukup stabil, sistem online |
| Pemilihan batch | Dipilih sendiri, bukan FIFO otomatis |
| Pembelian ke supplier | Selalu lunas (belum ada hutang supplier) |
| "Konsinyasi" | Penjualan tempo, misalnya dibayar 1 minggu kemudian |
| Krat | Kertas dipinjamkan, plastik ditukar (perlu dipastikan tidak terbalik) |
| Telur retak | Mengurangi stok |
| Nota | Opsional, cetak dari HP dengan printer thermal |

## 3. Stack

| Hal | Pilihan |
| --- | --- |
| Framework | Laravel 13, PHP ^8.3 |
| Database | SQLite untuk lokal, MySQL untuk hosting |
| Tampilan | Template admin sendiri (belum ditetapkan). **Tidak memakai Filament.** Pakai hanya template yang lisensinya sah |
| Uang | Integer rupiah, tidak pernah float atau decimal |
| Stok | Integer butir. 1 kerat = 30 butir (`config/telur.php`) |
| Zona waktu | Asia/Makassar |
| Tes | PHPUnit |

## 4. Struktur yang sudah ada

```
app/Enums/        SaleUnit, SaleStatus, PaymentMethod, AdjustmentReason, TrayType
app/Exceptions/   BusinessRuleException (pesannya siap ditampilkan ke pengguna)
app/Models/       EggType, Supplier, Customer, Purchase, Batch, StockAdjustment,
                  Sale, SaleItem, Payment, PaymentAllocation, TrayMovement, Expense
app/Services/     PurchaseService, SaleService, PaymentService, StockService, ReportService
config/telur.php  isi kerat, jatuh tempo default
database/         migration dan DatabaseSeeder (master dari Excel)
tests/Feature/TelurSariTest.php
```

## 5. Skema database

| Tabel | Isi pokok |
| --- | --- |
| egg_types | name, is_active |
| suppliers, customers | name, phone, address |
| purchases | supplier_id, purchased_at, invoice_no, total, voided_at, void_reason |
| batches | purchase_id (kosong = saldo awal), egg_type_id, received_at, eggs_per_tray, qty_in, qty_remaining, price_per_tray, total_cost, cost_remaining, suggested_price_per_tray |
| stock_adjustments | batch_id, adjusted_at, qty (negatif = berkurang), cost, reason, note |
| sales | number, customer_id, sold_at, due_at, total, paid_amount, status, voided_at, void_reason |
| sale_items | sale_id, batch_id, egg_type_id, quantity, unit (tray/egg), eggs_per_tray, total_eggs, unit_price, subtotal, cost |
| payments | customer_id, paid_at, amount, method, voided_at, void_reason |
| payment_allocations | payment_id, sale_id, amount |
| tray_movements | customer_id, sale_id, moved_at, tray_type (paper/plastic), qty_out, qty_in |
| expenses | spent_at, category, amount, note |

## 6. Aturan bisnis (tidak boleh dilanggar)

1. Controller dan tampilan tidak mengubah stok, tagihan, atau status langsung. Selalu lewat `app/Services`.
2. Satu baris penjualan = satu batch. Ambil dari dua batch berarti dua baris.
3. HPP diambil dari sisa modal batch (`cost_remaining`), sehingga saat batch habis tidak ada selisih rupiah.
4. Stok tidak boleh minus. Penjualan gagal berarti tidak ada yang tersimpan (database transaction).
5. Pembayaran tidak boleh melebihi sisa tagihan. Tanpa pilihan nota, nota terlama dilunasi dulu.
6. Jatuh tempo default 7 hari.
7. Transaksi tidak dihapus, tetapi dibatalkan dengan alasan:
   - nota: batalkan pembayarannya dulu, lalu stok dan krat dikembalikan;
   - pembelian: hanya jika stoknya belum terpakai.
8. Saldo awal adalah stok, bukan pembelian.
9. Laba bersih = omzet - HPP - kerugian telur rusak - pengeluaran. Arus kas = uang diterima - pembelian - pengeluaran.

## 7. Pemakaian service

| Pemanggilan | Fungsi |
| --- | --- |
| `PurchaseService::record($header, $lines)` | Pembelian, tiap baris menjadi batch |
| `PurchaseService::openingBalance($line, $date)` | Stok awal |
| `PurchaseService::void($purchase, $reason)` | Batalkan pembelian |
| `SaleService::record($header, $lines, $payment, $trays)` | Nota, DP/lunas, dan krat sekaligus |
| `SaleService::void($sale, $reason)` | Batalkan nota |
| `PaymentService::receive($customerId, $amount, $method, $date, $allocations)` | Terima cicilan atau pelunasan |
| `PaymentService::void($payment, $reason)` | Batalkan pembayaran |
| `StockService::adjust($batch, $qty, $reason, $date, $note)` | Retak, busuk, selisih hitung |
| `ReportService::summary($from, $to)` | Omzet, HPP, laba, arus kas |

## 8. Yang belum dikerjakan

Urutan:

1. Pasang template, layout dasar, login owner.
2. Dashboard: stok per jenis dan per batch, piutang jatuh tempo.
3. Master: jenis telur, supplier, pelanggan.
4. Pembelian dan saldo awal.
5. Penjualan (form cepat, pilih batch, peringatan bila harga di bawah modal) dan pembayaran.
6. Krat dan penyesuaian stok.
7. Pengeluaran, laporan harian/bulanan, export Excel/PDF.
8. Cetak nota thermal (opsional), diuji dengan HP dan printer milik owner.

Controller, route, dan FormRequest belum ada sama sekali.

## 9. Menjalankan

Lihat `README.md`.

## 10. Status tes

11 tes di `tests/Feature/TelurSariTest.php` lulus (PHP 8.3, memakai `vendor` pinjaman dari proyek lain).
Belum dijalankan setelah `composer install` di Mac. Jalankan `php artisan test` sebagai langkah pertama.
