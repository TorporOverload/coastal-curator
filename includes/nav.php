<?php
// Public navigation. Caller sets $active_page = 'home' | 'gallery' | 'submit' | '' before include.
if (!isset($active_page)) { $active_page = ''; }
?>
<header class="site-header">
  <div class="site-header__inner">
    <a href="<?= BASE_URL ?>index.php" class="site-header__brand">
      <span class="site-header__eyebrow">The National Art Gallery of Maldives</span>
      <span class="site-header__title">The <em>Coastal</em> Curator</span>
    </a>
    <nav class="site-nav">
      <a href="<?= BASE_URL ?>index.php"   class="site-nav__link <?= $active_page === 'home'    ? 'is-active' : '' ?>">Home</a>
      <a href="<?= BASE_URL ?>gallery.php" class="site-nav__link <?= $active_page === 'gallery' ? 'is-active' : '' ?>">Gallery</a>
      <a href="<?= BASE_URL ?>submit.php"  class="site-nav__link <?= $active_page === 'submit'  ? 'is-active' : '' ?>">Submit Art</a>
    </nav>
  </div>
</header>
