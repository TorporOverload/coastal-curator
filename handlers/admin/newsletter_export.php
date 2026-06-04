<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
}
require_once BASE_PATH . "/common/bootstrap.php";
require_once BASE_PATH . "/admin/auth.php";

require_admin();

$mysqli = get_db();
$rows = $mysqli
    ->query("SELECT email, subscribed_at FROM newsletter_subscribers ORDER BY subscribed_at DESC")
    ->fetch_all(MYSQLI_ASSOC);

$filename = "newsletter-subscribers-" . date("Y-m-d") . ".csv";

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Cache-Control: no-cache, no-store");

// Defuse CSV/formula injection: a leading =, +, -, @, tab or CR makes Excel /
// Sheets treat a subscriber-supplied value as a live formula. Prefix with a
// single quote so it's rendered as literal text.
$csv_safe = static function (string $v): string {
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
};

$out = fopen("php://output", "w");
fputcsv($out, ["Email", "Subscribed At"]);
foreach ($rows as $row) {
    fputcsv($out, [$csv_safe($row["email"]), $csv_safe($row["subscribed_at"])]);
}
fclose($out);
exit();
