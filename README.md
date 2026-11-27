# Portal Mahasiswa Kelompok 6 (`Weblogcampus`)

Aplikasi web portal akademik mahasiswa untuk **Mata Kuliah Struktur Data (Kelas I253C)** yang dibangun mengacu pada referensi desain UI Figma (`docs/design/login.jpg`, `docs/design/dashboard.jpg`, dan `docs/design/data-mahasiswa.jpg`).

---

## 1. Fitur Utama

- **Halaman Masuk (`public/login.php`)**: Tata letak dua kolom bertema gelap (*dark navy* + *cyan accent*), validasi sisi klien & server, toggle tampil/sembunyi kata sandi, proteksi CSRF, pembatasan laju percobaan gagal (*sliding-window rate limiting*), serta opsi **Ingat saya** berbasis selector/validator token ter-hash.
- **Halaman Beranda / Dashboard (`public/dashboard.php`)**: Hero banner, 3 kartu statistik dinamis dari database (jumlah anggota, mata kuliah, kelas), akses cepat, dan daftar anggota **Kenali Kelompok 6**.
- **Halaman Data Mahasiswa (`public/mahasiswa.php`)**: Kartu status login berhasil, ringkasan jumlah anggota dinamis, dan tabel identitas mahasiswa (`No`, `Nama mahasiswa` + avatar inisial, `NIM`, `Kelompok`).
- **Keamanan Autentikasi & Sesi**:
  - Hashing kata sandi menggunakan `password_hash(..., PASSWORD_DEFAULT)` dan verifikasi `password_verify()` (+ `password_needs_rehash()`).
  - Regenerasi ID sesi (`session_regenerate_id(true)`) setelah login sukses.
  - Cookie sesi `HttpOnly`, `SameSite=Lax`, batas *idle* 30 menit, dan batas absolut 8 jam.
  - Query database menggunakan **PDO Prepared Statements** (`EMULATE_PREPARES = false`).
  - Seluruh output dinamis di-*escape* melalui `e()` untuk mencegah XSS.
  - Header keamanan HTTP (`Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, dan `Cache-Control: no-store` pada rute terproteksi).
  - Logout wajib menggunakan metode `POST` dengan token CSRF valid.
- **Transparansi Kontrol Nonaktif**: Elemen visual pada referensi Figma yang tidak memiliki alur backend pada ruang lingkup lokal (*Lanjutkan dengan Google*, *Lupa kata sandi?*, *Daftar sekarang*, *Registrasi akun*, menu *Mata kuliah*, dan ikon *Notifikasi*) tetap dipertahankan sesuai desain namun ditandai `aria-disabled="true"` dan menampilkan pemberitahuan status yang jujur saat diklik.

---

## 2. Struktur Folder & Modul

```text
Weblogcampus/
├── README.md                       # Panduan instalasi, arsitektur, Struktur Data, & pengujian
├── .htaccess                       # Proteksi akses folder internal pada Apache XAMPP
├── docs/design/                    # Referensi screenshot asli Figma (login, dashboard, data-mahasiswa)
├── app/
│   ├── bootstrap.php               # Inisialisasi aplikasi, error logging, & header keamanan
│   ├── config/
│   │   ├── config.php              # Konfigurasi terpusat (default XAMPP MariaDB 127.0.0.1:3306)
│   │   └── config.local.php.example# Contoh override kredensial database lokal (di-gitignore)
│   ├── core/
│   │   ├── db.php                  # Singleton koneksi PDO (MySQL/MariaDB & SQLite untuk uji otomatis)
│   │   ├── helpers.php             # Escaping XSS e(), helper URL/aset, generator inisial avatar
│   │   ├── session.php             # Pengaturan cookie sesi aman, flash message, & idle timeout
│   │   ├── csrf.php                # Pembuatan & verifikasi token CSRF (hash_equals)
│   │   ├── validator.php           # Validasi server untuk email & batas 72 karakter bcrypt
│   │   └── auth.php                # Login, dummy hash anti-timing, remember-me, & proteksi rute
│   ├── ds/                         # Modul Akademik Struktur Data & Algoritma
│   │   ├── MergeSort.php           # Algoritma Merge Sort stabil O(n log n)
│   │   ├── SlidingWindowQueue.php  # FIFO Queue berbasis Singly Linked List untuk rate limiter
│   │   └── HashMap.php             # Hash Table Separate Chaining untuk indeks pencarian NIM
│   ├── models/
│   │   ├── KelompokModel.php       # Query metadata kelompok & jumlah anggota
│   │   ├── MahasiswaModel.php      # Query anggota + integrasi MergeSort & HashMap
│   │   ├── UserModel.php           # Query akun pengguna & manajemen remember_tokens
│   │   └── LoginAttemptModel.php   # Evaluasi rate-limit menggunakan SlidingWindowQueue
│   └── views/
│       ├── layouts/                # Layout HTML5 (`auth.php` dan `app.php`)
│       ├── partials/               # Komponen bersama (`sidebar`, `topbar`, `page_footer`, `alert`, `icon`)
│       └── pages/                  # Template halaman (`login`, `dashboard`, `mahasiswa`)
├── database/
│   ├── schema.sql                  # Skema DDL MySQL/MariaDB (`portal_k6`)
│   ├── seed.sql                    # Data awal Kelompok 6 (tanpa kata sandi plaintext)
│   ├── setup.php                   # Skrip CLI instalasi otomatis skema + seed
│   ├── create_user.php             # Utilitas CLI pembuatan akun dengan password_hash()
│   └── demo_struktur_data.php      # Skrip CLI demonstrasi modul Struktur Data
├── public/                         # Document root web (satu-satunya folder publik)
│   ├── index.php                   # Pengarah rute awal
│   ├── login.php                   # Controller halaman masuk
│   ├── logout.php                  # Endpoint keluar sesi (POST + CSRF)
│   ├── dashboard.php               # Controller halaman Beranda (terproteksi)
│   ├── mahasiswa.php               # Controller halaman Data Mahasiswa (terproteksi)
│   └── assets/                     # CSS berlapis (`tokens`, `base`, `layout`, `components`, `pages/*`), JS, & SVG
├── tests/
│   └── run_tests.php               # Suite pengujian otomatis (43 asersi fungsional, keamanan, & DS)
└── logs/                           # Lokasi file log aplikasi (di-gitignore)
```

---

## 3. Persiapan Database (XAMPP MySQL / MariaDB)

1. Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **MySQL** (dan **Apache** bila menggunakan Apache).
2. Jika kredensial MySQL Anda berbeda dari default XAMPP (`root` dengan kata sandi kosong pada `127.0.0.1:3306`), salin `app/config/config.local.php.example` menjadi `app/config/config.local.php` lalu sesuaikan nilainya.
3. Jalankan skrip instalasi database dari direktori proyek:
   ```powershell
   C:\xampp\php\php.exe database/setup.php
   ```
   *(Alternatif manual: impor `database/schema.sql` lalu `database/seed.sql` melalui phpMyAdmin atau klien `mysql.exe`).*

> **Catatan Data Mahasiswa**: Keempat baris anggota pada `database/seed.sql` disalin langsung dari teks yang tertera pada referensi desain `docs/design/data-mahasiswa.jpg` dan `docs/design/dashboard.jpg` tanpa tambahan data pribadi karangan. Anda dapat menyunting `database/seed.sql` kapan saja sebelum publikasi.

---

## 4. Pembuatan Akun Demo Secara Aman

Proyek ini **tidak menyimpan kata sandi plaintext** di kode sumber, dokumentasi, maupun file SQL. Buat akun login melalui terminal menggunakan utilitas interaktif berikut:

```powershell
C:\xampp\php\php.exe database/create_user.php
```

Masukkan alamat email (misalnya `kelompok6@mahasiswa.local`) dan kata sandi pilihan Anda (minimal 8 karakter). Skrip akan mengenkripsi kata sandi dengan `password_hash(..., PASSWORD_DEFAULT)` dan menyimpannya ke tabel `users`.

Jika akun terkunci sementara saat demonstrasi akibat 5 kali salah kata sandi, jalankan:
```powershell
C:\xampp\php\php.exe database/create_user.php --reset-attempts --email=kelompok6@mahasiswa.local
```

---

## 5. Cara Menjalankan Website

### Opsi A — PHP Built-in Web Server (Cepat, Tanpa Mengubah Folder XAMPP)
Pastikan layanan **MySQL** di XAMPP sudah aktif, lalu jalankan:
```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```
Buka browser ke `http://127.0.0.1:8000`.

### Opsi B — Apache XAMPP
1. Aktifkan modul **Apache** dan **MySQL** di XAMPP Control Panel.
2. Arahkan VirtualHost/Alias Apache ke folder `public/`, atau buat *directory junction* ke `C:\xampp\htdocs\Weblogcampus` (memerlukan persetujuan pengguna), lalu akses `http://localhost/Weblogcampus/public/`. File `.htaccess` pada root proyek memblokir akses langsung ke folder `app/`, `database/`, `docs/`, `logs/`, dan `tests/`.

---

## 6. Implementasi Akademik Struktur Data (`app/ds/`)

Sesuai konteks mata kuliah **Struktur Data**, tiga struktur data / algoritma diimplementasikan secara terpisah di `app/ds/` dan digunakan langsung pada alur pemrosesan aplikasi tanpa mengubah antarmuka Figma:

### 6.1 `MergeSort` (`app/ds/MergeSort.php`)
- **Cara Kerja & Integrasi**: Algoritma *Divide and Conquer* rekursif yang membagi koleksi menjadi dua bagian, mengurutkan masing-masing secara rekursif, lalu menggabungkannya secara **stabil**. Digunakan oleh `MahasiswaModel::getForTable()` dan `MahasiswaModel::getForDashboard()` untuk mengurutkan anggota sesuai urutan tampilan masing-masing halaman referensi Figma (`urutan_tabel` vs `urutan_beranda`) maupun pengurutan NIM.
- **Kompleksitas**: Waktu $O(n \log n)$ pada kasus terbaik, rata-rata, dan terburuk; ruang bantu $O(n)$.
- **Batasan Praktis**: Untuk ukuran kelompok kecil ($n = 4$), klausa `ORDER BY` di database atau `usort()` bawaan PHP (ditulis dalam C) memiliki *overhead* eksekusi lebih rendah. Implementasi eksplisit di `app/ds/` dipilih agar mekanisme *divide-and-merge* serta penghitung operasi perbandingan dapat diperiksa dan diuji secara transparan.

### 6.2 `SlidingWindowQueue` (`app/ds/SlidingWindowQueue.php`)
- **Cara Kerja & Integrasi**: Struktur data **FIFO Queue** berbasis *Singly Linked List* (`QueueNode` dengan pointer `head` dan `tail`). Digunakan oleh `LoginAttemptModel::evaluateWindow()` untuk memuat stempel waktu percobaan login gagal secara kronologis, mengeluarkan percobaan kedaluwarsa di luar jendela 15 menit dari kepala antrean (`evictBefore()`), mengevaluasi apakah jumlah percobaan aktif mencapai batas 5 kali, serta menghitung sisa detik penguncian dari node tertua (`peek()`).
- **Kompleksitas**: `enqueue()` $O(1)$, `dequeue()` $O(1)$, `peek()` $O(1)$, dan pemangkasan elemen kedaluwarsa $O(k)$ dengan $k$ jumlah elemen yang kedaluwarsa; ruang $O(m)$ untuk $m$ percobaan dalam jendela.
- **Batasan Praktis**: Karena PHP bersifat *stateless* antar-request HTTP, riwayat percobaan tetap disimpan secara persisten di tabel `login_attempts` dan direkonstruksi ke dalam `SlidingWindowQueue` saat evaluasi login berlangsung.

### 6.3 `HashMap` (`app/ds/HashMap.php`)
- **Cara Kerja & Integrasi**: *Hash Table* dengan resolusi tabrakan **Separate Chaining** (rantai *linked list* pada tiap bucket menggunakan fungsi hash polinomial basis 31). Digunakan oleh `MahasiswaModel::indexByNim()` untuk membangun indeks pencarian mahasiswa berdasarkan NIM di memori.
- **Kompleksitas**: Waktu rata-rata $O(1)$ untuk `put()`, `get()`, `has()`, dan `remove()` (terburuk $O(n)$ bila seluruh kunci jatuh ke bucket yang sama); ruang $O(n + b)$ dengan $b$ jumlah bucket.
- **Batasan Praktis**: PHP menyediakan *associative array* berbasis tabel hash di level engine C; kelas `HashMap` ini memisahkan struktur bucket dan node rantai secara eksplisit untuk kebutuhan pembelajaran dan demonstrasi kolisi.

### Menjalankan Demonstrasi Struktur Data
```powershell
C:\xampp\php\php.exe database/demo_struktur_data.php
```

---

## 7. Pengujian Kualitas (QA)

Jalankan pemeriksaan sintaks PHP dan seluruh suite pengujian otomatis (43 pengujian mencakup unit test Struktur Data, anti-XSS, CSRF, validasi input, autentikasi bcrypt, rate limit, timeout sesi, dan proteksi rute):

```powershell
C:\xampp\php\php.exe tests/run_tests.php
```

---

## 8. Aset Placeholder & Batasan Saat Ini

1. **Aset Gambar Lokal**: Karena file mentah foto gedung kampus resolusi asli dan ilustrasi maskot belum disertakan sebagai file terpisah (dan untuk menghindari penggunaan merek/atribut kampus tanpa izin eksplisit), aplikasi menggunakan ilustrasi vektor arsitektural lokal pada `public/assets/img/campus-login-placeholder.svg`, `campus-dashboard-placeholder.svg`, dan `mascot-placeholder.svg`. Jika tim telah memiliki aset resmi berizin, ganti file gambar pada `public/assets/img/` dan sesuaikan nilai kolom `kampus` pada tabel `kelompok`.
2. **Tipografi Offline**: Menggunakan *font stack* lokal (`Inter` / `Segoe UI` untuk sans-serif dan `Georgia` untuk serif) agar berjalan sepenuhnya *offline* tanpa permintaan CDN eksternal dan patuh terhadap `Content-Security-Policy: default-src 'self'`.
3. **Layanan Eksternal**: Tombol *Lanjutkan dengan Google*, *Lupa kata sandi?*, *Daftar sekarang*, *Registrasi akun*, *Mata kuliah*, dan *Notifikasi* tidak dihubungkan ke layanan pihak ketiga/halaman tambahan yang belum memiliki spesifikasi desain Figma, serta menampilkan status ketidaktersediaan secara eksplisit.
