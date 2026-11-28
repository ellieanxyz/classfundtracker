<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // Change to your MySQL username
define('DB_PASS', '');             // Change to your MySQL password
define('DB_NAME', 'classfundtracker');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'Class Fund Tracker');
define('SITE_URL', 'http://localhost/classfundtracker');
define('WEEKLY_CONTRIBUTION', 10); // ₱10/week rule

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}