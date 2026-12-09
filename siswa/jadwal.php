<?php
/**
 * Jadwal Pelajaran Siswa
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['siswa']);
$siswa       = get_logged_siswa($conn, (int) $currentUser['id_user']);
$idKelas     = (int) ($siswa['id_kelas'] ?? 0);

$activePeriod = get_active_academic_period($conn);
$filterSem    = isset($_GET['semester']) ? (int) $_GET['semester'] : (int) $activePeriod['id_semester'];
$filterHari   = trim($_GET['hari'] ?? '');
$hariOptions  = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$semesterList = $conn->query(
    "SELECT s.id_semester, s.nama_semester, s.status, t.nama_tahun
     FROM semester s INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     ORDER BY t.nama_tahun DESC, FIELD(s.nama_semester, 'Ganjil', 'Genap')"
)->fetch_all(MYSQLI_ASSOC);

$jadwalList = [];
if ($idKelas > 0) {
    $sql = "SELECT jp.*, mp.kode_mapel, mp.nama_mapel, g.nama_guru
            FROM jadwal_pelajaran jp
            INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
            INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
            INNER JOIN guru g ON mg.id_guru = g.id_guru
            WHERE mg.id_kelas = ? AND mg.id_semester = ?";
    if (in_array($filterHari, $hariOptions, true)) {
        $sql .= " AND jp.hari = ?";
    }
    $sql .= " ORDER BY FIELD(jp.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jp.jam_mulai ASC";

    $stmt = $conn->prepare($sql);
    if (in_array($filterHari, $hariOptions, true)) {
        $stmt->bind_param('iis', $idKelas, $filterSem, $filterHari);
    } else {
        $stmt->bind_param('ii', $idKelas, $filterSem);
    }
    $stmt->execute();
    $jadwalList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$pageTitle  = 'Jadwal Pelajaran';
$activePage = 'jadwal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label small fw-medium">Semester</label>
      <select name="semester" class="form-select form-select-sm">
        <?php foreach ($semesterList as $sem): ?>
          <option value="<?= (int) $sem['id_semester'] ?>" <?= $filterSem === (int) $sem['id_semester'] ? 'selected' : '' ?>>
            <?= e($sem['nama_tahun']) ?> &middot; <?= e($sem['nama_semester']) ?> <?= $sem['status'] === 'aktif' ? '(Aktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-medium">Hari</label>
      <select name="hari" class="form-select form-select-sm">
        <option value="">Semua Hari</option>
        <?php foreach ($hariOptions as $h): ?>
          <option value="<?= $h ?>" <?= $filterHari === $h ? 'selected' : '' ?>><?= $h ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-navy btn-sm w-100">Tampilkan Jadwal</button>
    </div>
  </form>
</div>

<div class="surface-card overflow-hidden">
  <div class="p-3 p-md-4 border-bottom">
    <h2 class="h6 fw-bold text-navy mb-0">Jadwal Pelajaran Kelas <?= e($siswa['nama_kelas'] ?: '-') ?></h2>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th class="ps-3 ps-md-4">Hari</th>
          <th>Waktu</th>
          <th>Mata Pelajaran</th>
          <th>Guru Pengampu</th>
          <th class="pe-3 pe-md-4">Ruangan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($jadwalList)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada jadwal pelajaran ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($jadwalList as $j): ?>
            <tr>
              <td class="ps-3 ps-md-4 fw-semibold text-navy"><?= e($j['hari']) ?></td>
              <td class="font-mono small"><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></td>
              <td>
                <div class="fw-medium text-navy"><?= e($j['nama_mapel']) ?></div>
                <div class="font-mono text-muted" style="font-size:0.75rem;"><?= e($j['kode_mapel']) ?></div>
              </td>
              <td class="small"><?= e($j['nama_guru']) ?></td>
              <td class="pe-3 pe-md-4 small text-muted"><?= e($j['ruangan'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
