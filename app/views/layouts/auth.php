<?php
declare(strict_types=1);

/**
 * Layout HTML5 untuk halaman autentikasi (Login).
 * Variabel: $pageTitle (string), $contentView (string path)
 */
require_once dirname(__DIR__) . '/partials/icon.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle ?? 'Masuk — Portal Mahasiswa Kelompok 6'); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('img/favicon.svg')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/tokens.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/base.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/components.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/pages/login.css')); ?>">
</head>
<body class="auth-body">
    <?php require $contentView; ?>

    <div class="ui-toast" id="ui-toast" role="status" aria-live="polite" hidden></div>
    <script src="<?php echo e(asset('js/app.js')); ?>" defer></script>
</body>
</html>
