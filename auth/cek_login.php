<?php
/**
 * Pemeriksaan Autentikasi & Otorisasi Berbasis Role
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function role_home_path(string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'guru'  => 'guru/dashboard.php',
        'siswa' => 'siswa/dashboard.php',
        default => 'index.php',
    };
}

function require_login(): array
{
    global $conn;

    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses portal SIAKAD.');
        redirect('login.php');
    }

    $userId = (int) $_SESSION['user_id'];
    $stmt   = $conn->prepare("SELECT id_user, username, role, status FROM users WHERE id_user = ? LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || $user['status'] !== 'aktif') {
        $_SESSION = [];
        session_destroy();
        session_start();
        set_flash('danger', 'Akun Anda tidak aktif atau tidak ditemukan. Hubungi Administrator.');
        redirect('login.php');
    }

    $_SESSION['role']     = $user['role'];
    $_SESSION['username'] = $user['username'];

    return $user;
}

function require_role(array $allowedRoles): array
{
    $user = require_login();

    if (!in_array($user['role'], $allowedRoles, true)) {
        set_flash('danger', 'Akses ditolak. Anda tidak memiliki izin untuk membuka halaman tersebut.');
        redirect(role_home_path($user['role']));
    }

    return $user;
}

function get_logged_guru(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare("SELECT * FROM guru WHERE id_user = ? LIMIT 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $guru = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $guru ?: null;
}

function get_logged_siswa(mysqli $conn, int $userId): ?array
{
    $sql = "SELECT s.*, k.nama_kelas, k.tingkat, k.id_guru AS id_wali_kelas,
                   j.nama_jurusan, j.kode_jurusan,
                   g.nama_guru AS nama_wali_kelas, g.nip AS nip_wali_kelas, g.email AS email_wali_kelas, g.no_hp AS hp_wali_kelas
            FROM siswa s
            LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
            LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan
            LEFT JOIN guru g ON k.id_guru = g.id_guru
            WHERE s.id_user = ?
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $siswa = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $siswa ?: null;
}
