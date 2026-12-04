<?php

namespace Database\Seeders;

use App\Models\Auditorium;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* akun admin */
        User::updateOrCreate(
            [
                'email' => 'admin@upnvj.ac.id',
            ],
            [
                'name' => 'Admin SIPADU',
                'nim_nip' => 'ADMIN-001',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        /* data auditorium */
        $auditoriums = [
            [
                'name' => 'Auditorium Bhineka Tunggal Ika (BTI)',
                'aliases' => ['Auditorium Bhineka Tunggal Ika (BTI)'],
                'lokasi_kampus' => 'UPNVJ - Kampus Pondok Labu',
            ],
            [
                'name' => 'Auditorium Gd. Dr. Wahidin Sudiro Husodo',
                'aliases' => ['Auditorium Gd. Dr. Wahidin Sudiro Husodo'],
                'lokasi_kampus' => 'UPNVJ - Kampus Pondok Labu',
            ],
            [
                'name' => 'Auditorium MERCe (Medical Education and Research Centre) UPNVJ',
                'aliases' => [
                    'Auditorium MERCe',
                    'Auditorium MERCe (Medical Education and Research Centre) UPNVJ',
                ],
                'lokasi_kampus' => 'UPNVJ - Kampus Limo',
            ],
            [
                'name' => 'Auditorium Tanah Airku',
                'aliases' => ['Auditorium Tanah Airku'],
                'lokasi_kampus' => 'UPNVJ - Kampus Limo',
            ],
        ];

        $hasLocationColumn = Schema::hasColumn('auditoriums', 'location');

        foreach ($auditoriums as $item) {
            $attributes = [
                'name' => $item['name'],
                'lokasi_kampus' => $item['lokasi_kampus'],
                'jam_mulai' => '07:00:00',
                'jam_selesai' => '17:00:00',
                'capacity' => null,
                'description' => 'Informasi kapasitas dan fasilitas menunggu konfirmasi pengelola.',
                'facilities' => [
                    'Informasi menyusul',
                ],
                'is_active' => true,
            ];

            if ($hasLocationColumn) {
                $attributes['location'] = $item['lokasi_kampus'];
            }

            // Cari berdasarkan nama lama atau nama baru agar record lama ter-update, bukan membuat duplikat
            $existing = Auditorium::whereIn('name', $item['aliases'])->orderBy('id')->first();

            if ($existing) {
                $existing->update($attributes);

                // Bersihkan duplikat tambahan jika terlanjur ada dan tidak terikat data bookings
                Auditorium::whereIn('name', $item['aliases'])
                    ->where('id', '!=', $existing->id)
                    ->whereDoesntHave('bookings')
                    ->delete();
            } else {
                Auditorium::create($attributes);
            }
        }

        /* konten sipadu: format JSON terstruktur agar konsisten di landing page,
- halaman konten informasi, dan halaman mahasiswa. */
        $contents = [
            [
                'key' => 'alur',
                'title' => 'Alur Pengajuan Peminjaman',
                'body' => json_encode([
                    'type' => 'alur',
                    'items' => [
                        ['title' => 'Pengajuan ke Fakultas', 'description' => 'Himpunan, BEM Fakultas, atau KSM mengajukan proposal dan surat peminjaman kepada pihak fakultas.'],
                        ['title' => 'Disposisi WaDek II', 'description' => 'Fakultas membuat permohonan peminjaman tempat dan sarana prasarana yang ditandatangani Dekanat (WaDek II).'],
                        ['title' => 'Verifikasi Ketersediaan', 'description' => 'Universitas memeriksa apakah ruangan tersedia atau telah digunakan pihak lain yang lebih dahulu mengajukan.'],
                        ['title' => 'Persetujuan Peminjaman', 'description' => 'Jika ruangan tersedia dan perizinan lengkap, peminjaman dapat disetujui oleh pengelola.'],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'sort_order' => 0,
            ],
            [
                'key' => 'sop',
                'title' => 'SOP Peminjaman Ruang Auditorium/Aula UPN Veteran Jakarta',
                'body' => json_encode([
                    'type' => 'sop',
                    'items' => [
                        ['title' => 'Pengajuan UKM', 'description' => 'UKM tingkat universitas dapat mengajukan proposal dan surat peminjaman ruangan langsung ke KoorBid Kemahasiswaan.'],
                        ['title' => 'Agenda Pihak Rektorat', 'description' => 'Jika ada acara yang jadwalnya bersamaan dengan pihak rektorat, pihak rektorat didahulukan.'],
                        ['title' => 'Bentrok Jadwal BEM & Himpunan', 'description' => 'Jika jadwal BEM dan Himpunan bersamaan, akan dilihat tingkat urgensi dan kepentingannya. Tingkat urgensi dan pentingnya acara ditentukan Kepala Biro Umum & Keuangan atas nama Rektor.'],
                        ['title' => 'Acara Eksternal vs Internal UPN', 'description' => 'Jika terdapat acara eksternal dan internal UPN yang jadwalnya bersamaan, akan dilihat tujuan masing-masing acara dan apakah narasumber berasal dari luar.'],
                        ['title' => 'Panduan Peminjaman Fakultas', 'description' => 'Cara/alur peminjaman ruangan di setiap fakultas dapat dilihat melalui http://bit.ly/AlurPeminjamanRuanganPerFakultas (hanya dapat diakses menggunakan email UPNVJ).'],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'sort_order' => 1,
            ],
            [
                'key' => 'faq',
                'title' => 'Frequently Asked Questions (FAQ)',
                'body' => json_encode([
                    'type' => 'faq',
                    'items' => [
                        ['question' => 'Apakah pengajuan langsung disetujui setelah dikirim?', 'answer' => 'Tidak. Setiap pengajuan akan diperiksa terlebih dahulu oleh Admin/pengelola auditorium untuk memastikan kelengkapan surat perizinan serta ketersediaan jadwal ruangan.'],
                        ['question' => 'Bagaimana cara mengetahui jadwal auditorium yang tersedia?', 'answer' => 'Anda dapat melihat jadwal yang sudah disetujui pada panel Peminjaman Mendatang di Beranda, atau langsung memilih auditorium dan tanggal pada formulir Ajukan Peminjaman. Sistem akan mendeteksi bentrok jam secara otomatis.'],
                        ['question' => 'Dokumen apa yang wajib diunggah saat mengajukan peminjaman?', 'answer' => 'Surat permohonan peminjaman ruangan dalam format PDF yang telah disahkan oleh WaDek II (untuk Ormawa Fakultas) atau KoorBid Kemahasiswaan (untuk UKM).'],
                        ['question' => 'Bagaimana jika status pengajuan saya Perlu Revisi atau Ditolak?', 'answer' => 'Buka menu Peminjaman Saya lalu klik pengajuan terkait untuk membaca catatan alasan dari Admin, kemudian lengkapi berkas perbaikan yang diminta atau ajukan ulang.'],
                        ['question' => 'Siapa yang diprioritaskan jika jadwal kegiatan bentrok di hari yang sama?', 'answer' => 'Agenda pihak rektorat didahulukan. Untuk bentrok antar organisasi mahasiswa, prioritas ditentukan berdasarkan tingkat urgensi acara oleh Kepala Biro Umum & Keuangan atas nama Rektor.'],
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'sort_order' => 2,
            ],
            [
                'key' => 'contact',
                'title' => 'Contact Person',
                'body' => 'Informasi contact person resmi akan dilengkapi oleh Admin/pengelola auditorium.',
                'sort_order' => 3,
            ],
        ];

        foreach ($contents as $content) {
            SiteContent::updateOrCreate(
                [
                    'key' => $content['key'],
                ],
                [
                    'title' => $content['title'],
                    'body' => $content['body'],
                    'sort_order' => $content['sort_order'],
                ]
            );
        }
    }
}