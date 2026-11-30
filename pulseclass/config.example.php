<?php
/**
 * PulseClass configuration template.
 *
 * Copy this file to config.php (which is git-ignored) and adjust the values.
 * Only includes/init.php loads it. Constants only, no logic.
 */

// Database connection. 127.0.0.1 avoids the slow IPv6 "localhost" lookup on Windows.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'pulse_class_db';
const DB_USER = 'root';
const DB_PASS = ''; // XAMPP default: root with an empty password

// URL path of the app on the server, no trailing slash. Used for the session cookie path.
const APP_BASE_PATH = '/pulseclass';

// PHP timezone for date functions.
const APP_TIMEZONE = 'Asia/Karachi';

// MariaDB connection time_zone as an offset (XAMPP has no named-timezone tables).
const DB_TIME_ZONE = '+05:00';

// Absolute public origin plus base path, no trailing slash (e.g. 'https://pulseclass.example.org').
// Leave '' on the LAN: this turns off the canonical link, og:url and the sitemap.
const APP_PUBLIC_URL = '';
