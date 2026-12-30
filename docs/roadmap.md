# Roadmap: public API dan webhook

Rencana setelah fitur inti selesai. Tujuannya membuat Biliku bisa dihubungkan
dengan sistem lain, sekaligus menjadi bahan portofolio. Belum ada yang dibuat.

## 1. Public API

API untuk sistem lain, terpisah dari panel admin.

- Alamat memakai versi (`/v1`), dokumentasi memakai OpenAPI.
- Akses memakai API key. Yang disimpan hanya hash-nya, dan tiap key punya
  izin (scope) sendiri.
- Ada batas jumlah request per key (rate limit).
- Memakai ulang logika di `app/Actions`, jadi aturan bisnis tidak ditulis dua kali.

## 2. Webhook

Kebalikan dari API biasa: Biliku yang mengirim kabar saat sesuatu terjadi,
misalnya `payment.received` atau `invoice.overdue`. Pengguna mendaftarkan URL,
lalu Biliku mengirim `POST` ke URL itu.

| Komponen | Masalah yang dicegah |
|---|---|
| Daftar event beserta bentuk datanya | Pengguna bingung data apa yang diterima |
| Pengaturan langganan (URL, event, secret) | Pengguna tidak bisa mengatur integrasinya |
| Transactional outbox | Event hilang, atau terkirim padahal transaksinya batal |
| Pengiriman lewat queue | Admin menunggu server orang lain |
| Tanda tangan HMAC-SHA256 + timestamp | Webhook palsu dan replay attack |
| Retry bertahap, lalu dinonaktifkan | Event hilang saat server penerima mati |
| ID event unik | Event yang terkirim dua kali diproses dua kali |
| Log pengiriman, kirim ulang, event percobaan | Pengguna sulit mencari penyebab gagal |
| Blokir localhost dan IP private (SSRF) | Webhook dipakai menyerang jaringan internal |
| Timeout 5-10 detik, sukses hanya status 2xx | Worker macet |

## Urutan pengerjaan

1. Public API untuk membaca data (kamar, tagihan), lengkap dengan API key dan OpenAPI.
2. Outbox dan pengiriman webhook untuk satu event: `payment.received`.
3. Retry, log pengiriman, dan halaman pengaturan webhook.
4. Event lain sesuai kebutuhan.
