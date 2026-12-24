# TagihYuk

Aplikasi invoice sederhana untuk freelancer dan UMKM Indonesia, dibangun dengan Laravel 13.
Setiap pengguna adalah pemilik usahanya sendiri dan hanya dapat melihat data miliknya
(pelanggan, invoice, pembayaran) — pemisahan data antar-pemilik ditegakkan dengan policy
di server, bukan sekadar menyembunyikan menu.

> Status: MVP v0.1.0 (dalam pengembangan). Pembayaran dicatat manual; payment gateway
> dan pengingat WhatsApp (lewat Larawaba) menyusul, belum termasuk MVP.

## Fitur MVP

- Registrasi, login, reset password, profil usaha (nama, alamat, telepon, logo).
- Master pelanggan per pemilik: CRUD, pencarian, soft delete.
- Invoice: item, diskon persen/nominal, pajak persen, total dihitung server-side.
  Semua uang integer rupiah; diskon persen dan pajak dibulatkan half-up ke rupiah
  terdekat. Nomor invoice unik per pemilik (`INV/YYYY/MM/0001`) dengan counter
  transaksional + unique constraint.
- Status invoice: draft → terkirim → sebagian → lunas; jatuh tempo diturunkan dari
  tanggal. Hanya draft yang bisa diedit/dihapus.
- Pembayaran manual: sebagian/lunas otomatis, tidak bisa melebihi sisa tagihan,
  submit ganda tidak menggandakan pembayaran (idempotency key).
- Dashboard piutang, jatuh tempo, pembayaran bulan ini; halaman cetak invoice.
- Audit trail per invoice: dibuat/diubah/dihapus/terkirim/pembayaran, oleh siapa, kapan.

## Menjalankan lokal

Butuh PHP 8.3+ dan Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka http://127.0.0.1:8000 lalu login dengan akun demo sintetis:

- Email: `demo@tagihyuk.local`
- Password: `password-demo-tagihyuk`

Seeder demo berisi pelanggan dan invoice contoh (termasuk yang jatuh tempo, sebagian,
dan lunas) supaya dashboard langsung terlihat isinya. Jangan pakai akun demo di produksi.

Untuk produksi dengan MySQL/MariaDB, sesuaikan blok `DB_*` di `.env`
(contohnya ada di `.env.example`), lalu jalankan `php artisan migrate --force`.

## Test

```bash
php artisan test
```

Test mencakup auth, anti-IDOR pelanggan/invoice/pembayaran, perhitungan
total/diskon/pajak/pembulatan, nomor invoice unik, transisi status,
pembayaran sebagian/lunas/kelebihan, idempotensi, dan isolasi data dashboard.
CI GitHub Actions terpasang di `.github/workflows/tests.yml`.

## Asumsi MVP

- Satu pengguna = satu usaha; belum ada peran staf/multi-tenant dalam satu usaha.
- Pembayaran dicatat manual (tunai/transfer/QRIS/lainnya), belum ada payment gateway.
- Pengingat jatuh tempo via WhatsApp menyusul memakai Larawaba.
- Mata uang rupiah, tanpa desimal.

## Lisensi

GPL-3.0, lihat file [LICENSE](LICENSE).
