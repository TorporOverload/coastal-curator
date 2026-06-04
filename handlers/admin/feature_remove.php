<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
}

require_once BASE_PATH . "/common/bootstrap.php";
require_once BASE_PATH . "/admin/auth.php";

require_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    admin_respond(false, "Invalid request method.");
}

if (!csrf_verify()) {
    admin_respond(false, "Session expired. Please refresh and try again.");
}

$artwork_id = isset($_POST["artwork_id"]) ? (int) $_POST["artwork_id"] : 0;
if ($artwork_id <= 0) {
    admin_respond(false, "Invalid artwork ID.");
}

$mysqli = get_db();
$stmt = $mysqli->prepare(
    "UPDATE artworks SET featured = 0, featured_order = 0 WHERE id = ?",
);
$stmt->bind_param("i", $artwork_id);
$stmt->execute();
$stmt->close();

admin_respond(true, "Artwork removed from featured works.");
