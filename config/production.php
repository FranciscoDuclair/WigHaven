<?php
/**
 * Production Configuration for Hostinger Deployment
 * Database: u535806934_wighaven
 * Host: greenyellow-otter-376475.hostingersite.com
 */

// Production Database Configuration
define('DB_HOST', 'sql201.infinityfree.com');
define('DB_NAME', 'u535806934_wighaven');
define('DB_USER', 'u535806934_wighaven');
define('DB_PASS', '@Lebao666');
define('DB_CHARSET', 'utf8mb4');

// Production Environment Settings
define('ENVIRONMENT', 'production');
define('DEBUG_MODE', false);
define('ERROR_REPORTING', false);

// Site Configuration
define('SITE_URL', 'https://greenyellow-otter-376475.hostingersite.com');
define('SITE_NAME', 'Wig Haven');
define('ADMIN_EMAIL', 'admin@wighaven.com');

// Noupia Payment Configuration (Production)
define('NOUPIA_DEVELOPER_KEY', 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1');
define('NOUPIA_SUBSCRIPTION_KEY', 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no');
define('NOUPIA_BASE_URL', 'https://api.noupia.com');
define('NOUPIA_DEMO_MODE', false);
define('NOUPIA_WEBHOOK_SECRET', 'wh_secret_wig_haven_production_2024');
define('NOUPIA_FEE_PERCENTAGE', 2.0);
define('NOUPIA_MINIMUM_FEE', 10);
define('NOUPIA_DEFAULT_CURRENCY', 'XAF');

// Security Settings
define('SESSION_SECURE', true);
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Strict');

// File Upload Settings
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'webp']);

// Cache Settings
define('CACHE_ENABLED', true);
define('CACHE_DURATION', 3600); // 1 hour

// Email Configuration (if needed)
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', 'noreply@greenyellow-otter-376475.hostingersite.com');
define('SMTP_PASSWORD', ''); // Set this if using SMTP

// Logging
define('LOG_ERRORS', true);
define('LOG_FILE', __DIR__ . '/../logs/error.log');

// Performance Settings
define('GZIP_COMPRESSION', true);
define('BROWSER_CACHE_DURATION', 86400); // 24 hours

// Security Headers
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

// Error Handling for Production
if (!DEBUG_MODE) {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_FILE);
}

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_secure', SESSION_SECURE ? '1' : '0');
    ini_set('session.cookie_httponly', SESSION_HTTPONLY ? '1' : '0');
    ini_set('session.cookie_samesite', SESSION_SAMESITE);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
?>
