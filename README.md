# Biliku

Aplikasi manajemen kos untuk pemilik kos: kamar, penyewa, kontrak sewa,
tagihan, pembayaran, dan keluhan. Hanya pemilik kos (admin) yang perlu login:

| Alamat | Untuk siapa | Isi |
|---|---|---|
| `/admin` | Pemilik kos | Mengelola semua data. |
| `/complaints` | Penyewa | Form keluhan, dibuka dari QR di area kos. Tanpa login. |
| `/` | Calon penyewa | Kamar kosong (foto, harga, fasilitas), alamat, aturan kos, dan tombol tanya lewat WhatsApp. Tanpa login. |

---

## Tech stack dan alasannya

| Bagian | Pilihan | Alasan |
|---|---|---|
| Bahasa | PHP 8.3+ | Ekosistem web matang, hosting murah dan mudah. |
| Framework | Laravel 13 | Auth, ORM, migration, validasi, enkripsi, dan queue sudah tersedia. Tidak perlu merakit sendiri. |
| Panel admin | Filament 5 | Halaman CRUD, tabel, filter, form, dan login jadi dengan sedikit kode. Cocok untuk pengguna utama app ini: pemilik kos. |
| Database | PostgreSQL 17 | Relasional dan konsisten untuk data keuangan. Mendukung CHECK constraint dan partial unique index yang dipakai skema ini. |
| Test | PHPUnit + Livewire testing | Test memakai PostgreSQL asli, bukan SQLite, supaya constraint database ikut teruji. |
| Format kode | Laravel Pint | Gaya kode konsisten tanpa perlu diatur manual. |

---

## Struktur folder penting

```
app/
├── Actions/               # Logika bisnis per use case (CreateLease, EndLease, ...)
├── Exceptions/            # Pelanggaran aturan bisnis dengan pesan untuk admin
├── Enums/                 # Nilai tetap: status kamar, siklus tagihan, metode bayar, dll.
├── Models/                # Model Eloquent: relasi dan cast
├── Filament/
│   ├── Resources/         # Halaman CRUD per entitas (Rooms, Tenants, ...)
│   │   └── Rooms/
│   │       ├── RoomResource.php   # Mendaftarkan halaman dan label
│   │       ├── Schemas/           # Definisi form
│   │       ├── Tables/            # Definisi tabel
│   │       └── Pages/             # Halaman list, create, edit
│   └── Pages/             # Halaman khusus (Settings)
└── Providers/Filament/    # Konfigurasi panel admin
database/
├── migrations/            # Skema database
├── factories/             # Data palsu untuk test dan seeder
└── seeders/               # Data contoh untuk development
tests/Feature/             # Test fitur dan test constraint database
docs/data-model.md         # Penjelasan model data dan keputusan desain
```

### Prinsip yang diterapkan

- **Single Responsibility**: form, tabel, dan halaman dipisah ke file masing-masing.
- **Logika bisnis di `app/Actions`, bukan di Filament**: halaman Filament hanya
  memanggil action. Aturan seperti "kamar harus kosong sebelum disewa" jadi
  berlaku sama di mana pun dipanggil, dan bisa di-test tanpa UI.
- **DRY**: label dan warna status ditulis sekali di `app/Enums`, lalu dipakai oleh
  form, tabel, dan filter.
- **Aturan penting dijaga database**: misalnya "satu kamar hanya punya satu kontrak
  aktif" memakai partial unique index, jadi tetap aman walaupun ada dua request
  bersamaan.
- **KISS / YAGNI**: pakai fitur bawaan Laravel/Filament dulu. Fitur yang belum
  dibutuhkan tidak dibuat.

---

## Menjalankan di laptop

### Prasyarat

- PHP 8.3+ dengan ekstensi `pdo_pgsql`, `intl`, `zip`, dan `gd` (dengan WebP)
- Composer 2
- Docker Desktop (untuk PostgreSQL)

### Langkah pertama kali

```bash
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d --wait
php artisan migrate --seed
php artisan serve
```

Buka http://localhost:8000. Login dengan akun dari seeder:

- Email: `admin@kosanku.test`
- Password: `password`

Seeder mengisi 3 bulan operasional kos: 24 kamar, 24 penyewa, sekitar 75 tagihan
beserta pembayarannya, dan 24 keluhan (sebagian dengan foto contoh). Listrik di data
contoh tidak termasuk sewa dan tidak ditagihkan: penyewa membayarnya sendiri. Nomor
WhatsApp contoh sengaja tidak valid supaya tidak pernah milik orang sungguhan.

Seeder hanya untuk development dan menolak jalan di production.

**Penting:** `APP_KEY` dipakai untuk mengenkripsi nomor KTP penyewa. Simpan
`APP_KEY` production di tempat aman. Jika hilang, data terenkripsi tidak bisa
dibuka lagi.

### Batas ukuran upload (foto keluhan dan bukti transfer)

Aplikasi menerima file sampai 10 MB, tetapi PHP bawaan hanya mengizinkan 2 MB.
Form selalu menampilkan batas yang sedang berlaku. Untuk menaikkannya,
buka file yang ditunjukkan `php --ini`, ubah dua baris ini, lalu jalankan ulang
`php artisan serve`:

```ini
upload_max_filesize = 10M
post_max_size = 55M
```

### Menjalankan test

Test memakai database PostgreSQL terpisah bernama `kosanku_test`. Buat sekali saja:

```bash
docker compose exec postgres createdb -U kosanku kosanku_test
```

Lalu jalankan:

```bash
php artisan test
```

---

## Halaman calon penyewa

Isinya diatur dari panel admin:

- **Rooms**: foto dan fasilitas tiap kamar. Foto pertama menjadi sampul, dan foto hanya bisa
  dibuka publik selama kamarnya kosong.
- **Settings, bagian Public page**: nomor WhatsApp, alamat, fasilitas bersama, dan aturan kos.
  Bagian yang kosong tidak ditampilkan. Peta mencari lokasi dari teks alamat, jadi tulis
  alamat selengkap mungkin.

Halaman ini tidak menautkan `/admin`; pemilik kos membuka alamat itu langsung.

## Keluhan lewat QR

1. Di menu Complaints, klik "Print QR poster", cetak, lalu tempel di area kos.
2. Penyewa memindai QR dan mengisi nomor kamar, nomor HP, dan masalahnya (boleh dengan foto).
3. Kiriman hanya diterima jika nomor kamar dan nomor HP cocok dengan penyewa yang sedang
   menyewa kamar itu. Jumlah percobaan dibatasi per menit dan per jam.

Halaman ini sengaja tidak ditautkan dari halaman publik dan tidak masuk mesin pencari.

QR berisi alamat aplikasi saat poster diunduh. Unduh poster dari alamat production,
bukan dari `localhost`, karena HP penyewa tidak bisa membuka `localhost`.

## Biaya keluhan

Saat menyelesaikan keluhan, admin mengisi biaya perbaikan (0 jika tidak ada). Jika ada biaya,
admin wajib memilih siapa yang membayar, sesuai penyebab kerusakannya:

- **Owner**: rusak karena usia atau bukan kesalahan penyewa. Dicatat sebagai pengeluaran, dan
  penyewa tidak ditagih.
- **Tenant**: rusak karena kesalahan penyewa. Dicatat sebagai pengeluaran dan ditambahkan ke tagihan penyewa yang belum
  dibayar. Jika tidak ada, biaya masuk ke tagihan berikutnya. Saat penyewa membayar, uangnya
  tercatat sebagai pemasukan, jadi hasil akhirnya nol bagi pemilik.

Dasbor menampilkan pemasukan, pengeluaran perbaikan, dan pemasukan bersih (selisihnya).
Pengembalian deposit belum dihitung sebagai pengeluaran.

---

## Tagihan otomatis

Perintah `php artisan invoices:generate` membuat tagihan untuk setiap kontrak
aktif yang periodenya dimulai dalam 7 hari ke depan. Perintah ini aman
dijalankan berulang kali dan otomatis mengejar periode yang terlewat.

Scheduler Laravel menjalankannya setiap hari pukul 06:00 (lihat
`routes/console.php`). Di server production, pasang satu cron berikut:

```
* * * * * cd /path/ke/kosanku && php artisan schedule:run >> /dev/null 2>&1
```

Untuk development, jalankan `php artisan schedule:work` di terminal terpisah,
atau panggil `php artisan invoices:generate` secara manual.

Aturan tagihan:

- Jatuh tempo = awal periode (sewa dibayar di muka), mengikuti tanggal mulai kontrak.
- Kontrak yang mulai tanggal 29–31 ditagih di tanggal terakhir untuk bulan yang
  lebih pendek, lalu kembali ke tanggal aslinya (31 Jan, 28 Feb, 31 Mar).
- Tagihan pertama berisi sewa + deposit. Jika tagihan itu dibatalkan, depositnya ikut tagihan berikutnya.
- Tanggal mulai dan siklus kontrak terkunci setelah ada tagihan. Untuk menggantinya, akhiri
  kontrak lalu buat yang baru.
- Deposit yang bisa dikembalikan paling banyak sebesar yang sudah dibayar penyewa. Cicilan
  dianggap membayar sewa dan biaya lain dulu, baru deposit.
- Biaya tambahan rutin (sampah, wifi, dll.) diatur di Settings dan otomatis masuk
  ke setiap tagihan baru.
- Biaya yang berubah-ubah (listrik, denda) ditambahkan
  lewat "Edit items" selama tagihan belum dibayar.
- Pembayaran tidak bisa diubah atau dihapus. Cicilan bisa dimatikan di Settings.
- Foto bukti transfer bisa dilampirkan saat mencatat pembayaran.
- Tombol "Send via WhatsApp" mengunduh PDF tagihan dan membuka chat penyewa dengan
  pesan yang sudah terisi. Admin melampirkan PDF lalu menekan kirim, karena tautan
  `wa.me` tidak bisa membawa file. Template pesannya diatur di Settings.
- Surat tagihan (PDF) juga bisa diunduh sendiri. Tagihan batal tidak bisa diunduh.

---

## Daftar cek production

- [ ] `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, dan `APP_URL` berisi alamat HTTPS.
- [ ] `.env`: `SESSION_SECURE_COOKIE=true` supaya cookie login hanya dikirim lewat HTTPS.
- [ ] Password database baru, bukan `kosanku`. Port database tidak dibuka ke internet.
- [ ] Jika memakai reverse proxy atau Cloudflare, atur `trustProxies` di `bootstrap/app.php`. Tanpa
      itu semua pengunjung terbaca sebagai satu IP, dan batas percobaan form keluhan berlaku
      untuk mereka bersama-sama.
- [ ] `composer install --no-dev --optimize-autoloader`, lalu `php artisan migrate --force`.
- [ ] `php artisan optimize` dan `php artisan filament:optimize` setiap selesai deploy.
- [ ] Buat admin dengan `php artisan make:filament-user` dan password yang kuat.
- [ ] Login pertama meminta verifikasi dua langkah (wajib di production). Siapkan aplikasi
      authenticator di HP, dan simpan kode pemulihannya di tempat aman. Di komputer sendiri fitur ini
      opsional, lewat menu Profile.
- [ ] Pasang cron untuk tagihan otomatis (lihat "Tagihan otomatis").
- [ ] Backup rutin database dan folder `storage/app/private`. Simpan `APP_KEY` di tempat terpisah.
- [ ] Jalankan `composer audit` berkala, dan segera update package yang rentan.

---

## Perintah sehari-hari

| Perintah | Fungsi |
|---|---|
| `php artisan test` | Jalankan semua test |
| `vendor/bin/pint` | Rapikan format kode |
| `php artisan filament:assets` | Terbitkan ulang CSS dan JavaScript setelah mengubah file di `resources/css` atau `resources/js` |
| `php artisan migrate` | Jalankan migration baru |
| `php artisan migrate:fresh --seed` | Reset database development dan isi data contoh |
| `php artisan invoices:generate` | Buat tagihan untuk periode yang akan datang |
| `php artisan make:migration create_xxx_table` | Buat migration baru |
| `php artisan make:filament-resource Xxx --generate` | Buat halaman CRUD dari model |

---

## Roadmap

- [x] Fondasi Laravel + Filament, skema database lengkap
- [x] Kelola kamar, penyewa, dan pengaturan
- [x] Kontrak sewa (buat kontrak, akhiri kontrak, status kamar otomatis)
- [x] Tagihan dan pembayaran (generate tagihan per periode, cicilan, status lunas)
- [x] Dashboard: hunian kamar, tagihan belum lunas dan jatuh tempo, pemasukan
- [x] Keluhan penyewa lewat QR, beserta biaya perbaikannya
- [x] Halaman publik kamar kosong
- [ ] Public API dan webhook, lihat [`docs/roadmap.md`](docs/roadmap.md)
