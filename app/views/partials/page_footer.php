<?php
declare(strict_types=1);

/**
 * Footer halaman konten utama.
 * Variabel: $kelompok (array), $footerRightText (string)
 */
?>
<?php
$rightLabel = (string) ($footerRightText ?? '');
if ($rightLabel === 'Kampus Kelompok 6 (Konfigurasi Lokal)') {
    $rightLabel = 'Universitas Pelita Bangsa';
}
?>
<footer class="page-footer">
    <div class="page-footer__left">
        <?php echo e($kelompok['nama']); ?> &middot; Mata kuliah <?php echo e($kelompok['mata_kuliah']); ?>
    </div>
    <div class="page-footer__right">
        <?php echo e($rightLabel); ?>
    </div>
</footer>
