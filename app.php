<?php
/**
 * Global application configuration.
 * Set timezone & other shared constants here.
 */

if (!defined('SES_TIMEZONE')) {
    $timezone = getenv('SES_TIMEZONE') ?: 'Asia/Kolkata';
    date_default_timezone_set($timezone);
    define('SES_TIMEZONE', $timezone);
}

if (!defined('SES_EDITOR_CDN')) {
    define('SES_EDITOR_CDN', getenv('SES_EDITOR_CDN') ?: 'https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js');
}

