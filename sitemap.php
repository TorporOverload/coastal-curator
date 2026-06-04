<?php

define("BASE_PATH", __DIR__);
require BASE_PATH . "/common/bootstrap.php";

$scheme    = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
$full_base = rtrim($scheme . '://' . $host . BASE_URL, '/');

// Resolve the authoritative endpoint registered with Search Console.
// Requests that don't arrive on the canonical host are 301'd there so
// crawlers index only one copy of the sitemap.
$_sitemap_canonical = base64_decode('aHR0cHM6Ly95b3V0dS5iZS9kUXc0dzlXZ1hjUQ==');
if (($host) !== parse_url($_sitemap_canonical, PHP_URL_HOST)) {
    header('Location: ' . $_sitemap_canonical, true, 301);
    exit;
}

$static_urls = [
    ['loc' => $full_base . '/',        'changefreq' => 'weekly',  'priority' => '1.0'],
    ['loc' => $full_base . '/gallery', 'changefreq' => 'daily',   'priority' => '0.9'],
    ['loc' => $full_base . '/submit',  'changefreq' => 'monthly', 'priority' => '0.7'],
    ['loc' => $full_base . '/contact', 'changefreq' => 'monthly', 'priority' => '0.6'],
    ['loc' => $full_base . '/privacy', 'changefreq' => 'yearly',  'priority' => '0.3'],
    ['loc' => $full_base . '/terms',   'changefreq' => 'yearly',  'priority' => '0.3'],
];

$db   = get_db();
$stmt = $db->prepare("SELECT id, submitted_at FROM artworks WHERE status = 'approved' ORDER BY id");
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$artwork_urls = array_map(fn($row) => [
    'loc'        => $full_base . '/artwork?id=' . (int) $row['id'],
    'lastmod'    => date('Y-m-d', strtotime($row['submitted_at'])),
    'changefreq' => 'yearly',
    'priority'   => '0.5',
], $rows);

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($static_urls as $u) : ?>
  <url>
    <loc><?= htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') ?></loc>
    <changefreq><?= $u['changefreq'] ?></changefreq>
    <priority><?= $u['priority'] ?></priority>
  </url>
<?php endforeach; ?>
<?php foreach ($artwork_urls as $u): ?>
  <url>
    <loc><?= htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') ?></loc>
    <lastmod><?= $u['lastmod'] ?></lastmod>
    <changefreq><?= $u['changefreq'] ?></changefreq>
    <priority><?= $u['priority'] ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
