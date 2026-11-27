<?php
declare(strict_types=1);

/**
 * Konten halaman Beranda / Dashboard sesuai `docs/design/dashboard.jpg`.
 * Variabel: $kelompok, $memberCount, $dashboardMembers
 */
?>
<?php
$displayKampus = ($kelompok['kampus'] ?? '') === 'Kampus Kelompok 6 (Konfigurasi Lokal)'
    ? 'Universitas Pelita Bangsa'
    : (string) ($kelompok['kampus'] ?? 'Universitas Pelita Bangsa');
?>
<!-- Hero Banner Beranda -->
<section class="dashboard-hero">
    <img src="<?php echo e(asset('img/campus-dashboard-placeholder.svg')); ?>"
         alt="Ilustrasi gedung kampus"
         class="dashboard-hero__bg">
    <div class="dashboard-hero__overlay"></div>

    <div class="dashboard-hero__content">
        <div class="eyebrow eyebrow--accent">
            PORTAL MAHASISWA / <?php echo e(mb_strtoupper((string) $kelompok['nama'], 'UTF-8')); ?>
        </div>
        <h1 class="dashboard-hero__title">Selamat datang di beranda.</h1>
        <p class="dashboard-hero__desc">
            Ruang untuk mengenal anggota, melihat identitas mahasiswa,
            dan mengakses informasi mata kuliah <?php echo e($kelompok['mata_kuliah']); ?>.
        </p>
        <a href="<?php echo e(url('mahasiswa.php')); ?>" class="btn btn--primary dashboard-hero__cta">
            <span>Lihat data mahasiswa</span>
            <?php echo icon('arrow-right', 16); ?>
        </a>
    </div>

    <div class="dashboard-hero__chip">
        <?php echo e($displayKampus); ?>
    </div>
</section>

<!-- 3 Kartu Statistik -->
<section class="stat-grid" aria-label="Ringkasan informasi kelompok">
    <article class="stat-card">
        <div class="icon-box">
            <?php echo icon('users', 20); ?>
        </div>
        <div class="stat-card__body">
            <div class="stat-card__label">Anggota kelompok</div>
            <div class="stat-card__value"><?php echo e((string) $memberCount); ?> mahasiswa</div>
        </div>
    </article>

    <article class="stat-card">
        <div class="icon-box">
            <?php echo icon('book-open', 20); ?>
        </div>
        <div class="stat-card__body">
            <div class="stat-card__label">Mata kuliah</div>
            <div class="stat-card__value"><?php echo e($kelompok['mata_kuliah']); ?></div>
        </div>
    </article>

    <article class="stat-card">
        <div class="icon-box">
            <?php echo icon('presentation', 20); ?>
        </div>
        <div class="stat-card__body">
            <div class="stat-card__label">Kelas</div>
            <div class="stat-card__value"><?php echo e($kelompok['kelas']); ?></div>
        </div>
    </article>
</section>

<!-- Grid Bawah 2 Kolom -->
<div class="dashboard-panels">
    <!-- Panel Kiri: Mata kuliah & akses cepat -->
    <section class="panel-card">
        <h2 class="panel-card__title">Mata kuliah &amp; akses cepat</h2>

        <div class="course-banner">
            <div class="course-banner__left">
                <div class="course-banner__icon">
                    <?php echo icon('book-open', 19); ?>
                </div>
                <div>
                    <div class="course-banner__name"><?php echo e($kelompok['mata_kuliah']); ?></div>
                    <div class="course-banner__sub">
                        Kelas <?php echo e($kelompok['kelas']); ?> &middot; <?php echo e($kelompok['nama']); ?>
                    </div>
                </div>
            </div>
            <span class="pill pill--dark"><?php echo e($kelompok['kelas']); ?></span>
        </div>

        <div class="eyebrow eyebrow--muted panel-sub-eyebrow">MULAI DARI SINI</div>

        <div class="quick-links">
            <a href="<?php echo e(url('mahasiswa.php')); ?>" class="quick-link-item">
                <span class="quick-link-item__icon"><?php echo icon('id-card', 19); ?></span>
                <span class="quick-link-item__text">
                    <span class="quick-link-item__title">Data mahasiswa</span>
                    <span class="quick-link-item__desc">Lihat nama dan NIM anggota kelompok.</span>
                </span>
                <span class="quick-link-item__arrow"><?php echo icon('chevron-right', 16); ?></span>
            </a>

            <button type="button"
                    class="quick-link-item quick-link-item--unavailable"
                    aria-disabled="true"
                    data-unavailable="Pendaftaran akun dilakukan melalui utilitas CLI `php database/create_user.php` oleh pengelola kelompok.">
                <span class="quick-link-item__icon"><?php echo icon('user-plus', 19); ?></span>
                <span class="quick-link-item__text">
                    <span class="quick-link-item__title">Registrasi akun</span>
                    <span class="quick-link-item__desc">Daftarkan identitas akun mahasiswa.</span>
                </span>
                <span class="quick-link-item__arrow"><?php echo icon('chevron-right', 16); ?></span>
            </button>
        </div>
    </section>

    <!-- Panel Kanan: Kenali Kelompok 6 -->
    <section class="panel-card panel-card--members">
        <div>
            <h2 class="panel-card__title">Kenali <?php echo e($kelompok['nama']); ?></h2>
            <p class="panel-card__subtitle">
                <?php echo e(number_word_id($memberCount)); ?> mahasiswa, satu ruang untuk terhubung.
            </p>
        </div>

        <?php if (empty($dashboardMembers)): ?>
            <div class="empty-state">
                Belum ada data anggota mahasiswa pada kelompok ini.
            </div>
        <?php else: ?>
            <ul class="member-list">
                <?php foreach ($dashboardMembers as $member): ?>
                    <li class="member-list__item">
                        <span class="avatar avatar--md"><?php echo e(initials((string) $member['nama'], $member['inisial'] ?? null)); ?></span>
                        <div class="member-list__info">
                            <span class="member-list__name"><?php echo e($member['nama']); ?></span>
                            <span class="member-list__nim">NIM <?php echo e($member['nim']); ?></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <a href="<?php echo e(url('mahasiswa.php')); ?>" class="panel-bottom-link">
            <span>Lihat seluruh data mahasiswa</span>
            <?php echo icon('chevron-right', 15); ?>
        </a>
    </section>
</div>
