<?php
/**
 * Profil Pribadi Siswa & Ubah Kata Sandi
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['siswa']);
$siswa       = get_logged_siswa($conn, (int) $currentUser['id_user']);

if (!$siswa) {
    set_flash('danger', 'Profil siswa tidak ditemukan.');
    redirect('auth/logout.php');
}

$idSiswa = (int) $siswa['id_siswa'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_kontak') {
        $noHp   = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        $stmt = $conn->prepare("UPDATE siswa SET no_hp = ?, alamat = ? WHERE id_siswa = ?");
        $stmt->bind_param('ssi', $noHp, $alamat, $idSiswa);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Informasi kontak Anda berhasil diperbarui.');
        redirect('siswa/profil.php');
    }

    if ($action === 'change_password') {
        $oldPass = (string) ($_POST['old_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($newPass) < 6 || $newPass !== $confirm) {
            set_flash('danger', 'Kata sandi baru minimal 6 karakter dan harus cocok dengan konfirmasi.');
            redirect('siswa/profil.php');
        }

        $userId = (int) $currentUser['id_user'];
        $qUser  = $conn->prepare("SELECT password FROM users WHERE id_user = ? LIMIT 1");
        $qUser->bind_param('i', $userId);
        $qUser->execute();
        $uRow = $qUser->get_result()->fetch_assoc();
        $qUser->close();

        if (!$uRow || !password_verify($oldPass, $uRow['password'])) {
            set_flash('danger', 'Kata sandi saat ini tidak sesuai.');
            redirect('siswa/profil.php');
        }

        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $upd  = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        $upd->bind_param('si', $hash, $userId);
        $upd->execute();
        $upd->close();

        set_flash('success', 'Kata sandi berhasil diubah.');
        redirect('siswa/profil.php');
    }
}

$pageTitle  = 'Profil Pribadi Siswa';
$activePage = 'profil';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="surface-card p-3 p-md-4 h-100">
      <h2 class="h6 fw-bold text-navy mb-3">Data Akademik &amp; Biodata Siswa</h2>
      <div class="row g-3 mb-4 pb-3 border-bottom small">
        <div class="col-6">
          <div class="text-muted">NIS</div>
          <div class="fw-semibold font-mono text-navy"><?= e($siswa['nis']) ?></div>
        </div>
        <div class="col-6">
          <div class="text-muted">NISN</div>
          <div class="fw-semibold font-mono"><?= e($siswa['nisn'] ?: '-') ?></div>
        </div>
        <div class="col-6">
          <div class="text-muted">Nama Lengkap</div>
          <div class="fw-semibold text-navy"><?= e($siswa['nama_siswa']) ?></div>
        </div>
        <div class="col-6">
          <div class="text-muted">Jenis Kelamin</div>
          <div><?= $siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
        </div>
        <div class="col-6">
          <div class="text-muted">Tanggal Lahir</div>
          <div><?= e(format_tanggal($siswa['tanggal_lahir'])) ?></div>
        </div>
        <div class="col-6">
          <div class="text-muted">Kelas &amp; Status</div>
          <div><?= e($siswa['nama_kelas'] ?: '-') ?> &middot; <span class="status-text status-<?= e($siswa['status']) ?>"><?= e(ucfirst($siswa['status'])) ?></span></div>
        </div>
      </div>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_kontak">
        <div class="mb-3">
          <label class="form-label small fw-medium">Nomor HP</label>
          <input type="text" name="no_hp" class="form-control form-control-sm font-mono" value="<?= e($siswa['no_hp'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Alamat</label>
          <textarea name="alamat" rows="3" class="form-control form-control-sm"><?= e($siswa['alamat'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-navy btn-sm">Simpan Kontak</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="surface-card p-3 p-md-4">
      <h2 class="h6 fw-bold text-navy mb-3">Ubah Kata Sandi</h2>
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
