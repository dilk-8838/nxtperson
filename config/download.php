<?php

return [
    /*
    |--------------------------------------------------------------------------
    | NxtPerson App Distribution & Download Configuration
    |--------------------------------------------------------------------------
    | Configure direct distribution URLs for mobile applications.
    | When native APK or app store links become available, set their URLs in .env.
    | If null, the download page transparently presents the Progressive Web App (PWA)
    | alternative without fabricating nonfunctional store links.
    */

    'app_name' => 'NxtPerson Agritech',
    'app_version' => env('NXTPERSON_APP_VERSION', '1.2.0'),
    'updated_at' => 'November 2026',

    // Android App Distribution Configuration
    'android' => [
        'apk_url' => env('NXTPERSON_APK_URL', null),
        'play_store_url' => env('NXTPERSON_PLAY_STORE_URL', null),
        'min_version' => 'Android 8.0 (Oreo) or higher',
        'file_size' => '14.8 MB',
        'package_name' => 'com.nxtperson.agritech',
        'status_note' => 'Native Android APK is not yet released for direct download. Install the Progressive Web App immediately below for instant full-featured access.',
    ],

    // Apple iOS App Distribution Configuration
    'ios' => [
        'app_store_url' => env('NXTPERSON_APP_STORE_URL', null),
        'min_version' => 'iOS 14.0 or higher (iPhone & iPad)',
        'pwa_supported' => true,
        'status_note' => 'iOS App Store edition currently in review. Install instantly via Safari "Add to Home Screen".',
    ],

    // Progressive Web App (PWA) Configuration
    'pwa' => [
        'enabled' => true,
        'manifest_url' => '/manifest.json',
        'service_worker_url' => '/sw.js',
        'supported_browsers' => ['Google Chrome', 'Microsoft Edge', 'Samsung Internet', 'Brave', 'Safari'],
    ],

    // QR Code Configuration
    'qr' => [
        // Production domain URL encoded into the QR code
        'target_url' => env('NXTPERSON_DOWNLOAD_PAGE_URL', 'https://nxtperson.com/download-app'),
    ],
];
