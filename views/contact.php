<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(__DIR__)));
}
require_once BASE_PATH . "/common/bootstrap.php";

$css_ver = asset_ver(BASE_PATH . "/public/css/style.css");

/* Topic preselection from query string (the public artwork detail page sends
 ?topic=loan&ref=TCC-… to deep-link an acquisition inquiry). */
$topic_in = $_GET["topic"] ?? "general";
$topics = [
    "general" => "General enquiry",
    "submission" => "About a submission",
    "press" => "Press & editorial",
    "loan" => "Loan / acquisition",
];
if (!isset($topics[$topic_in])) {
    $topic_in = "general";
}

$prefill_ref = isset($_GET["ref"]) ? trim($_GET["ref"]) : "";
$prefill_message =
    $prefill_ref !== ""
        ? "I'd like to inquire about acquisition for reference {$prefill_ref}.\n\n"
        : "";

$active_page = "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact - The Coastal Curator</title>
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
  <div class="legal-page contact-page">
    <div class="container">

      <a class="legal-back" href="gallery.php">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Back to Gallery
      </a>

      <header class="legal-header">
        <div class="legal-eyebrow">The Coastal Curator</div>
        <h1 class="legal-title">Write to us</h1>
        <p class="legal-lede">
          A small registrar&rsquo;s office, two staff, one shared inbox.
          We answer every letter - usually within a week, occasionally during a quieter month.
        </p>
      </header>

      <div class="contact-grid">

        <aside class="contact-aside">
          <div class="contact-card">
            <div class="contact-card-label">Registrar&rsquo;s office</div>
            <a class="contact-card-value" href="mailto:registrar@coastalcurator.mv">registrar@coastalcurator.mv</a>
            <div class="contact-card-note">For submissions, archive requests, and most everything else.</div>
          </div>
          <div class="contact-card">
            <div class="contact-card-label">Press &amp; editorial</div>
            <a class="contact-card-value" href="mailto:press@coastalcurator.mv">press@coastalcurator.mv</a>
            <div class="contact-card-note">Image rights, interviews, catalogue requests.</div>
          </div>
          <div class="contact-card">
            <div class="contact-card-label">By post</div>
            <div class="contact-card-value contact-address">
              The Coastal Curator<br>
              National Art Gallery of Maldives<br>
              Boduthakurufaanu Magu<br>
              Mal&eacute; 20-02, Republic of Maldives
            </div>
          </div>
          <div class="contact-card">
            <div class="contact-card-label">Visiting hours</div>
            <div class="contact-card-value contact-hours">
              <div><span>Tue – Fri</span><span>10:00 – 17:00</span></div>
              <div><span>Saturday</span><span>10:00 – 19:00</span></div>
              <div><span>Sunday</span><span>13:00 – 17:00</span></div>
              <div class="contact-hours-closed"><span>Mon &middot; Public hol.</span><span>Closed</span></div>
            </div>
          </div>
        </aside>

        <div class="contact-form-wrap">

          <!-- Pre-rendered "thanks" panel; toggled by JS after a successful AJAX submit. -->
          <div class="contact-thanks" id="contact-thanks" style="display:none;">
            <div class="contact-thanks-mark" aria-hidden="true">
              <span class="material-symbols-outlined">check</span>
            </div>
            <h2>Letter received</h2>
            <p>
              Thank you for writing - we&rsquo;ll reply to
              <strong id="contact-thanks-email"></strong>
              within seven working days. If your note is about a live submission,
              please mention the reference number we sent you so we can find it quickly.
            </p>
            <a class="btn btn-outline" href="gallery.php">Return to Gallery</a>
          </div>

          <form class="contact-form" id="contact-form"
                action="<?= BASE_URL ?>handle/contact"
                method="POST" novalidate>
            <?= csrf_field() ?>

            <div class="contact-form-h">Send a letter</div>
            <p class="contact-form-sub">
              For anything you&rsquo;d rather type than email. We read these in the same inbox;
              the form is just kinder to phones.
            </p>

            <div class="contact-row">
              <div class="field">
                <label class="field-label" for="contact-name">Your name</label>
                <input class="field-input" id="contact-name" name="name"
                       type="text" placeholder="Mira Chen" required>
              </div>
              <div class="field">
                <label class="field-label" for="contact-email">Email</label>
                <input class="field-input" id="contact-email" name="email"
                       type="email" placeholder="you@studio.com" required>
              </div>
            </div>

            <div class="field">
              <label class="field-label">Topic</label>
              <div class="contact-topic-row" role="radiogroup">
                <?php foreach ($topics as $tval => $tlbl): ?>
                  <button type="button"
                          class="filter-pill <?= $tval === $topic_in
                              ? "active"
                              : "" ?>"
                          data-topic="<?= esc($tval) ?>"
                          role="radio"
                          aria-checked="<?= $tval === $topic_in
                              ? "true"
                              : "false" ?>">
                    <?= esc($tlbl) ?>
                  </button>
                <?php endforeach; ?>
              </div>
              <input type="hidden" name="topic" id="contact-topic" value="<?= esc(
                  $topic_in,
              ) ?>">
            </div>

            <div class="field">
              <label class="field-label" for="contact-message">Message</label>
              <textarea class="field-input contact-textarea"
                        id="contact-message" name="message" rows="6"
                        placeholder="A few sentences is plenty. Long letters welcome too."
                        required><?= esc($prefill_message) ?></textarea>
            </div>

            <div class="login-error" id="contact-error" style="display:none;"></div>

            <button class="btn btn-primary contact-submit" type="submit">
              Send
              <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </button>

            <p class="contact-fineprint">
              By writing in, you agree to our <a href="privacy.php">Privacy Policy</a>.
              We keep correspondence in one inbox; never sold, never shared.
            </p>
          </form>

        </div>
      </div>

    </div>
  </div>

  <?php include BASE_PATH . "/includes/footer.php"; ?>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
