<?php
/**
 * Pemroses Login Pengguna SIAKAD Sekolah
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

verify_csrf();

$username = trim($_POST['username'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    set_flash('danger', 'Username dan password wajib diisi.');
    redirect('login.php');
}

$stmt = $conn->prepare("SELECT id_user, username, password, role, status FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password'])) {
    set_flash('danger', 'Username atau password yang Anda masukkan salah.');
    redirect('login.php');
}

if ($user['status'] !== 'aktif') {
    set_flash('warning', 'Akun Anda berstatus nonaktif. Silakan hubungi Administrator sekolah.');
    redirect('login.php');
}

$displayName = ucfirst($user['username']);
$idGuru      = null;
$idSiswa     = null;

if ($user['role'] === 'admin') {
    $displayName = 'Administrator';
} elseif ($user['role'] === 'guru') {
    $qGuru = $conn->prepare("SELECT id_guru, nama_guru FROM guru WHERE id_user = ? LIMIT 1");
    $qGuru->bind_param('i', $user['id_user']);
    $qGuru->execute();
    $gRow = $qGuru->get_result()->fetch_assoc();
    $qGuru->close();
    if (!$gRow) {
        set_flash('danger', 'Akun guru belum terhubung dengan profil data guru. Hubungi Administrator.');
        redirect('login.php');
    }
    $idGuru      = (int) $gRow['id_guru'];
    $displayName = $gRow['nama_guru'];
} elseif ($user['role'] === 'siswa') {
    $qSiswa = $conn->prepare("SELECT id_siswa, nama_siswa FROM siswa WHERE id_user = ? LIMIT 1");
    $qSiswa->bind_param('i', $user['id_user']);
    $qSiswa->execute();
    $sRow = $qSiswa->get_result()->fetch_assoc();
    $qSiswa->close();
    if (!$sRow) {
        set_flash('danger', 'Akun siswa belum terhubung dengan profil data siswa. Hubungi Administrator.');
        redirect('login.php');
    }
    $idSiswa     = (int) $sRow['id_siswa'];
    $displayName = $sRow['nama_siswa'];
}

session_regenerate_id(true);

$_SESSION['user_id']      = (int) $user['id_user'];
$_SESSION['username']     = $user['username'];
$_SESSION['role']         = $user['role'];
$_SESSION['nama_lengkap'] = $displayName;
$_SESSION['id_guru']      = $idGuru;
$_SESSION['id_siswa']     = $idSiswa;

set_flash('success', 'Selamat datang kembali, ' . $displayName . '.');

$target = match ($user['role']) {
    'admin' => 'admin/dashboard.php',
    'guru'  => 'guru/dashboard.php',
    'siswa' => 'siswa/dashboard.php',
    default => 'index.php',
};

redirect($target);
