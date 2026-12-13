# Publikasi Nexa Digital untuk demo magang

Gunakan VM Ubuntu 24.04 berlabel **Always Free** dan database **MySQL.Free** di home region Oracle Cloud. Laravel, PHP-FPM, Caddy dan cron berjalan di VM. MySQL menyimpan pesanan, invoice dan status pembayaran. Periksa ketersediaan kapasitas saat membuat VM. Oracle dapat mengambil kembali VM yang idle. [Ketentuan Always Free](https://docs.oracle.com/en-us/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm)

## Server dan database

1. Arahkan hostname atau subdomain yang Anda kontrol ke IP publik VM. Buka TCP 80/443 pada aturan jaringan OCI dan firewall VM. Izinkan port MySQL 3306 pada subnet privat hanya dari VM aplikasi.
2. Buat database `nexa_digital` dan pengguna aplikasi yang mempunyai akses ke database tersebut. Simpan alamat privat dan CA TLS database di VM.
3. Siapkan PHP 8.3 CLI/FPM dengan ekstensi MySQL, XML, mbstring, curl, zip dan bcmath, Composer 2, Node.js 22.12+ atau 24, npm, Caddy dan cron. Salin sumber proyek hasil revisi ke `/srv/nexa`. Gunakan direktori baru untuk instalasi awal.
4. Jalankan perintah berikut sebagai pengguna deploy.

```sh
cd /srv/nexa
npm ci
npm run build
cd nexa-backend
cp -n .env.example .env
composer install --no-dev --optimize-autoloader
php artisan key:generate
```

Pertahankan APP_KEY yang sama pada deploy berikutnya. Isi konfigurasi di `/srv/nexa/nexa-backend/.env` dengan nilai milik akun Anda.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://HOSTNAME_ANDA
DB_CONNECTION=mysql
DB_HOST=HOST_PRIVAT_DATABASE
DB_PORT=3306
DB_DATABASE=nexa_digital
DB_USERNAME=USER_APLIKASI
DB_PASSWORD=PASSWORD_DATABASE
MYSQL_ATTR_SSL_CA=/path/ke/ca.pem
CACHE_STORE=database
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=LOGIN_SMTP_BREVO
MAIL_PASSWORD=KUNCI_SMTP_BREVO
MAIL_FROM_ADDRESS=pengirim@domain-anda.id
MAIL_FROM_NAME="Nexa Digital"
MIDTRANS_SERVER_KEY=SERVER_KEY_SANDBOX_ANDA
MIDTRANS_SIGNATURE_SECRET_KEY=SIGNATURE_SECRET_KEY_SANDBOX_ANDA
MIDTRANS_PRODUCTION=false
```

Untuk SMTP Brevo, verifikasi pengirim dan gunakan kredensial SMTP dari dashboard. Paket Free mencakup 300 pengiriman email per hari. [Batas paket Brevo](https://help.brevo.com/hc/en-us/articles/208580669-FAQs-What-are-the-limits-of-the-Free-plan)

Dari direktori backend, siapkan skema dan isi katalog awal. Seeder katalog hanya membuat layanan dan paket. Gunakan pendaftaran klien dari situs untuk pengujian.

```sh
php artisan migrate --force
php artisan db:seed --class=ServiceCatalogSeeder --force
php artisan config:cache
sudo chgrp -R www-data storage bootstrap/cache
sudo chmod -R g+rwX storage bootstrap/cache
sudo chgrp www-data .env
sudo chmod 640 .env
```

## HTTPS dan cron

Salin konfigurasi Caddy untuk hostname Anda. Contoh ini menggunakan socket standar PHP-FPM Ubuntu 24.04. Pastikan Caddy dapat mengakses socket tersebut, misalnya melalui pengaturan pool `listen.acl_users = caddy,www-data`. Restart PHP-FPM setelah mengubah pool.

```sh
cd /srv/nexa
sudo install -m 644 deploy/Caddyfile /etc/caddy/Caddyfile
sudoedit /etc/caddy/Caddyfile
# Ganti {$NEXA_HOST} dengan hostname publik Anda.
sudo caddy validate --config /etc/caddy/Caddyfile
sudo systemctl enable --now php8.3-fpm caddy cron
sudo systemctl reload caddy
sudo install -m 644 deploy/nexa-cron /etc/cron.d/nexa
cd nexa-backend
php artisan schedule:list
```

Cron memanggil scheduler Laravel setiap menit. Tugas `invoices:deliver` berjalan setiap lima menit dan mencoba lagi saat SMTP gagal. Invoice baru dikirim pada pemeriksaan berikutnya. Sesudah pengiriman awal berhasil, invoice yang masih PENDING mendapat satu reminder ketika mencapai tanggal jatuh tempo dalam WIB. Invoice lama bisa diikutkan dengan mengirimnya dari tombol email pada halaman invoice. Log ada di `storage/logs`.

## Midtrans Sandbox dan verifikasi

Atur **Payment Notification URL** di dashboard Sandbox ke `https://HOSTNAME_ANDA/api/midtrans/notification`. Gunakan Server Key dan Signature Secret Key dari akun Sandbox yang sama. Untuk demo, gunakan metode pembayaran uji dari simulator Midtrans. [Panduan pengujian Midtrans](https://docs.midtrans.com/docs/testing-payment-on-sandbox)

1. Buka `https://HOSTNAME_ANDA/api/health` lalu daftar sebagai klien, pilih paket dan checkout menggunakan email tujuan yang Anda kontrol.
2. Pastikan halaman beralih ke Snap dan invoice berstatus PENDING. Selesaikan simulasi, periksa respons webhook HTTP 200 di dashboard Midtrans, lalu muat ulang portal klien dan periksa status PAID.
3. Periksa email tujuan setelah siklus lima menit berikutnya. Tombol email di halaman invoice dapat mengirim ulang saat diminta. Gunakan invoice uji PENDING yang jatuh tempo untuk menguji reminder dan periksa bahwa siklus berikutnya tidak mengulanginya.
4. Untuk pengembangan lokal, jalankan `php artisan migrate` dan `php artisan schedule:work` dari direktori backend. URL publik HTTPS tetap diperlukan agar Midtrans dapat menghubungi webhook.

Server Key, Signature Secret Key, kata sandi SMTP dan kredensial database hanya diperlukan pada backend. Build frontend memakai `/api` pada hostname yang sama.
