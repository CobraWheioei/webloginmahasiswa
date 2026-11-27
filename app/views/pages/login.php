<?php
declare(strict_types=1);

/**
 * Konten halaman Login sesuai referensi desain `docs/design/login.jpg`.
 * Variabel: $kelompok, $oldEmail, $rememberChecked, $fieldErrors, $alertType, $alertMessage
 */
$pillCourseText = 'mata kuliah ' . mb_strtolower((string) $kelompok['mata_kuliah'], 'UTF-8') . ' ' . $kelompok['kelas'];
?>
<div class="login-page">
    <main class="login-grid">
        <!-- Panel Hero Kiri -->
        <section class="login-hero" aria-label="Informasi portal mata kuliah">
            <img src="<?php echo e(asset('img/campus-login-placeholder.svg')); ?>"
                 alt="Ilustrasi gedung kampus placeholder"
                 class="login-hero__bg">
            <div class="login-hero__overlay"></div>

            <div class="login-hero__top">
                <span class="hero-pill">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span><?php echo e($pillCourseText); ?></span>
                </span>
                <span class="hero-scan-icon" aria-hidden="true">
                    <?php echo icon('scan', 18); ?>
                </span>
            </div>

            <div class="login-hero__bottom">
                <div class="eyebrow eyebrow--accent">TERHUBUNG DENGAN MASA DEPAN</div>
                <h1 class="login-hero__title">
                    Langkah berikutnya,<br>
                    <span class="text-accent">dimulai di sini.</span>
                </h1>
                <p class="login-hero__subtitle">belajar mebuat akses login</p>

                <div class="login-hero__divider"></div>

                <div class="login-hero__security">
                    <span class="text-accent"><?php echo icon('shield-check', 16); ?></span>
                    <span>Dirancang untuk koneksi yang aman</span>
                </div>
            </div>
        </section>

        <!-- Kartu Formulir Login Kanan -->
        <section class="login-card" aria-labelledby="login-heading">
            <img src="<?php echo e(asset('img/mascot-placeholder.svg')); ?>"
                 alt=""
                 aria-hidden="true"
                 class="login-card__watermark">

            <div class="login-card__inner">
                <div class="eyebrow eyebrow--accent eyebrow--lined">
                    <span class="eyebrow__bar" aria-hidden="true"></span>
                    <span>AKUN MAHASISWA</span>
                </div>

                <h2 class="login-card__title" id="login-heading">Selamat datang kembali.</h2>
                <p class="login-card__subtitle">masuk untuk tahu siapa kami</p>

                <?php require dirname(__DIR__) . '/partials/alert.php'; ?>

                <form method="post" action="<?php echo e(url('login.php')); ?>" class="login-form" id="login-form" novalidate>
                    <?php echo csrf_field(); ?>

                    <div class="form-group">
                        <label for="email" class="form-label">Alamat email</label>
                        <div class="input-wrap <?php echo !empty($fieldErrors['email']) ? 'has-error' : ''; ?>">
                            <span class="input-icon"><?php echo icon('mail', 17); ?></span>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-input"
                                   value="<?php echo e($oldEmail ?? ''); ?>"
                                   placeholder="nama@email.com"
                                   maxlength="120"
                                   autocomplete="email"
                                   required
                                   aria-invalid="<?php echo !empty($fieldErrors['email']) ? 'true' : 'false'; ?>"
                                   <?php echo !empty($fieldErrors['email']) ? 'aria-describedby="err-email"' : ''; ?>>
                        </div>
                        <?php if (!empty($fieldErrors['email'])): ?>
                            <p class="field-error" id="err-email"><?php echo e($fieldErrors['email']); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Kata sandi</label>
                        <div class="input-wrap <?php echo !empty($fieldErrors['password']) ? 'has-error' : ''; ?>">
                            <span class="input-icon"><?php echo icon('lock', 17); ?></span>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-input form-input--password"
                                   placeholder="••••••••••••"
                                   maxlength="72"
                                   autocomplete="current-password"
                                   required
                                   aria-invalid="<?php echo !empty($fieldErrors['password']) ? 'true' : 'false'; ?>"
                                   <?php echo !empty($fieldErrors['password']) ? 'aria-describedby="err-password"' : ''; ?>>
                            <button type="button"
                                    class="input-toggle-btn"
                                    data-toggle-password="password"
                                    aria-label="Tampilkan kata sandi"
                                    aria-pressed="false">
                                <span class="icon-eye-off"><?php echo icon('eye-off', 17); ?></span>
                                <span class="icon-eye" hidden><?php echo icon('eye', 17); ?></span>
                            </button>
                        </div>
                        <?php if (!empty($fieldErrors['password'])): ?>
                            <p class="field-error" id="err-password"><?php echo e($fieldErrors['password']); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="login-options">
                        <label class="checkbox-control">
                            <input type="checkbox"
                                   name="remember"
                                   value="1"
                                   <?php echo (!is_post() || !empty($rememberChecked)) ? 'checked' : ''; ?>>
                            <span class="checkbox-box" aria-hidden="true">
                                <?php echo icon('check', 11); ?>
                            </span>
                            <span class="checkbox-text">Ingat saya</span>
                        </label>

                        <button type="button"
                                class="text-link-btn"
                                aria-disabled="true"
                                data-unavailable="Pemulihan kata sandi via email belum tersedia pada server lokal. Gunakan skrip CLI `php database/create_user.php` untuk mengatur ulang kata sandi.">
                            Lupa kata sandi?
                        </button>
                    </div>

                    <button type="submit" class="btn btn--primary btn--block login-submit-btn">
                        <span class="btn__text">Masuk ke akun</span>
                        <span class="btn__trailing-icon"><?php echo icon('arrow-right', 17); ?></span>
                    </button>

                    <div class="divider-text" role="separator">
                        <span>atau masuk dengan</span>
                    </div>

                    <button type="button"
                            class="btn btn--google btn--block"
                            aria-disabled="true"
                            title="OAuth Google tidak diaktifkan pada lingkungan lokal"
                            data-unavailable="Login Google (OAuth 2.0) tidak diaktifkan karena kredensial OAuth tidak dikonfigurasi. Silakan masuk menggunakan email dan kata sandi portal.">
                        <?php echo icon('google-g', 16); ?>
                        <span>Lanjutkan dengan Google</span>
                    </button>

                    <p class="login-register-prompt">
                        Belum punya akun?
                        <button type="button"
                                class="text-link-btn text-link-btn--strong"
                                aria-disabled="true"
                                data-unavailable="Pendaftaran mandiri dinonaktifkan. Buat akun demo secara aman melalui terminal dengan `php database/create_user.php`.">
                            Daftar sekarang
                        </button>
                    </p>

                    <div class="login-card__divider"></div>

                    <p class="login-security-footnote">
                        <?php echo icon('lock', 13); ?>
                        <span>Koneksi terenkripsi. Privasi Anda tetap terjaga.</span>
                    </p>
                </form>
            </div>
        </section>
    </main>

    <footer class="login-statusbar">
        <div class="login-statusbar__left">
            <span class="status-dot" aria-hidden="true"></span>
            <span>SISTEM AKTIF</span>
        </div>
        <div class="login-statusbar__right">
            <button type="button"
                    class="statusbar-link"
                    aria-disabled="true"
                    data-unavailable="Halaman Kebijakan Privasi belum tersedia pada proyek akademik ini.">
                Kebijakan privasi
            </button>
            <button type="button"
                    class="statusbar-link"
                    aria-disabled="true"
                    data-unavailable="Halaman Syarat & Ketentuan belum tersedia pada proyek akademik ini.">
                Syarat &amp; ketentuan
            </button>
        </div>
    </footer>
</div>
