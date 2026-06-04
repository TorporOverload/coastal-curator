<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
}
require_once BASE_PATH . "/common/bootstrap.php";
require_once BASE_PATH . "/admin/auth.php";

require_admin();

$page_title = "Dashboard";

$mysqli = get_db();

// ---------- Active tab ----------
$tab = $_GET["tab"] ?? "submissions";
if (!in_array($tab, ["submissions", "featured", "mediums", "contact", "newsletter"], true)) {
    $tab = "submissions";
}

// ---------- Stats ----------
// Single GROUP BY query plus a featured-count aggregation in one round-trip,
// replacing seven separate COUNT(*) queries.
$status_counts = [
    "pending" => 0,
    "approved" => 0,
    "archived" => 0,
    "rejected" => 0,
];
$total_submissions = 0;
$featured_count = 0;
$res = $mysqli->query(
    "SELECT status, COUNT(*) AS c, SUM(featured = 1) AS f
     FROM artworks
     GROUP BY status WITH ROLLUP",
);
while ($row = $res->fetch_assoc()) {
    if ($row["status"] === null) {
        // ROLLUP row: totals across all statuses.
        $total_submissions = (int) $row["c"];
        $featured_count = (int) $row["f"];
    } elseif (isset($status_counts[$row["status"]])) {
        $status_counts[$row["status"]] = (int) $row["c"];
    }
}
$pending_count = $status_counts["pending"];
$approved_count = $status_counts["approved"];
$archived_count = $status_counts["archived"];
$rejected_count = $status_counts["rejected"];

$mediums_count = (int) $mysqli
    ->query("SELECT COUNT(*) AS c FROM mediums")
    ->fetch_assoc()["c"];

// Trend: current 30 days vs previous 30 days
$now = time();
$cur_start = date("Y-m-d H:i:s", $now - 30 * 86400);
$prev_start = date("Y-m-d H:i:s", $now - 60 * 86400);

$stmt = $mysqli->prepare(
    "SELECT COUNT(*) AS c FROM artworks WHERE submitted_at >= ?",
);
$stmt->bind_param("s", $cur_start);
$stmt->execute();
$cur_30 = (int) $stmt->get_result()->fetch_assoc()["c"];
$stmt->close();

$stmt = $mysqli->prepare(
    "SELECT COUNT(*) AS c FROM artworks WHERE submitted_at >= ? AND submitted_at < ?",
);
$stmt->bind_param("ss", $prev_start, $cur_start);
$stmt->execute();
$prev_30 = (int) $stmt->get_result()->fetch_assoc()["c"];
$stmt->close();

if ($prev_30 > 0) {
    $delta_percent = (int) round((($cur_30 - $prev_30) / $prev_30) * 100);
    $delta_positive = $delta_percent >= 0;
} else {
    $delta_percent = $cur_30 > 0 ? 100 : 0;
    $delta_positive = true;
}

// ---------- Tab data ----------
$artworks = [];
$pagination = ["total" => 1, "current" => 1, "offset" => 0];
$per_page = 10;
$page = 1;
$search = "";
$status_filter = "";
$medium_filter = 0;
$mediums_list = [];

$featured_artworks = [];
$mediums_with_counts = [];

if ($tab === "submissions") {
    $per_page = 10;
    $page = max(1, isset($_GET["page"]) ? (int) $_GET["page"] : 1);
    $search = trim($_GET["search"] ?? "");

    $status_filter_in = $_GET["status"] ?? "";
    if (
        in_array(
            $status_filter_in,
            ["pending", "approved", "archived", "rejected"],
            true,
        )
    ) {
        $status_filter = $status_filter_in;
    }

    $medium_filter = isset($_GET["medium_id"]) ? (int) $_GET["medium_id"] : 0;
    if ($medium_filter > 0) {
        $stmt = $mysqli->prepare("SELECT id FROM mediums WHERE id = ?");
        $stmt->bind_param("i", $medium_filter);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            $medium_filter = 0;
        }
        $stmt->close();
    }

    $where = ["1=1"];
    $params = [];
    $types = "";

    if ($search !== "") {
        $where[] = "(a.title LIKE ? OR a.artist_name LIKE ?)";
        $params[] = "%" . $search . "%";
        $params[] = "%" . $search . "%";
        $types .= "ss";
    }
    if ($status_filter !== "") {
        $where[] = "a.status = ?";
        $params[] = $status_filter;
        $types .= "s";
    }
    if ($medium_filter > 0) {
        $where[] = "a.medium_id = ?";
        $params[] = $medium_filter;
        $types .= "i";
    }
    $where_sql = "WHERE " . implode(" AND ", $where);

    $count_sql = "SELECT COUNT(*) AS c FROM artworks a $where_sql";
    $stmt = $mysqli->prepare($count_sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total_filtered = (int) $stmt->get_result()->fetch_assoc()["c"];
    $stmt->close();

    $pagination = pagination($total_filtered, $per_page, $page);
    $page = $pagination["current"];
    $offset = $pagination["offset"];

    $list_sql = "SELECT a.id, a.title, a.artist_name, a.image_path,
                        a.status, a.featured, a.submitted_at, m.name AS medium
                 FROM artworks a
                 JOIN mediums m ON a.medium_id = m.id
                 $where_sql
                 ORDER BY a.submitted_at DESC
                 LIMIT ? OFFSET ?";
    $stmt = $mysqli->prepare($list_sql);
    $list_params = $params;
    $list_params[] = $per_page;
    $list_params[] = $offset;
    $list_types = $types . "ii";
    $stmt->bind_param($list_types, ...$list_params);
    $stmt->execute();
    $artworks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $mediums_list = $mysqli
        ->query("SELECT id, name FROM mediums ORDER BY name ASC")
        ->fetch_all(MYSQLI_ASSOC);
}

if ($tab === "featured") {
    $featured_artworks = $mysqli
        ->query(
            "SELECT a.id, a.title, a.artist_name, a.image_path, a.featured_order
         FROM artworks a
         WHERE a.featured = 1
         ORDER BY a.featured_order ASC, a.submitted_at DESC",
        )
        ->fetch_all(MYSQLI_ASSOC);
}

if ($tab === "mediums") {
    $mediums_with_counts = $mysqli
        ->query(
            'SELECT m.id, m.name, COUNT(a.id) AS artwork_count
         FROM mediums m
         LEFT JOIN artworks a ON a.medium_id = m.id
         GROUP BY m.id, m.name
         ORDER BY m.name ASC',
        )
        ->fetch_all(MYSQLI_ASSOC);
}

$contact_messages = [];
if ($tab === "contact") {
    $contact_messages = $mysqli
        ->query("SELECT id, name, email, topic, message, submitted_at FROM contact_messages ORDER BY submitted_at DESC")
        ->fetch_all(MYSQLI_ASSOC);
}

$newsletter_subscribers = [];
$newsletter_count = 0;
if ($tab === "newsletter") {
    $newsletter_subscribers = $mysqli
        ->query("SELECT email, subscribed_at FROM newsletter_subscribers ORDER BY subscribed_at DESC")
        ->fetch_all(MYSQLI_ASSOC);
    $newsletter_count = count($newsletter_subscribers);
}

function dash_link(string $tab, array $extra = []): string
{
    $p = array_merge(["tab" => $tab], $extra);
    return BASE_URL . "admin/dashboard.php?" . http_build_query($p);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($page_title) ?> - The Coastal Curator</title>
  <base href="<?= BASE_URL ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css?v=<?= asset_ver(
    BASE_PATH . "/public/css/style.css",
) ?>">
</head>
<body>

<?php include BASE_PATH . "/includes/header-admin.php"; ?>

<main class="admin-main page-content">
  <div class="container container--admin">

    <div class="admin-header">
      <h1 class="admin-header__title">Dashboard</h1>
    </div>

    <div class="admin-stats">
      <div class="stat-card">
        <div class="stat-card__label">Total Submissions</div>
        <div class="stat-card__value"><?= $total_submissions ?></div>
        <div class="stat-card__delta <?= $delta_positive
            ? ""
            : "stat-card__delta--negative" ?>">
          <?= ($delta_positive ? "+" : "") . $delta_percent ?>% vs previous 30 days
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card__label">Pending Review</div>
        <div class="stat-card__value"><?= $pending_count ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-card__label">Approved</div>
        <div class="stat-card__value"><?= $approved_count ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-card__label">Archived</div>
        <div class="stat-card__value"><?= $archived_count ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-card__label">Featured on Homepage</div>
        <div class="stat-card__value"><?= $featured_count ?> / 6</div>
      </div>
      <div class="stat-card">
        <div class="stat-card__label">Mediums</div>
        <div class="stat-card__value"><?= $mediums_count ?></div>
      </div>
    </div>

    <nav class="admin-tabs">
      <a href="<?= esc(
          dash_link("submissions"),
      ) ?>" class="admin-tabs__tab <?= $tab === "submissions"
    ? "is-active"
    : "" ?>">Submissions</a>
      <a href="<?= esc(dash_link("featured")) ?>" class="admin-tabs__tab <?= $tab ===
"featured"
    ? "is-active"
    : "" ?>">Featured Works</a>
      <a href="<?= esc(dash_link("mediums")) ?>" class="admin-tabs__tab <?= $tab === "mediums" ? "is-active" : "" ?>">Manage Mediums</a>
      <a href="<?= esc(dash_link("contact")) ?>" class="admin-tabs__tab <?= $tab === "contact" ? "is-active" : "" ?>">Contact Forms</a>
      <a href="<?= esc(dash_link("newsletter")) ?>" class="admin-tabs__tab <?= $tab === "newsletter" ? "is-active" : "" ?>">Newsletter</a>
    </nav>

    <?php if ($tab === "submissions"): ?>

      <form method="GET" action="<?= BASE_URL ?>admin/dashboard" class="admin-filters">
        <input type="hidden" name="tab" value="submissions">
        <div class="form-field">
          <input class="form-field__input" type="text" name="search"
                 placeholder="Search by title or artist..."
                 value="<?= esc($search) ?>">
        </div>
        <div class="form-field">
          <select class="form-field__select" name="status">
            <option value=""        <?= $status_filter === ""
                ? "selected"
                : "" ?>>All statuses</option>
            <option value="pending" <?= $status_filter === "pending"
                ? "selected"
                : "" ?>>Pending</option>
            <option value="approved"<?= $status_filter === "approved"
                ? "selected"
                : "" ?>>Approved</option>
            <option value="archived"<?= $status_filter === "archived"
                ? "selected"
                : "" ?>>Archived</option>
            <option value="rejected"<?= $status_filter === "rejected"
                ? "selected"
                : "" ?>>Rejected</option>
          </select>
        </div>
        <div class="form-field">
          <select class="form-field__select" name="medium_id">
            <option value="">All mediums</option>
            <?php foreach ($mediums_list as $m): ?>
              <option value="<?= (int) $m["id"] ?>" <?= $medium_filter ===
(int) $m["id"]
    ? "selected"
    : "" ?>>
                <?= esc($m["name"]) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
      </form>

      <?php if (count($artworks) > 0): ?>
        <div class="admin-table-wrapper">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Artist</th>
                <th>Medium</th>
                <th>Status</th>
                <th>Featured</th>
                <th>Submitted</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($artworks as $a): ?>
                <tr>
                  <td>#<?= (int) $a["id"] ?></td>
                  <td><?= esc($a["title"]) ?></td>
                  <td><?= esc($a["artist_name"]) ?></td>
                  <td><?= esc($a["medium"]) ?></td>
                  <td>
                    <span class="status-pill status-pill--<?= esc($a["status"]) ?>">
                      <?= esc(ucfirst($a["status"])) ?>
                    </span>
                  </td>
                  <td><?= $a["featured"] ? "Yes" : "-" ?></td>
                  <td><?= date("M j, Y", strtotime($a["submitted_at"])) ?></td>
                  <td>
                    <a class="btn-text" href="<?= BASE_URL ?>admin/artwork.php?id=<?= (int) $a[
    "id"
] ?>">View</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <?php if ($pagination["total"] > 1): ?>
          <nav class="pagination">
            <?php $qs = array_filter(
                [
                    "tab" => "submissions",
                    "search" => $search,
                    "status" => $status_filter,
                    "medium_id" => $medium_filter ?: "",
                ],
                fn($v) => $v !== "" && $v !== null,
            ); ?>
            <?php if ($page > 1): ?>
              <a class="btn-text"
                 href="<?= BASE_URL ?>admin/dashboard.php?<?= esc(
    http_build_query($qs + ["page" => $page - 1]),
) ?>">
                Previous
              </a>
            <?php endif; ?>
            <span class="pagination__info">Page <?= $page ?> of <?= $pagination[
     "total"
 ] ?></span>
            <?php if ($page < $pagination["total"]): ?>
              <a class="btn-text"
                 href="<?= BASE_URL ?>admin/dashboard.php?<?= esc(
    http_build_query($qs + ["page" => $page + 1]),
) ?>">
                Next
              </a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty-state">
          <p class="empty-state__text">No artworks match your filters.</p>
        </div>
      <?php endif; ?>

    <?php elseif ($tab === "featured"): ?>

      <section class="featured-admin">
        <header class="featured-admin__header">
          <h2 class="section-title">Currently Featured (<?= count(
              $featured_artworks,
          ) ?> / 6)</h2>
          <p class="page-lede">Drag to reorder. A maximum of six works can be featured at any time.</p>
        </header>

        <?php if (count($featured_artworks) > 0): ?>
          <ul id="featured-list" class="featured-list">
            <?php foreach ($featured_artworks as $f): ?>
              <li class="featured-list__item" draggable="true" data-id="<?= (int) $f[
                  "id"
              ] ?>">
                <img class="featured-list__thumb"
                     src="<?= esc(image_url($f["image_path"])) ?>"
                     alt="<?= esc($f["title"]) ?>">
                <div class="featured-list__body">
                  <h3 class="featured-list__title"><?= esc($f["title"]) ?></h3>
                  <p class="featured-list__artist"><?= esc($f["artist_name"]) ?></p>
                </div>
                <form method="POST"
                      action="<?= BASE_URL ?>handle/admin/feature-remove"
                      class="featured-list__remove">
                  <?= csrf_field() ?>
                  <input type="hidden" name="artwork_id" value="<?= (int) $f[
                      "id"
                  ] ?>">
                  <button type="submit" class="btn btn-outline artwork-action-btn--reject">Remove</button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="empty-state">
            <p class="empty-state__text">No featured works yet. Search below to add one.</p>
          </div>
        <?php endif; ?>

        <hr>

        <header>
          <h2 class="section-title">Add to Featured</h2>
          <p class="page-lede">Search approved works to feature on the homepage.</p>
        </header>

        <div class="form-field">
          <input class="form-field__input"
                 type="text"
                 id="featured-search"
                 placeholder="Search approved works by title or artist..."
                 minlength="2">
        </div>
        <ul id="featured-search-results" class="featured-search-results"></ul>
      </section>

    <?php elseif ($tab === "mediums"): ?>

      <section class="mediums-admin">
        <header>
          <h2 class="section-title">Manage Mediums</h2>
          <p class="page-lede">Add and remove the mediums available to artists when they submit work.</p>
        </header>

        <form method="POST"
              action="<?= BASE_URL ?>handle/admin/medium-add"
              class="medium-add-form">
          <?= csrf_field() ?>
          <div class="form-field">
            <label class="form-field__label" for="medium-name">New medium</label>
            <input class="form-field__input" type="text"
                   id="medium-name" name="name"
                   maxlength="100" required>
          </div>
          <button type="submit" class="btn btn-primary">Add Medium</button>
        </form>

        <div class="admin-table-wrapper">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Medium</th>
                <th>Artwork count</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($mediums_with_counts as $m): ?>
                <tr>
                  <td><?= esc($m["name"]) ?></td>
                  <td><?= (int) $m["artwork_count"] ?></td>
                  <td>
                    <?php if ((int) $m["artwork_count"] === 0): ?>
                      <form method="POST"
                            action="<?= BASE_URL ?>handle/admin/medium-delete"
                            style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="medium_id" value="<?= (int) $m[
                            "id"
                        ] ?>">
                        <button type="submit" class="btn btn-outline artwork-action-btn--reject">Delete</button>
                      </form>
                    <?php else: ?>
                      <span class="muted">In use</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($tab === "contact"): ?>

      <section class="contact-messages-admin">
        <header>
          <h2 class="section-title">Contact Form Submissions</h2>
          <p class="page-lede">All messages sent through the contact form. Read-only.</p>
        </header>

        <?php if (count($contact_messages) > 0): ?>
          <div class="admin-table-wrapper">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Topic</th>
                  <th>Message</th>
                  <th>Received</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($contact_messages as $msg): ?>
                  <tr>
                    <td><?= (int) $msg["id"] ?></td>
                    <td><?= esc($msg["name"]) ?></td>
                    <td><a href="mailto:<?= esc($msg["email"]) ?>"><?= esc($msg["email"]) ?></a></td>
                    <td><span class="status-pill status-pill--<?= esc($msg["topic"]) ?>"><?= esc(ucfirst($msg["topic"])) ?></span></td>
                    <td class="contact-messages-admin__message"><?= esc($msg["message"]) ?></td>
                    <td><?= date("M j, Y g:i a", strtotime($msg["submitted_at"])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <p class="empty-state__text">No contact messages yet.</p>
          </div>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === "newsletter"): ?>

      <section class="newsletter-admin">
        <header class="newsletter-admin__header">
          <div>
            <h2 class="section-title">Newsletter Subscribers</h2>
            <p class="page-lede"><?= $newsletter_count ?> subscriber<?= $newsletter_count !== 1 ? "s" : "" ?> total.</p>
          </div>
          <a href="<?= BASE_URL ?>handle/admin/newsletter-export"
             class="btn btn-primary">
            Export CSV
          </a>
        </header>

        <?php if (count($newsletter_subscribers) > 0): ?>
          <div class="admin-table-wrapper">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Email</th>
                  <th>Subscribed</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($newsletter_subscribers as $sub): ?>
                  <tr>
                    <td><a href="mailto:<?= esc($sub["email"]) ?>"><?= esc($sub["email"]) ?></a></td>
                    <td><?= date("M j, Y g:i a", strtotime($sub["subscribed_at"])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <p class="empty-state__text">No subscribers yet.</p>
          </div>
        <?php endif; ?>
      </section>

    <?php endif; ?>

  </div>
</main>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
  window.CC_CSRF = <?= json_encode(csrf_token()) ?>;
  window.CC_BASE = <?= json_encode(BASE_URL) ?>;
</script>

<?php include BASE_PATH . "/includes/footer.php"; ?>
</body>
</html>
