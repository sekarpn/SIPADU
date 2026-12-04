<?php

$organization = [
    'faculties' => [
        'Fakultas Ilmu Sosial dan Ilmu Politik (FISIP)',
        'Fakultas Ekonomi dan Bisnis (FEB)',
        'Fakultas Ilmu Komputer (FIK)',
        'Fakultas Kedokteran (FK)',
        'Fakultas Ilmu Kesehatan (FIKES)',
        'Fakultas Hukum (FH)',
        'Fakultas Teknik (FT)',
    ],

    // Program studi dikelompokkan berdasarkan fakultas agar pilihan mahasiswa saling terkait.
    'study_programs' => [
        'Fakultas Ilmu Sosial dan Ilmu Politik (FISIP)' => [
            'S1 Ilmu Komunikasi', 'S1 Hubungan Internasional', 'S1 Ilmu Politik',
            'S1 Sains Informasi', 'S1 Kajian Film, Televisi, dan Media',
            'S2 Ilmu Komunikasi', 'S2 Hubungan Internasional', 'S2 Ilmu Politik',
        ],
        'Fakultas Ekonomi dan Bisnis (FEB)' => [
            'D3 Perbankan dan Keuangan', 'D3 Akuntansi', 'S1 Manajemen', 'S1 Akuntansi',
            'S1 Ekonomi Pembangunan', 'S1 Ekonomi Syariah', 'S2 Manajemen', 'S2 Akuntansi',
        ],
        'Fakultas Ilmu Komputer (FIK)' => [
            'D3 Sistem Informasi', 'S1 Informatika', 'S1 Sistem Informasi', 'S1 Sains Data', 'S2 Sistem Informasi',
        ],
        'Fakultas Kedokteran (FK)' => [
            'S1 Kedokteran', 'S1 Farmasi', 'S1 Biologi', 'Profesi Pendidikan Profesi Dokter',
            'Profesi Pendidikan Profesi Apoteker', 'S2 Sains Biomedis', 'Spesialis Radiologi',
        ],
        'Fakultas Ilmu Kesehatan (FIKES)' => [
            'D3 Keperawatan', 'D3 Fisioterapi', 'S1 Keperawatan', 'S1 Kesehatan Masyarakat',
            'S1 Gizi', 'S1 Fisioterapi', 'Profesi Pendidikan Profesi Ners',
            'S2 Kesehatan Masyarakat', 'S2 Keperawatan',
        ],
        'Fakultas Hukum (FH)' => ['S1 Hukum', 'S1 Hukum Bisnis', 'S2 Hukum', 'S3 Hukum'],
        'Fakultas Teknik (FT)' => [
            'S1 Teknik Mesin', 'S1 Teknik Industri', 'S1 Teknik Perkapalan',
            'S1 Teknik Elektro', 'S1 Teknik Logistik',
        ],
    ],

    // Daftar organisasi mahasiswa berdasarkan file LIST ORMAWA_UKM_KSM UPNVJ 2025.
    'student_organizations' => [
        'ORMAWA Tingkat Universitas' => [
            'Badan Eksekutif Mahasiswa (BEM) UPNVJ',
            'Majelis Permusyawaratan Mahasiswa (MPM) UPNVJ',
        ],
        'UKM Universitas' => [
            'LDK UKM USWAH',
            'Hindu Dharma',
            'Keluarga Mahasiswa Katolik (KMK)',
            'Persekutuan Mahasiswa Kristen (PMK) AGAPE',
            'Seni Tari Veteran Jakarta',
            'Paduan Suara Mahasiswa Gita Advayatva',
            'Teater Hijau 51',
            'UPN Band Veteran (UBV)',
            'LPM ASPIRASI',
            'Master Of Ceremony (MC)',
            'Fotografi dan Videografi (UFO)',
            'Bulu Tangkis',
            'Bola Voli',
            'Basket Veteran Jakarta',
            'Tarung Derajat',
            'Catur (CUVETJA)',
            'JU JIT-SU Veteran Jakarta',
            'Pencak Silat Veteran Jakarta',
            'Veteran Conference',
            'KSR PMI UPNVJ',
            'AIESEC',
            'Taekwondo Veteran Jakarta',
            'Content Creator Club (C3)',
            'Jakarta Veteran E-Sport',
            'Mahasiswa Pencinta Alam (MAPALA)',
            'Resimen Mahasiswa',
            'Sepakbola',
            'Forum Penerima Beasiswa Kartu Jakarta Mahasiswa Unggul (FKJMU)',
            'Forum Mahasiswa Bidikmisi Kartu Indonesia Pintar Kuliah (FORMASI KIP)',
            'Korps Protokoler',
            'Himpunan Pengusaha Muda Indonesia Perguruan Tinggi UPNVJ (HIPMI PT)',
            'Veteran Consulting Club (VCC)',
            'Society Of Renewable Energy',
        ],
        'Fakultas Teknik (FT)' => [
            'HMTM',
            'HMTI',
            'HMTP',
            'HMTE',
            'BEM FT',
            'SENAT FT',
            'KSM IoT',
            'KSM JALASATVA',
            'KSM MEKATRONIK',
            'KSM REKSA TEAM',
            'KSMI IRON',
            'KSM Skuadron Nusantara',
        ],
        'Fakultas Ilmu Sosial dan Ilmu Politik' => [
            'SM FISIP',
            'BEM FISIP',
            'HIMAIKOM',
            'HIMAHI',
            'HIMAPOL',
            'HIMASIFO',
            'FPCI (Foreign Policy Community of Indonesia)',
            'FOP (Frame of Photography)',
            'TIM PROTOKOLER',
            'FOURTYFIVE RADIO',
            'FIVE TV',
            'COMIC (Community Islamic Center of FISIP)',
            'EOS (English of Siloence)',
            'FIBER PRODUCTION',
        ],
        'Fakultas Hukum' => [
            'BEM FH',
            'SM FH',
            'FRDM (Forum Riset dan Debat Mahasiswa)',
            'UPS (Unit Peradilan Semu)',
            'FKI (Forum Komunikasi Islam)',
            'ILSA CHAPTER UPNVJ',
        ],
        'Fakultas Kedokteran' => [
            'BEM Fakultas Kedokteran',
            'Bursa Kedokteran',
            'KSM Veteran Education Research and Science Association',
            'Senat Mahasiswa Fakultas Kedokteran',
            'KBK “AVICENNA”',
            "AMSA (Asian Medical Students' Association)",
            'KSM-KEDOKTERAN',
            'PMK Fakultas Kedokteran UPNVJ',
            'FKI ASY-SYIFA',
            'Himpunan Mahasiswa Farmasi',
        ],
        'Fakultas Ekonomi dan Bisnis' => [
            'MPM FEB',
            'BEM FEB',
            'HIMA S1 Manajemen',
            'HIMA S1 Akuntansi',
            'HIMA D3 Perbankan',
            'HIMA Eksyar',
            'HIMA EP',
            'HIMA D3 Akuntansi',
            'Tax Center',
            'EDC',
            'BI Corner',
            'KSPM',
            'KSEI Useful FEB',
            'KSM Rohis Al Jihad',
        ],
        'Fakultas Ilmu Komputer' => [
            'BEM FIK',
            'SENAT FIK',
            'HIMA Informatika',
            'HIMA S1 Sistem Informasi',
            'HIMA D3 Sistem Informasi',
            'KSM Ar-Risalah',
            'KSM Android',
            'KSM Multimedia',
            'KSM Robotika',
            'KSM Cyber Security',
        ],
        'Fakultas Ilmu Kesehatan' => [
            'BEM FIKES',
            'SENAT FIKES',
            'HIMA S1 Keperawatan',
            'HIMA D3 Keperawatan',
            'HIMA S1 Fisioterapi',
            'HIMA D3 Fisioterapi',
            'HIMA S1 Gizi',
            'HIMA S1 Kesehatan Masyarakat',
            'KSM An-Nahl',
            'KSM Batavia',
        ],
    ],

    // Unit kerja mengikuti nama yang terlihat pada bagan struktur organisasi yang diberikan.
    'employee_units' => [
        'Rektorat',
        'Senat',
        'Dewan Pertimbangan',
        'Satuan Pengawas Internal',
        'Fakultas Ilmu Sosial dan Ilmu Politik',
        'Fakultas Ekonomi dan Bisnis',
        'Fakultas Ilmu Komputer',
        'Fakultas Kedokteran',
        'Fakultas Ilmu Kesehatan',
        'Fakultas Hukum',
        'Fakultas Teknik',
        'Lembaga Penelitian dan Pengabdian kepada Masyarakat',
        'Lembaga Penjaminan Mutu dan Pengembangan Pembelajaran',
        'Biro Akademik, Kemahasiswaan, dan Kerjasama',
        'Bagian Akademik',
        'Biro Perencanaan, Keuangan, dan Umum',
        'Bagian Umum',
        'Subbagian Pengadaan Barang dan Jasa',
        'UPA Perpustakaan',
        'UPA Bahasa',
        'UPA Laboratorium Terpadu',
        'UPA Layanan Uji Kompetensi',
        'UPA Pengembangan Karier dan Kewirausahaan',
        'UPA Teknologi Informasi dan Komunikasi',
        'Kelompok Jabatan Fungsional',
    ],

    // Pilihan jabatan umum yang berkaitan dengan susunan pada bagan organisasi.
    'positions' => [
        'Rektor', 'Wakil Rektor', 'Dekan', 'Wakil Dekan', 'Ketua Senat', 'Anggota Senat',
        'Ketua Dewan Pertimbangan', 'Anggota Dewan Pertimbangan', 'Kepala Satuan Pengawas Internal',
        'Kepala Biro', 'Kepala Bagian', 'Kepala Subbagian', 'Kepala Lembaga', 'Kepala UPA',
        'Ketua Program Studi', 'Sekretaris Program Studi', 'Dosen', 'Tenaga Kependidikan',
        'Staf / Pelaksana', 'Pejabat Fungsional',
    ],
];

// Urutkan seluruh pilihan dropdown secara alfabetis (A-Z).
foreach (['faculties', 'employee_units', 'positions'] as $listKey) {
    sort($organization[$listKey], SORT_NATURAL | SORT_FLAG_CASE);
}

foreach ($organization['study_programs'] as &$programs) {
    sort($programs, SORT_NATURAL | SORT_FLAG_CASE);
}
unset($programs);

return $organization;

