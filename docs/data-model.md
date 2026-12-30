# Model Data Biliku

Dokumen ini menjelaskan tabel inti dan alasan di balik setiap keputusan desain.
Skemanya ada di `database/migrations/`, dan constraint pentingnya diuji di
`tests/Feature/DatabaseConstraintsTest.php`.

```
rooms ──< leases >── tenants
             │
             └──< invoices ──< invoice_items
                     │
                     └──< payments

rooms ──< tickets >── tenants (opsional)
             │
             └──< ticket_costs >── leases, invoices (opsional)

settings (satu baris)
```

## Ringkasan tabel

| Tabel | Isi | Catatan penting |
|---|---|---|
| `rooms` | Kamar | Nomor kamar unik. Foto dan fasilitasnya tampil di halaman publik. |
| `tenants` | Penyewa | No. HP unik. KTP opsional dan sensitif. |
| `leases` | Kontrak sewa kamar–penyewa | Siklus tagihan fleksibel, harga di-snapshot, maks. 1 kontrak aktif per kamar. |
| `invoices` | Tagihan per periode | Maks. 1 tagihan per kontrak per periode. |
| `invoice_items` | Rincian tagihan | Total tagihan = jumlah item (dynamic billing). |
| `payments` | Pembayaran | Boleh cicil, immutable. |
| `ticket_costs` | Biaya perbaikan keluhan | `lease_id` terisi = ditanggung penyewa. |
| `settings` | Pengaturan kos | Tabel singleton: `id` selalu 1, dijaga CHECK constraint. |
| `tickets` | Keluhan penyewa | Selalu terkait kamar; pelapor opsional. Status selesai wajib punya `resolved_at`. |

## Keputusan desain

### 1. Siklus tagihan fleksibel: `billing_unit` + `billing_interval`

Kos bisa disewa mingguan, bulanan, beberapa bulan sekaligus, atau tahunan.
Dua kolom cukup untuk semua kasus itu:

| Kasus | `billing_unit` | `billing_interval` |
|---|---|---|
| Mingguan | `week` | 1 |
| Bulanan | `month` | 1 |
| Bayar tiap 3 bulan | `month` | 3 |
| Tahunan dibayar dimuka | `year` | 1 |

Jatuh tempo mengikuti tanggal mulai kontrak. Penyewa yang masuk tanggal 12
ditagih setiap tanggal 12.

**Kasus tepi:** kontrak mulai tanggal 31. Bulan yang tidak punya tanggal 31
memakai tanggal terakhir bulan itu. Aturan ini diimplementasikan dan di-test
di kode tagihan (Laravel), bukan di database.

### 2. Harga di-snapshot ke kontrak (`leases.price_per_period`)

Harga di `rooms` adalah harga katalog. Saat kontrak dibuat, harga disalin ke
kontrak. Jika harga kamar naik bulan depan, penyewa lama tetap membayar sesuai
kontrak. Untuk sewa bulanan, nilai default diambil dari `rooms.monthly_price`;
untuk mingguan atau tahunan, admin mengisi harganya saat membuat kontrak.

### 3. Satu kamar, satu kontrak aktif

Dijaga oleh partial unique index `leases_one_active_per_room`. Aturan bisnis
penting harus dijaga database, bukan hanya di kode: dua request bersamaan
tetap tidak bisa membuat dua kontrak aktif untuk kamar yang sama.

### 4. Tagihan = header + item

`invoices` hanya menyimpan periode, jatuh tempo, dan status. Nominalnya ada di
`invoice_items`: sewa, deposit, listrik, air, denda, lain-lain. Karena itu:

- listrik bisa berbeda setiap bulan (diinput manual sesuai pemakaian);
- deposit masuk sebagai item di tagihan pertama, sehingga pembayarannya tercatat
  di `payments` seperti biasa;
- jenis biaya baru cukup menambah nilai `kind`, tanpa mengubah struktur tabel.

### 5. Periode setengah terbuka `[period_start, period_end)`

`period_end` adalah tanggal awal periode berikutnya. Contoh: 12 Nov – 12 Des
berarti mulai 12 Nov sampai sebelum 12 Des. Cara ini membuat periode tidak
tumpang tindih dan menghindari hitungan "tanggal terakhir bulan" yang rawan bug.

### 6. Pembayaran immutable dan bisa dicicil

Satu tagihan bisa punya banyak pembayaran. Pembayaran tidak pernah di-update:
salah catat dikoreksi dengan pencatatan baru. Ini praktik umum di sistem
keuangan supaya jejak audit utuh. Apakah cicilan diizinkan diatur oleh
`settings.allow_partial_payment`.

`payments.proof_path` menyimpan path foto bukti transfer (opsional) di disk privat.

Status tagihan (`unpaid`, `partially_paid`, `paid`) diperbarui di dalam
transaksi yang sama dengan pencatatan pembayaran.

### 7. Listrik dan air: default dari settings, bisa diubah per kontrak

`settings.default_electricity_included` (default `false`) dan
`settings.default_water_included` (default `true`) dipakai sebagai nilai awal
saat membuat kontrak. Nilainya lalu disimpan di kontrak, sehingga mengubah
settings tidak mengubah kontrak yang sudah berjalan.

### 8. Deposit

`leases.deposit_amount` adalah deposit yang disepakati. Saat kontrak berakhir,
`deposit_refunded_amount` mencatat jumlah yang dikembalikan (boleh sebagian
jika ada potongan kerusakan). Database menolak pengembalian melebihi deposit, dan `EndLease`
menolak pengembalian melebihi deposit yang sudah dibayar. Cicilan dianggap membayar isi
tagihan yang lain dulu, baru deposit.

Deposit ditagihkan selama belum ada di tagihan yang berlaku, jadi deposit di tagihan batal
masuk lagi ke tagihan berikutnya. Setelah ditagihkan, `deposit_amount` tidak bisa diubah.
Tanggal mulai dan siklus juga terkunci sejak tagihan pertama, karena keduanya menentukan
batas semua periode (`UpdateLease`).

### 9. Keluhan (`tickets`)

Keluhan diisi penyewa lewat QR di area kos, atau dicatat admin. Penyewa tidak punya akun:
pengirim dikenali dari nomor kamar dan nomor HP yang harus cocok dengan kontrak aktif.
QR-nya sendiri tidak rahasia, karena siapa pun yang lewat bisa memotretnya. Keluhan selalu tentang satu kamar, karena riwayat perbaikan melekat ke
kamar, bukan ke orang. Pelapor opsional dan otomatis jadi `NULL` jika data
penyewanya dihapus.

Status: `open` (Baru) → `in_progress` (Dikerjakan) → `resolved` (Selesai), dan
bisa dibuka lagi. Perpindahan status hanya lewat method di model `Ticket`
(`start`, `resolve`, `reopen`); kolom `status` tidak bisa diisi lewat form.
Menyelesaikan keluhan wajib menyertakan catatan penyelesaian.

Foto bukti disimpan di disk privat; kolom `attachments` (JSON) hanya berisi
daftar path-nya. File dibuka lewat URL bertanda tangan yang kedaluwarsa, karena isinya
bisa memperlihatkan kamar penyewa. Bukti bersifat opsional.

### 10. Biaya tambahan (`settings.extra_fees`)

Admin bisa menambah biaya rutin sendiri (sampah, wifi, keamanan) dengan nominal per bulan.
Saat tagihan dibuat, tiap biaya disalin ke `invoice_items` dengan `kind = other`, jadi
mengubah pengaturan tidak mengubah tagihan lama. Untuk siklus lain nominalnya disesuaikan:
tiap 3 bulan × 3, tahunan × 12, mingguan × 12/52 (dibulatkan ke rupiah).

Disimpan sebagai JSON, bukan tabel sendiri, karena daftarnya pendek, selalu dibaca utuh,
dan tidak direferensikan tabel lain. Jika nanti ada biaya khusus per kontrak, pindahkan
ke tabel `fees`.

### 11. Template pesan tagihan (`settings.invoice_message`)

Teks WhatsApp untuk menagih. `{tenant}`, `{room}`, `{period}`, `{amount}`, dan `{due_date}`
diganti saat tombolnya diklik, jadi nominalnya selalu sisa tagihan terbaru.

### 12. Biaya perbaikan (`ticket_costs`)

Tabel sendiri, bukan kolom di `tickets`, karena keluhan yang dibuka lagi bisa menimbulkan
biaya kedua. Bulan pengeluaran mengikuti `created_at`, yaitu saat keluhan diselesaikan.

Pemilik kos memutuskan penanggungnya per keluhan: penyewa jika kerusakan karena kesalahannya,
selain itu pemilik. Form tidak punya pilihan awal supaya keputusan ini tidak terlewat.

Setiap biaya dihitung sebagai pengeluaran, termasuk yang ditanggung penyewa: pemilik
membayar tukang dulu, lalu uangnya kembali lewat tagihan. `invoice_id` mencatat di tagihan
mana biaya ditagihkan, sehingga tidak pernah ditagih dua kali. Jika tagihannya dibatalkan,
kolom itu dikosongkan dan biayanya ikut tagihan berikutnya. Barisnya tidak bisa diubah lewat
"Edit items"; biaya yang salah dihapus dari keluhannya.

### 13. Informasi untuk calon penyewa

`rooms.photos` dan `rooms.facilities` berbeda tiap kamar; `settings.address`, `facilities`, dan
`house_rules` berlaku untuk seluruh kos. Semua daftar disimpan sebagai JSON karena hanya
ditampilkan utuh. Jika nanti kamar perlu dicari berdasarkan fasilitas, pindahkan ke tabel sendiri.

Foto kamar tetap di disk privat dan disajikan `ShowRoomPhotoController` hanya selama kamarnya
kosong. Setelah terisi, kamar itu ruang pribadi penyewa. Versi kecilnya (`thumbs/`) dibuat saat
pertama kali diminta dan tidak dicatat di database, karena selalu bisa dibuat ulang.

## Yang sengaja belum dibuat (YAGNI)

| Fitur | Kapan ditambahkan |
|---|---|
| Diskon | Saat benar-benar dibutuhkan; bisa sebagai `kind` baru di `invoice_items`. |
| Tarif per kamar untuk mingguan/tahunan (`room_rates`) | Jika admin sering menyewakan non-bulanan dengan harga tetap. |
| Akun login penyewa | Jika penyewa perlu melihat tagihannya sendiri. Untuk keluhan, nomor kamar + HP sudah cukup. |
| Pengeluaran selain perbaikan (gaji, listrik umum) | Jika pemilik ingin laporan laba lengkap; buat tabel `expenses`. |

## Catatan implementasi Laravel

- Primary key memakai UUID (`HasUuids`, UUIDv7 yang berurutan waktu).
- Nilai enum (status, jenis item, metode bayar) didefinisikan di `app/Enums`.
  CHECK constraint di migration sengaja menulis nilainya manual, karena
  migration adalah catatan sejarah dan tidak boleh ikut berubah saat kode berubah.
- `tenants.id_card_number` disimpan terenkripsi dengan `APP_KEY` (cast `encrypted`).
