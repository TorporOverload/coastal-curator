<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(__DIR__)));
}
require_once BASE_PATH . "/common/bootstrap.php";

$mysqli = get_db();
$mediums = $mysqli
    ->query("SELECT id, name FROM mediums ORDER BY name ASC")
    ->fetch_all(MYSQLI_ASSOC);

$strip = $mysqli
    ->query(
        "SELECT image_path FROM artworks WHERE status = 'approved' ORDER BY submitted_at DESC LIMIT 12",
    )
    ->fetch_all(MYSQLI_ASSOC);

$strip_urls = array_map(fn($r) => image_url($r["image_path"]), $strip);

$max_size_mb = (int) (MAX_UPLOAD_SIZE / 1024 / 1024);

$avatars = [
    UPLOAD_URL . "avatar_01.jpg",
    UPLOAD_URL . "avatar_02.jpg",
    UPLOAD_URL . "avatar_03.jpg",
];

$css_ver = asset_ver(BASE_PATH . "/public/css/style.css");

$active_page = "submit";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Submit Your Artwork - The Coastal Curator</title>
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

  <div class="submit-grid">

    <!-- ============ Left: editorial sidebar ============ -->
    <aside class="submit-sidebar">
      <div>
        <span class="eyebrow">Artist Submissions</span>
        <h1 style="margin-top:12px;">
          Share Your <em>Vision</em> With The World.
        </h1>
      </div>
      <p>
        We accept submissions from artists working in any coastal idiom. Each piece is reviewed
        by our standing curatorial panel within five to seven working days.
      </p>

      <div class="submit-quote-card">
        <span class="submit-quote-icon">&ldquo;</span>
        <p class="submit-quote-body">
          The sea does not audition. It admits. We try, in our small way, to do the same.
        </p>
        <div class="submit-quote-attr">Hawwa Iqbal - Founding Curator</div>
      </div>

      <div class="submit-social">
        <div class="submit-avatars">
          <?php foreach ($avatars as $a): ?>
            <div class="submit-avatar">
              <img src="<?= esc($a) ?>" alt="">
            </div>
          <?php endforeach; ?>
        </div>
        <div class="submit-social-text">Join 400+ coastal artists</div>
      </div>
    </aside>

    <!-- ============ Right: form card ============ -->
    <div class="submit-form-wrap">
      <form class="submit-form-card"
            method="POST"
            action="<?= BASE_URL ?>handle/submit"
            enctype="multipart/form-data"
            id="submit-form"
            novalidate>
        <?= csrf_field() ?>

        <span class="eyebrow">New Submission</span>
        <h2>Tell Us About <em>Your Work</em></h2>

        <div class="form-row-2">
          <div class="field">
            <label class="field-label" for="artist_name">Artist's Name *</label>
            <input class="field-input"
                   id="artist_name" name="artist_name" type="text"
                   placeholder="Julian Marés"
                   required maxlength="255">
          </div>
          <div class="field">
            <label class="field-label" for="artist_email">Email Address *</label>
            <input class="field-input"
                   id="artist_email" name="artist_email" type="email"
                   placeholder="julian@example.com"
                   required maxlength="255">
          </div>
        </div>

        <div class="form-row-1">
          <div class="field">
            <label class="field-label" for="title">Artwork Title *</label>
            <input class="field-input"
                   id="title" name="title" type="text"
                   placeholder="The Silent Horizon"
                   required maxlength="255">
          </div>
        </div>

        <div class="form-row-2">
          <div class="field">
            <label class="field-label" for="medium_id">Medium *</label>
            <select class="field-select"
                    id="medium_id" name="medium_id" required>
              <option value="">Select a medium…</option>
              <?php foreach ($mediums as $m): ?>
                <option value="<?= (int) $m["id"] ?>"><?= esc($m["name"]) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label class="field-label" for="year_created">Year Created</label>
            <input class="field-input"
                   id="year_created" name="year_created" type="number"
                   min="1900" max="<?= (int) date("Y") ?>"
                   placeholder="<?= (int) date("Y") ?>">
          </div>
        </div>

        <div class="form-row-1">
          <div class="field">
            <label class="field-label" for="dimensions">
              Dimensions <span class="muted">(optional)</span>
            </label>
            <input class="field-input"
                   id="dimensions" name="dimensions" type="text"
                   placeholder="e.g. 120 × 90 cm"
                   maxlength="100">
          </div>
        </div>

        <div class="form-row-1">
          <div class="field">
            <label class="field-label" for="inspiration">Inspiration &amp; History *</label>
            <textarea class="field-textarea"
                      id="inspiration" name="inspiration" rows="5"
                      placeholder="Tell us the story behind the piece…"
                      required minlength="10"></textarea>
          </div>
        </div>

        <div class="form-row-1">
          <label class="field-label">Artwork Upload *</label>
          <label class="upload-zone" id="upload-zone" for="image">
            <div class="upload-icon" aria-hidden="true">
              <span class="material-symbols-outlined">cloud_upload</span>
            </div>
            <div class="upload-text" id="upload-text">Drop your file here, or browse</div>
            <div class="upload-hint">JPEG or PNG · max <?= $max_size_mb ?>MB</div>
            <input type="file" id="image" name="image"
                   accept="image/jpeg,image/png" required>
          </label>
        </div>

        <div class="submit-row">
          <div class="checkbox-row">
            <input id="agreement" name="agreement" type="checkbox" value="1" required>
            <label for="agreement">
              I agree to the Artist Licensing Agreement
              and confirm I am the original creator.
            </label>
          </div>
          <button type="submit" class="btn btn-primary">
            Submit Entry
            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ============ Greyscale "good company" strip ============ -->
  <div class="container" style="padding-top:32px;">
    <div class="text-center" style="margin-bottom:8px;">
      <span class="eyebrow">From Past Submissions</span>
    </div>
    <h2 class="section-heading text-center" style="margin-bottom:24px;">
      You&rsquo;ll Be in <em>Good</em> Company
    </h2>
  </div>
  <div class="greyscale-strip">
    <?php foreach ($strip_urls as $url): ?>
      <div class="gs-thumb">
        <img src="<?= esc($url) ?>" alt="" loading="lazy">
      </div>
    <?php endforeach; ?>
  </div>

  <?php include BASE_PATH . "/includes/footer.php"; ?>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
