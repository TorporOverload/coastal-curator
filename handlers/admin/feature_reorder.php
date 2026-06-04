<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
}

require_once BASE_PATH . "/common/bootstrap.php";
require_once BASE_PATH . "/admin/auth.php";

require_admin();

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "POST required."]);
    exit();
}

if (!csrf_verify()) {
    echo json_encode(["success" => false, "message" => "CSRF check failed."]);
    exit();
}

$order = $_POST["order"] ?? [];
if (!is_array($order) || count($order) === 0) {
    echo json_encode(["success" => false, "message" => "No order provided."]);
    exit();
}

// The UI caps featured at 6, so an order payload longer than that is either a
// bug or an abuse attempt. Reject rather than letting a million-element array
// loop hit the DB.
if (count($order) > 6) {
    echo json_encode(["success" => false, "message" => "Too many entries (max 6)."]);
    exit();
}

$mysqli = get_db();
$stmt = $mysqli->prepare(
    "UPDATE artworks SET featured_order = ? WHERE id = ? AND featured = 1",
);

foreach ($order as $position => $artwork_id) {
    $artwork_id = (int) $artwork_id;
    $position = (int) $position + 1; // 1-based
    if ($artwork_id <= 0) {
        continue;
    }
    $stmt->bind_param("ii", $position, $artwork_id);
    $stmt->execute();
}
$stmt->close();

echo json_encode(["success" => true]);
exit();
