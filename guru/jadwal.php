<?php
/**
 * Jadwal Mengajar Guru
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['guru']);
$guru        = get_logged_guru($conn, (int) $currentUser['id_user']);
$idGuru      = (int) ($guru['id_guru'] ?? 0);

$activePeriod = get_active_academic_period($conn);
$filterHari   = trim($_GET['hari'] ?? '');
$hariOptions  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$sql = "SELECT jp.*, k.nama_kelas, mp.kode_mapel, mp.nama_mapel, s.nama_semester, t.nama_tahun
        FROM jadwal_pelajaran jp
        INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
        INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
        INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
        INNER JOIN semester s ON mg.id_semester = s.id_semester
        INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
        WHERE mg.id_guru = ? AND mg.id_semester = ?";

if (in_array($filterHari, $hariOptions, true)) {
    $sql .= " AND jp.hari = ?";
}
$sql .= " ORDER BY FIELD(jp.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jp.jam_mulai ASC";

$stmt  = $conn->prepare($sql);
$idSem = (int) $activePeriod['id_semester'];
if (in_array($filterHari, $hariOptions, true)) {
    $stmt->bind_param('iis', $idGuru, $idSem, $filterHari);
} else {
    $stmt->bind_param('ii', $idGuru, $idSem);
}
$stmt->execute();
$jadwalList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle  = 'Jadwal Mengajar';
$activePage = 'jadwal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <h2 class="h6 fw-bold text-navy mb-1">Jadwal Mengajar &mdash; <?= e($guru['nama_guru']) ?></h2>
      <div class="text-muted small">TA <?= e($activePeriod['nama_tahun']) ?> &middot; Semester <?= e($activePeriod['nama_semester']) ?></div>
    </div>
    <form method="get" class="d-flex gap-2">
      <select name="hari" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Hari</option>
        <?php foreach ($hariOptions as $h): ?>
          <option value="<?= $h ?>" <?= $filterHari === $h ? 'selected' : '' ?>><?= $h ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
</div>

<div class="surface-card overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th class="ps-3 ps-md-4">Hari</th>
          <th>Waktu</th>
          <th>Kelas</th>
          <th>Mata Pelajaran</th>
          <th class="pe-3 pe-md-4">Ruangan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($jadwalList)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal mengajar pada filter ini.</td></tr>
        <?php else: ?>
          <?php foreach ($jadwalList as $j): ?>
            <tr>
              <td class="ps-3 ps-md-4 fw-semibold text-navy"><?= e($j['hari']) ?></td>
              <td class="font-mono small"><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></td>
              <td class="fw-medium"><?= e($j['nama_kelas']) ?></td>
              <td>
                <div class="fw-medium text-navy"><?= e($j['nama_mapel']) ?></div>
                <div class="font-mono text-muted" style="font-size:0.75rem;"><?= e($j['kode_mapel']) ?></div>
              </td>
              <td class="pe-3 pe-md-4 small"><?= e($j['ruangan'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
