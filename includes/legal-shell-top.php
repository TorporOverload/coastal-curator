<?php

require_once __DIR__ . '/../common/bootstrap.php';

$css_ver = asset_ver(__DIR__ . '/../public/css/style.css');
$js_ver  = asset_ver(__DIR__ . '/../public/js/main.js');

$active_page   = $active_page   ?? '';
$legal_eyebrow = $legal_eyebrow ?? 'The Coastal Curator';
$legal_title   = $legal_title   ?? '';
$legal_lede    = $legal_lede    ?? '';
$last_updated  = $last_updated  ?? 'April 12, 2026';
$page_title    = $page_title    ?? ($legal_title . ' - The Coastal Curator');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">    
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($page_title) ?></title>
  <base href="<?= BASE_URL ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,700;1,400;1,700&family=Manrope:wght@300;400;500;600;700&display=swap">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css?v=<?= $css_ver ?>">
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<div class="page page-fade">
  <div class="legal-page">
    <div class="container">

      <a class="legal-back" href="gallery.php">
        <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        Back to Gallery
      </a>

      <header class="legal-header">
        <div class="legal-eyebrow"><?= esc($legal_eyebrow) ?></div>
        <h1 class="legal-title"><?= esc($legal_title) ?></h1>
        <p class="legal-lede"><?= esc($legal_lede) ?></p>
        <div class="legal-meta">Last updated &middot; <?= esc($last_updated) ?></div>
      </header>

      <div class="legal-body">
