# Deploy Staging TagihYuk

Staging: https://stgtagihyuk.satupos.biz.id (noindex, hanya data demo sintetis).
Stack Docker terpisah di server: container `tagihyuk-stg-app` (PHP-FPM),
`tagihyuk-stg-web` (nginx, bind 127.0.0.1:18083), `tagihyuk-stg-db` (MariaDB 11),
`tagihyuk-stg-worker` (queue) dan `tagihyuk-stg-scheduler` (jadwal webhook n8n).
Vhost nginx host mem-proxy subdomain ke 127.0.0.1:18083 dengan sertifikat
wildcard `*.satupos.biz.id`. Kredensial hanya di `.env` server (chmod 600),
tidak pernah ditulis di repo/chat/dokumen ini.

## Install pertama (di server)

```bash
sudo mkdir -p /opt/tagihyuk-staging
sudo chown ubuntu:ubuntu /opt/tagihyuk-staging
git clone https://github.com/junandia/tagihyuk.git /opt/tagihyuk-staging
cd /opt/tagihyuk-staging
# buat .env dari .env.example: APP_ENV=staging, APP_DEBUG=false,
# APP_URL=https://stgtagihyuk.satupos.biz.id, DB_CONNECTION=mysql,
# DB_HOST=db, DB_DATABASE/DB_USERNAME/DB_PASSWORD/DB_ROOT_PASSWORD acak kuat
chmod 600 .env
sudo docker compose -f docker-compose.staging.yml up -d --build
sudo docker compose -f docker-compose.staging.yml exec app php artisan key:generate
sudo docker compose -f docker-compose.staging.yml exec app php artisan migrate --seed --force
sudo docker compose -f docker-compose.staging.yml exec app php artisan storage:link
sudo docker compose -f docker-compose.staging.yml exec app php artisan config:cache
sudo docker compose -f docker-compose.staging.yml exec app php artisan route:cache
sudo docker compose -f docker-compose.staging.yml exec app php artisan view:cache
```

Akun demo dari seeder: `demo@tagihyuk.local` / `password-demo-tagihyuk`.

## Update berikutnya

```bash
cd /opt/tagihyuk-staging
git pull origin master
sudo docker compose -f docker-compose.staging.yml up -d --build
sudo docker compose -f docker-compose.staging.yml exec app php artisan migrate --force
sudo docker compose -f docker-compose.staging.yml exec app php artisan config:cache
sudo docker compose -f docker-compose.staging.yml exec app php artisan route:cache
sudo docker compose -f docker-compose.staging.yml exec app php artisan view:cache
```

Sesudah update, verifikasi: halaman login 200, login demo masuk dashboard,
halaman invoice/pelanggan/cetak 200.

## Webhook n8n

Env tambahan di `.env` server: `N8N_WEBHOOK_URL` (kosong sampai URL dari
Ukkasya ada — event tercatat pending), `N8N_WEBHOOK_SECRET` (acak kuat,
dibuat langsung di server), `N8N_WEBHOOK_TIMEOUT`, `TAGIHYUK_PUBLIC_LINK_DAYS`.
Kontrak payload/signature di `docs/WEBHOOK-N8N.md`.
