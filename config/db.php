<?php

// require_once __DIR__ . '/config.php';

function _bootstrap_db(): void
{
    $host     = DB_HOST;
    $port     = DB_PORT;
    $dbname   = DB_NAME;
    $user     = DB_USER;
    $password = DB_PASS;

    mysqli_report(MYSQLI_REPORT_OFF);
    $admin_conn = new mysqli($host, 'root', '', '', $port);
    if ($admin_conn->connect_errno) {
        throw new RuntimeException("DB bootstrap failed (root connect): " . $admin_conn->connect_error);
    }

    // Strict reporting is on so any of the DDL statements failing raises an
    // exception that propagates to the caller instead of being silently swallowed.
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $user_esc = $admin_conn->real_escape_string($user);
    $pass_esc = $admin_conn->real_escape_string($password);
    $dbname_q = '`' . str_replace('`', '``', $dbname) . '`';

    $admin_conn->query("CREATE DATABASE IF NOT EXISTS $dbname_q CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $admin_conn->query("CREATE USER IF NOT EXISTS '$user_esc'@'localhost' IDENTIFIED BY '$pass_esc'");
    $admin_conn->query("ALTER USER '$user_esc'@'localhost' IDENTIFIED BY '$pass_esc'");

    try {
        $admin_conn->query("REVOKE ALL PRIVILEGES ON $dbname_q.* FROM '$user_esc'@'localhost'");
    } catch (\mysqli_sql_exception $e) {
        //
    }
    $admin_conn->query("GRANT SELECT, INSERT, UPDATE, DELETE ON $dbname_q.* TO '$user_esc'@'localhost'");
    $admin_conn->query("FLUSH PRIVILEGES");

    // One-time setup, run as root: only when the schema is absent. db.sql is the
    // single source of truth for tables + base seeds (mediums, admin);
    // seeds-artworks.sql adds demo artworks. Both run exactly once, here.
    $admin_conn->select_db($dbname);
    $table_check = $admin_conn->query("SHOW TABLES LIKE 'admins'");
    if ($table_check->num_rows == 0) {
        _run_sql_file($admin_conn, __DIR__ . '/db.sql');
        _run_sql_file($admin_conn, __DIR__ . '/seeds-artworks.sql');
    }

    $admin_conn->close();
}

/**
 * Execute every statement in a .sql file against $db. Used only by the one-time
 * bootstrap setup path, not on normal requests.
 */
function _run_sql_file(mysqli $db, string $path): void
{
    if (!is_file($path)) {
        return;
    }
    $sql = file_get_contents($path);
    if ($sql === false || trim($sql) === '') {
        return;
    }

    $db->multi_query($sql);
    while ($db->more_results() && $db->next_result()) {
    }
}

function get_db(): mysqli
{
    static $mysqli = null;
    if ($mysqli === null) {
        try {
            $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        } catch (\mysqli_sql_exception $e) {
            _bootstrap_db();
            $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        }
        $mysqli->set_charset('utf8mb4');
    }
    return $mysqli;
}
