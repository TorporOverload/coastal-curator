<?php

// if (!defined("BASE_PATH")) {
//     define("BASE_PATH", dirname(dirname(__DIR__)));
// }

// require_once BASE_PATH . "/common/bootstrap.php";

if (($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") !== "XMLHttpRequest") {
    http_response_code(400);
    respond(false, "This endpoint only accepts AJAX requests.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    respond(false, "Method not allowed.");
}

if (!csrf_verify()) {
    http_response_code(403);
    respond(false, "Session expired. Please refresh and try again.");
}

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$topic = trim($_POST["topic"] ?? "general");
$message = trim($_POST["message"] ?? "");

$allowed_topics = ["general", "submission", "press", "loan"];
if (!in_array($topic, $allowed_topics, true)) {
    $topic = "general";
}

if ($name === "" || mb_strlen($name) > 255) {
    http_response_code(422);
    respond(false, "Please enter your name.");
}
if (
    $email === "" ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    mb_strlen($email) > 255
) {
    http_response_code(422);
    respond(false, "That email address doesn't look right.");
}
if ($message === "" || mb_strlen($message) < 10) {
    http_response_code(422);
    respond(false, "Please write a short message (at least 10 characters).");
}
if (mb_strlen($message) > 4000) {
    http_response_code(422);
    respond(false, "Message is too long (4000 characters maximum).");
}

$db = get_db();
$stmt = $db->prepare(
    "INSERT INTO contact_messages (name, email, topic, message) VALUES (?, ?, ?, ?)",
);
$stmt->bind_param("ssss", $name, $email, $topic, $message);
$stmt->execute();
$stmt->close();

// TODO: forward to the registrar's inbox via mail() or queue.

respond(true, "Letter received. We'll write back soon.", ["email" => $email]);
