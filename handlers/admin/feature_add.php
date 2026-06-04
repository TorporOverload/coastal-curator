<?php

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
    "SELECT id, status, featured FROM artworks WHERE id = ? LIMIT 1",
);
$stmt->bind_param("i", $artwork_id);
$stmt->execute();
$art = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$art) {
    admin_respond(false, "Artwork not found.");
}
if ($art["status"] !== "approved") {
    admin_respond(false, "Only approved artworks can be featured.");
}
if ((int) $art["featured"] === 1) {
    admin_respond(true, "Already featured.");
}

$cur_featured = (int) $mysqli
    ->query("SELECT COUNT(*) AS c FROM artworks WHERE featured = 1")
    ->fetch_assoc()["c"];
if ($cur_featured >= 6) {
    admin_respond(false, "You can feature at most six works at a time. Remove one first.");
}

$next_order = (int) $mysqli
    ->query(
        "SELECT COALESCE(MAX(featured_order), 0) + 1 AS n FROM artworks WHERE featured = 1",
    )
    ->fetch_assoc()["n"];

$stmt = $mysqli->prepare(
    "UPDATE artworks SET featured = 1, featured_order = ? WHERE id = ?",
);
$stmt->bind_param("ii", $next_order, $artwork_id);
$stmt->execute();
$stmt->close();

admin_respond(true, "Artwork added to featured works.");
