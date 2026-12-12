<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),

    // Foto auditorium & foto profil. Otomatis memakai bucket S3 (disk 'neon') bila AWS_BUCKET terisi.
    'media_disk' => env('MEDIA_DISK', env('AWS_BUCKET') ? 'neon' : 'public'),

    // Surat & proposal peminjaman (privat, hanya diakses lewat controller).
    'documents_disk' => env('DOCUMENTS_DISK', env('AWS_BUCKET') ? 'neon' : 'local'),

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
            'url' => env('APP_URL') . '/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        'neon' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-2'),
            'bucket' => env('AWS_BUCKET'),
            'endpoint' => env('AWS_ENDPOINT_URL_S3'),
            'use_path_style_endpoint' => true,
            'throw' => true,
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
