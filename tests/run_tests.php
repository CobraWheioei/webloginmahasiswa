<?php
declare(strict_types=1);

/**
 * Automated QA Test Suite — Portal Mahasiswa Kelompok 6
 * Menguji:
 * 1. Modul Struktur Data (MergeSort, SlidingWindowQueue, HashMap)
 * 2. Validasi Input, Escaping XSS, dan Proteksi CSRF
 * 3. Integrasi Database, Model, Autentikasi Bcrypt, Rate Limiting, Sesi, & Remember-Me
 * 4. Proteksi Rute & Rendering View HTML (Login, Beranda, Data Mahasiswa, Logout)
 *
 * Penggunaan:
 *   C:\xampp\php\php.exe tests/run_tests.php
 */

$tempDbFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'portal_k6_test_' . getmypid() . '.sqlite';
putenv('PORTAL_DB_DSN=sqlite:' . $tempDbFile);
putenv('PORTAL_ENV=production');

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\DS\HashMap;
use App\DS\MergeSort;
use App\DS\SlidingWindowQueue;

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "  [FAIL] {$label}\n");
    }
}

echo "======================================================================\n";
echo " PENGUJIAN OTOMATIS — PORTAL MAHASISWA KELOMPOK 6\n";
echo "======================================================================\n\n";

// ---------------------------------------------------------------------------
// 1. Pengujian Modul Struktur Data
// ---------------------------------------------------------------------------
echo "1. Pengujian Struktur Data (MergeSort, SlidingWindowQueue, HashMap)\n";

$emptySorted = MergeSort::sort([], static fn($a, $b) => $a <=> $b);
assert_true($emptySorted === [], 'MergeSort menangani array kosong');

$singleSorted = MergeSort::sort([42], static fn($a, $b) => $a <=> $b);
assert_true($singleSorted === [42], 'MergeSort menangani array satu elemen');

$records = [
    ['k' => 2, 'seq' => 'A'],
    ['k' => 1, 'seq' => 'B'],
    ['k' => 2, 'seq' => 'C'],
    ['k' => 1, 'seq' => 'D'],
];
$stableSorted = MergeSort::sort($records, static fn($x, $y) => $x['k'] <=> $y['k']);
assert_true(
    $stableSorted[0]['seq'] === 'B'
    && $stableSorted[1]['seq'] === 'D'
    && $stableSorted[2]['seq'] === 'A'
    && $stableSorted[3]['seq'] === 'C',
    'MergeSort mengurutkan dengan benar dan menjaga sifat stabilitas elemen setara'
);
assert_true(MergeSort::getLastComparisonCount() > 0, 'MergeSort mencatat jumlah operasi perbandingan');

$q = new SlidingWindowQueue();
assert_true($q->isEmpty() && $q->count() === 0, 'SlidingWindowQueue awal dalam keadaan kosong');
$q->enqueue(100, 't1');
$q->enqueue(250, 't2');
$q->enqueue(920, 't3');
$q->enqueue(980, 't4');
assert_true($q->count() === 4 && $q->peek()['payload'] === 't1', 'SlidingWindowQueue menjaga urutan FIFO (head = elemen tertua)');
$evicted = $q->evictBefore(300);
assert_true($evicted === 2 && $q->count() === 2 && $q->peek()['payload'] === 't3', 'SlidingWindowQueue menghapus node kedaluwarsa di luar jendela aktif');
assert_true($q->retryAfterSeconds(1000, 900) === 820, 'SlidingWindowQueue menghitung sisa detik penguncian secara akurat');

$map = new HashMap(4); // Kapasitas kecil untuk memaksa terjadinya tabrakan bucket (chaining)
for ($i = 1; $i <= 12; $i++) {
    $map->put('NIM' . $i, 'Mahasiswa ' . $i);
}
assert_true($map->count() === 12, 'HashMap menyimpan 12 entri pada 4 bucket menggunakan separate chaining');
assert_true($map->get('NIM1') === 'Mahasiswa 1' && $map->get('NIM12') === 'Mahasiswa 12', 'HashMap mengambil entri dengan benar meskipun terjadi kolisi bucket');
$map->put('NIM6', 'Mahasiswa 6 Diperbarui');
assert_true($map->get('NIM6') === 'Mahasiswa 6 Diperbarui' && $map->count() === 12, 'HashMap memperbarui nilai kunci yang sudah ada tanpa menggandakan ukuran');
assert_true($map->remove('NIM6') === true && !$map->has('NIM6') && $map->count() === 11, 'HashMap menghapus node dari rantai bucket dengan benar');

// ---------------------------------------------------------------------------
// 2. Pengujian Keamanan Inti (XSS, CSRF, Validator)
// ---------------------------------------------------------------------------
echo "\n2. Pengujian Keamanan Inti (Escaping XSS, CSRF, Validasi Server)\n";

if (session_status() !== PHP_SESSION_ACTIVE) {
    $_SESSION = [];
}

$xssPayload = '<script>alert("xss")</script>';
$escaped = e($xssPayload);
assert_true(!str_contains($escaped, '<script>') && str_contains($escaped, '&lt;script&gt;'), 'Fungsi e() mengenkode tag berbahaya pencegah XSS');

$_SERVER['SCRIPT_NAME'] = '/dashboard.php';
assert_true(url('login.php') === '/login.php' && asset('css/tokens.css') === '/assets/css/tokens.css', 'Normalisasi URL root bekerja tanpa backslash di Windows');
$_SERVER['SCRIPT_NAME'] = '/Weblogcampus/public/dashboard.php';
assert_true(url('login.php') === '/Weblogcampus/public/login.php' && asset('css/tokens.css') === '/Weblogcampus/public/assets/css/tokens.css', 'Normalisasi URL subfolder bekerja akurat untuk XAMPP htdocs');

$token = csrf_token();
assert_true(strlen($token) === 64 && csrf_verify($token), 'Token CSRF 256-bit berhasil dibuat dan diverifikasi');
assert_true(!csrf_verify('token_palsu') && !csrf_verify('') && !csrf_verify(null), 'Verifikasi CSRF menolak token kosong atau palsu');

$vEmpty = validate_login_input(['email' => '', 'password' => '']);
assert_true(!$vEmpty['valid'] && isset($vEmpty['errors']['email'], $vEmpty['errors']['password']), 'Validator menolak email dan kata sandi kosong');

$vSqli = validate_login_input(['email' => "' OR '1'='1", 'password' => 'secret123']);
assert_true(!$vSqli['valid'] && isset($vSqli['errors']['email']), 'Validator menolak payload SQL Injection pada field email');

$vLongPass = validate_login_input(['email' => 'uji@kampus.local', 'password' => str_repeat('a', 73)]);
assert_true(!$vLongPass['valid'] && isset($vLongPass['errors']['password']), 'Validator menolak kata sandi > 72 karakter (batas bcrypt)');

// ---------------------------------------------------------------------------
// 3. Pengujian Database, Model, Autentikasi, Rate-Limit, Sesi, & Remember-Me
// ---------------------------------------------------------------------------
echo "\n3. Pengujian Database, Model, Autentikasi, Rate Limit, & Sesi\n";

$setupCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/database/setup.php');
exec($setupCmd, $setupOut, $setupCode);
assert_true($setupCode === 0, 'Skrip database/setup.php berhasil menginisialisasi skema dan seed');

$kelompok = KelompokModel::getDefault();
assert_true($kelompok['nama'] === 'Kelompok 6' && $kelompok['kelas'] === 'I253C', 'KelompokModel memuat metadata Kelompok 6 · I253C');
assert_true(KelompokModel::countMembers((int) $kelompok['id']) === 4, 'Jumlah anggota mahasiswa awal sama dengan 4');

$tableMembers = MahasiswaModel::getForTable((int) $kelompok['id']);
assert_true(
    count($tableMembers) === 4
    && $tableMembers[0]['nim'] === '312510060'
    && $tableMembers[3]['nim'] === '312510184',
    'MahasiswaModel::getForTable() mengurutkan sesuai referensi data-mahasiswa.jpg (MF -> SN -> NN -> DM)'
);

$dashMembers = MahasiswaModel::getForDashboard((int) $kelompok['id']);
assert_true(
    count($dashMembers) === 4
    && $dashMembers[0]['nim'] === '312510184'
    && $dashMembers[3]['nim'] === '312510060',
    'MahasiswaModel::getForDashboard() mengurutkan sesuai referensi dashboard.jpg (DM -> SN -> NN -> MF)'
);

$nimMap = MahasiswaModel::indexByNim((int) $kelompok['id']);
assert_true(
    $nimMap->count() === 4 && $nimMap->get('312510142')['nama'] === 'Salamun Nuzulul',
    'MahasiswaModel::indexByNim() mengindeks seluruh NIM ke dalam HashMap'
);

// Buat akun uji melalui CLI create_user.php dengan kata sandi acak saat runtime
$testEmail = 'kelompok6.uji@mahasiswa.local';
$runtimeSecret = 'UjiPortal_' . bin2hex(random_bytes(6));
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$createCmd = [
    PHP_BINARY,
    dirname(__DIR__) . '/database/create_user.php',
    '--email=' . $testEmail,
    '--name=Kelompok 6',
    '--password-stdin',
];
$proc = proc_open($createCmd, $descriptors, $pipes);
fwrite($pipes[0], $runtimeSecret . "\n");
fclose($pipes[0]);
$createStdout = stream_get_contents($pipes[1]);
fclose($pipes[1]);
fclose($pipes[2]);
$createExit = proc_close($proc);

assert_true($createExit === 0, 'Utilitas CLI database/create_user.php berhasil membuat akun baru');

$createdUser = UserModel::findByEmail($testEmail);
assert_true(
    $createdUser !== null
    && str_starts_with((string) $createdUser['password_hash'], '$2y$')
    && $createdUser['password_hash'] !== $runtimeSecret,
    'Kata sandi disimpan sebagai bcrypt hash ($2y$...) dan bukan plaintext'
);

// Uji pembaruan akun yang sudah ada melalui CLI create_user.php
$oldSecret = $runtimeSecret;
$runtimeSecret = 'UjiPortalBaru_' . bin2hex(random_bytes(6));
$updateCmd = [
    PHP_BINARY,
    dirname(__DIR__) . '/database/create_user.php',
    '--email=' . $testEmail,
    '--name=Kelompok 6',
    '--password-stdin',
];
$procUpd = proc_open($updateCmd, $descriptors, $pipesUpd);
fwrite($pipesUpd[0], $runtimeSecret . "\n");
fclose($pipesUpd[0]);
$updateStdout = stream_get_contents($pipesUpd[1]);
fclose($pipesUpd[1]);
fclose($pipesUpd[2]);
$updateExit = proc_close($procUpd);

$updatedUser = UserModel::findByEmail($testEmail);
assert_true(
    $updateExit === 0
    && $updatedUser !== null
    && $updatedUser['password_hash'] !== $createdUser['password_hash']
    && password_verify($runtimeSecret, (string) $updatedUser['password_hash'])
    && !password_verify($oldSecret, (string) $updatedUser['password_hash']),
    'Utilitas CLI database/create_user.php berhasil memperbarui kata sandi akun yang sudah ada'
);

// Verifikasi statis seluruh query PDO prepare() agar bebas placeholder bernama ganda (pencegah HY093 saat EMULATE_PREPARES=false)
$scanFiles = array_merge(
    glob(dirname(__DIR__) . '/app/models/*.php') ?: [],
    glob(dirname(__DIR__) . '/database/*.php') ?: []
);
$duplicatePlaceholdersFound = [];
foreach ($scanFiles as $phpFile) {
    $src = (string) file_get_contents($phpFile);
    if (preg_match_all('/->prepare\(\s*([\'"])(.*?)\1\s*\)/s', $src, $prepMatches)) {
        foreach ($prepMatches[2] as $sqlText) {
            if (preg_match_all('/(?<!:):([a-zA-Z_][a-zA-Z0-9_]*)/', $sqlText, $phMatches)) {
                $counts = array_count_values($phMatches[1]);
                foreach ($counts as $phName => $cnt) {
                    if ($cnt > 1) {
                        $duplicatePlaceholdersFound[] = basename($phpFile) . ':::' . $phName;
                    }
                }
            }
        }
    }
}
assert_true(
    $duplicatePlaceholdersFound === [],
    'Seluruh statement PDO prepare() bebas pengulangan named placeholder (kompatibel penuh EMULATE_PREPARES=false)'
);

// Uji pesan generik saat email salah vs kata sandi salah
$failWrongPass = attempt_login($testEmail, 'SalahSandi123', false, '10.0.0.1');
$failUnknownEmail = attempt_login('tidakada@mahasiswa.local', 'SalahSandi123', false, '10.0.0.1');
assert_true(
    !$failWrongPass['ok'] && !$failUnknownEmail['ok'] && $failWrongPass['message'] === $failUnknownEmail['message'],
    'Pesan gagal identik antara kata sandi salah dan email tidak terdaftar (anti-enumerasi)'
);

// Uji pembatasan percobaan login (5 gagal -> percobaan ke-6 diblokir)
for ($i = 0; $i < 4; $i++) {
    attempt_login($testEmail, 'SalahSandi_' . $i, false, '10.0.0.1');
}
$sixthAttempt = attempt_login($testEmail, $runtimeSecret, false, '10.0.0.1');
assert_true(
    !$sixthAttempt['ok'] && isset($sixthAttempt['retry_after_sec']) && $sixthAttempt['retry_after_sec'] > 0,
    'Rate limiter memblokir percobaan ke-6 dalam 15 menit meskipun kata sandi benar'
);

// Bersihkan percobaan gagal pada IP tersebut lalu uji akun nonaktif
LoginAttemptModel::clearFor($testEmail, '10.0.0.1');
db()->prepare('UPDATE users SET is_active = 0 WHERE id = :id')->execute([':id' => $createdUser['id']]);
$inactiveAttempt = attempt_login($testEmail, $runtimeSecret, false, '10.0.0.2');
assert_true(!$inactiveAttempt['ok'], 'Akun dengan is_active = 0 ditolak masuk');
db()->prepare('UPDATE users SET is_active = 1 WHERE id = :id')->execute([':id' => $createdUser['id']]);
LoginAttemptModel::clearFor($testEmail, '10.0.0.2');

// Uji login sukses
$okLogin = attempt_login($testEmail, $runtimeSecret, true, '10.0.0.2');
assert_true(
    $okLogin['ok'] && ((int) ($_SESSION['user_id'] ?? 0)) === (int) $createdUser['id'],
    'Login dengan kredensial valid berhasil mengautentikasi sesi pengguna'
);
assert_true(current_user(true) !== null, 'current_user() mengembalikan profil pengguna aktif');

// Uji idle timeout sesi (30 menit + 5 detik)
enforce_session_timeouts(time() + 1805);
assert_true(empty($_SESSION['user_id']) && has_flash('warning'), 'Sesi kedaluwarsa otomatis setelah melewati batas idle 30 menit');
get_flash('warning');

// Uji logout
attempt_login($testEmail, $runtimeSecret, false, '10.0.0.2');
logout_current_user();
assert_true(empty($_SESSION['user_id']) && current_user(true) === null, 'Logout menghapus sesi terautentikasi sepenuhnya');

// ---------------------------------------------------------------------------
// 4. Pengujian Controller Halaman & Rendering View via Subproses Terisolasi
// ---------------------------------------------------------------------------
echo "\n4. Pengujian Proteksi Halaman & Rendering HTML\n";

function run_controller_request(string $scriptFile, string $method = 'GET', array $postData = [], array $sessionData = []): array
{
    global $tempDbFile;

    $payloadPhp = "<?php\n"
        . 'putenv(' . var_export('PORTAL_DB_DSN=sqlite:' . $tempDbFile, true) . ");\n"
        . '$_SERVER["REQUEST_METHOD"] = ' . var_export($method, true) . ";\n"
        . '$_SERVER["SCRIPT_NAME"] = ' . var_export('/' . basename($scriptFile), true) . ";\n"
        . '$_SERVER["REMOTE_ADDR"] = "127.0.0.1";' . "\n"
        . 'require_once ' . var_export(dirname(__DIR__) . '/app/bootstrap.php', true) . ";\n"
        . '$_SESSION = ' . var_export($sessionData, true) . ";\n"
        . '$_POST = ' . var_export($postData, true) . ";\n"
        . 'ob_start();' . "\n"
        . 'register_shutdown_function(static function (): void {' . "\n"
        . '    $html = ob_get_level() > 0 ? ob_get_clean() : "";' . "\n"
        . '    echo json_encode(["code" => http_response_code() ?: 200, "html" => $html, "session" => $_SESSION ?? []]);' . "\n"
        . '});' . "\n"
        . 'require ' . var_export(dirname(__DIR__) . '/public/' . $scriptFile, true) . ";\n";

    $desc = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = proc_open([PHP_BINARY], $desc, $pipes);
    fwrite($pipes[0], $payloadPhp);
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $decoded = is_string($stdout) ? json_decode($stdout, true) : null;
    return is_array($decoded) ? $decoded : ['code' => 0, 'html' => (string) $stdout, 'session' => []];
}

// Akses tanpa login ke halaman terproteksi harus berhenti (redirect exit -> html kosong)
$guestDash = run_controller_request('dashboard.php', 'GET');
assert_true($guestDash['html'] === '', 'Akses dashboard.php tanpa login diblokir dan diarahkan ke login.php');

$guestMhs = run_controller_request('mahasiswa.php', 'GET');
assert_true($guestMhs['html'] === '', 'Akses mahasiswa.php tanpa login diblokir dan diarahkan ke login.php');

// GET pada logout.php harus ditolak dengan HTTP 405
$getLogout = run_controller_request('logout.php', 'GET', [], ['user_id' => (int) $createdUser['id'], 'login_at' => time(), 'last_activity' => time()]);
assert_true($getLogout['code'] === 405, 'Permintaan GET ke logout.php ditolak dengan HTTP 405 Method Not Allowed');

// POST ke login.php tanpa CSRF harus ditolak dengan HTTP 400
$badCsrfLogin = run_controller_request('login.php', 'POST', ['email' => $testEmail, 'password' => $runtimeSecret]);
assert_true($badCsrfLogin['code'] === 400 && str_contains($badCsrfLogin['html'], 'Sesi formulir tidak valid'), 'POST login tanpa token CSRF ditolak dengan HTTP 400');

// Render GET login.php
$loginPage = run_controller_request('login.php', 'GET');
assert_true(
    $loginPage['code'] === 200
    && str_contains($loginPage['html'], 'Selamat datang kembali.')
    && str_contains($loginPage['html'], 'Lanjutkan dengan Google')
    && str_contains($loginPage['html'], 'aria-disabled="true"'),
    'Halaman login.php merender tata letak desain serta menandai kontrol nonaktif secara jujur'
);

// Render halaman terautentikasi + uji anti-XSS tersimpan
$now = time();
$authSession = [
    'user_id'       => (int) $createdUser['id'],
    'login_at'      => $now,
    'last_activity' => $now,
    '_flash'        => ['login_success' => true],
];

$mhsPage = run_controller_request('mahasiswa.php', 'GET', [], $authSession);
assert_true(
    $mhsPage['code'] === 200
    && str_contains($mhsPage['html'], 'LOGIN BERHASIL')
    && str_contains($mhsPage['html'], 'Selamat datang, Kelompok 6.')
    && str_contains($mhsPage['html'], 'Muhammad Fahriz Musyaffa')
    && str_contains($mhsPage['html'], 'Menampilkan 4 dari 4 mahasiswa'),
    'Halaman mahasiswa.php merender banner sapaan, jumlah dinamis, dan seluruh baris mahasiswa'
);

$dashPage = run_controller_request('dashboard.php', 'GET', [], $authSession);
assert_true(
    $dashPage['code'] === 200
    && str_contains($dashPage['html'], 'Selamat datang di beranda.')
    && str_contains($dashPage['html'], '4 mahasiswa')
    && str_contains($dashPage['html'], 'Struktur Data')
    && str_contains($dashPage['html'], 'I253C'),
    'Halaman dashboard.php merender hero, kartu statistik dinamis, akses cepat, dan daftar anggota'
);

// Uji XSS tersimpan pada nama mahasiswa di database
db()->prepare('INSERT INTO mahasiswa (kelompok_id, nim, nama, urutan_tabel, urutan_beranda) VALUES (1, :nim, :nama, 5, 5)')
    ->execute([':nim' => '312519999', ':nama' => '<script>alert(99)</script>']);
$xssCheckPage = run_controller_request('mahasiswa.php', 'GET', [], $authSession);
assert_true(
    !str_contains($xssCheckPage['html'], '<script>alert(99)</script>')
    && str_contains($xssCheckPage['html'], '&lt;script&gt;alert(99)&lt;/script&gt;'),
    'Output halaman mengenkode karakter HTML berbahaya dari database (bebas Stored XSS)'
);

@unlink($tempDbFile);

echo "\n======================================================================\n";
echo " RINGKASAN HASIL UJI: {$passed} LULUS, {$failed} GAGAL\n";
echo "======================================================================\n";

exit($failed > 0 ? 1 : 0);
