<?php

return [
    // Leave MONITOR_ALERT_EMAIL blank to log alerts instead of sending mail.
    'alert_email' => env('MONITOR_ALERT_EMAIL'),
    'alert_cooldown_minutes' => (int) env('MONITOR_ALERT_COOLDOWN_MINUTES', 60),

    'health_url' => env('MONITOR_HEALTH_URL') ?: rtrim((string) env('APP_URL', ''), '/').'/up',
    'health_user' => env('MONITOR_HEALTH_USER'),
    'health_password' => env('MONITOR_HEALTH_PASSWORD'),
    'http_timeout_seconds' => (int) env('MONITOR_HTTP_TIMEOUT_SECONDS', 10),

    'scheduler_max_age_minutes' => (int) env('MONITOR_SCHEDULER_MAX_AGE_MINUTES', 5),
    'backup_max_age_hours' => (int) env('MONITOR_BACKUP_MAX_AGE_HOURS', 48),
    'queue_max_failed_jobs' => (int) env('MONITOR_QUEUE_MAX_FAILED_JOBS', 0),
    'queue_max_pending_minutes' => (int) env('MONITOR_QUEUE_MAX_PENDING_MINUTES', 15),

    'log_path' => env('MONITOR_LOG_PATH') ?: storage_path('logs'),
    'error_window_minutes' => (int) env('MONITOR_ERROR_WINDOW_MINUTES', 15),
    'error_threshold' => (int) env('MONITOR_ERROR_THRESHOLD', 20),

    'audit_report_path' => 'reports/audits',
    'composer_bin' => env('MONITOR_COMPOSER_BIN', 'composer'),
    'npm_bin' => env('MONITOR_NPM_BIN', 'npm'),
    'audit_timeout_seconds' => (int) env('MONITOR_AUDIT_TIMEOUT_SECONDS', 600),
];
