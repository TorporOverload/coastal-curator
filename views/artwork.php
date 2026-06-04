<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(__DIR__)));
}
require_once BASE_PATH . "/common/bootstrap.php";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    redirect(BASE_URL . "gallery.php");
}

$mysqli = get_db();

$stmt = $mysqli->prepare(
    "SELECT a.*, m.name AS medium_name
     FROM artworks a
     JOIN mediums m ON a.medium_id = m.id
     WHERE a.id = ? AND a.status = 'approved'
     LIMIT 1",
);
$stmt->bind_param("i", $id);
$stmt->execute();
$artwork = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$artwork) {
    redirect(BASE_URL . "gallery.php");
}

/* Echoes — first two related works, in the same medium when possible */
$stmt = $mysqli->prepare(
    "SELECT id, title, artist_name, image_path
     FROM artworks
     WHERE status = 'approved' AND medium_id = ? AND id != ?
     ORDER BY submitted_at DESC
     LIMIT 2",
);
$stmt->bind_param("ii", $artwork["medium_id"], $artwork["id"]);
$stmt->execute();
$echoes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Pad with any other approved works if we got fewer than 2 in the same medium */
if (count($echoes) < 2) {
    $exclude = array_merge([$artwork["id"]], array_column($echoes, "id"));
    $placeholders = implode(",", array_fill(0, count($exclude), "?"));
    $need = 2 - count($echoes);
    $sql = "SELECT id, title, artist_name, image_path
            FROM artworks
            WHERE status = 'approved' AND id NOT IN ($placeholders)
            ORDER BY submitted_at DESC
            LIMIT ?";
    $stmt = $mysqli->prepare($sql);
    $args = array_merge($exclude, [$need]);
    $stmt->bind_param(str_repeat("i", count($args)), ...$args);
    $stmt->execute();
    $extra = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $echoes = array_merge($echoes, $extra);
}

/* Similar = same medium, excluding the current work AND the echoes */
$similar_exclude = array_merge([$artwork["id"]], array_column($echoes, "id"));
$placeholders = implode(",", array_fill(0, count($similar_exclude), "?"));
$sql = "SELECT a.id, a.title, a.artist_name, a.image_path, m.name AS medium
        FROM artworks a
        JOIN mediums m ON a.medium_id = m.id
        WHERE a.status = 'approved' AND a.medium_id = ?
          AND a.id NOT IN ($placeholders)
        ORDER BY a.submitted_at DESC
        LIMIT 4";
$stmt = $mysqli->prepare($sql);
$types = "i" . str_repeat("i", count($similar_exclude));
$args = array_merge([$artwork["medium_id"]], $similar_exclude);
$stmt->bind_param($types, ...$args);
$stmt->execute();
$similar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Pad similar with any other approved works if we have fewer than 4 */
if (count($similar) < 4) {
    $exclude = array_merge($similar_exclude, array_column($similar, "id"));
    $placeholders = implode(",", array_fill(0, count($exclude), "?"));
    $need = 4 - count($similar);
    $sql = "SELECT a.id, a.title, a.artist_name, a.image_path, m.name AS medium
            FROM artworks a
            JOIN mediums m ON a.medium_id = m.id
            WHERE a.status = 'approved' AND a.id NOT IN ($placeholders)
            ORDER BY a.submitted_at DESC
            LIMIT ?";
    $stmt = $mysqli->prepare($sql);
    $args = array_merge($exclude, [$need]);
    $stmt->bind_param(str_repeat("i", count($args)), ...$args);
    $stmt->execute();
    $extra = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $similar = array_merge($similar, $extra);
}

/* Derive an orientation for the hero image. We don't persist it, so pick by id
 so the same work always renders the same way. */
$ORIENTS = ["p", "l", "s", "p", "l"];
$hero_orient = $ORIENTS[$artwork["id"] % count($ORIENTS)];
$echo_orients = ["l", "p"]; // large + small

$css_ver = asset_ver(BASE_PATH . "/public/css/style.css");

$active_page = "gallery";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($artwork["title"]) ?> - The Coastal Curator</title>
  <meta name="description" content="<?= esc(
      mb_substr($artwork["inspiration"], 0, 160),
  ) ?>">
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
  <div class="container">

    <a class="detail-back" href="gallery.php">
      <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
      Back to Ocean Collection
    </a>

    <div class="detail-grid">
      <div>
        <div class="detail-image orient-<?= esc($hero_orient) ?>">
          <img src="<?= esc(image_url($artwork["image_path"])) ?>"
               alt="<?= esc($artwork["title"]) ?>">
        </div>
        <?php if (!empty($artwork["curator_notes"])): ?>
          <div class="detail-curator-card">
            <div class="detail-curator-label">Curator's Note</div>
            <p class="detail-curator-quote">&ldquo;<?= esc(
                $artwork["curator_notes"],
            ) ?>&rdquo;</p>
          </div>
        <?php endif; ?>
      </div>

      <aside class="detail-right">
        <div class="detail-eyebrow">Original Artwork</div>
        <h1 class="detail-title"><?= esc($artwork["title"]) ?></h1>

        <div class="detail-artist-block">
          <div class="detail-artist-name"><?= esc($artwork["artist_name"]) ?></div>
          <div class="detail-artist-meta">
            <?php if (!empty($artwork["year_created"])): ?>
              <?= (int) $artwork["year_created"] ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="detail-section">
          <div class="detail-section-label">Inspiration &amp; History</div>
          <p class="detail-section-body"><?= nl2br(
              esc($artwork["inspiration"]),
          ) ?></p>
        </div>

        <div class="detail-tech-grid">
          <div>
            <div class="detail-tech-label">Medium</div>
            <div class="detail-tech-value"><?= esc($artwork["medium_name"]) ?></div>
          </div>
          <?php if (!empty($artwork["dimensions"])): ?>
            <div>
              <div class="detail-tech-label">Dimensions</div>
              <div class="detail-tech-value"><?= esc($artwork["dimensions"]) ?></div>
            </div>
          <?php endif; ?>
          <?php if (!empty($artwork["year_created"])): ?>
            <div>
              <div class="detail-tech-label">Year</div>
              <div class="detail-tech-value"><?= (int) $artwork[
                  "year_created"
              ] ?></div>
            </div>
          <?php endif; ?>
          <div>
            <div class="detail-tech-label">Reference</div>
            <div class="detail-tech-value"><?= esc(
                $artwork["reference_number"],
            ) ?></div>
          </div>
        </div>

        <div class="detail-actions">
          <a class="btn btn-primary" href="contact.php?topic=loan&ref=<?= esc(
              urlencode($artwork["reference_number"]),
          ) ?>">
            Inquire about acquisition
          </a>
          <a class="btn btn-outline" href="gallery.php">
            View Full Collection
          </a>
        </div>
      </aside>
    </div>

    <?php if (count($echoes) > 0 || count($similar) > 0): ?>
      <div style="padding-top:48px;">
        <span class="eyebrow">Adjacent Works</span>
        <h2 class="section-heading" style="margin-top:8px;">Echoes of the <em>Coast</em></h2>
      </div>

      <?php if (count($echoes) > 0): ?>
        <div class="echoes-grid">
          <?php if (isset($echoes[0])): ?>
            <a class="echoes-card" href="artwork.php?id=<?= (int) $echoes[0]["id"] ?>">
              <div class="echoes-large orient-<?= esc($echo_orients[0]) ?>">
                <img src="<?= esc(image_url($echoes[0]["image_path"])) ?>" alt="<?= esc($echoes[0]["title"]) ?>" loading="lazy">
              </div>
              <div class="echoes-meta">
                <div class="echoes-title"><?= esc($echoes[0]["title"]) ?></div>
                <div class="echoes-sub"><?= esc($echoes[0]["artist_name"]) ?></div>
              </div>
            </a>
          <?php endif; ?>
          <?php if (isset($echoes[1])): ?>
            <a class="echoes-card" href="artwork.php?id=<?= (int) $echoes[1]["id"] ?>">
              <div class="echoes-small orient-<?= esc($echo_orients[1]) ?>">
                <img src="<?= esc(image_url($echoes[1]["image_path"])) ?>" alt="<?= esc($echoes[1]["title"]) ?>" loading="lazy">
              </div>
              <div class="echoes-meta">
                <div class="echoes-title"><?= esc($echoes[1]["title"]) ?></div>
                <div class="echoes-sub"><?= esc($echoes[1]["artist_name"]) ?></div>
              </div>
            </a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if (count($similar) > 0): ?>
        <div class="art-grid" style="padding-top:12px;grid-auto-rows:auto;">
          <?php
          $orients = ["p", "l", "p", "s"];
          foreach ($similar as $i => $s):
              $o = $orients[$i % 4]; ?>
            <a class="art-card" href="artwork.php?id=<?= (int) $s["id"] ?>">
              <div class="art-card-image orient-<?= esc($o) ?>">
                <img src="<?= esc(image_url($s["image_path"])) ?>" alt="<?= esc($s["title"]) ?>" loading="lazy">
              </div>
              <div class="art-card-meta">
                <div class="art-card-title"><?= esc($s["title"]) ?></div>
                <div class="art-card-artist"><?= esc($s["artist_name"]) ?></div>
                <?php if (!empty($s["medium"])): ?>
                  <div class="art-card-medium"><?= esc($s["medium"]) ?></div>
                <?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php endif; ?>

  </div>

  <?php include BASE_PATH . "/includes/footer.php"; ?>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
