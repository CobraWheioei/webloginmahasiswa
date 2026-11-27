/**
 * Progressive Enhancement UI Script — Portal Mahasiswa Kelompok 6
 * 1. Toggle visibilitas kata sandi pada halaman Login
 * 2. Validasi ringan sisi klien sebelum pengiriman formulir
 * 3. Navigasi off-canvas sidebar untuk layar tablet/mobile
 * 4. Umpan balik jelas dan jujur pada elemen UI referensi Figma yang belum diaktifkan
 */
(function () {
    'use strict';

    // 1. Toggle tampil/sembunyi kata sandi
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-toggle-password');
            var input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }

            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            var eyeOff = btn.querySelector('.icon-eye-off');
            var eyeOn = btn.querySelector('.icon-eye');
            if (eyeOff && eyeOn) {
                eyeOff.hidden = isHidden;
                eyeOn.hidden = !isHidden;
            }
        });
    });

    // 2. Navigasi drawer mobile/tablet
    var sidebar = document.getElementById('app-sidebar');
    var backdrop = document.getElementById('sidebar-backdrop');
    var toggleBtn = document.querySelector('[data-sidebar-toggle]');

    function setSidebarOpen(open) {
        if (!sidebar) {
            return;
        }
        sidebar.classList.toggle('is-open', open);
        if (backdrop) {
            backdrop.hidden = !open;
        }
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            var isOpen = sidebar && sidebar.classList.contains('is-open');
            setSidebarOpen(!isOpen);
        });
    }

    document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
        el.addEventListener('click', function () {
            setSidebarOpen(false);
        });
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            setSidebarOpen(false);
        }
    });

    // 3. Toast status jelas untuk elemen desain yang belum diaktifkan pada build lokal
    var toastEl = document.getElementById('ui-toast');
    var toastTimer = null;

    function showNotice(message) {
        if (!toastEl || !message) {
            return;
        }
        toastEl.textContent = message;
        toastEl.hidden = false;
        if (toastTimer) {
            window.clearTimeout(toastTimer);
        }
        toastTimer = window.setTimeout(function () {
            toastEl.hidden = true;
        }, 4200);
    }

    document.querySelectorAll('[data-unavailable]').forEach(function (el) {
        el.addEventListener('click', function (ev) {
            ev.preventDefault();
            showNotice(el.getAttribute('data-unavailable'));
        });
    });

    // 4. Validasi klien pada formulir login (server tetap menjadi validator otoritatif)
    var loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function (ev) {
            var emailInput = document.getElementById('email');
            var passInput = document.getElementById('password');
            if (!emailInput || !passInput) {
                return;
            }

            var emailVal = emailInput.value.trim();
            var passVal = passInput.value;
            var emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);

            emailInput.closest('.input-wrap').classList.toggle('has-error', !emailOk);
            passInput.closest('.input-wrap').classList.toggle('has-error', passVal.length === 0);

            if (!emailOk || passVal.length === 0) {
                ev.preventDefault();
                showNotice(!emailOk
                    ? 'Masukkan alamat email yang valid terlebih dahulu.'
                    : 'Kata sandi wajib diisi.');
                (!emailOk ? emailInput : passInput).focus();
            }
        });
    }
})();
