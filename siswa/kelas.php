<?php
/**
 * Informasi Kelas & Wali Kelas (Siswa)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['siswa']);
$siswa       = get_logged_siswa($conn, (int) $currentUser['id_user']);
$idKelas     = (int) ($siswa['id_kelas'] ?? 0);

$temanSekelas = [];
if ($idKelas > 0) {
    $q = $conn->prepare("SELECT nis, nama_siswa, jenis_kelamin FROM siswa WHERE id_kelas = ? AND status = 'aktif' ORDER BY nama_siswa ASC");
    $q->bind_param('i', $idKelas);
    $q->execute();
    $temanSekelas = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $q->close();
}

$pageTitle  = 'Kelas & Wali Kelas';
$activePage = 'kelas';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="surface-card p-3 p-md-4 mb-4">
      <h2 class="h6 fw-bold text-navy mb-3">Informasi Kelas</h2>
      <div class="d-flex flex-column gap-2 small">
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">Nama Kelas</span>
          <span class="fw-semibold text-navy"><?= e($siswa['nama_kelas'] ?: 'Belum ditentukan') ?></span>
        </div>
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">Tingkat</span>
          <span class="fw-medium font-mono"><?= e($siswa['tingkat'] ?: '-') ?></span>
        </div>
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">Jurusan</span>
          <span class="fw-medium"><?= e($siswa['nama_jurusan'] ?: '-') ?></span>
        </div>
        <div class="d-flex justify-content-between">
          <span class="text-muted">Jumlah Siswa Aktif</span>
          <span class="fw-semibold tabular-nums"><?= count($temanSekelas) ?> siswa</span>
        </div>
      </div>
    </div>

    <div class="surface-card p-3 p-md-4">
      <h2 class="h6 fw-bold text-navy mb-3">Wali Kelas</h2>
      <?php if (!empty($siswa['nama_wali_kelas'])): ?>
        <div class="d-flex flex-column gap-2 small">
          <div class="d-flex justify-content-between border-bottom pb-2">
            <span class="text-muted">Nama</span>
            <span class="fw-semibold text-navy"><?= e($siswa['nama_wali_kelas']) ?></span>
          </div>
          <div class="d-flex justify-content-between border-bottom pb-2">
            <span class="text-muted">NIP</span>
            <span class="font-mono"><?= e($siswa['nip_wali_kelas'] ?: '-') ?></span>
          </div>
          <div class="d-flex justify-content-between border-bottom pb-2">
            <span class="text-muted">Email</span>
            <span><?= e($siswa['email_wali_kelas'] ?: '-') ?></span>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Nomor HP</span>
            <span class="font-mono"><?= e($siswa['hp_wali_kelas'] ?: '-') ?></span>
          </div>
        </div>
      <?php else: ?>
        <p class="text-muted small mb-0">Wali kelas belum ditetapkan.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom">
        <h2 class="h6 fw-bold text-navy mb-0">Daftar Teman Sekelas</h2>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">No</th>
              <th>NIS</th>
              <th>Nama Siswa</th>
              <th class="pe-3 pe-md-4">Jenis Kelamin</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($temanSekelas)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data teman sekelas.</td></tr>
            <?php else: ?>
              <?php foreach ($temanSekelas as $idx => $t): ?>
                <tr>
                  <td class="ps-3 ps-md-4 tabular-nums small text-muted"><?= $idx + 1 ?></td>
                  <td class="font-mono small"><?= e($t['nis']) ?></td>
                  <td class="fw-medium text-navy"><?= e($t['nama_siswa']) ?></td>
                  <td class="pe-3 pe-md-4 small"><?= $t['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
