<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),

    // Foto auditorium & foto profil. Otomatis memakai bucket S3 (disk 'neon') bila AWS_BUCKET terisi.
    'media_disk' => env('MEDIA_DISK', env('AWS_BUCKET') ? 'neon' : 'public'),

    // Surat & proposal peminjaman (privat, hanya diakses lewat controller).
    'documents_disk' => env('DOCUMENTS_DISK', env('AWS_BUCKET_DOCS') ? 'neon_docs' : 'local'),

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL'), '/') . '/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        // Disk S3-compatible (bucket eksternal). Dipakai di Vercel karena filesystem-nya read-only.
        'neon' => [
            'driver' => 's3',
            'key' => env('NEON_S3_KEY', env('AWS_ACCESS_KEY_ID')),
            'secret' => env('NEON_S3_SECRET', env('AWS_SECRET_ACCESS_KEY')),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-2'),
            'bucket' => env('AWS_BUCKET'),

            // Terima dua nama variabel, supaya tidak salah nama di Vercel.
            'endpoint' => env('AWS_ENDPOINT_URL_S3', env('AWS_ENDPOINT')),

            // URL publik bucket. Wajib agar Storage::disk('neon')->url($path) menghasilkan
            // alamat yang benar untuk foto auditorium dan foto profil.
            'url' => env('AWS_URL'),

            'use_path_style_endpoint' => filter_var(
                env('AWS_USE_PATH_STYLE_ENDPOINT', true),
                FILTER_VALIDATE_BOOLEAN
            ),

            // true = error upload/hapus muncul di Runtime Logs, tidak gagal diam-diam.
            'throw' => true,
            'report' => true,

            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        ],

        // Bucket PRIVATE untuk surat & proposal. Tidak punya 'url': akses lewat controller
        // (Storage::disk(...)->response()) atau temporaryUrl().
        'neon_docs' => [
            'driver' => 's3',
            'key' => env('NEON_S3_KEY', env('AWS_ACCESS_KEY_ID')),
            'secret' => env('NEON_S3_SECRET', env('AWS_SECRET_ACCESS_KEY')),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-2'),
            'bucket' => env('AWS_BUCKET_DOCS'),
            'endpoint' => env('AWS_ENDPOINT_URL_S3', env('AWS_ENDPOINT')),
            'use_path_style_endpoint' => filter_var(
                env('AWS_USE_PATH_STYLE_ENDPOINT', true),
                FILTER_VALIDATE_BOOLEAN
            ),
            'throw' => true,
            'report' => true,
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
