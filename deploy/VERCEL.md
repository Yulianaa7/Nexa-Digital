# Deploy Nexa Digital di Vercel

Untuk demo magang pribadi dan nonkomersial, gunakan satu proyek Vercel Hobby untuk web dan API. Vercel memberi alamat HTTPS dengan akhiran `vercel.app`. Database dan penjadwal memakai layanan gratis terpisah. [Ketentuan Hobby](https://vercel.com/docs/plans/hobby)

## 1. Siapkan database

Buka [Clever Cloud Console](https://console.clever-cloud.com/), buat add-on **MySQL** dan pilih paket **DEV** gratis untuk demo. Dari dashboard database, buka **WebGUI (phpMyAdmin)**. Simpan file SQL lokal sebagai cadangan karena paket DEV tidak mencakup backup otomatis. [Dokumentasi MySQL Clever Cloud](https://www.clever.cloud/developers/doc/deploy/databases/mysql/)

Jika memakai ekspor phpMyAdmin `nexa_digital.sql`, impor file itu **sebelum** menjalankan migrasi Laravel. Pilih database tujuan yang masih kosong. Jika hosting menyediakan phpMyAdmin, pilih database tersebut, buka **Import**, pilih file SQL dan klik **Import**. Untuk layanan yang menyediakan koneksi MySQL, buka database tujuan dengan klien SQL melalui TLS dan gunakan fitur **Run SQL Script**. Pastikan hasil impor menampilkan 6 pesanan dan 6 invoice. Simpan dump secara privat karena berisi data klien dan sesi.

Di PowerShell, dari folder proyek, buat konfigurasi khusus untuk menghubungkan Laravel ke database online.

```powershell
cd nexa-backend
Copy-Item .env.example .env.vercel
php artisan key:generate --env=vercel
```

Buka `.env.vercel`. Simpan nilai `APP_KEY` untuk tahap berikutnya. Atur `DB_CONNECTION=mysql`, lalu isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` dan `DB_PASSWORD` dari hosting database. Jika penyedia memberikan sertifikat CA khusus, isi `MYSQL_ATTR_SSL_CA` dengan lokasi sertifikat, misalnya `"C:/Users/Lenovo/Downloads/ca.pem"`. Periksa host tujuan, lalu jalankan migrasi. Untuk dump yang disebutkan di atas, Laravel akan menambahkan profil pengguna serta kolom invoice, reminder dan Midtrans.

```powershell
php artisan migrate --env=vercel --force
php artisan migrate:status --env=vercel
```

Katalog sudah terisi pada dump tersebut. Untuk instalasi kosong tanpa dump, isi katalog setelah migrasi dengan `php artisan db:seed --class=ServiceCatalogSeeder --env=vercel --force`.

## 2. Impor proyek ke Vercel

Pastikan revisi proyek, termasuk `nexa-backend/vercel.json`, sudah ada di branch GitHub yang akan diimpor. Masuk ke Vercel menggunakan GitHub, klik **Add New → Project**, lalu **Import** repositori Nexa Digital. [Halaman impor Vercel](https://vercel.com/new)

Pilih **Root Directory** `nexa-backend`, **Framework Preset** `Other`, dan Node.js `22.x`. Aktifkan **Include source files outside of the Root Directory in the Build Step** agar Vercel bisa membangun frontend dari folder induk. Konfigurasi proyek sudah menentukan perintah build dan folder hasilnya. API menggunakan runtime PHP komunitas. [Runtime PHP](https://github.com/vercel-community/php)

Pada **Environment Variables**, isi pengaturan backend berikut.

| Variabel | Nilai |
|---|---|
| `APP_KEY` | Salin nilai lengkap `base64:…` dari `.env.vercel` |
| `APP_ENV`, `APP_DEBUG`, `LOG_CHANNEL` | `production`, `false`, `stderr`, masing-masing sebagai variabel tersendiri |
| `APP_URL` | Alamat HTTPS web. Setelah deploy pertama, cocokkan dengan **Production Domain** dan redeploy bila berubah |
| `DB_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER` | `mysql`, `database`, `database` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Dari dashboard Clever Cloud, gunakan MYSQL_ADDON_HOST, MYSQL_ADDON_PORT, MYSQL_ADDON_DB, MYSQL_ADDON_USER dan MYSQL_ADDON_PASSWORD secara berurutan |
| `MYSQL_CA_PEM` | Jika penyedia memberikan CA khusus, isi dengan seluruh sertifikat PEM beserta baris BEGIN dan END |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME` | Misalnya `smtp-relay.brevo.com`, `587`, `smtp` |
| `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Login SMTP, kunci SMTP, email pengirim terverifikasi dan `Nexa Digital` |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_PRODUCTION` | Server Key Sandbox Midtrans dan `false` |
| `MIDTRANS_SIGNATURE_SECRET_KEY` | Signature Secret Key dari Midtrans Sandbox untuk memverifikasi notifikasi pembayaran |
| `INVOICE_CRON_SECRET` | Nilai acak privat. Buat di PowerShell dengan `php -r "echo bin2hex(random_bytes(32));"` |

Klik **Deploy**. Buka web dan tambahkan `/api/health` ke alamatnya. Respons API harus memuat `"status":"ok"`. Daftar akun klien untuk memeriksa koneksi database.

## 3. Aktifkan reminder lima menit

Di **cron-job.org**, pilih **Create cronjob**, masukkan `https://DOMAIN-ANDA.vercel.app/api/cron/invoices`, lalu pilih interval **Every 5 minutes**. Pada **Advanced**, pilih metode **POST** dan tambahkan header bernama `Authorization` dengan nilai `Bearer RAHASIA_ANDA`. Ganti `RAHASIA_ANDA` dengan nilai `INVOICE_CRON_SECRET`. Simpan, jalankan **Test run**, lalu periksa HTTP 200. [Panduan cron-job.org](https://cron-job.org/en/faq/)

## 4. Hubungkan Midtrans

Di dashboard **Midtrans Sandbox**, isi **Payment Notification URL** dengan `https://DOMAIN-ANDA.vercel.app/api/midtrans/notification`. Lakukan checkout uji ke email sendiri. Pastikan invoice masuk pada pemeriksaan berikutnya dan berubah menjadi `PAID` setelah pembayaran simulator berhasil. [Pengujian Sandbox Midtrans](https://docs.midtrans.com/docs/testing-payment-on-sandbox)
