<?php
/**
 * Profil Pribadi Guru & Ubah Kata Sandi
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['guru']);
$guru        = get_logged_guru($conn, (int) $currentUser['id_user']);

if (!$guru) {
    set_flash('danger', 'Profil guru tidak ditemukan.');
    redirect('auth/logout.php');
}

$idGuru = (int) $guru['id_guru'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profil') {
        $email  = trim($_POST['email'] ?? '');
        $noHp   = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Format alamat email tidak valid.');
            redirect('guru/profil.php');
        }

        $stmt = $conn->prepare("UPDATE guru SET email = ?, no_hp = ?, alamat = ? WHERE id_guru = ?");
        $stmt->bind_param('sssi', $email, $noHp, $alamat, $idGuru);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Informasi kontak pribadi berhasil diperbarui.');
        redirect('guru/profil.php');
    }

    if ($action === 'change_password') {
        $oldPass = (string) ($_POST['old_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($newPass) < 6 || $newPass !== $confirm) {
            set_flash('danger', 'Kata sandi baru minimal 6 karakter dan harus sama dengan konfirmasi.');
            redirect('guru/profil.php');
        }

        $qUser = $conn->prepare("SELECT password FROM users WHERE id_user = ? LIMIT 1");
        $userId = (int) $currentUser['id_user'];
        $qUser->bind_param('i', $userId);
        $qUser->execute();
        $uRow = $qUser->get_result()->fetch_assoc();
        $qUser->close();

        if (!$uRow || !password_verify($oldPass, $uRow['password'])) {
            set_flash('danger', 'Kata sandi lama tidak sesuai.');
            redirect('guru/profil.php');
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $uUpd = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        $uUpd->bind_param('si', $hash, $userId);
        $uUpd->execute();
        $uUpd->close();

        set_flash('success', 'Kata sandi berhasil diperbarui.');
        redirect('guru/profil.php');
    }
}

$qWali = $conn->prepare("SELECT nama_kelas, tingkat FROM kelas WHERE id_guru = ?");
$qWali->bind_param('i', $idGuru);
$qWali->execute();
$waliKelas = $qWali->get_result()->fetch_all(MYSQLI_ASSOC);
$qWali->close();

$pageTitle  = 'Profil Pribadi Guru';
$activePage = 'profil';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="surface-card p-3 p-md-4 h-100">
      <h2 class="h6 fw-bold text-navy mb-3">Identitas &amp; Kontak Guru</h2>

      <div class="row g-3 mb-4 pb-3 border-bottom small">
        <div class="col-sm-6">
          <div class="text-muted">NIP</div>
          <div class="fw-semibold font-mono text-navy"><?= e($guru['nip'] ?: '-') ?></div>
        </div>
        <div class="col-sm-6">
          <div class="text-muted">Username Akun</div>
          <div class="fw-semibold font-mono">@<?= e($currentUser['username']) ?></div>
        </div>
        <div class="col-sm-6">
          <div class="text-muted">Nama Lengkap</div>
          <div class="fw-semibold text-navy"><?= e($guru['nama_guru']) ?></div>
        </div>
        <div class="col-sm-6">
          <div class="text-muted">Jenis Kelamin</div>
          <div class="fw-medium"><?= $guru['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
        </div>
        <div class="col-12">
          <div class="text-muted">Wali Kelas</div>
          <div class="fw-medium text-navy">
            <?= $waliKelas ? e(implode(', ', array_column($waliKelas, 'nama_kelas'))) : 'Tidak bertugas sebagai wali kelas' ?>
          </div>
        </div>
      </div>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profil">
        <div class="mb-3">
          <label class="form-label small fw-medium">Email</label>
          <input type="email" name="email" class="form-control form-control-sm" value="<?= e($guru['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Nomor HP</label>
          <input type="text" name="no_hp" class="form-control form-control-sm font-mono" value="<?= e($guru['no_hp'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Alamat</label>
          <textarea name="alamat" rows="3" class="form-control form-control-sm"><?= e($guru['alamat'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-navy btn-sm">Simpan Perubahan Kontak</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="surface-card p-3 p-md-4">
      <h2 class="h6 fw-bold text-navy mb-3">Keamanan Akun &amp; Kata Sandi</h2>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="mb-3">
          <label class="form-label small fw-medium">Kata Sandi Saat Ini</label>
          <input type="password" name="old_password" class="form-control form-control-sm" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Kata Sandi Baru</label>
          <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Konfirmasi Kata Sandi Baru</label>
          <input type="password" name="confirm_password" class="form-control form-control-sm" minlength="6" required>
        </div>
        <button type="submit" class="btn btn-outline-secondary btn-sm">Perbarui Kata Sandi</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
