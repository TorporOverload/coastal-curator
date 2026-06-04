<footer class="site-footer">
  <div class="site-footer__inner">
    <div class="site-footer__brand">The <em>Coastal</em> Curator</div>
    <nav class="site-footer__links">
      <a href="<?= BASE_URL ?>privacy">Privacy Policy</a>
      <a href="<?= BASE_URL ?>terms">Terms of Service</a>
      <a href="<?= BASE_URL ?>contact">Contact</a>
      <a href="<?= BASE_URL ?>sitemap.php">Sitemap</a>
      <a href="<?= BASE_URL ?>admin/login">Staff Login</a>
    </nav>
    <div class="site-footer__copy">&copy; <?= date('Y') ?> The Coastal Curator. All rights reserved.</div>
  </div>
</footer>

<?php
$js_ver = function (string $path): string {
    $full = BASE_PATH . '/public/js/' . $path;
    return file_exists($full) ? '?v=' . filemtime($full) : '';
};
?>

<!-- Core -->
<script src="<?= BASE_URL ?>public/js/core/toast.js<?= $js_ver('core/toast.js') ?>"></script>

<!-- Public -->
<script src="<?= BASE_URL ?>public/js/public/newsletter.js<?= $js_ver('public/newsletter.js') ?>"></script>
<script src="<?= BASE_URL ?>public/js/public/upload.js<?= $js_ver('public/upload.js') ?>"></script>
<script src="<?= BASE_URL ?>public/js/public/submit.js<?= $js_ver('public/submit.js') ?>"></script>
<script src="<?= BASE_URL ?>public/js/public/contact.js<?= $js_ver('public/contact.js') ?>"></script>
<script src="<?= BASE_URL ?>public/js/public/smooth-scroll.js<?= $js_ver('public/smooth-scroll.js') ?>"></script>

<!-- Admin -->
<script src="<?= BASE_URL ?>public/js/admin/utils.js<?= $js_ver('admin/utils.js') ?>"></script>
<script src="<?= BASE_URL ?>public/js/admin/artwork-detail.js<?= $js_ver('admin/artwork-detail.js') ?>"></script>
<script src="<?= BASE_URL ?>public/js/admin/featured.js<?= $js_ver('admin/featured.js') ?>"></script>
<script src="<?= BASE_URL ?>public/js/admin/mediums.js<?= $js_ver('admin/mediums.js') ?>"></script>
