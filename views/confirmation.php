<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(__DIR__)));
}
require_once BASE_PATH . "/common/bootstrap.php";

if (empty($_SESSION["submission_ref"])) {
    redirect(BASE_URL . "submit.php");
}

$ref = $_SESSION["submission_ref"];
$title = $_SESSION["submission_title"] ?? "";
unset($_SESSION["submission_ref"], $_SESSION["submission_title"]);

$css_ver = asset_ver(BASE_PATH . "/public/css/style.css");

$active_page = "submit";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Submission Received - The Coastal Curator</title>
  <meta name="robots" content="noindex,nofollow">
  <base href="<?= BASE_URL ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,700;1,400;1,700&family=Manrope:wght@300;400;500;600;700&display=swap">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css?v=<?= $css_ver ?>">
</head>
<body>

<?php include BASE_PATH . "/includes/nav.php"; ?>

<div class="page page-fade">
  <div class="confirm-page">
    <div class="confirm-card">

      <div class="confirm-check" aria-hidden="true">
        <span class="material-symbols-outlined">check</span>
      </div>

      <h1 class="confirm-h1">Submission Received</h1>

      <p class="confirm-body">
        Thank you for entrusting us with
        <?php if ($title !== ""): ?>
          <em>&ldquo;<?= esc($title) ?>&rdquo;</em>.
        <?php else: ?>
          your work.
        <?php endif; ?>
        Our curatorial panel will review your piece within <strong>5–7 working days</strong>.
        You&rsquo;ll hear from us by email at the address you provided - whether the news is
        admittance, archive, or a kind decline.
      </p>

      <div class="confirm-ref">
        <div class="confirm-ref-label">Reference Number</div>
        <div class="confirm-ref-value"><?= esc($ref) ?></div>
      </div>

      <div class="confirm-timeline">
        <div class="confirm-step complete">
          <div class="confirm-dot">
            <span class="material-symbols-outlined">check</span>
          </div>
          <div class="confirm-step-h">Submission received</div>
          <div class="confirm-step-d">Today</div>
        </div>
        <div class="confirm-step">
          <div class="confirm-dot">2</div>
          <div class="confirm-step-h">Curator review</div>
          <div class="confirm-step-d">5–7 working days</div>
        </div>
        <div class="confirm-step">
          <div class="confirm-dot">3</div>
          <div class="confirm-step-h">Decision notified</div>
          <div class="confirm-step-d">By email</div>
        </div>
      </div>

      <div class="confirm-actions">
        <a class="btn btn-outline" href="submit.php">Submit Another Work</a>
        <a class="btn btn-primary" href="gallery.php">Return to Gallery</a>
      </div>

    </div>
  </div>

  <?php include BASE_PATH . "/includes/footer.php"; ?>
</div>

</body>
</html>
