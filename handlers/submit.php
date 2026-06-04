<?php

// if (!defined("BASE_PATH")) {
//     define("BASE_PATH", dirname(dirname(__DIR__)));
// }
// require_once BASE_PATH . "/common/bootstrap.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect(BASE_URL . "submit");
}

$mysqli = get_db();

$errors = [];
$artist_name = trim($_POST["artist_name"] ?? "");
$artist_email = trim($_POST["artist_email"] ?? "");
$title = trim($_POST["title"] ?? "");
$medium_id = isset($_POST["medium_id"]) ? (int) $_POST["medium_id"] : 0;
$year_raw = trim($_POST["year_created"] ?? "");
$dimensions = trim($_POST["dimensions"] ?? "");
$inspiration = trim($_POST["inspiration"] ?? "");
$agreement = isset($_POST["agreement"]);

if (!csrf_verify()) {
    $errors["form"] = "Your session expired. Please resubmit the form.";
}

if (
    $artist_email === "" ||
    !filter_var($artist_email, FILTER_VALIDATE_EMAIL) ||
    mb_strlen($artist_email) > 255
) {
    $errors["artist_email"] = "Please enter a valid email address.";
}
if ($title === "" || mb_strlen($title) > 255) {
    $errors["title"] = "Please enter a title (max 255 characters).";
}

if ($medium_id <= 0) {
    $errors["medium_id"] = "Please choose a medium.";
} else {
    $stmt = $mysqli->prepare("SELECT id FROM mediums WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $medium_id);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        $errors["medium_id"] = "The selected medium is invalid.";
    }
    $stmt->close();
}

$year_created = null;
if ($year_raw !== "") {
    if (!preg_match('/^\d{4}$/', $year_raw)) {
        $errors["year_created"] = "Year must be a 4-digit number.";
    } else {
        $y = (int) $year_raw;
        if ($y < 1900 || $y > (int) date("Y")) {
            $errors["year_created"] =
                "Year must be between 1900 and " . date("Y") . ".";
        } else {
            $year_created = $y;
        }
    }
}

if ($dimensions !== "" && mb_strlen($dimensions) > 100) {
    $errors["dimensions"] = "Dimensions must be 100 characters or less.";
}

if ($inspiration === "" || mb_strlen($inspiration) < 10) {
    $errors["inspiration"] = "Please share at least 10 characters about the work.";
}

if (!$agreement) {
    $errors["agreement"] = "You must confirm the rights agreement to submit.";
}

$image_relative_path = null;
$image_abs_destination = null;

if (!isset($_FILES["image"]) || $_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
    $errors["image"] = "Please upload an image of your artwork.";
} elseif ($_FILES["image"]["size"] > MAX_UPLOAD_SIZE) {
    $errors["image"] =
        "Image is too large. Maximum size is " .
        ((int) (MAX_UPLOAD_SIZE / 1024 / 1024)) .
        " MB.";
} else {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES["image"]["tmp_name"]);
    $allowed = ["image/jpeg" => "jpg", "image/png" => "png"];
    if (!isset($allowed[$mime])) {
        $errors["image"] = "Only JPEG and PNG images are accepted.";
    } else {
        // Enforce MAX_UPLOAD_PX so a 30000x30000 image can't OOM whatever
        // downstream tool opens it. getimagesize re-reads the file headers
        // and refuses anything that isn't a real image, which is a second
        // layer beneath the finfo MIME check.
        $img_info = @getimagesize($_FILES["image"]["tmp_name"]);
        if (!$img_info || !isset($img_info[0], $img_info[1])) {
            $errors["image"] =
                "Could not read the image. Please upload a real JPEG or PNG.";
        } elseif ($img_info[0] > MAX_UPLOAD_PX || $img_info[1] > MAX_UPLOAD_PX) {
            $errors["image"] =
                "Image dimensions are too large. Maximum is " .
                MAX_UPLOAD_PX .
                " pixels on either side.";
        } else {
            $ext = $allowed[$mime];
            // bin2hex(random_bytes(16)) is opaque and collision-resistant;
            // uniqid() leaks timestamp ordering and is partially predictable.
            $filename = "art_" . bin2hex(random_bytes(16)) . "." . $ext;
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }
            $image_abs_destination = UPLOAD_DIR . $filename;
            $image_relative_path = "uploads/" . $filename;
        }
    }
}

if ($errors) {
    http_response_code(422);
    header("Content-Type: application/json");
    echo json_encode(["ok" => false, "errors" => $errors, "message" => "Please correct the errors below."]);
    exit();
}

if (!move_uploaded_file($_FILES["image"]["tmp_name"], $image_abs_destination)) {
    http_response_code(500);
    header("Content-Type: application/json");
    echo json_encode(
        ["ok" => false,
        "errors" => ["image" => "Could not save the uploaded image. Please try again."],
        "message" => "Could not save the uploaded image. Please try again."]
    );
    exit();
}

// Atomic reference insert: generate a placeholder UNIQUE reference up front
// so two concurrent submits never collide on the empty string (the old code
// inserted with reference_number = '' then UPDATE'd, which broke against the
// NOT NULL UNIQUE constraint under concurrency). The placeholder is replaced
// by the canonical TCC-YYYY-NNNN form once we know the row id.
$placeholder_ref = "PENDING-" . bin2hex(random_bytes(8));

$stmt = $mysqli->prepare(
    "INSERT INTO artworks
        (reference_number, artist_name, artist_email, title, medium_id,
         year_created, dimensions, inspiration, image_path, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
);
$year_param = $year_created;
$stmt->bind_param(
    "ssssiisss",
    $placeholder_ref,
    $artist_name,
    $artist_email,
    $title,
    $medium_id,
    $year_param,
    $dimensions,
    $inspiration,
    $image_relative_path,
);
$stmt->execute();
$inserted_id = $mysqli->insert_id;
$stmt->close();

$reference =
    "TCC-" . date("Y") . "-" . str_pad((string) $inserted_id, 4, "0", STR_PAD_LEFT);
$stmt = $mysqli->prepare("UPDATE artworks SET reference_number = ? WHERE id = ?");
$stmt->bind_param("si", $reference, $inserted_id);
$stmt->execute();
$stmt->close();

$_SESSION["submission_ref"] = $reference;
$_SESSION["submission_title"] = $title;

header("Content-Type: application/json");
echo json_encode(["ok" => true, "redirect" => BASE_URL . "confirmation"]);
exit();
