<?php
/**
 * Konfigurasi Database & Helper Global SIAKAD Sekolah
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SIAKAD SMA Nusantara');
define('DB_HOST', getenv('SIAKAD_DB_HOST') ?: 'localhost');
define('DB_USER', getenv('SIAKAD_DB_USER') ?: 'root');
define('DB_PASS', getenv('SIAKAD_DB_PASS') ?: '');
define('DB_NAME', getenv('SIAKAD_DB_NAME') ?: 'siakad_sekolah');
define('DB_PORT', (int) (getenv('SIAKAD_DB_PORT') ?: 3306));

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    die(
        '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Gagal</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
        . '<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">'
        . '<div class="card border shadow-sm" style="max-width:540px;"><div class="card-body p-4">'
        . '<h5 class="fw-bold text-danger mb-2">Koneksi Database MySQL Gagal</h5>'
        . '<p class="text-muted small mb-3">Pastikan layanan MySQL aktif dan database <code>siakad_sekolah</code> telah diimpor dari file <code>database/siakad_sekolah.sql</code>.</p>'
        . '<div class="alert alert-light border small font-monospace mb-0">' . $safeMsg . '</div>'
        . '</div></div></body></html>'
    );
}

/**
 * Menghitung base URL root project secara otomatis (bekerja di subfolder htdocs/www maupun vhost).
 */
function base_url(string $path = ''): string
{
    static $rootUrl = null;

    if ($rootUrl === null) {
        $docRoot     = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

        if ($docRoot !== '' && str_starts_with($projectRoot, $docRoot)) {
            $relative = substr($projectRoot, strlen($docRoot));
            $rootUrl  = rtrim($relative, '/');
        } else {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
            $rootUrl   = preg_replace('#/(admin|guru|siswa|auth|config|includes|database)$#', '', rtrim($scriptDir, '/')) ?: '';
        }
    }

    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return $rootUrl === '' ? '/' : $rootUrl . '/';
    }

    return ($rootUrl === '' ? '' : $rootUrl) . '/' . $cleanPath;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : base_url($path);
    header('Location: ' . $target);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        set_flash('danger', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan ulangi kembali.');
        $referer = $_SERVER['HTTP_REFERER'] ?? base_url('index.php');
        header('Location: ' . $referer);
        exit;
    }
}

function get_active_academic_period(mysqli $conn): array
{
    $sql = "SELECT s.id_semester, s.nama_semester, t.id_tahaj, t.nama_tahun
            FROM semester s
            INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
            WHERE s.status = 'aktif' AND t.status = 'aktif'
            LIMIT 1";
    $res = $conn->query($sql);
    if ($row = $res->fetch_assoc()) {
        return $row;
    }

    $fallback = $conn->query("SELECT s.id_semester, s.nama_semester, t.id_tahaj, t.nama_tahun
                              FROM semester s
                              INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
                              ORDER BY t.id_tahaj DESC, s.id_semester DESC LIMIT 1");
    return $fallback->fetch_assoc() ?: [
        'id_semester'   => 0,
        'nama_semester' => '-',
        'id_tahaj'      => 0,
        'nama_tahun'    => 'Belum Diatur',
    ];
}

function paginate_params(int $totalRows, int $perPage = 10): array
{
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page       = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $page       = max(1, min($page, $totalPages));
    $offset     = ($page - 1) * $perPage;

    return [
        'page'        => $page,
        'per_page'    => $perPage,
        'total_rows'  => $totalRows,
        'total_pages' => $totalPages,
        'offset'      => $offset,
    ];
}

function render_pagination(int $page, int $totalPages, array $extraQuery = []): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $buildUrl = static function (int $p) use ($extraQuery): string {
        $params         = array_filter($extraQuery, static fn($v) => $v !== '' && $v !== null);
        $params['page'] = $p;
        return '?' . http_build_query($params);
    };

    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';

    $prevDisabled = $page <= 1 ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($buildUrl(max(1, $page - 1))) . '">&laquo;</a></li>';

    $start = max(1, $page - 2);
    $end   = min($totalPages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $page ? ' active' : '';
        $html  .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($buildUrl($i)) . '">' . $i . '</a></li>';
    }

    $nextDisabled = $page >= $totalPages ? ' disabled' : '';
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($buildUrl(min($totalPages, $page + 1))) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';

    return $html;
}

function format_tanggal(?string $dateStr): string
{
    if (empty($dateStr)) {
        return '-';
    }
    $bulan = [
        1  => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5  => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9  => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . ($bulan[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}
