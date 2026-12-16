<?php
/**
 * Konfigurasi TapHadir.
 * Default sudah cocok untuk Laragon (MySQL user "root", password kosong).
 */
return [
    'db' => [
        'driver' => getenv('TH_DRIVER') ?: 'mysql',   // 'mysql' (Laragon) atau 'sqlite' (hanya untuk uji)
        'host'   => '127.0.0.1',
        'port'   => 3306,
        'name'   => 'taphadir',
        'user'   => 'root',
        'pass'   => '',
        'sqlite' => getenv('TH_SQLITE') ?: __DIR__ . '/storage/test.sqlite',
    ],
    'app' => [
        'name'     => 'TapHadir',
        'campus'   => 'Politeknik Manahijul Huda',
        'timezone' => 'Asia/Jakarta',
        // Panjang minimal UID agar kiosk mengirim otomatis tanpa menunggu tombol Enter
        'uid_min_length' => 8,
    ],
];
