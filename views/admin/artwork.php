<?php
// Admin artwork detail + actions

// if (!defined("BASE_PATH")) {
//     define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
// }
require_once BASE_PATH . "/common/bootstrap.php";
require_once BASE_PATH . "/admin/auth.php";

require_admin();

$page_title = "Artwork Detail";

$mysqli = get_db();

// Validate ID
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    http_response_code(404);
    echo "404 Not Found";
    exit();
}

// Fetch artwork with medium name
$stmt = $mysqli->prepare(
    'SELECT a.*, m.name AS medium
     FROM artworks a
     JOIN mediums m ON a.medium_id = m.id
     WHERE a.id = ?',
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$artwork = $result->fetch_assoc();
$stmt->close();

if (!$artwork) {
    http_response_code(404);
    echo "404 Not Found";
    exit();
}

// Determine button visibility states
$can_toggle_featured = $artwork["status"] === "approved";
$status_label = ucfirst($artwork["status"]);
$featured_label = $artwork["featured"] ? "Unfeature" : "Feature on Homepage";
$featured_icon = $artwork["featured"] ? "star" : "star_border";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($artwork["title"]) ?> - Admin - The Coastal Curator</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,700;1,400&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet"> 
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
  <base href="<?= BASE_URL ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css?v=<?= asset_ver(
      BASE_PATH . "/public/css/style.css",
  ) ?>">
</head>
<body>

<?php include BASE_PATH . "/includes/header-admin.php"; ?>

<main class="admin-main page-content">
  <div class="artwork-detail container container--narrow">

    <!-- Back link -->
    <div class="mb-3">
      <a href="admin/dashboard.php" class="btn btn-ghost btn-ghost--icon">
        <span class="material-symbols-outlined">arrow_back</span>
        Back to Dashboard
      </a>
    </div>

    <!-- Two-column layout -->
    <div class="artwork-detail__layout">

      <!-- Left: image -->
      <div class="artwork-detail__left">
        <div class="artwork-detail__image-wrapper">
          <?php if (!empty($artwork["image_path"])): ?>
          <img
            src="<?= esc(image_url($artwork["image_path"])) ?>"
            alt="<?= esc($artwork["title"]) ?>"
            class="artwork-detail__image"
          >
          <?php else: ?>
          <div class="artwork-detail__image-placeholder">
            <span class="material-symbols-outlined">image</span>
            <span>No image</span>
          </div>
          <?php endif; ?>

          <!-- Curator note overlapping bottom-right -->
          <?php if (!empty($artwork["curator_notes"])): ?>
          <div class="curator-note curator-note--overlap artwork-detail__curator-note">
            <p class="curator-note__text"><?= esc($artwork["curator_notes"]) ?></p>
            <p class="curator-note__attribution">- Curator's Note</p>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: everything else -->
      <div class="artwork-detail__right">

        <!-- Status/Visibility badges -->
        <div class="artwork-detail__badges">
          <span class="status-pill status-pill--<?= esc($artwork["status"]) ?>">
            <?= esc(ucfirst($artwork["status"])) ?>
          </span>
          <?php if ($artwork["status"] === "approved"): ?>
          <span class="visibility-badge <?= $artwork["featured"]
              ? "visibility-badge--visible"
              : "visibility-badge--hidden" ?>">
            <span class="material-symbols-outlined"><?= esc($featured_icon) ?></span>
            <?= $artwork["featured"] ? "Featured on Homepage" : "Not Featured" ?>
          </span>
          <?php endif; ?>
        </div>

        <!-- Title & Artist -->
        <div class="artwork-detail__header">
          <h1 class="artwork-detail__title"><?= esc($artwork["title"]) ?></h1>
          <p class="artwork-detail__artist"><?= esc($artwork["artist_name"]) ?></p>
        </div>

        <!-- Metadata grid -->
        <div class="artwork-detail__meta">
          <div class="artwork-detail__meta-item">
            <div class="artwork-detail__meta-label">Medium</div>
            <div class="artwork-detail__meta-value"><?= esc($artwork["medium"]) ?></div>
          </div>
          <div class="artwork-detail__meta-item">
            <div class="artwork-detail__meta-label">Year Created</div>
            <div class="artwork-detail__meta-value"><?= (int) $artwork[
                "year_created"
            ] ?></div>
          </div>
          <?php if (!empty($artwork["dimensions"])): ?>
          <div class="artwork-detail__meta-item">
            <div class="artwork-detail__meta-label">Dimensions</div>
            <div class="artwork-detail__meta-value"><?= esc(
                $artwork["dimensions"],
            ) ?></div>
          </div>
          <?php endif; ?>
          <div class="artwork-detail__meta-item">
            <div class="artwork-detail__meta-label">Submitted</div>
            <div class="artwork-detail__meta-value"><?= date(
                "M j, Y",
                strtotime($artwork["submitted_at"]),
            ) ?></div>
          </div>
          <?php if (!empty($artwork["reviewed_at"])): ?>
          <div class="artwork-detail__meta-item">
            <div class="artwork-detail__meta-label">Reviewed</div>
            <div class="artwork-detail__meta-value"><?= date(
                "M j, Y",
                strtotime($artwork["reviewed_at"]),
            ) ?></div>
          </div>
          <?php endif; ?>
        </div>

        <!-- Artist email -->
        <div class="artwork-detail__section mb-4">
          <div class="artwork-detail__meta-label mb-1">Artist Email</div>
          <div class="artwork-detail__meta-value">
            <a href="mailto:<?= esc($artwork["artist_email"]) ?>"><?= esc(
    $artwork["artist_email"],
) ?></a>
          </div>
        </div>

        <!-- Inspiration / History -->
        <div class="artwork-detail__section mb-4">
          <h2 class="artwork-detail__section-title">Inspiration & History</h2>
          <p class="artwork-detail__inspiration"><?= esc($artwork["inspiration"]) ?></p>
        </div>

        <!-- Rejection reason (shown when rejected) -->
        <?php if (
            $artwork["status"] === "rejected" &&
            !empty($artwork["rejection_reason"])
        ): ?>
        <div class="artwork-detail__section mb-4 reject-reason-display">
          <div class="artwork-detail__meta-label mb-1">Reason for Rejection</div>
          <p class="artwork-detail__inspiration"><?= esc(
              $artwork["rejection_reason"],
          ) ?></p>
        </div>
        <?php endif; ?>

        <!-- Curator Notes -->
        <div class="artwork-detail__section artwork-detail__notes-section">
          <h2 class="artwork-detail__section-title">Curator Notes</h2>
          <p class="artwork-detail__notes-hint">Saved notes appear as an overlay on the artwork image on the public gallery.</p>
          <form method="POST" action="<?= BASE_URL ?>handle/admin/artwork-action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_notes">
            <input type="hidden" name="artwork_id" value="<?= (int) $artwork["id"] ?>">
            <textarea
              class="artwork-detail__notes-textarea"
              name="curator_notes"
              rows="4"
              maxlength="5000"
              placeholder="Add a note about this artwork's context, significance, or story…"
            ><?= esc($artwork["curator_notes"] ?? "") ?></textarea>
            <button type="submit" class="btn btn-outline artwork-detail__notes-save">
              <span class="material-symbols-outlined">save</span>
              Save Note
            </button>
          </form>
        </div>

        <!-- Admin Action Buttons -->
        <div class="artwork-actions">
          <h2 class="artwork-actions__title">Admin Actions</h2>

          <div class="artwork-actions__buttons">

            <!-- 1. Approve -->
            <?php if ($artwork["status"] !== "approved"): ?>
            <form method="POST" action="<?= BASE_URL ?>handle/admin/artwork-action">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="approve">
              <input type="hidden" name="artwork_id" value="<?= (int) $artwork["id"] ?>">
              <button type="submit" class="btn btn-primary artwork-action-btn">
                <span class="material-symbols-outlined">check_circle</span>
                Approve
              </button>
            </form>
            <?php else: ?>
            <button type="button" class="btn btn-primary artwork-action-btn" disabled>
              <span class="material-symbols-outlined">check_circle</span>
              Approved
            </button>
            <?php endif; ?>

            <!-- 2. Reject (opens reason modal) -->
            <?php if ($artwork["status"] !== "rejected"): ?>
            <button type="button" class="btn btn-outline artwork-action-btn artwork-action-btn--reject" data-reject-open>
              <span class="material-symbols-outlined">block</span>
              Reject
            </button>
            <?php else: ?>
            <button type="button" class="btn btn-outline artwork-action-btn" disabled>
              <span class="material-symbols-outlined">block</span>
              Rejected
            </button>
            <?php endif; ?>

            <!-- 3. Toggle Featured (only if approved) -->
            <?php if ($can_toggle_featured): ?>
            <form method="POST" action="<?= BASE_URL ?>handle/admin/artwork-action">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_featured">
              <input type="hidden" name="artwork_id" value="<?= (int) $artwork["id"] ?>">
              <button type="submit" class="btn btn-primary btn-primary--secondary artwork-action-btn">
                <span class="material-symbols-outlined"><?= esc($featured_icon) ?></span>
                <?= esc($featured_label) ?>
              </button>
            </form>
            <?php endif; ?>

            <!-- 4. Archive -->
            <?php if ($artwork["status"] !== "archived"): ?>
            <form method="POST" action="<?= BASE_URL ?>handle/admin/artwork-action">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="archive">
              <input type="hidden" name="artwork_id" value="<?= (int) $artwork["id"] ?>">
              <button type="submit" class="btn btn-outline artwork-action-btn">
                <span class="material-symbols-outlined">archive</span>
                Archive
              </button>
            </form>
            <?php else: ?>
            <button type="button" class="btn btn-outline artwork-action-btn" disabled>
              <span class="material-symbols-outlined">archive</span>
              Archived
            </button>
            <?php endif; ?>

            <!-- 5. Delete -->
            <form method="POST" action="<?= BASE_URL ?>handle/admin/artwork-action" id="delete-form-<?= (int) $artwork["id"] ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="artwork_id" value="<?= (int) $artwork["id"] ?>">
              <button type="button" class="btn btn-outline artwork-action-btn artwork-action-btn--delete artwork-action-btn--reject" data-id="<?= (int) $artwork["id"] ?>">
                <span class="material-symbols-outlined">delete</span>
                Delete
              </button>
            </form>

          </div>
      </div><!-- /.artwork-detail__right -->

    </div><!-- /.artwork-detail__layout -->

    <!-- Reject reason modal -->
    <?php if ($artwork["status"] !== "rejected"): ?>
    <div class="modal" id="reject-modal" hidden>
      <div class="modal__backdrop" data-reject-close></div>
      <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="reject-modal-title">
        <form method="POST" action="<?= BASE_URL ?>handle/admin/artwork-action">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reject">
          <input type="hidden" name="artwork_id" value="<?= (int) $artwork["id"] ?>">
          <h2 class="modal__title" id="reject-modal-title">Reject Artwork</h2>
          <p class="modal__body">
            Let the artist know why this piece wasn&rsquo;t admitted. This note is
            saved with the submission for your records.
          </p>
          <label class="modal__label" for="rejection_reason">Reason for rejection</label>
          <textarea
            class="modal__textarea"
            id="rejection_reason"
            name="rejection_reason"
            rows="4"
            maxlength="5000"
            placeholder="e.g. Outside our current curatorial focus, image resolution too low to print&hellip;"
          ></textarea>
          <div class="modal__actions">
            <button type="button" class="btn btn-outline" data-reject-close>Cancel</button>
            <button type="submit" class="btn btn-primary btn-primary--danger">
              <span class="material-symbols-outlined">block</span>
              Reject Submission
            </button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>

  </div>
</main>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<?php include BASE_PATH . "/includes/footer.php"; ?>
</body>
</html>
