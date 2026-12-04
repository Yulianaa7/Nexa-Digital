<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\PortfolioProject;
use Illuminate\Database\Seeder;

class NexaDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ServiceCatalogSeeder::class);

        // 2. SEED INITIAL ORDERS & INVOICES
        $ordersData = [
            [
                'id' => 'NXD-2026-081',
                'invoice_number' => 'INV-2026-00001',
                'service_id' => 'ui-ux-design',
                'service_name' => 'UI/UX Design',
                'package_id' => 'standard',
                'package_name' => 'Standard (Hingga 7 Layar Responsif)',
                'customer_name' => 'Rian Hidayat',
                'customer_email' => 'rian.hidayat@startupkita.id',
                'customer_phone' => '+62 812-9988-7766',
                'customer_company' => 'PT Logistik Kita Bersama',
                'order_date' => '2026-09-20',
                'deadline' => '2026-09-27',
                'price' => 1500000,
                'tax' => 165000,
                'discount' => 0,
                'total' => 1665000,
                'payment_method' => 'Bank Transfer BCA',
                'payment_status' => 'PAID',
                'project_status' => 'Sedang Dikerjakan',
                'progress' => 65,
                'assigned_team' => 'Dimas Arya (Lead UI/UX)',
                'requirements' => [
                    'title' => 'Redesain Aplikasi Mobile Kurir On-Demand',
                    'description' => 'Membutuhkan 7 layar utama untuk aplikasi kurir lokal: Splash, Login OTP, Beranda Peta, Pilih Layanan, Konfirmasi Ongkir, Pelacakan Driver Real-time, dan Riwayat Pesanan.',
                    'referenceUrl' => 'https://dribbble.com/tags/logistics-app',
                    'notes' => 'Mohon diperhatikan kontras warna agar mudah terbaca driver di luar ruangan saat siang hari.',
                ],
                'timeline' => [
                    ['stage' => 'Pesanan Diterima', 'date' => '20 Sep 2026, 09:30 WIB', 'status' => 'completed', 'desc' => 'Pembayaran terverifikasi otomatis via BCA Virtual Account.'],
                    ['stage' => 'Kebutuhan Proyek Dikirim', 'date' => '20 Sep 2026, 11:15 WIB', 'status' => 'completed', 'desc' => 'Klien mengirimkan dokumen brief dan referensi desain.'],
                    ['stage' => 'Proyek Dimulai', 'date' => '21 Sep 2026, 08:00 WIB', 'status' => 'completed', 'desc' => 'Kick-off meeting internal dan penyusunan user flow.'],
                    ['stage' => 'Pengembangan & Desain', 'date' => '22 Sep 2026, 14:00 WIB', 'status' => 'current', 'desc' => 'Eksplorasi wireframe dan visual high-fidelity di Figma (Progress 65%).'],
                    ['stage' => 'Review & Revisi', 'date' => 'Estimasi 25 Sep 2026', 'status' => 'pending', 'desc' => 'Sesi peninjauan oleh klien dan pengajuan catatan perbaikan.'],
                    ['stage' => 'Final Review', 'date' => 'Estimasi 26 Sep 2026', 'status' => 'pending', 'desc' => 'Pemeriksaan akhir kelengkapan aset dan prototipe.'],
                    ['stage' => 'Selesai & Serah Terima', 'date' => 'Estimasi 27 Sep 2026', 'status' => 'pending', 'desc' => 'Penyerahan link master Figma dan seluruh aset produksi.'],
                ],
                'messages' => [
                    ['id' => 1, 'sender' => 'Dimas Arya (Nexa Digital)', 'role' => 'agency', 'time' => '21 Sep 2026, 09:10 WIB', 'text' => 'Halo Mas Rian! Terima kasih sudah mempercayakan desain aplikasi kurirnya ke Nexa Digital.'],
                    ['id' => 2, 'sender' => 'Rian Hidayat (Klien)', 'role' => 'client', 'time' => '21 Sep 2026, 10:20 WIB', 'text' => 'Siap Mas Dimas. Mohon fokus ke layar tracking driver ya.'],
                ],
                'files' => [
                    ['name' => 'Brief_Kebutuhan_Proyek_NXD081.pdf', 'size' => '1.4 MB', 'type' => 'pdf', 'date' => '20 Sep 2026'],
                ],
            ],
            [
                'id' => 'NXD-2026-074',
                'invoice_number' => 'INV-2026-00002',
                'service_id' => 'front-end-development',
                'service_name' => 'Front End Development',
                'package_id' => 'standard',
                'package_name' => 'Standard (5 Halaman Web Responsif)',
                'customer_name' => 'Siti Rahmawati',
                'customer_email' => 'siti.rahma@berkahkuliner.com',
                'customer_phone' => '+62 856-1122-3344',
                'customer_company' => 'CV Berkah Kuliner Nusantara',
                'order_date' => '2026-09-12',
                'deadline' => '2026-09-20',
                'price' => 2750000,
                'tax' => 302500,
                'discount' => 0,
                'total' => 3052500,
                'payment_method' => 'QRIS Dinamis',
                'payment_status' => 'PAID',
                'project_status' => 'Selesai',
                'progress' => 100,
                'assigned_team' => 'Yusuf Maulana (Front End Dev)',
                'requirements' => [
                    'title' => 'Pengembangan Landing Page Profil Restoran & Menu',
                    'description' => 'Konversi desain Figma ke kode SvelteKit responsif dengan animasi transisi smooth dan form reservasi meja.',
                    'referenceUrl' => '',
                    'notes' => 'Pastikan gambar menu makanan dimuat dengan format WebP kompresi optimal.',
                ],
                'timeline' => [
                    ['stage' => 'Pesanan Diterima', 'date' => '12 Sep 2026, 14:00 WIB', 'status' => 'completed', 'desc' => 'Pembayaran lunas terverifikasi via QRIS.'],
                    ['stage' => 'Coding & Integrasi', 'date' => '15 Sep 2026, 17:00 WIB', 'status' => 'completed', 'desc' => 'Slicing HTML/CSS dan scripting logic selesai.'],
                    ['stage' => 'Selesai & Serah Terima', 'date' => '20 Sep 2026, 16:30 WIB', 'status' => 'completed', 'desc' => 'Kode repository Git dan live deploy berhasil dipindahkan ke klien.'],
                ],
                'messages' => [
                    ['id' => 1, 'sender' => 'Yusuf Maulana (Nexa Digital)', 'role' => 'agency', 'time' => '12 Sep 2026, 15:00 WIB', 'text' => 'Halo Bu Siti, tim kami mulai pengerjaan frontend hari ini.'],
                ],
                'files' => [
                    ['name' => 'Source_Code_Frontend_Build.zip', 'size' => '8.2 MB', 'type' => 'zip', 'date' => '20 Sep 2026'],
                ],
            ],
            [
                'id' => 'NXD-2026-092',
                'invoice_number' => 'INV-2026-00003',
                'service_id' => 'backend-development',
                'service_name' => 'Backend Development',
                'package_id' => 'standard',
                'package_name' => 'Standard (Full Authentication & API)',
                'customer_name' => 'Bambang Trianto',
                'customer_email' => 'bambang@fintechsolusi.id',
                'customer_phone' => '+62 813-4455-6677',
                'customer_company' => 'PT Solusi Finansial Cerdas',
                'order_date' => '2026-09-22',
                'deadline' => '2026-10-02',
                'price' => 3500000,
                'tax' => 385000,
                'discount' => 200000,
                'total' => 3685000,
                'payment_method' => 'Bank Transfer Mandiri',
                'payment_status' => 'PENDING',
                'project_status' => 'Menunggu Pembayaran',
                'progress' => 0,
                'assigned_team' => 'Andi Wijaya (Senior Backend)',
                'requirements' => [
                    'title' => 'Arsitektur REST API & Integrasi Dompet Digital',
                    'description' => 'Pembuatan 12 endpoint API untuk transaksi p2p lending mikro, autentikasi multi-faktor OTP SMS, dan webhook notifikasi otomatis.',
                    'referenceUrl' => '',
                    'notes' => 'Diperlukan penerapan rate-limiting ketat untuk mencegah brute-force login.',
                ],
                'timeline' => [
                    ['stage' => 'Pesanan Dibuat', 'date' => '22 Sep 2026, 10:15 WIB', 'status' => 'completed', 'desc' => 'Menunggu konfirmasi transfer bank Mandiri.'],
                    ['stage' => 'Verifikasi Pembayaran', 'date' => 'Sedang Berlangsung', 'status' => 'current', 'desc' => 'Sistem menunggu mutasi transfer rekening tujuan.'],
                ],
                'messages' => [],
                'files' => [],
            ],
        ];

        foreach ($ordersData as $o) {
            $order = Order::updateOrCreate(['id' => $o['id']], $o);

            Invoice::updateOrCreate(
                ['invoice_number' => $o['invoice_number']],
                [
                    'order_id' => $o['id'],
                    'issue_date' => $o['order_date'],
                    'due_date' => $o['deadline'],
                    'customer_name' => $o['customer_name'],
                    'customer_email' => $o['customer_email'],
                    'customer_phone' => $o['customer_phone'],
                    'customer_company' => $o['customer_company'],
                    'service_name' => $o['service_name'],
                    'package_name' => $o['package_name'],
                    'subtotal' => $o['price'],
                    'tax_amount' => $o['tax'],
                    'discount_amount' => $o['discount'],
                    'total_amount' => $o['total'],
                    'payment_method' => $o['payment_method'],
                    'status' => $o['payment_status'],
                    'notes' => 'Faktur resmi diterbitkan otomatis oleh sistem PT Nexa Digital Solusindo.',
                ]
            );
        }

        // 3. SEED PORTFOLIO PROJECTS
        $portfolioData = [
            [
                'id' => 'freshmart-ecommerce',
                'title' => 'FreshMart — Platform E-Commerce Produk Segar',
                'category' => 'Website & E-Commerce',
                'client' => 'PT Segar Nusantara Mandiri',
                'year' => '2026',
                'description' => 'Website e-commerce untuk pemesanan sayur, buah, dan daging segar harian dengan sistem pengiriman same-day dan payment gateway terintegrasi.',
                'metrics' => [
                    ['label' => 'Peningkatan Konversi', 'value' => '+42%'],
                    ['label' => 'Waktu Muat Rata-rata', 'value' => '0.9 Detik'],
                    ['label' => 'Pesanan Harian', 'value' => '350+ Order'],
                ],
                'technologies' => ['SvelteKit', 'Tailwind CSS', 'Laravel API', 'MySQL', 'Midtrans Payment'],
                'deliverables' => [
                    'Website Frontend SvelteKit responsif',
                    'Backend API manajemen katalog & checkout',
                    'Integrasi verifikasi pembayaran otomatis',
                ],
                'image_url' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'id' => 'carepal-health-app',
                'title' => 'CarePal — Aplikasi Mobile Pemantau Kesehatan Lansia',
                'category' => 'Mobile Application',
                'client' => 'Yayasan Sahabat Lansia Indonesia',
                'year' => '2026',
                'description' => 'Aplikasi mobile lintas platform yang memudahkan keluarga dan perawat memantau jadwal minum obat, tekanan darah, dan janji dokter lansia.',
                'metrics' => [
                    ['label' => 'Pengguna Aktif', 'value' => '15.000+'],
                    ['label' => 'Rating App Store', 'value' => '4.9 / 5.0'],
                    ['label' => 'Ketepatan Jadwal Obat', 'value' => '94%'],
                ],
                'technologies' => ['Flutter', 'Dart', 'Firebase', 'Laravel REST API', 'MySQL'],
                'deliverables' => [
                    'Aplikasi Android & iOS Flutter',
                    'Push notifications real-time pengingat obat',
                    'Dashboard web pelaporan untuk dokter wali',
                ],
                'image_url' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=800&q=80',
            ],
            [
                'id' => 'library-management-system',
                'title' => 'Sistem Manajemen Perpustakaan Digital Kampus',
                'category' => 'Web Application & Backend',
                'client' => 'Universitas Bina Cendekia',
                'year' => '2025',
                'description' => 'Sistem otomasi katalog buku, sirkulasi peminjaman barcode, dan repositori digital karya ilmiah mahasiswa berbasis web intranet dan public API.',
                'metrics' => [
                    ['label' => 'Koleksi Terindeks', 'value' => '45.000+ Buku'],
                    ['label' => 'Kecepatan Pencarian', 'value' => '< 50ms'],
                    ['label' => 'Efisiensi Pustakawan', 'value' => '3x Lebih Cepat'],
                ],
                'technologies' => ['React', 'Laravel Backend', 'MySQL', 'Redis', 'Docker'],
                'deliverables' => [
                    'Sistem peminjaman barcode cepat',
                    'Katalog pencarian buku full-text',
                    'Modul denda dan kartu anggota digital',
                ],
                'image_url' => 'https://images.unsplash.com/photo-1521587760476-6c12a4b040da?auto=format&fit=crop&w=800&q=80',
            ],
        ];

        foreach ($portfolioData as $p) {
            PortfolioProject::updateOrCreate(['id' => $p['id']], $p);
        }
    }
}
