<?php
/** @var string $pageTitle */
$pageTitle = $pageTitle ?? t('app_name');
$lang = currentLang();
$dir = textDir();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#164230">
    <title><?= e($pageTitle) ?> | <?= e(t('app_name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <?php
    // Version the stylesheet so browsers cannot keep an older design after project updates.
    $cssFile = NUTRITUNSI_MODULE_DIR . '/views/assets/css/main.css';
    $cssVersion = is_file($cssFile) ? (string) filemtime($cssFile) : (string) time();
    ?>
    <link rel="stylesheet" href="<?= e(assetUrl('css/main.css') . '?v=' . rawurlencode($cssVersion)) ?>">
</head>
<body>
