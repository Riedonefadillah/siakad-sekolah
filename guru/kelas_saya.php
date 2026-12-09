<?php
/**
 * Daftar Kelas yang Diajar Guru
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['guru']);
$guru        = get_logged_guru($conn, (int) $currentUser['id_user']);
$idGuru      = (int) ($guru['id_guru'] ?? 0);

$activePeriod = get_active_academic_period($conn);
$filterSem    = isset($_GET['semester']) ? (int) $_GET['semester'] : (int) $activePeriod['id_semester'];

$semesterList = $conn->query(
    "SELECT s.id_semester, s.nama_semester, s.status, t.nama_tahun
     FROM semester s INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     ORDER BY t.nama_tahun DESC, FIELD(s.nama_semester, 'Ganjil', 'Genap')"
)->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare(
    "SELECT mg.id_mengajar, k.id_kelas, k.nama_kelas, k.tingkat,
            j.nama_jurusan, mp.kode_mapel, mp.nama_mapel,
            s.nama_semester, t.nama_tahun,
            (SELECT COUNT(*) FROM siswa sw WHERE sw.id_kelas = k.id_kelas AND sw.status = 'aktif') AS jumlah_siswa
     FROM mengajar mg
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN semester s ON mg.id_semester = s.id_semester
     INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     WHERE mg.id_guru = ? AND (? = 0 OR mg.id_semester = ?)
     ORDER BY k.tingkat ASC, k.nama_kelas ASC, mp.nama_mapel ASC"
);
$stmt->bind_param('iii', $idGuru, $filterSem, $filterSem);
$stmt->execute();
$kelasDiajar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle  = 'Kelas yang Diajar';
$activePage = 'kelas_saya';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label small fw-medium">Periode Semester</label>
      <select name="semester" class="form-select form-select-sm">
        <option value="0">Semua Semester</option>
        <?php foreach ($semesterList as $sem): ?>
          <option value="<?= (int) $sem['id_semester'] ?>" <?= $filterSem === (int) $sem['id_semester'] ? 'selected' : '' ?>>
            <?= e($sem['nama_tahun']) ?> &middot; <?= e($sem['nama_semester']) ?> <?= $sem['status'] === 'aktif' ? '(Aktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn btn-navy btn-sm w-100">Tampilkan</button>
    </div>
  </form>
</div>

<div class="surface-card overflow-hidden">
  <div class="p-3 p-md-4 border-bottom">
    <h2 class="h6 fw-bold text-navy mb-0">Daftar Kelas &amp; Mata Pelajaran Ampuan</h2>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th class="ps-3 ps-md-4">Kelas</th>
          <th>Jurusan</th>
          <th>Mata Pelajaran</th>
          <th>Periode</th>
          <th class="text-end">Siswa Aktif</th>
          <th class="text-end pe-3 pe-md-4">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($kelasDiajar)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada kelas yang diajar pada periode ini.</td></tr>
        <?php else: ?>
          <?php foreach ($kelasDiajar as $row): ?>
            <tr>
              <td class="ps-3 ps-md-4 fw-semibold text-navy"><?= e($row['nama_kelas']) ?></td>
              <td class="small text-muted"><?= e($row['nama_jurusan'] ?: '-') ?></td>
              <td>
                <div class="fw-medium text-navy"><?= e($row['nama_mapel']) ?></div>
                <div class="font-mono text-muted" style="font-size:0.75rem;"><?= e($row['kode_mapel']) ?></div>
              </td>
              <td class="small"><?= e($row['nama_tahun']) ?> &middot; <?= e($row['nama_semester']) ?></td>
              <td class="text-end tabular-nums fw-medium"><?= (int) $row['jumlah_siswa'] ?></td>
              <td class="text-end pe-3 pe-md-4 text-nowrap">
                <a href="<?= e(base_url('guru/siswa.php?kelas=' . (int) $row['id_kelas'])) ?>" class="btn btn-light btn-sm border">Siswa</a>
                <a href="<?= e(base_url('guru/nilai.php?id_mengajar=' . (int) $row['id_mengajar'])) ?>" class="btn btn-navy btn-sm">Nilai</a>
                <a href="<?= e(base_url('guru/absensi.php')) ?>" class="btn btn-sky btn-sm">Absensi</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
