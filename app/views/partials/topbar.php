<?php
declare(strict_types=1);

/**
 * Topbar aplikasi untuk halaman Beranda dan Data Mahasiswa.
 * Variabel: $breadcrumbCurrent (string), $user (array)
 */
$userInitials = initials((string) ($user['display_name'] ?? 'Kelompok 6'));
?>
<header class="app-topbar">
    <div class="topbar-left">
        <button type="button"
                class="topbar-menu-btn"
                data-sidebar-toggle
                aria-controls="app-sidebar"
                aria-expanded="false"
                aria-label="Buka menu navigasi">
            <?php echo icon('menu', 20); ?>
        </button>

        <nav class="breadcrumb" aria-label="Breadcrumb">
            <span class="breadcrumb__root">Workspace</span>
            <span class="breadcrumb__sep" aria-hidden="true">/</span>
            <span class="breadcrumb__current"><?php echo e($breadcrumbCurrent ?? 'Beranda'); ?></span>
        </nav>
    </div>

    <div class="topbar-right">
        <button type="button"
                class="notif-btn"
                aria-disabled="true"
                aria-label="Notifikasi (belum tersedia)"
                data-unavailable="Pusat notifikasi belum diaktifkan pada versi ini.">
            <?php echo icon('bell', 18); ?>
            <span class="notif-btn__dot" aria-hidden="true"></span>
        </button>

        <span class="topbar-divider" aria-hidden="true"></span>

        <div class="profile-chip">
            <span class="avatar avatar--sm"><?php echo e($userInitials); ?></span>
            <div class="profile-chip__text">
                <span class="profile-chip__name"><?php echo e($user['display_name']); ?></span>
                <span class="profile-chip__role"><?php echo e($user['role_label'] ?? 'Mahasiswa'); ?></span>
            </div>
        </div>
    </div>
</header>
