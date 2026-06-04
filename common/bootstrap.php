<?php

require_once __DIR__ . '/../config/config.php';

// On localhost show errors to to help with development
// anywhere else it is suppressed and logged instead so a DB or
// query failure can never leak SQL / stack traces / paths to a visitor.
// visitors see detailed error messages locally, but only a generic message elsewhere.

$visit_is_local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', ''], true);
ini_set('display_errors', $visit_is_local ? '1' : '0');
ini_set('log_errors', '1');

// Deterministic mysqli reporting: throw on errors so they can't be silently swallowed.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

set_exception_handler(function (\Throwable $e) use ($visit_is_local): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if ($visit_is_local) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'Something went wrong. Please try again later.';
    }
    exit;
});

if (session_status() === PHP_SESSION_NONE) {
    $is_https = (
        (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
    );

    session_name(SESSION_COOKIE_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../config/db.php';
