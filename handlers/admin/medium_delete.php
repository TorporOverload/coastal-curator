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
    admin_respond(false, "Session expired. Please try again.");
}

$medium_id = isset($_POST["medium_id"]) ? (int) $_POST["medium_id"] : 0;
if ($medium_id <= 0) {
    admin_respond(false, "Invalid medium.");
}

$mysqli = get_db();

$stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM artworks WHERE medium_id = ?");
$stmt->bind_param("i", $medium_id);
$stmt->execute();
$count = (int) $stmt->get_result()->fetch_assoc()["c"];
$stmt->close();

if ($count > 0) {
    admin_respond(false, "Cannot remove — this medium has artworks attached.");
}

$stmt = $mysqli->prepare("DELETE FROM mediums WHERE id = ?");
$stmt->bind_param("i", $medium_id);
$stmt->execute();
$stmt->close();

admin_respond(true, "Medium deleted.");
