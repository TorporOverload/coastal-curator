<?php

if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(__DIR__)));
}
require_once BASE_PATH . "/common/bootstrap.php";

$mysqli = get_db();

/* Orientations cycle to keep the layout visually varied even if the seed
 doesn't store orientation per row. Index by row position. */
$ORIENT_CYCLE = ["l", "s", "s", "p", "l", "p"];

/* ---------- Featured Works (admin-curated, max 6) ---------- */
$stmt = $mysqli->prepare(
    "SELECT a.id, a.title, a.artist_name, a.image_path, a.curator_notes,
            a.inspiration, m.name AS medium
     FROM artworks a
     JOIN mediums m ON a.medium_id = m.id
     WHERE a.status = 'approved' AND a.featured = 1
     ORDER BY a.featured_order ASC, a.submitted_at DESC
     LIMIT 6",
);
$stmt->execute();
$featured = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* ---------- Curator's editorial copy ---------- */
$curator = [
    "heading" => "An Archipelago of Vision",
    "paragraphs" => [
        "The Coastal Curator was founded on a simple premise: that the sea, in its endless rehearsal of itself, is the most patient teacher any artist could ask for. Our remit is to gather, with care, the work of those who have listened.",
        "We exhibit painters from twenty-six coasts, photographers who have crossed three oceans, and sculptors who work in tides. Each acquisition is reviewed by our standing curatorial panel and admitted only when we believe it adds a sentence to the long argument of the sea.",
    ],
    "quote" =>
        "The horizon is not where the sea ends. It is where the sea has agreed, for now, to be a line.",
    "attr" => "Hawwa Iqbal - Founding Curator",
];

$hero_img = BASE_URL . "public/uploads/seed_01.jpg";
$curator_portrait = BASE_URL . "public/uploads/seed_08.jpg";

$css_ver = asset_ver(BASE_PATH . "/public/css/style.css");

$active_page = "home";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>The Coastal Curator - National Art Gallery of Maldives</title>
  <meta name="description" content="A standing exhibition of marine and coastal art, gathered from twenty-six shorelines and reviewed by our curatorial panel.">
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

  <!-- ============== Hero ============== -->
  <section class="hero">
    <div class="hero__bg" style="background-image:url('<?= esc(
        $hero_img,
    ) ?>');"></div>
    <div class="hero__overlay"></div>
    <div class="hero__content">
      <div class="hero__eyebrow-row">
        <span class="hero__rule"></span>
        <span class="eyebrow">The National Art Gallery of Maldives</span>
      </div>
      <div class="hero__sub">Est. 2024 - Curated Marine Excellence</div>
      <h1 class="hero__title">The <em>Coastal</em><br>Curator</h1>
      <p class="hero__body">
        A standing exhibition of marine and coastal art, gathered from twenty-six shorelines and
        reviewed by our curatorial panel. Each work is admitted on its own quiet merit.
      </p>
      <div class="hero__buttons">
        <a href="gallery.php" class="btn btn-primary">Explore Gallery</a>
        <a href="#curator"    class="btn btn-ghost">Our Philosophy</a>
      </div>
    </div>
  </section>

  <div class="container">

    <!-- ============== Curator's Note ============== -->
    <section class="curator-section" id="curator">
      <div class="curator-image-wrap">
        <div class="curator-image">
          <img src="<?= esc(
              $curator_portrait,
          ) ?>" alt="Founding curator" loading="lazy">
        </div>
        <div class="curator-quote-card">
          <div class="curator-quote">&ldquo;<?= esc(
              $curator["quote"],
          ) ?>&rdquo;</div>
          <div class="curator-quote-attr"><?= esc($curator["attr"]) ?></div>
        </div>
      </div>
      <div class="curator-body">
        <h2 class="section-heading"><?= esc($curator["heading"]) ?></h2>
        <?php foreach ($curator["paragraphs"] as $p): ?>
          <p><?= esc($p) ?></p>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- ============== Works of Particular Quiet ============== -->
    <?php if (count($featured) > 0): ?>
      <section class="cover-section">
        <div class="text-center" style="margin-bottom:12px;">
          <span class="eyebrow">Featured Acquisitions</span>
        </div>
        <h2 class="section-heading text-center" style="margin-bottom:8px;">
          Works of <em>Particular</em> Quiet
        </h2>
        <p class="cover-section__lede">
          Up to six acquisitions singled out by our panel this season.
        </p>

        <div class="spotlight">
          <?php foreach (array_slice($featured, 0, 6) as $i => $w):
              $orient = $ORIENT_CYCLE[$i] ?? "p"; ?>
            <a class="spotlight-card"
               href="artwork.php?id=<?= (int) $w["id"] ?>">
              <div class="spotlight-image orient-<?= esc($orient) ?>">
                <img src="<?= esc(image_url($w["image_path"])) ?>"
                     alt="<?= esc($w["title"]) ?>" loading="lazy">
              </div>
              <div class="spotlight-meta">
                <div class="spotlight-title"><?= esc($w["title"]) ?></div>
                <div class="spotlight-artist"><?= esc($w["artist_name"]) ?></div>
                <?php if (!empty($w["curator_notes"])): ?>
                  <div class="spotlight-desc">&ldquo;<?= esc(
                      $w["curator_notes"],
                  ) ?>&rdquo;</div>
                <?php endif; ?>
              </div>
            </a>
          <?php
          endforeach; ?>
        </div>

        <div class="text-center" style="margin-top:16px;">
          <a href="gallery.php" class="btn btn-ghost">View All Works</a>
        </div>
      </section>
    <?php endif; ?>

  </div>

  <!-- ============== Newsletter ============== -->
  <section class="newsletter">
    <div class="newsletter__inner">
      <h2 class="newsletter__title">The <em>Tide</em> Letter</h2>
      <p class="newsletter__lede">
        Quarterly, by post or by mail. New acquisitions, curator's essays, and the
        occasional unhurried note from the atoll.
      </p>
      <form class="newsletter__form" id="newsletter-form"
            action="<?= BASE_URL ?>handle/newsletter"
            method="POST" novalidate>
        <?= csrf_field() ?>
        <input class="newsletter__input" type="email" name="email" id="newsletter-email"
               placeholder="your@email.com" required autocomplete="email">
        <button type="submit" class="newsletter__button">Subscribe</button>
      </form>
    </div>
  </section>

  <?php include BASE_PATH . "/includes/footer.php"; ?>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

</body>
</html>
