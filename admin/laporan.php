<?php
/**
 * Laporan Nilai & Rekap Absensi Siswa (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

$tab         = ($_GET['tab'] ?? 'nilai') === 'absensi' ? 'absensi' : 'nilai';
$filterKelas = (int) ($_GET['kelas'] ?? 0);
$filterMapel = (int) ($_GET['mapel'] ?? 0);
$activePeriod = get_active_academic_period($conn);
$filterSem   = isset($_GET['semester']) ? (int) $_GET['semester'] : (int) $activePeriod['id_semester'];

$kelasList    = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY tingkat ASC, nama_kelas ASC")->fetch_all(MYSQLI_ASSOC);
$mapelList    = $conn->query("SELECT id_mapel, nama_mapel FROM mata_pelajaran ORDER BY nama_mapel ASC")->fetch_all(MYSQLI_ASSOC);
$semesterList = $conn->query(
    "SELECT s.id_semester, s.nama_semester, t.nama_tahun
     FROM semester s INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     ORDER BY t.nama_tahun DESC, FIELD(s.nama_semester, 'Ganjil', 'Genap')"
)->fetch_all(MYSQLI_ASSOC);

// Export CSV bila diminta
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_' . $tab . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');

    if ($tab === 'nilai') {
        fputcsv($out, ['NIS', 'Nama Siswa', 'Kelas', 'Mata Pelajaran', 'Jenis', 'Penilaian', 'Nilai', 'Tanggal']);
        $conds = [];
        $p     = [];
        $t     = '';
        if ($filterSem > 0) { $conds[] = "mg.id_semester = ?"; $p[] = $filterSem; $t .= 'i'; }
        if ($filterKelas > 0) { $conds[] = "s.id_kelas = ?"; $p[] = $filterKelas; $t .= 'i'; }
        if ($filterMapel > 0) { $conds[] = "mg.id_mapel = ?"; $p[] = $filterMapel; $t .= 'i'; }
        $w = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $q = $conn->prepare(
            "SELECT s.nis, s.nama_siswa, k.nama_kelas, mp.nama_mapel, n.jenis_nilai, n.nama_penilaian, n.nilai, n.tanggal
             FROM nilai n
             INNER JOIN siswa s ON n.id_siswa = s.id_siswa
             INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
             INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
             LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
             {$w}
             ORDER BY k.nama_kelas ASC, s.nama_siswa ASC, mp.nama_mapel ASC"
        );
        if ($t !== '') { $q->bind_param($t, ...$p); }
        $q->execute();
        $res = $q->get_result();
        while ($r = $res->fetch_assoc()) {
            fputcsv($out, [$r['nis'], $r['nama_siswa'], $r['nama_kelas'], $r['nama_mapel'], $r['jenis_nilai'], $r['nama_penilaian'], $r['nilai'], $r['tanggal']]);
        }
        $q->close();
    } else {
        fputcsv($out, ['NIS', 'Nama Siswa', 'Kelas', 'Hadir', 'Izin', 'Sakit', 'Alpa']);
        $conds = [];
        $p     = [];
        $t     = '';
        if ($filterKelas > 0) { $conds[] = "s.id_kelas = ?"; $p[] = $filterKelas; $t .= 'i'; }
        $w = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';
        $q = $conn->prepare(
            "SELECT s.nis, s.nama_siswa, k.nama_kelas,
                    SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS j_hadir,
                    SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS j_izin,
                    SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS j_sakit,
                    SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) AS j_alpa
             FROM siswa s
             LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
             LEFT JOIN absensi a ON s.id_siswa = a.id_siswa
             {$w}
             GROUP BY s.id_siswa, s.nis, s.nama_siswa, k.nama_kelas
             ORDER BY k.nama_kelas ASC, s.nama_siswa ASC"
        );
        if ($t !== '') { $q->bind_param($t, ...$p); }
        $q->execute();
        $res = $q->get_result();
        while ($r = $res->fetch_assoc()) {
            fputcsv($out, [$r['nis'], $r['nama_siswa'], $r['nama_kelas'], $r['j_hadir'], $r['j_izin'], $r['j_sakit'], $r['j_alpa']]);
        }
        $q->close();
    }
    fclose($out);
    exit;
}

$nilaiRows   = [];
$absensiRows = [];

if ($tab === 'nilai') {
    $conds = [];
    $p     = [];
    $t     = '';
    if ($filterSem > 0) { $conds[] = "mg.id_semester = ?"; $p[] = $filterSem; $t .= 'i'; }
    if ($filterKelas > 0) { $conds[] = "s.id_kelas = ?"; $p[] = $filterKelas; $t .= 'i'; }
    if ($filterMapel > 0) { $conds[] = "mg.id_mapel = ?"; $p[] = $filterMapel; $t .= 'i'; }
    $w = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';

    $q = $conn->prepare(
        "SELECT s.nis, s.nama_siswa, k.nama_kelas, mp.nama_mapel, g.nama_guru,
                n.jenis_nilai, n.nama_penilaian, n.nilai, n.tanggal
         FROM nilai n
         INNER JOIN siswa s ON n.id_siswa = s.id_siswa
         INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
         INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
         INNER JOIN guru g ON mg.id_guru = g.id_guru
         LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
         {$w}
         ORDER BY k.nama_kelas ASC, s.nama_siswa ASC, n.tanggal DESC"
    );
    if ($t !== '') { $q->bind_param($t, ...$p); }
    $q->execute();
    $nilaiRows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $q->close();
} else {
    $conds = ["s.status = 'aktif'"];
    $p     = [];
    $t     = '';
    if ($filterKelas > 0) { $conds[] = "s.id_kelas = ?"; $p[] = $filterKelas; $t .= 'i'; }
    $w = 'WHERE ' . implode(' AND ', $conds);

    $q = $conn->prepare(
        "SELECT s.nis, s.nama_siswa, k.nama_kelas,
                SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS j_hadir,
                SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS j_izin,
                SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS j_sakit,
                SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) AS j_alpa
         FROM siswa s
         LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
         LEFT JOIN absensi a ON s.id_siswa = a.id_siswa
         {$w}
         GROUP BY s.id_siswa, s.nis, s.nama_siswa, k.nama_kelas
         ORDER BY k.nama_kelas ASC, s.nama_siswa ASC"
    );
    if ($t !== '') { $q->bind_param($t, ...$p); }
    $q->execute();
    $absensiRows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $q->close();
}

$pageTitle  = 'Laporan Nilai & Absensi';
$activePage = 'laporan';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4 no-print">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div class="btn-group btn-group-sm" role="group">
      <a href="?tab=nilai&semester=<?= $filterSem ?>&kelas=<?= $filterKelas ?>" class="btn <?= $tab === 'nilai' ? 'btn-navy' : 'btn-outline-secondary' ?>">
        Laporan Nilai Siswa
      </a>
      <a href="?tab=absensi&kelas=<?= $filterKelas ?>" class="btn <?= $tab === 'absensi' ? 'btn-navy' : 'btn-outline-secondary' ?>">
        Rekap Absensi Siswa
      </a>
    </div>

    <div class="d-flex gap-2">
      <a href="?<?= http_build_query(['tab' => $tab, 'semester' => $filterSem, 'kelas' => $filterKelas, 'mapel' => $filterMapel, 'export' => 'csv']) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-download me-1"></i>Unduh CSV
      </a>
      <button type="button" onclick="window.print()" class="btn btn-sky btn-sm">
        <i class="bi bi-printer me-1"></i>Cetak Laporan
      </button>
    </div>
  </div>

  <form method="get" class="row g-2">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <?php if ($tab === 'nilai'): ?>
      <div class="col-md-3">
        <select name="semester" class="form-select form-select-sm">
          <option value="0">Semua Semester</option>
          <?php foreach ($semesterList as $sem): ?>
            <option value="<?= (int) $sem['id_semester'] ?>" <?= $filterSem === (int) $sem['id_semester'] ? 'selected' : '' ?>>
              <?= e($sem['nama_tahun']) ?> (<?= e($sem['nama_semester']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="col-md-3">
      <select name="kelas" class="form-select form-select-sm">
        <option value="0">Semua Kelas</option>
        <?php foreach ($kelasList as $k): ?>
          <option value="<?= (int) $k['id_kelas'] ?>" <?= $filterKelas === (int) $k['id_kelas'] ? 'selected' : '' ?>>
            <?= e($k['nama_kelas']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($tab === 'nilai'): ?>
      <div class="col-md-4">
        <select name="mapel" class="form-select form-select-sm">
          <option value="0">Semua Mata Pelajaran</option>
          <?php foreach ($mapelList as $m): ?>
            <option value="<?= (int) $m['id_mapel'] ?>" <?= $filterMapel === (int) $m['id_mapel'] ? 'selected' : '' ?>>
              <?= e($m['nama_mapel']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="col-md-2">
      <button type="submit" class="btn btn-navy btn-sm w-100">Tampilkan</button>
    </div>
  </form>
</div>

<div class="surface-card overflow-hidden">
  <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
    <h2 class="h6 fw-bold text-navy mb-0">
      <?= $tab === 'nilai' ? 'Laporan Hasil Penilaian Akademik' : 'Rekapitulasi Kehadiran Siswa Aktif' ?>
    </h2>
    <span class="small text-muted">Dicetak: <?= date('d/m/Y H:i') ?></span>
  </div>

  <div class="table-responsive">
    <?php if ($tab === 'nilai'): ?>
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th class="ps-3 ps-md-4">NIS</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <th>Mata Pelajaran</th>
            <th>Penilaian</th>
            <th class="text-end">Nilai</th>
            <th class="pe-3 pe-md-4">Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($nilaiRows)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data nilai untuk filter yang dipilih.</td></tr>
          <?php else: ?>
            <?php foreach ($nilaiRows as $r): ?>
              <tr>
                <td class="ps-3 ps-md-4 font-mono small"><?= e($r['nis']) ?></td>
                <td class="fw-medium text-navy"><?= e($r['nama_siswa']) ?></td>
                <td class="small"><?= e($r['nama_kelas'] ?: '-') ?></td>
                <td>
                  <div class="small fw-medium"><?= e($r['nama_mapel']) ?></div>
                  <div class="text-muted" style="font-size:0.75rem;"><?= e($r['nama_guru']) ?></div>
                </td>
                <td class="small"><?= e($r['jenis_nilai']) ?> &middot; <?= e($r['nama_penilaian'] ?: '-') ?></td>
                <td class="text-end font-mono fw-bold <?= (float) $r['nilai'] >= 75 ? 'text-navy' : 'text-danger' ?>">
                  <?= number_format((float) $r['nilai'], 2) ?>
                </td>
                <td class="pe-3 pe-md-4 small text-muted"><?= e(format_tanggal($r['tanggal'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    <?php else: ?>
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th class="ps-3 ps-md-4">NIS</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <th class="text-end">Hadir</th>
            <th class="text-end">Izin</th>
            <th class="text-end">Sakit</th>
            <th class="text-end">Alpa</th>
            <th class="text-end pe-3 pe-md-4">% Kehadiran</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($absensiRows)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data siswa.</td></tr>
          <?php else: ?>
            <?php foreach ($absensiRows as $r): ?>
              <?php
                $totalPertemuan = (int) $r['j_hadir'] + (int) $r['j_izin'] + (int) $r['j_sakit'] + (int) $r['j_alpa'];
                $persen = $totalPertemuan > 0 ? ((int) $r['j_hadir'] / $totalPertemuan) * 100 : 0;
              ?>
              <tr>
                <td class="ps-3 ps-md-4 font-mono small"><?= e($r['nis']) ?></td>
                <td class="fw-medium text-navy"><?= e($r['nama_siswa']) ?></td>
                <td class="small"><?= e($r['nama_kelas'] ?: '-') ?></td>
                <td class="text-end tabular-nums fw-semibold text-success"><?= (int) $r['j_hadir'] ?></td>
                <td class="text-end tabular-nums text-warning"><?= (int) $r['j_izin'] ?></td>
                <td class="text-end tabular-nums text-info"><?= (int) $r['j_sakit'] ?></td>
                <td class="text-end tabular-nums text-danger"><?= (int) $r['j_alpa'] ?></td>
                <td class="text-end pe-3 pe-md-4 font-mono fw-semibold">
                  <?= $totalPertemuan > 0 ? number_format($persen, 1) . '%' : '-' ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
