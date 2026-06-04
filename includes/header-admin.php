<header class="admin-header-bar">
  <div class="container admin-header-bar__inner">
    <a href="<?= BASE_URL ?>admin/dashboard.php" class="admin-header-bar__brand">
      <span class="admin-header-bar__title">The <em>Coastal</em> Curator</span>
      <span class="admin-header-bar__sub">Admin</span>
    </a>
    <nav class="admin-header-bar__nav">
      <a href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a>
      <a href="<?= BASE_URL ?>admin/dashboard.php?tab=featured">Featured</a>
      <a href="<?= BASE_URL ?>admin/dashboard.php?tab=mediums">Mediums</a>
      <span class="admin-header-bar__user"><?= esc($_SESSION['admin_email'] ?? '') ?></span>
      <a href="<?= BASE_URL ?>admin/logout.php" class="btn-text">Sign Out</a>
    </nav>
  </div>
</header>
