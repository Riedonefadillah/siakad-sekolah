<?php
/**
 * Nilai Akademik Siswa Berdasarkan Mata Pelajaran & Semester
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['siswa']);
$siswa       = get_logged_siswa($conn, (int) $currentUser['id_user']);
$idSiswa     = (int) ($siswa['id_siswa'] ?? 0);

$activePeriod = get_active_academic_period($conn);
$filterSem    = isset($_GET['semester']) ? (int) $_GET['semester'] : (int) $activePeriod['id_semester'];
$filterMapel  = (int) ($_GET['mapel'] ?? 0);

$semesterList = $conn->query(
    "SELECT s.id_semester, s.nama_semester, s.status, t.nama_tahun
     FROM semester s INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     ORDER BY t.nama_tahun DESC, FIELD(s.nama_semester, 'Ganjil', 'Genap')"
)->fetch_all(MYSQLI_ASSOC);

$mapelList = $conn->query("SELECT id_mapel, nama_mapel FROM mata_pelajaran ORDER BY nama_mapel ASC")->fetch_all(MYSQLI_ASSOC);

// Ringkasan rata-rata per mata pelajaran
$qRingkas = $conn->prepare(
    "SELECT mp.kode_mapel, mp.nama_mapel, g.nama_guru,
            COUNT(n.id_nilai) AS jumlah_nilai,
            ROUND(AVG(n.nilai), 2) AS rata_rata
     FROM nilai n
     INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN guru g ON mg.id_guru = g.id_guru
     WHERE n.id_siswa = ? AND (? = 0 OR mg.id_semester = ?)
     GROUP BY mp.id_mapel, mp.kode_mapel, mp.nama_mapel, g.nama_guru
     ORDER BY mp.nama_mapel ASC"
);
$qRingkas->bind_param('iii', $idSiswa, $filterSem, $filterSem);
$qRingkas->execute();
$ringkasList = $qRingkas->get_result()->fetch_all(MYSQLI_ASSOC);
$qRingkas->close();

// Rincian nilai
$conds  = ["n.id_siswa = ?"];
$params = [$idSiswa];
$types  = 'i';
if ($filterSem > 0) {
    $conds[]  = "mg.id_semester = ?";
    $params[] = $filterSem;
    $types   .= 'i';
}
if ($filterMapel > 0) {
    $conds[]  = "mg.id_mapel = ?";
    $params[] = $filterMapel;
    $types   .= 'i';
}
$whereSql = 'WHERE ' . implode(' AND ', $conds);

$qDetail = $conn->prepare(
    "SELECT n.*, mp.nama_mapel, g.nama_guru, s.nama_semester, t.nama_tahun
     FROM nilai n
     INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN guru g ON mg.id_guru = g.id_guru
     INNER JOIN semester s ON mg.id_semester = s.id_semester
     INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     {$whereSql}
     ORDER BY n.tanggal DESC, mp.nama_mapel ASC"
);
$qDetail->bind_param($types, ...$params);
$qDetail->execute();
$detailList = $qDetail->get_result()->fetch_all(MYSQLI_ASSOC);
$qDetail->close();

$pageTitle  = 'Nilai Akademik';
$activePage = 'nilai';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small fw-medium">Semester</label>
      <select name="semester" class="form-select form-select-sm">
        <option value="0">Semua Semester</option>
        <?php foreach ($semesterList as $sem): ?>
          <option value="<?= (int) $sem['id_semester'] ?>" <?= $filterSem === (int) $sem['id_semester'] ? 'selected' : '' ?>>
            <?= e($sem['nama_tahun']) ?> &middot; <?= e($sem['nama_semester']) ?> <?= $sem['status'] === 'aktif' ? '(Aktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label small fw-medium">Mata Pelajaran</label>
      <select name="mapel" class="form-select form-select-sm">
        <option value="0">Semua Mata Pelajaran</option>
        <?php foreach ($mapelList as $m): ?>
          <option value="<?= (int) $m['id_mapel'] ?>" <?= $filterMapel === (int) $m['id_mapel'] ? 'selected' : '' ?>>
            <?= e($m['nama_mapel']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-navy btn-sm w-100">Tampilkan Nilai</button>
    </div>
  </form>
</div>

<!-- Ringkasan per Mapel -->
<div class="surface-card overflow-hidden mb-4">
  <div class="p-3 p-md-4 border-bottom">
    <h2 class="h6 fw-bold text-navy mb-0">Ringkasan Nilai per Mata Pelajaran</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th class="ps-3 ps-md-4">Kode</th>
          <th>Mata Pelajaran</th>
          <th>Guru Pengampu</th>
          <th class="text-end">Jumlah Penilaian</th>
          <th class="text-end pe-3 pe-md-4">Rata-rata</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($ringkasList)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada nilai pada semester ini.</td></tr>
        <?php else: ?>
          <?php foreach ($ringkasList as $r): ?>
            <tr>
              <td class="ps-3 ps-md-4 font-mono small"><?= e($r['kode_mapel']) ?></td>
              <td class="fw-semibold text-navy"><?= e($r['nama_mapel']) ?></td>
              <td class="small text-muted"><?= e($r['nama_guru']) ?></td>
              <td class="text-end tabular-nums"><?= (int) $r['jumlah_nilai'] ?></td>
              <td class="text-end pe-3 pe-md-4 font-mono fw-bold <?= (float) $r['rata_rata'] >= 75 ? 'text-navy' : 'text-danger' ?>">
                <?= number_format((float) $r['rata_rata'], 2) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Rincian Semua Penilaian -->
<div class="surface-card overflow-hidden">
  <div class="p-3 p-md-4 border-bottom">
    <h2 class="h6 fw-bold text-navy mb-0">Rincian Penilaian</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th class="ps-3 ps-md-4">Mata Pelajaran</th>
          <th>Jenis</th>
          <th>Nama Penilaian</th>
          <th>Periode</th>
          <th>Tanggal</th>
          <th class="text-end pe-3 pe-md-4">Nilai</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($detailList)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada rincian penilaian.</td></tr>
        <?php else: ?>
          <?php foreach ($detailList as $d): ?>
            <tr>
              <td class="ps-3 ps-md-4 fw-medium text-navy"><?= e($d['nama_mapel']) ?></td>
              <td class="small fw-semibold"><?= e($d['jenis_nilai']) ?></td>
              <td class="small"><?= e($d['nama_penilaian'] ?: '-') ?></td>
              <td class="small text-muted"><?= e($d['nama_tahun']) ?> &middot; <?= e($d['nama_semester']) ?></td>
              <td class="small text-muted"><?= e(format_tanggal($d['tanggal'])) ?></td>
              <td class="text-end pe-3 pe-md-4 font-mono fw-bold <?= (float) $d['nilai'] >= 75 ? 'text-navy' : 'text-danger' ?>">
                <?= number_format((float) $d['nilai'], 2) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
