<?php

// if (!defined("BASE_PATH")) {
//     define("BASE_PATH", dirname(dirname(__DIR__)));
// }

// require_once BASE_PATH . "/common/bootstrap.php";

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["ok" => false, "error" => "Method not allowed."]);
    exit();
}

if (!csrf_verify()) {
    http_response_code(403);
    echo json_encode([
        "ok" => false,
        "error" => "Session expired. Please refresh and try again.",
    ]);
    exit();
}

$email = trim($_POST["email"] ?? "");

if (
    $email === "" ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    mb_strlen($email) > 255
) {
    http_response_code(422);
    echo json_encode([
        "ok" => false,
        "error" => "Please enter a valid email address.",
    ]);
    exit();
}

$db = get_db();
$stmt = $db->prepare("INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->close();

echo json_encode(["ok" => true, "message" => "You're subscribed."]);
