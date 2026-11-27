<?php
declare(strict_types=1);

/**
 * Konten halaman Data Mahasiswa sesuai `docs/design/data-mahasiswa.jpg`.
 * Variabel: $kelompok, $user, $memberCount, $tableMembers, $justLoggedIn
 */
?>
<!-- Kartu Sapaan Login Berhasil -->
<section class="welcome-banner" <?php echo !empty($justLoggedIn) ? 'role="status"' : ''; ?>>
    <div class="welcome-banner__left">
        <div class="welcome-banner__status">
            <span class="status-check-circle" aria-hidden="true">
                <?php echo icon('check', 12); ?>
            </span>
            <span class="eyebrow eyebrow--accent">LOGIN BERHASIL</span>
        </div>
        <h1 class="welcome-banner__title">Selamat datang, <?php echo e($user['display_name']); ?>.</h1>
        <p class="welcome-banner__desc">
            Kenali anggota kelompok dan temukan identitas mahasiswa dalam satu tempat.
        </p>
    </div>

    <div class="welcome-banner__right">
        <span class="pill pill--course">
            <?php echo e($kelompok['mata_kuliah']); ?> &middot; <?php echo e($kelompok['kelas']); ?>
        </span>
    </div>
</section>

<!-- Header Seksi Data Mahasiswa -->
<div class="section-header">
    <div>
        <h2 class="section-header__title">Data mahasiswa</h2>
        <p class="section-header__desc">
            Daftar anggota <?php echo e($kelompok['nama']); ?> beserta Nomor Induk Mahasiswa (NIM).
        </p>
    </div>

    <span class="pill pill--count">
        <?php echo icon('users', 15); ?>
        <span><?php echo e((string) $memberCount); ?> mahasiswa</span>
    </span>
</div>

<!-- Kartu Tabel Data Mahasiswa -->
<section class="table-card" aria-label="Tabel anggota <?php echo e($kelompok['nama']); ?>">
    <div class="table-card__header">
        <h3 class="table-card__title"><?php echo e($kelompok['nama']); ?></h3>
        <span class="table-card__badge-label">ANGGOTA KELOMPOK</span>
    </div>

    <div class="table-responsive">
        <table class="student-table">
            <thead>
                <tr>
                    <th scope="col" class="col-no">No</th>
                    <th scope="col" class="col-name">Nama mahasiswa</th>
                    <th scope="col" class="col-nim">NIM</th>
                    <th scope="col" class="col-group">Kelompok</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tableMembers)): ?>
                    <tr>
                        <td colspan="4" class="student-table__empty">
                            Belum ada data mahasiswa yang terdaftar pada <?php echo e($kelompok['nama']); ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tableMembers as $index => $member): ?>
                        <tr>
                            <td class="col-no"><?php echo e(format_row_number($index + 1)); ?></td>
                            <td class="col-name">
                                <div class="student-cell">
                                    <span class="avatar avatar--lg"><?php echo e(initials((string) $member['nama'], $member['inisial'] ?? null)); ?></span>
                                    <span class="student-cell__name"><?php echo e($member['nama']); ?></span>
                                </div>
                            </td>
                            <td class="col-nim"><?php echo e($member['nim']); ?></td>
                            <td class="col-group">
                                <span class="badge-group"><?php echo e($member['kelompok_nama'] ?? $kelompok['nama']); ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-card__footer">
        Menampilkan <?php echo e((string) count($tableMembers)); ?> dari <?php echo e((string) $memberCount); ?> mahasiswa
    </div>
</section>
