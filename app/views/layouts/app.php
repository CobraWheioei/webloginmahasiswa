<?php
declare(strict_types=1);

/**
 * Layout HTML5 utama aplikasi (Sidebar + Topbar + Konten + Footer).
 * Variabel: $pageTitle, $pageCss, $activeNav, $breadcrumbCurrent, $footerRightText, $kelompok, $user, $contentView
 */
require_once dirname(__DIR__) . '/partials/icon.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle ?? 'Portal Mahasiswa Kelompok 6'); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('img/favicon.svg')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/tokens.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/base.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/layout.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/components.css')); ?>">
    <?php if (!empty($pageCss)): ?>
        <link rel="stylesheet" href="<?php echo e(asset('css/pages/' . $pageCss)); ?>">
    <?php endif; ?>
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>

        <div class="app-main-wrap">
            <?php require dirname(__DIR__) . '/partials/topbar.php'; ?>

            <main class="app-content" id="main-content">
                <?php require $contentView; ?>
                <?php require dirname(__DIR__) . '/partials/page_footer.php'; ?>
            </main>
        </div>
    </div>

    <div class="ui-toast" id="ui-toast" role="status" aria-live="polite" hidden></div>
    <script src="<?php echo e(asset('js/app.js')); ?>" defer></script>
</body>
</html>
