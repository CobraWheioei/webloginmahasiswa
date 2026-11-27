<?php
declare(strict_types=1);

/**
 * Sidebar navigasi utama untuk halaman Beranda dan Data Mahasiswa.
 * Variabel: $kelompok (array), $user (array), $activeNav ('beranda'|'mahasiswa')
 */
$userInitials = initials((string) ($user['display_name'] ?? 'Kelompok 6'));
?>
<aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi utama">
    <div class="sidebar-top">
        <div class="sidebar-brand-row">
            <a href="<?php echo e(url('dashboard.php')); ?>" class="sidebar-brand">
                <span class="brand-badge">6</span>
                <span class="brand-title"><?php echo e($kelompok['nama']); ?></span>
            </a>
            <button type="button" class="sidebar-close-btn" data-sidebar-close aria-label="Tutup navigasi">
                <?php echo icon('x', 18); ?>
            </button>
        </div>

        <div class="sidebar-section-label">PORTAL MAHASISWA</div>

        <nav class="sidebar-nav">
            <a href="<?php echo e(url('dashboard.php')); ?>"
               class="nav-item <?php echo ($activeNav ?? '') === 'beranda' ? 'is-active' : ''; ?>"
               <?php echo ($activeNav ?? '') === 'beranda' ? 'aria-current="page"' : ''; ?>>
                <?php echo icon('house', 18); ?>
                <span>Beranda</span>
            </a>

            <a href="<?php echo e(url('mahasiswa.php')); ?>"
               class="nav-item <?php echo ($activeNav ?? '') === 'mahasiswa' ? 'is-active' : ''; ?>"
               <?php echo ($activeNav ?? '') === 'mahasiswa' ? 'aria-current="page"' : ''; ?>>
                <?php echo icon('users', 18); ?>
                <span>Data mahasiswa</span>
            </a>

            <button type="button"
                    class="nav-item nav-item--unavailable"
                    aria-disabled="true"
                    data-unavailable="Halaman khusus Mata Kuliah belum tersedia pada versi ini. Informasi mata kuliah ditampilkan pada Beranda.">
                <?php echo icon('book-open', 18); ?>
                <span>Mata kuliah</span>
            </button>
        </nav>
    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-course-card">
            <div class="sidebar-course-card__icon">
                <?php echo icon('book-open', 18); ?>
            </div>
            <div class="sidebar-course-card__title"><?php echo e($kelompok['mata_kuliah']); ?></div>
            <div class="sidebar-course-card__meta">Kelas <?php echo e($kelompok['kelas']); ?></div>
        </div>

        <div class="sidebar-divider"></div>

        <div class="sidebar-user">
            <span class="avatar avatar--sm"><?php echo e($userInitials); ?></span>
            <div class="sidebar-user__info">
                <span class="sidebar-user__name"><?php echo e($user['display_name']); ?></span>
                <span class="sidebar-user__sub">Ruang mahasiswa</span>
            </div>
        </div>

        <form method="post" action="<?php echo e(url('logout.php')); ?>" class="logout-form">
            <?php echo csrf_field(); ?>
            <button type="submit" class="logout-btn">
                <?php echo icon('log-out', 17); ?>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop" data-sidebar-close hidden></div>
