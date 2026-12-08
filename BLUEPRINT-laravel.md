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
| Pengguna | Owner, plus peran lain yang dibuat sendiri dari layar (RBAC dinamis, lihat bagian 6a) |
| Produk | Awalnya telur saja. Sekarang dinamis: tiap produk punya satuan dasar, satuan kemasan, dan isi per kemasan (keputusan 7 Des 2026) |
| Perangkat | PC, tablet atau HP. Diinput sore hari setelah transaksi |
| Internet | Cukup stabil, sistem online |
| Pemilihan batch | Dipilih sendiri, bukan FIFO otomatis |
| Pembelian ke supplier | Tunai, transfer (langsung lunas), atau kredit (hutang ke supplier, dibayar sebagian/lunas belakangan). Diubah 7 Des 2026 |
| "Konsinyasi" | Penjualan tempo, misalnya dibayar 1 minggu kemudian |
| Krat | Kertas dipinjamkan, plastik ditukar (perlu dipastikan tidak terbalik) |
| Telur retak | Mengurangi stok |
| Nota | Opsional, cetak dari HP dengan printer thermal |

## 3. Stack

| Hal | Pilihan |
| --- | --- |
| Framework | Laravel 13, PHP ^8.3 |
| Database | SQLite untuk lokal, MySQL untuk hosting |
| Tampilan | Template admin Techwind (Tailwind). **Tidak memakai Filament.** Pakai hanya template yang lisensinya sah |
| Uang | Integer rupiah, tidak pernah float atau decimal |
| Stok | Integer dalam satuan dasar produk (telur: butir; beras: kg). Isi per kemasan diatur per produk (telur: 1 kerat = 30 butir) dan disalin ke tiap batch/nota |
| Zona waktu | Asia/Makassar |
| Tes | PHPUnit |

## 4. Struktur yang sudah ada

```
app/Enums/        SaleUnit, SaleStatus, PaymentMethod, AdjustmentReason, TrayType
app/Exceptions/   BusinessRuleException (pesannya siap ditampilkan ke pengguna)
app/Models/       Product, Role, Supplier, Customer, Purchase, Batch, StockAdjustment,
                  Sale, SaleItem, Payment, PaymentAllocation, TrayMovement, Expense
app/Services/     PurchaseService, SaleService, PaymentService, StockService, ReportService, DashboardService (baca saja)
app/Support/      Format (rupiah, stok), Permissions (daftar izin), Menu (sidebar + halaman awal)
config/telur.php  jatuh tempo default
database/         migration dan DatabaseSeeder (master dari Excel)
tests/Feature/TelurSariTest.php
```

## 5. Skema database

| Tabel | Isi pokok |
| --- | --- |
| products | name, unit (satuan dasar), pack_unit (kemasan), units_per_pack, is_active |
| units | name (unik), is_active. Master satuan, bawaan hanya butir dan kerat; produk memilih satuan dasar dan kemasan dari sini (nama disimpan sebagai teks, ganti nama ikut memperbarui produk) |
| roles | name, description, is_owner, permissions (JSON daftar izin) |
| users | + role_id, is_active |
| customers | name, phone, address, latitude, longitude (titik peta), contact_name (PIC), whatsapp, customer_type (jenis, dari config `telur.customer_types`), payment_term_days (kosong = ikut default), credit_limit (batas piutang Rp, kosong = tanpa batas), is_active, notes |
| suppliers | name, phone, address, latitude, longitude (titik peta), contact_name (PIC), whatsapp, payment_term_days (kosong = tunai), bank_name, bank_account_no, bank_account_name, is_active, notes |
| purchases | supplier_id, purchased_at, invoice_no, total, payment_method (cash/transfer/credit), due_at (kredit), paid_amount, voided_at, void_reason |
| purchase_payments | purchase_id, paid_at, amount, method (cash/transfer), note, voided_at, void_reason. Hanya untuk cicilan pembelian kredit |
| batches | purchase_id (kosong = saldo awal), product_id, received_at, units_per_pack, qty_in, qty_remaining, price_per_pack, total_cost, cost_remaining, suggested_price_per_pack |
| stock_adjustments | batch_id, adjusted_at, qty (negatif = berkurang), cost, reason, note |
| sales | number, customer_id, sold_at, due_at, total, paid_amount, status, voided_at, void_reason |
| sale_items | sale_id, batch_id, product_id, quantity, unit (pack/base), units_per_pack, total_units, unit_price, subtotal, cost |
| payments | customer_id, paid_at, amount, method, voided_at, void_reason |
| payment_allocations | payment_id, sale_id, amount |
| tray_movements | customer_id, sale_id, moved_at, tray_type (paper/plastic), qty_out, qty_in |
| expenses | spent_at, category, amount, method (cash/transfer), note, voided_at, void_reason |

## 6. Aturan bisnis (tidak boleh dilanggar)

1. Controller dan tampilan tidak mengubah stok, tagihan, atau status langsung. Selalu lewat `app/Services`.
2. Satu baris penjualan = satu batch. Ambil dari dua batch berarti dua baris.
3. HPP diambil dari sisa modal batch (`cost_remaining`), sehingga saat batch habis tidak ada selisih rupiah.
4. Stok tidak boleh minus. Penjualan gagal berarti tidak ada yang tersimpan (database transaction).
5. Pembayaran tidak boleh melebihi sisa tagihan. Tanpa pilihan nota, nota terlama dilunasi dulu.
6. Jatuh tempo default 7 hari.
7. Transaksi tidak dihapus, tetapi dibatalkan dengan alasan:
   - nota: batalkan pembayarannya dulu, lalu stok dan krat dikembalikan;
   - pembelian: hanya jika stoknya belum terpakai dan (bila kredit) tidak ada cicilan aktif;
   - pembelian bisa diubah (izin `purchases.edit`): info nota selalu, barang/jumlah/harga hanya selama stoknya belum terpakai (batch diperbarui di tempat lewat `PurchaseService::update`).
8. Saldo awal adalah stok, bukan pembelian.
9. Laba bersih = omzet - HPP - kerugian telur rusak - pengeluaran. Arus kas = uang diterima - uang keluar untuk pembelian (tunai/transfer saat beli + cicilan hutang yang dibayar) - pengeluaran.

## 6a. RBAC dinamis

- Peran dibuat dan diatur dari layar (`/pengaturan/roles`), pengguna diberi satu peran (`/pengaturan/users`).
- Daftar izin didefinisikan di `app/Support/Permissions.php` (modul + aksi, mis. `sales.create`). Menambah modul baru = tambah barisnya di sana, lalu centang di peran yang berhak. Izin dijaga lewat `can:` di rute dan `@can` di tampilan.
- Izin aksi otomatis menyertakan `*.view` modulnya.
- Peran **Owner** (`is_owner`) selalu punya semua izin, termasuk izin baru, tidak bisa diubah atau dihapus. Harus selalu ada minimal satu pemilik aktif. Akun tidak bisa menonaktifkan diri sendiri.
- Akun nonaktif tidak bisa masuk dan sesi lamanya langsung ditolak.
- Menu sidebar dan halaman awal dihitung dari izin (`app/Support/Menu.php`). Menu baru ditambahkan di file itu.

## 6b. Konvensi UI form

- Tabel data: cari, urut naik/turun, kotak centang + aksi massal, halaman. Form tambah/ubah di modal.
- Select: semua select berupa dropdown berpencarian, berapa pun jumlah opsinya (`partials/select.blade.php`, `combobox.js`), dan bisa menambah opsi baru. Select baru wajib lewat partial ini (atau diberi `data-combobox`). Opsi baru dibuat di server (`create` = alamat POST, mis. satuan, peran) atau hanya berupa teks (`create` = `local`, mis. jenis pelanggan).

## 7. Pemakaian service

| Pemanggilan | Fungsi |
| --- | --- |
| `PurchaseService::record($header, $lines)` | Pembelian, tiap baris menjadi batch |
| `PurchaseService::openingBalance($line, $date)` | Stok awal |
| `PurchaseService::void($purchase, $reason)` | Batalkan pembelian (kredit yang sudah dicicil: batalkan pembayarannya dulu) |
| `PurchaseService::update($purchase, $header, $lines)` | Ubah pembelian (barang hanya bila stok belum terpakai) |
| `PurchaseService::pay($purchase, $amount, $method, $date, $note)` | Bayar hutang pembelian kredit |
| `PurchaseService::voidPayment($payment, $reason)` | Batalkan satu cicilan |
| `SaleService::record($header, $lines, $payment, $trays)` | Nota, DP/lunas, dan krat sekaligus |
| `SaleService::update($sale, $header, $lines, $trays)` | Ubah nota (stok dikembalikan lalu diambil lagi; pembayaran tidak diubah) |
| `SaleService::void($sale, $reason)` | Batalkan nota |
| `PaymentService::receive($customerId, $amount, $method, $date, $allocations)` | Terima cicilan atau pelunasan |
| `PaymentService::void($payment, $reason)` | Batalkan pembayaran |
| `StockService::adjust($batch, $qty, $reason, $date, $note)` | Rusak/retak, busuk, selisih hitung |
| `TrayService::record($customerId, $type, $out, $in, $date, $note)` | Krat keluar/kembali (juga dipakai `SaleService`) |
| `ReportService::summary($from, $to)` | Omzet, HPP, laba, arus kas |
| `ReportService::periods($from, $to, $group)` | Angka yang sama per hari/bulan |
| `ExpenseService::record/update/void` | Pengeluaran (dibatalkan, bukan dihapus) |
| `ReceiptService::sale($sale, $paper)` / `payment($payment, $paper)` | Struk thermal 58/80 mm (`ThermalReceipt`: teks, ESC/POS, tautan RawBT) |

## 8. Yang belum dikerjakan

Urutan:

Selesai: (1) template, layout, login; (2) dashboard; (3) master produk, supplier, pelanggan; produk dinamis; RBAC dinamis; (4) pembelian (tunai/transfer/kredit dengan hutang supplier), saldo awal, dan detail supplier; (5) penjualan, pembayaran pelanggan, dan detail pelanggan; (6) krat, stok per batch, kartu stok, dan penyesuaian stok; (7) pengeluaran, laporan, export Excel dan cetak/PDF; (8) struk thermal. Sesudahnya: semua alert jadi toast SweetAlert2 di pojok kanan (`window.toast(icon, pesan)`, flash session otomatis), pesan validasi bahasa Indonesia (`lang/id`), ubah nota penjualan, dan halaman `/tagihan` (piutang per pelanggan, umur piutang belum jatuh tempo/1–7/8–30/>30 hari, filter dan urut, tombol terima pembayaran, pengingat WhatsApp berisi daftar nota dan rekening; tiap pengingat dicatat di tabel `payment_reminders` lewat izin `payments.remind`, dihitung oleh `App\Support\Receivables`; tombol yang sama di detail pelanggan).

Berikutnya:

4. ~~Pembelian dan saldo awal~~ (selesai): `/pembelian` (daftar dengan cari, filter status/tanggal, urut; form banyak barang; detail; batalkan dengan alasan), `/saldo-awal` (stok awal, bukan pembelian), dan halaman detail supplier `/master/suppliers/{id}` (profil, peta, statistik, riwayat pembelian). Saldo awal belum bisa dikoreksi di sini; koreksi lewat penyesuaian stok (tahap 6). Pelanggan nanti sama: halaman detail dengan riwayat penjualan dan pembayaran (tahap 5). `credit_limit` dan `payment_term_days` pelanggan baru dipakai (peringatan batas piutang, jatuh tempo bawaan) saat form penjualan dibuat. `payment_term_days` supplier dipakai sebagai jatuh tempo bawaan pembelian kredit (kosong = `telur.default_due_days`).
5. ~~Penjualan dan pembayaran~~ (selesai): `/penjualan` (daftar dengan cari, filter status/tanggal, urut; form banyak baris di modal dengan pilihan batch, jual per kemasan atau satuan, peringatan harga di bawah modal dan stok kurang, DP/lunas langsung; detail dengan laba per baris; invoice A4 siap cetak/PDF di `/penjualan/{id}/invoice` dengan identitas usaha dari `telur.business` (env `BUSINESS_*`) dan ringkasan ke WhatsApp pelanggan; batalkan dengan alasan), `/pembayaran` (daftar, terima pembayaran untuk satu nota atau melunasi nota terlama dulu, batalkan), dan halaman detail pelanggan `/master/customers/{id}` (profil, peta, piutang dan batas piutang, riwayat nota dan pembayaran). Batas piutang pelanggan hanya peringatan di form, tidak memblokir. Nota bisa diubah (izin `sales.edit`, `SaleService::update`): stok baris lama dikembalikan lalu diambil lagi, krat nota dicatat ulang, nomor nota tetap; pelanggan hanya bisa diganti selama belum ada pembayaran, total baru tidak boleh di bawah yang sudah dibayar, dan tanggal jual tidak boleh sesudah pembayaran pertama.
6. ~~Krat dan penyesuaian stok~~ (selesai): krat di form penjualan (kertas/plastik, dibawa dan diterima kembali, saldo pelanggan sebelum/sesudah, peringatan bila tertukar), `/krat` (saldo per pelanggan dan riwayat, catat krat di luar nota termasuk saldo awal krat, izin `stock.trays`), kartu krat di detail pelanggan, nota, dan invoice; `/stok` (stok per produk dan per batch: masuk, terjual, disesuaikan, sisa, nilai sisa); `/stok/kartu` (kartu stok per produk atau per batch: gerak masuk/keluar dari pembelian, saldo awal, penjualan, dan penyesuaian dengan saldo berjalan, saldo awal/akhir periode; dihitung oleh `App\Support\StockLedger`, tanpa tabel baru); `/stok/penyesuaian` (retak/pecah, busuk, selisih hitung fisik kurang/lebih, per satuan atau kemasan, pratinjau stok dan nilai kerugian). Saldo krat pelanggan tidak boleh minus (`TrayService`). Penyesuaian dan catatan krat belum bisa dibatalkan: koreksi dengan catatan kebalikannya.
7. ~~Pengeluaran, laporan, export~~ (selesai): `/pengeluaran` (catat/ubah di modal, kategori dari `telur.expense_categories` atau ketik baru, tunai/transfer, batalkan dengan alasan; filter kategori, status, tanggal), `/laporan` (pilihan cepat hari ini/minggu/bulan/bulan lalu/tahun atau tanggal bebas, harian/bulanan; laba rugi, arus kas, posisi piutang/hutang/nilai stok, grafik, rincian per hari/bulan, per produk, per kategori pengeluaran, pelanggan teratas), export Excel `/laporan/excel` (6 sheet: ringkasan, per hari/bulan, per produk, pelanggan, nota penjualan, pengeluaran; ditulis `App\Support\XlsxWriter` tanpa paket tambahan) dan versi cetak A4 `/laporan/cetak` (simpan sebagai PDF dari dialog cetak browser). Migrasi `2026_12_13_000001_add_void_to_expenses` menambah `method`, `voided_at`, `void_reason`.
8. ~~Cetak nota thermal~~ (selesai): struk nota `/penjualan/{id}/struk` dan kwitansi pembayaran `/pembayaran/{id}/struk`, kertas 58 atau 80 mm (bawaan env `RECEIPT_PAPER`, pilihan terakhir diingat per perangkat). Cetak lewat dialog cetak browser atau tombol RawBT (Android + printer Bluetooth, perintah ESC/POS). Teks hanya ASCII karena printer murah tidak kenal huruf lain. Masih perlu diuji dengan HP dan printer milik owner.

Controller, route, dan FormRequest sudah ada untuk semua modul (tahap 1–8).

Catatan krat: pelacakan krat (kertas/plastik) masih spesifik telur (`TrayType`) dan tidak terikat produk. Kalau nanti produk non-telur perlu wadah yang dipinjamkan, jadikan pengaturan per produk.

## 9. Menjalankan

Lihat `README.md`.

## 10. Status tes

214 tes lulus (`php artisan test`): alur utama (`TelurSariTest`), login, dashboard, master, produk non-telur, RBAC, master satuan, tabel data, supplier, pelanggan, dropdown pilihan, pembelian dan saldo awal, penjualan dan pembayaran (`SaleTest`, ubah nota `SaleEditTest`), krat, stok, dan penyesuaian (`StockTest`), pengeluaran dan laporan (`ReportTest`), struk thermal (`ReceiptTest`), toast dan pesan validasi (`ToastTest`), serta tagihan dan pengingat (`ReceivableTest`).
Setelah menarik perubahan, jalankan `php artisan migrate` untuk upgrade database lama (data tetap, akun lama otomatis jadi Owner).
