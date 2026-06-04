<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
}
require_once BASE_PATH . "/common/bootstrap.php";
require_once BASE_PATH . "/admin/auth.php";

require_admin();

header("Content-Type: application/json");

$q = trim($_GET["q"] ?? "");
if (mb_strlen($q) < 2) {
    echo json_encode([]);
    exit();
}

$mysqli = get_db();
$like = "%" . $q . "%";

$stmt = $mysqli->prepare(
    "SELECT a.id, a.title, a.artist_name, a.image_path, a.featured
     FROM artworks a
     WHERE a.status = 'approved'
       AND (a.title LIKE ? OR a.artist_name LIKE ?)
     ORDER BY a.title ASC
     LIMIT 10",
);
$stmt->bind_param("ss", $like, $like);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$out = [];
foreach ($rows as $r) {
    $out[] = [
        "id" => (int) $r["id"],
        "title" => $r["title"],
        "artist_name" => $r["artist_name"],
        "image_path" => image_url($r["image_path"]),
        "featured" => (int) $r["featured"],
    ];
}

echo json_encode($out);
exit();
