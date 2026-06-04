<?php

// Admin artwork action endpoint (POST). Handles approve / reject / archive /
// toggle_featured / feature / unfeature / delete, plus optional curator notes save.

require_once BASE_PATH . "/admin/auth.php";

require_admin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect(BASE_URL . "admin/dashboard");
}

// Both the operation and its target ride inside the CSRF-protected POST body and
// never the query string.

$id = (int) ($_POST["artwork_id"] ?? 0);

if (!csrf_verify()) {
    if ($id > 0) {
        redirect(BASE_URL . "admin/artwork?id=" . $id);
    }
    redirect(BASE_URL . "admin/dashboard");
}

if ($id <= 0) {
    redirect(BASE_URL . "admin/dashboard");
}

$action = $_POST["action"] ?? "";
$allowed = [
    "approve",
    "reject",
    "archive",
    "toggle_featured",
    "feature",
    "unfeature",
    "delete",
    "save_notes",
];
if (!in_array($action, $allowed, true)) {
    redirect(BASE_URL . "admin/dashboard.php");
}

$mysqli = get_db();

$stmt = $mysqli->prepare(
    "SELECT id, image_path, status, featured FROM artworks WHERE id = ? LIMIT 1",
);
$stmt->bind_param("i", $id);
$stmt->execute();
$art = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$art) {
    header("Content-Type: application/json");
    echo json_encode(["success" => false, "message" => "Artwork not found."]);
    exit();
}

$referer = $_SERVER["HTTP_REFERER"] ?? "";
// Match both clean-URL (/admin/artwork?id=) and direct-file (/admin/artwork.php?id=) forms.
$from_detail = (bool) preg_match('#/admin/artwork(?:\.php)?\?#', $referer);

$response_type = "success";
$response_text = "";

$set_response = function (string $type, string $text) use (&$response_type, &$response_text): void {
    $response_type = $type;
    $response_text = $text;
};

switch ($action) {
    case "approve":
        $stmt = $mysqli->prepare(
            "UPDATE artworks
             SET status = 'approved', rejection_reason = NULL, reviewed_at = NOW()
             WHERE id = ?",
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $set_response("success", "Artwork approved.");
        break;

    case "reject":
        $reason = trim($_POST["rejection_reason"] ?? "");
        if (mb_strlen($reason) > 5000) {
            $reason = mb_substr($reason, 0, 5000);
        }
        $reason = $reason === "" ? null : $reason;
        $stmt = $mysqli->prepare(
            "UPDATE artworks
             SET status = 'rejected', featured = 0, featured_order = 0,
                 rejection_reason = ?, reviewed_at = NOW()
             WHERE id = ?",
        );
        $stmt->bind_param("si", $reason, $id);
        $stmt->execute();
        $stmt->close();
        $set_response("success", "Artwork rejected.");
        break;

    case "archive":
        $stmt = $mysqli->prepare(
            "UPDATE artworks
             SET status = 'archived', featured = 0, featured_order = 0
             WHERE id = ?",
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $set_response("success", "Artwork archived.");
        break;

    case "feature":
    case "toggle_featured":
        if ($art["status"] !== "approved") {
            $set_response("error", "Only approved artworks can be featured.");
            break;
        }

        // For toggle: if currently featured, unfeature instead.
        if ($action === "toggle_featured" && (int) $art["featured"] === 1) {
            $stmt = $mysqli->prepare(
                "UPDATE artworks SET featured = 0, featured_order = 0 WHERE id = ?",
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            $set_response("success", "Removed from featured works.");
            break;
        }

        if ((int) $art["featured"] === 1) {
            $set_response("info", "Already featured.");
            break;
        }

        $cur = (int) $mysqli
            ->query("SELECT COUNT(*) AS c FROM artworks WHERE featured = 1")
            ->fetch_assoc()["c"];
        if ($cur >= 6) {
            $set_response("error", "Featured slots are full (6/6). Remove one first.");
            break;
        }

        $next_order = (int) $mysqli
            ->query(
                "SELECT COALESCE(MAX(featured_order), 0) + 1 AS n FROM artworks WHERE featured = 1",
            )
            ->fetch_assoc()["n"];

        $stmt = $mysqli->prepare(
            "UPDATE artworks SET featured = 1, featured_order = ? WHERE id = ?",
        );
        $stmt->bind_param("ii", $next_order, $id);
        $stmt->execute();
        $stmt->close();
        $set_response("success", "Artwork featured on homepage.");
        break;

    case "unfeature":
        $stmt = $mysqli->prepare(
            "UPDATE artworks SET featured = 0, featured_order = 0 WHERE id = ?",
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $set_response("success", "Removed from featured works.");
        break;

    case "save_notes":
        $notes = trim($_POST["curator_notes"] ?? "");
        if (mb_strlen($notes) > 5000) {
            $notes = mb_substr($notes, 0, 5000);
        }
        $stmt = $mysqli->prepare(
            "UPDATE artworks SET curator_notes = ? WHERE id = ?",
        );
        $stmt->bind_param("si", $notes, $id);
        $stmt->execute();
        $stmt->close();
        $set_response("success", "Curator notes saved.");
        break;

    case "delete":
        $image_path = $art["image_path"];
        $stmt = $mysqli->prepare("DELETE FROM artworks WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        // Only remove the physical file for locally-stored uploads, and only
        // if no other artwork still references it.
        //  image_path is repo-relative under public/.
        if (!empty($image_path) && !preg_match('#^https?://#i', $image_path)) {
            $still_used = $mysqli->prepare(
                "SELECT 1 FROM artworks WHERE image_path = ? LIMIT 1",
            );
            $still_used->bind_param("s", $image_path);
            $still_used->execute();
            $shared = (bool) $still_used->get_result()->fetch_row();
            $still_used->close();

            if (!$shared) {
                $rel = ltrim($image_path, "/");
                if (strncmp($rel, "public/", 7) !== 0) {
                    $rel = "public/" . $rel;
                }
                $abs = BASE_PATH . "/" . $rel;
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
        }

        header("Content-Type: application/json");
        echo json_encode([
            "success"  => true,
            "message"  => "Artwork deleted.",
            "action"   => "delete",
            "redirect" => BASE_URL . "admin/dashboard.php",
        ]);
        exit();
}

header("Content-Type: application/json");
echo json_encode([
    "success" => $response_type !== "error",
    "message" => $response_text,
    "action"  => $action,
    "id"      => $id,
]);
exit();
