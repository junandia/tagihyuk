# Webhook TagihYuk → n8n (WhatsApp & email)

TagihYuk mengirim event invoice ke n8n lewat webhook HTTP. n8n meneruskan
event ke WhatsApp (WAHA untuk staging) dan/atau email. Dokumen ini kontraknya;
tidak ada secret di dokumen ini.

## Konfigurasi (di `.env` TagihYuk, hanya di server)

| Env | Keterangan |
| --- | --- |
| `N8N_WEBHOOK_URL` | URL webhook n8n (test/production). Kosong = event dicatat `pending`, tidak dikirim. |
| `N8N_WEBHOOK_SECRET` | Shared secret untuk signature HMAC. Nilai yang sama dipasang di credential n8n. |
| `N8N_WEBHOOK_TIMEOUT` | Timeout HTTP detik (default 10). |
| `TAGIHYUK_PUBLIC_LINK_DAYS` | Umur link publik invoice bertoken, hari (default 30). |

## Request

`POST` JSON mentah (`Content-Type: application/json`) ke `N8N_WEBHOOK_URL`,
dengan header:

| Header | Isi |
| --- | --- |
| `X-TagihYuk-Event` | Nama event, mis. `invoice.terkirim` |
| `X-TagihYuk-Event-Id` | UUID event, sama dengan `event_id` di payload |
| `X-TagihYuk-Timestamp` | Unix timestamp detik saat pengiriman |
| `X-TagihYuk-Signature` | `sha256=<hex HMAC-SHA256 atas "<timestamp>.<raw body>">` |

Verifikasi di n8n:

1. Ambil raw body apa adanya (jangan parse lalu stringify ulang).
2. Hitung `HMAC_SHA256(secret, timestamp + "." + rawBody)`, bandingkan
   timing-safe dengan hex sesudah `sha256=` di header signature.
3. Tolak bila signature salah, atau timestamp selisih lebih dari 5 menit
   dari waktu server n8n.
4. Pakai `event_id` sebagai idempotency key: event yang sama di-retry
   memakai `event_id` yang sama, jadi abaikan `event_id` yang sudah diproses.

## Payload

```json
{
  "event": "invoice.terkirim",
  "event_id": "9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d",
  "timestamp": "2026-12-24T13:55:00+07:00",
  "invoice": {
    "id": 12,
    "number": "INV/2026/12/0001",
    "status": "sent",
    "total": 999000,
    "sisa": 999000,
    "currency": "IDR",
    "issue_date": "2026-12-24",
    "due_date": "2027-01-07",
    "public_url": "https://stgtagihyuk.satupos.biz.id/i/<token-acak-64-karakter>"
  },
  "customer": {
    "name": "Nama Pelanggan",
    "whatsapp": "6281234567890",
    "email": "pelanggan@example.com"
  },
  "business": { "name": "Nama Usaha" }
}
```

Field wajib kontrak: `event`, `event_id`, `timestamp`,
`invoice{number,total,currency,due_date,status,public_url}`,
`customer{name,whatsapp,email}`. Field lain (`invoice.id`, `invoice.sisa`,
`invoice.issue_date`, `business`, `tahap`, `hari_ke_jatuh_tempo`) tambahan
dan boleh diabaikan.

Catatan field:

- `invoice.total` dan `invoice.sisa` integer rupiah, tanpa desimal.
- `invoice.status`: `draft`, `sent`, `partial`, atau `paid`.
- `invoice.public_url`: halaman invoice read-only tanpa login, token acak
  kedaluwarsa sesuai `TAGIHYUK_PUBLIC_LINK_DAYS` (default 30 hari). Setiap
  event membuat token baru; token lama tetap berlaku sampai kedaluwarsa.
- `customer.whatsapp`: dinormalisasi ke format internasional `62...`
  (`0812...`/`+62 812...`/`812...` menjadi `62812...`). Bila nomor tidak
  masuk akal sebagai nomor Indonesia, nilai aslinya dikirim apa adanya.
  `null` bila pelanggan tidak punya nomor.
- Minimal satu kanal (`customer.whatsapp` atau `customer.email`) terisi.
  Event untuk pelanggan tanpa keduanya tidak dikirim; di TagihYuk tercatat
  berstatus `skipped` dengan keterangan.

## Event

| Event | Kapan |
| --- | --- |
| `invoice.dibuat` | Invoice baru tersimpan (status draft). |
| `invoice.terkirim` | Status berubah draft → terkirim. |
| `invoice.jatuh_tempo` | Scheduler harian 08.00 WIB, tahap `H-3`, `H-1`, `Hari-H` (field `tahap` dan `hari_ke_jatuh_tempo`), hanya invoice terkirim/sebagian yang belum lunas. |
| `invoice.lunas` | Pembayaran melunasi invoice. Hanya sekali per invoice. |

## Retry & status pengiriman

Pengiriman berjalan lewat queue job: maksimal 3 percobaan, backoff
1/5/15 menit. Setiap event tercatat di tabel `webhook_deliveries` dan
terlihat di halaman detail invoice pemiliknya:

- `pending` — menunggu terkirim, atau `N8N_WEBHOOK_URL`/`N8N_WEBHOOK_SECRET`
  belum diatur. Event pending dikirim ulang otomatis tiap jam
  (`tagihyuk:webhook-kirim-ulang`) sesudah konfigurasi terisi.
- `sent` — n8n membalas HTTP 2xx.
- `failed` — n8n membalas non-2xx atau tidak terjangkau; `last_error`,
  `http_status`, dan potongan respons tercatat.
- `skipped` — pelanggan tidak punya kanal WhatsApp/email.

Kegagalan webhook tidak pernah menggagalkan pembuatan invoice atau
pencatatan pembayaran.

## Scheduler & worker

Butuh proses queue worker dan scheduler berjalan:

```bash
php artisan queue:work --tries=3
php artisan schedule:work
```

Di staging keduanya service Docker `worker` dan `scheduler` di
`docker-compose.staging.yml`. Jadwal: jatuh tempo harian 08.00 WIB,
kirim ulang pending tiap jam. Command manual:

```bash
php artisan tagihyuk:webhook-jatuh-tempo
php artisan tagihyuk:webhook-kirim-ulang
```
