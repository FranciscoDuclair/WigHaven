<?php
/**
 * Debug Configuration
 * Set DEBUG_MODE to true for development, false for production
 */

// Set to false in production to hide PHP errors from customers
define('DEBUG_MODE', false);

// You can enable debug mode by changing this to true
// define('DEBUG_MODE', true);

return [
    'debug_mode' => DEBUG_MODE,
    'show_errors' => DEBUG_MODE,
    'log_errors' => true, // Always log errors even in production
    'error_log_file' => __DIR__ . '/../logs/error.log'
];
