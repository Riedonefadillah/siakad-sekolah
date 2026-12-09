<?php
/**
 * Riwayat Absensi Siswa
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['siswa']);
$siswa       = get_logged_siswa($conn, (int) $currentUser['id_user']);
$idSiswa     = (int) ($siswa['id_siswa'] ?? 0);

$filterStatus = trim($_GET['status'] ?? '');
$statusList   = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

// Ringkasan absensi pribadi
$qSum = $conn->prepare(
    "SELECT SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS j_hadir,
            SUM(CASE WHEN status = 'Izin' THEN 1 ELSE 0 END) AS j_izin,
            SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) AS j_sakit,
            SUM(CASE WHEN status = 'Alpa' THEN 1 ELSE 0 END) AS j_alpa
     FROM absensi WHERE id_siswa = ?"
);
$qSum->bind_param('i', $idSiswa);
$qSum->execute();
$sum = $qSum->get_result()->fetch_assoc() ?: ['j_hadir' => 0, 'j_izin' => 0, 'j_sakit' => 0, 'j_alpa' => 0];
$qSum->close();

$conds  = ["a.id_siswa = ?"];
$params = [$idSiswa];
$types  = 'i';
if (in_array($filterStatus, $statusList, true)) {
    $conds[]  = "a.status = ?";
    $params[] = $filterStatus;
    $types   .= 's';
}
$whereSql = 'WHERE ' . implode(' AND ', $conds);

$cStmt = $conn->prepare("SELECT COUNT(*) AS total FROM absensi a {$whereSql}");
$cStmt->bind_param($types, ...$params);
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 12);

$lStmt = $conn->prepare(
    "SELECT a.*, jp.hari, jp.jam_mulai, jp.jam_selesai, mp.nama_mapel, g.nama_guru
     FROM absensi a
     INNER JOIN jadwal_pelajaran jp ON a.id_jadpal = jp.id_jadpal
     INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN guru g ON mg.id_guru = g.id_guru
     {$whereSql}
     ORDER BY a.tanggal DESC, jp.jam_mulai DESC
     LIMIT ? OFFSET ?"
);
$fullTypes  = $types . 'ii';
$fullParams = array_merge($params, [$paging['per_page'], $paging['offset']]);
$lStmt->bind_param($fullTypes, ...$fullParams);
$lStmt->execute();
$riwayat = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Riwayat Absensi';
$activePage = 'absensi';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="text-muted small">Hadir</div>
      <div class="h4 fw-bold text-success mb-0 tabular-nums"><?= (int) $sum['j_hadir'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="text-muted small">Izin</div>
      <div class="h4 fw-bold text-warning mb-0 tabular-nums"><?= (int) $sum['j_izin'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="text-muted small">Sakit</div>
      <div class="h4 fw-bold text-info mb-0 tabular-nums"><?= (int) $sum['j_sakit'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="text-muted small">Alpa</div>
      <div class="h4 fw-bold text-danger mb-0 tabular-nums"><?= (int) $sum['j_alpa'] ?></div>
    </div>
  </div>
</div>

<div class="surface-card overflow-hidden">
  <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h2 class="h6 fw-bold text-navy mb-0">Riwayat Kehadiran Pribadi</h2>
    <form method="get" class="d-flex gap-2">
      <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <?php foreach ($statusList as $st): ?>
          <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th class="ps-3 ps-md-4">Tanggal</th>
          <th>Mata Pelajaran &amp; Jam</th>
          <th>Guru</th>
          <th>Status</th>
          <th class="pe-3 pe-md-4">Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($riwayat)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat absensi.</td></tr>
        <?php else: ?>
          <?php foreach ($riwayat as $r): ?>
            <?php
              $stClass = match ($r['status']) {
                  'Hadir' => 'status-aktif',
                  'Izin'  => 'status-izin',
                  'Sakit' => 'status-sakit',
                  'Alpa'  => 'status-alpa',
                  default => '',
              };
            ?>
            <tr>
              <td class="ps-3 ps-md-4 small">
                <div class="fw-semibold text-navy"><?= e(format_tanggal($r['tanggal'])) ?></div>
                <div class="text-muted"><?= e($r['hari']) ?></div>
              </td>
              <td>
                <div class="fw-medium text-navy"><?= e($r['nama_mapel']) ?></div>
                <div class="font-mono text-muted" style="font-size:0.75rem;"><?= e(substr($r['jam_mulai'], 0, 5)) ?> - <?= e(substr($r['jam_selesai'], 0, 5)) ?></div>
              </td>
              <td class="small"><?= e($r['nama_guru']) ?></td>
              <td><span class="status-text <?= $stClass ?>"><?= e($r['status']) ?></span></td>
              <td class="pe-3 pe-md-4 small text-muted"><?= e($r['keterangan'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($paging['total_pages'] > 1): ?>
    <div class="p-3 border-top d-flex justify-content-between align-items-center">
      <div class="small text-muted">Halaman <?= $paging['page'] ?> dari <?= $paging['total_pages'] ?></div>
      <?= render_pagination($paging['page'], $paging['total_pages'], ['status' => $filterStatus]) ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
