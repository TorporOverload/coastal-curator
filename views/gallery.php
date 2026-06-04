<?php
if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(__DIR__)));
}
require_once BASE_PATH . "/common/bootstrap.php";

$mysqli = get_db();

/* Inputs */
$medium_id = isset($_GET["medium_id"]) ? (int) $_GET["medium_id"] : 0;
$artist = isset($_GET["artist"]) ? trim($_GET["artist"]) : "";
$sort_in = $_GET["sort"] ?? "newest";
$page = max(1, isset($_GET["page"]) ? (int) $_GET["page"] : 1);

$sort_map = [
    "newest" => "a.submitted_at DESC",
    "oldest" => "a.submitted_at ASC",
    "artist_az" => "a.artist_name ASC",
    "title_az" => "a.title ASC",
];
if (!isset($sort_map[$sort_in])) {
    $sort_in = "newest";
}
$order_by = $sort_map[$sort_in];

/* Validate medium_id against the DB so URL tampering can't break the query. */
if ($medium_id > 0) {
    $stmt = $mysqli->prepare("SELECT id FROM mediums WHERE id = ?");
    $stmt->bind_param("i", $medium_id);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        $medium_id = 0;
    }
    $stmt->close();
}

$where = ["a.status = 'approved'"];
$params = [];
$types = "";
if ($medium_id > 0) {
    $where[] = "a.medium_id = ?";
    $params[] = $medium_id;
    $types .= "i";
}
if ($artist !== "") {
    $where[] = "a.artist_name = ?";
    $params[] = $artist;
    $types .= "s";
}
$where_sql = "WHERE " . implode(" AND ", $where);

/* Total count for pagination */
$stmt = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM artworks a $where_sql");
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()["cnt"];
$stmt->close();

$per_page = 16;
$pg = pagination($total, $per_page, $page);
$page = $pg["current"];
$offset = $pg["offset"];

/* Page slice */
$stmt = $mysqli->prepare(
    "SELECT a.id, a.title, a.artist_name, a.image_path, m.name AS medium
     FROM artworks a
     JOIN mediums m ON a.medium_id = m.id
     $where_sql
     ORDER BY $order_by
     LIMIT ? OFFSET ?",
);
$lp = array_merge($params, [$per_page, $offset]);
$stmt->bind_param($types . "ii", ...$lp);
$stmt->execute();
$artworks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Dropdown data */
$mediums = $mysqli
    ->query("SELECT id, name FROM mediums ORDER BY name ASC")
    ->fetch_all(MYSQLI_ASSOC);
$artists = $mysqli
    ->query(
        "SELECT DISTINCT artist_name FROM artworks WHERE status = 'approved' ORDER BY artist_name ASC",
    )
    ->fetch_all(MYSQLI_ASSOC);

/* Orientation cycle gives the masonry varied tile heights even though we
 don't persist a per-artwork orientation. */
$ORIENT_CYCLE = [
    "p",
    "l",
    "s",
    "p",
    "l",
    "p",
    "s",
    "l",
    "p",
    "l",
    "p",
    "s",
    "l",
    "p",
    "l",
    "s",
];

function gallery_link(array $overrides = []): string
{
    $base = [
        "medium_id" => $_GET["medium_id"] ?? "",
        "artist" => $_GET["artist"] ?? "",
        "sort" => $_GET["sort"] ?? "",
        "page" => $_GET["page"] ?? "",
    ];
    $params = array_filter(
        array_merge($base, $overrides),
        fn($v) => $v !== "" && $v !== null,
    );
    return "gallery.php" . ($params ? "?" . http_build_query($params) : "");
}
function gallery_link_clear(string $key): string
{
    return gallery_link([$key => "", "page" => ""]);
}

$selected_medium_name = "";
if ($medium_id > 0) {
    foreach ($mediums as $m) {
        if ((int) $m["id"] === $medium_id) {
            $selected_medium_name = $m["name"];
            break;
        }
    }
}

$css_ver = asset_ver(BASE_PATH . "/public/css/style.css");

$active_page = "gallery";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gallery - The Coastal Curator</title>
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

    <header class="gallery-index-header">
      <span class="eyebrow" style="letter-spacing:0.25em;">The Collection</span>
      <h1 class="gallery-index-title">All <em>Acquisitions</em></h1>
      <div class="gallery-index-rule"></div>
      <p class="gallery-index-sub">
        <?= (int) $total ?> <?= $total === 1
     ? "work"
     : "works" ?> from twenty-six atolls,
        gathered into a single standing exhibition.
      </p>
    </header>

    <form method="GET" action="gallery.php" class="gfilter-bar" id="gallery-filters">
      <span class="eyebrow">Filter by</span>

      <select class="filter-dropdown" name="medium_id"
              onchange="document.getElementById('gallery-filters').submit()">
        <option value="">All Mediums</option>
        <?php foreach ($mediums as $m): ?>
          <option value="<?= (int) $m["id"] ?>"
                  <?= $medium_id === (int) $m["id"] ? "selected" : "" ?>>
            <?= esc($m["name"]) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select class="filter-dropdown" name="artist"
              onchange="document.getElementById('gallery-filters').submit()">
        <option value="">All Artists</option>
        <?php foreach ($artists as $a): ?>
          <option value="<?= esc($a["artist_name"]) ?>"
                  <?= $artist === $a["artist_name"] ? "selected" : "" ?>>
            <?= esc($a["artist_name"]) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <span class="gfilter-divider" aria-hidden="true"></span>

      <span class="eyebrow">Sort</span>
      <select class="filter-dropdown" name="sort"
              onchange="document.getElementById('gallery-filters').submit()">
        <option value="newest"    <?= $sort_in === "newest"
            ? "selected"
            : "" ?>>Newest First</option>
        <option value="oldest"    <?= $sort_in === "oldest"
            ? "selected"
            : "" ?>>Oldest First</option>
        <option value="artist_az" <?= $sort_in === "artist_az"
            ? "selected"
            : "" ?>>Artist A–Z</option>
        <option value="title_az"  <?= $sort_in === "title_az"
            ? "selected"
            : "" ?>>Title A–Z</option>
      </select>

    </form>

    <?php if ($medium_id > 0 || $artist !== ""): ?>
      <div class="gfilter-tags">
        <?php if ($medium_id > 0): ?>
          <span class="gfilter-tag">
            <?= esc($selected_medium_name) ?>
            <a href="<?= esc(
                gallery_link_clear("medium_id"),
            ) ?>" aria-label="Remove medium filter">&times;</a>
          </span>
        <?php endif; ?>
        <?php if ($artist !== ""): ?>
          <span class="gfilter-tag">
            <?= esc($artist) ?>
            <a href="<?= esc(
                gallery_link_clear("artist"),
            ) ?>" aria-label="Remove artist filter">&times;</a>
          </span>
        <?php endif; ?>
        <a class="gfilter-clear" href="gallery.php">Clear all</a>
      </div>
    <?php endif; ?>

    <?php if (count($artworks) === 0): ?>
      <div class="gallery-empty">
        <div class="gallery-empty-rule"></div>
        <div class="gallery-empty-title">No works match these filters.</div>
        <p>Try clearing one to see more of the collection.</p>
      </div>
    <?php else: ?>
      <div class="art-grid">
        <?php foreach ($artworks as $i => $a):
            $orient = $ORIENT_CYCLE[$i % count($ORIENT_CYCLE)]; ?>
          <a class="art-card" href="artwork.php?id=<?= (int) $a["id"] ?>">
            <div class="art-card-image orient-<?= esc($orient) ?>">
              <img src="<?= esc(image_url($a["image_path"])) ?>"
                   alt="<?= esc($a["title"]) ?>" loading="lazy">
            </div>
            <div class="art-card-meta">
              <div class="art-card-title"><?= esc($a["title"]) ?></div>
              <div class="art-card-artist"><?= esc($a["artist_name"]) ?></div>
              <div class="art-card-medium"><?= esc($a["medium"]) ?></div>
            </div>
          </a>
        <?php
        endforeach; ?>
      </div>

      <?php if ($pg["total"] > 1): ?>
        <nav class="pagination">
          <?php if ($page > 1): ?>
            <a href="<?= esc(
                gallery_link(["page" => $page - 1]),
            ) ?>">&larr; Previous</a>
          <?php endif; ?>
          <span>Page <?= $page ?> of <?= $pg["total"] ?></span>
          <?php if ($page < $pg["total"]): ?>
            <a href="<?= esc(gallery_link(["page" => $page + 1])) ?>">Next &rarr;</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>

  </div>

  <?php include BASE_PATH . "/includes/footer.php"; ?>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
(function () {
  var grid = document.querySelector(".art-grid");
  if (!grid) return;

  function layout() {
    var styles = getComputedStyle(grid);
    var rowH = parseFloat(styles.gridAutoRows) || 1;
    var rowGap = parseFloat(styles.rowGap) || 0;
    grid.querySelectorAll(".art-card").forEach(function (card) {
      card.style.gridRowEnd = "auto";
      var h = card.getBoundingClientRect().height;
      var span = Math.ceil((h + rowGap) / (rowH + rowGap));
      card.style.gridRowEnd = "span " + span;
    });
  }

  layout();
  window.addEventListener("load", layout);
  var t;
  window.addEventListener("resize", function () {
    clearTimeout(t);
    t = setTimeout(layout, 120);
  });
})();
</script>
</body>
</html>
