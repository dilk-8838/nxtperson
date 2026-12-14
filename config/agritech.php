<?php

return [
    /*
    |--------------------------------------------------------------------------
    | FPO Weightment Discrepancy Tolerance Percentage
    |--------------------------------------------------------------------------
    |
    | Defines the allowable variance between declared delivery quantity and
    | measured net weight before a formal discrepancy exception is raised.
    | Default is 5.0% (standard APMC/Mandi trade tolerance).
    | Set to 0.0 for zero tolerance.
    |
    */
    'weight_discrepancy_tolerance_percentage' => (float) env('AGRITECH_WEIGHT_TOLERANCE_PERCENT', 5.0),

    /*
    |--------------------------------------------------------------------------
    | Separation of Duties Policy
    |--------------------------------------------------------------------------
    |
    | When true, prevents the same user who performed quality tests/inspection
    | from approving the final commercial quality grade on that delivery.
    |
    */
    'enforce_separation_of_duties' => (bool) env('AGRITECH_SEPARATION_OF_DUTIES', true),

    /*
    |--------------------------------------------------------------------------
    | High-Value Refund Escalation Threshold (in paise)
    |--------------------------------------------------------------------------
    */
    'high_value_refund_threshold_paise' => (int) env('AGRITECH_HIGH_VALUE_REFUND_THRESHOLD_PAISE', 5000000),

    /*
    |--------------------------------------------------------------------------
    | Default Sampling Method
    |--------------------------------------------------------------------------
    */
    'default_sampling_method' => 'Manual Composite Sampling (BIS/IS 4333)',

    /*
    |--------------------------------------------------------------------------
    | Weighbridge Operational Limits (in kg)
    |--------------------------------------------------------------------------
    */
    'weighbridge' => [
        'min_gross_weight_kg' => 10.0,
        'max_gross_weight_kg' => 60000.0, // 60 MT weighbridge limit
    ],

    /*
    |--------------------------------------------------------------------------
    | SQLite WAL-Safe Backup & Disaster Recovery Policy
    |--------------------------------------------------------------------------
    */
    'backup' => [
        'enabled' => (bool) env('AGRITECH_BACKUP_ENABLED', false),
        'schedule_hours' => 6,
        'daily_retention_days' => 30,
        'monthly_retention_months' => 12,
        'rpo_hours' => 6,
        'rto_hours' => 4,
        'require_tls_in_transit' => (bool) env('AGRITECH_BACKUP_REQUIRE_TLS', true),
        'storage_path' => env('AGRITECH_BACKUP_PATH', storage_path('app/backups/sqlite')),
        'replica_disk' => env('AGRITECH_BACKUP_REPLICA_DISK'),
        'replica_prefix' => env('AGRITECH_BACKUP_REPLICA_PREFIX', 'sqlite-backups'),
        'chunk_size_bytes' => (int) env('AGRITECH_BACKUP_CHUNK_BYTES', 1048576),
        'min_free_space_multiplier' => 2.5,
        'alert_email' => env('AGRITECH_BACKUP_ALERT_EMAIL'),
        'alert_webhook_url' => env('AGRITECH_BACKUP_ALERT_WEBHOOK_URL'),
    ],
];
