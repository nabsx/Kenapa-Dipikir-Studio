<?php

return [
    // Kecepatan voice-over untuk estimasi durasi. Ubah lewat KDP_WPM di .env.
    'words_per_minute' => (int) env('KDP_WPM', 150),

    // Disk untuk file produksi. Ganti ke disk S3 kelak tanpa mengubah kode modul.
    'storage_disk' => env('KDP_STORAGE_DISK', 'local'),

    // Batas ukuran upload (MB). php.ini tetap harus lebih besar, lihat README.
    'uploads' => [
        'image_mb' => (int) env('KDP_UPLOAD_IMAGE_MB', 10),
        'audio_mb' => (int) env('KDP_UPLOAD_AUDIO_MB', 100),
        'video_mb' => (int) env('KDP_UPLOAD_VIDEO_MB', 1024),
        'file_mb' => (int) env('KDP_UPLOAD_FILE_MB', 20),
        'brand_mb' => (int) env('KDP_UPLOAD_BRAND_MB', 200),
    ],
];
