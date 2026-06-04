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

$name = trim($_POST["name"] ?? "");

if ($name === "" || mb_strlen($name) > 100) {
    admin_respond(false, "Medium name must be between 1 and 100 characters.");
}

$mysqli = get_db();

$stmt = $mysqli->prepare("SELECT id FROM mediums WHERE name = ? LIMIT 1");
$stmt->bind_param("s", $name);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc()) {
    $stmt->close();
    admin_respond(false, "A medium with that name already exists.");
}
$stmt->close();

// Don't rely on exception mode here — check the result explicitly so a duplicate
// that slipped past the pre-check (or any failed insert) can't be reported as a
// success with id:0. errno 1062 is the duplicate-key case.
$stmt = $mysqli->prepare("INSERT INTO mediums (name) VALUES (?)");
$stmt->bind_param("s", $name);

try {
    $ok = $stmt->execute();
} catch (mysqli_sql_exception $e) {
    $ok = false;
}

if (!$ok) {
    $duplicate = ($stmt->errno === 1062);
    $stmt->close();
    admin_respond(false, $duplicate ? "A medium with that name already exists." : "Could not add medium.");
}

$new_id = (int) $stmt->insert_id;
$stmt->close();

if ($new_id <= 0) {
    admin_respond(false, "Could not add medium.");
}

admin_respond(true, "Medium added.", ["id" => $new_id, "name" => $name]);
