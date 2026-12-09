<?php
/**
 * Dashboard Siswa SIAKAD Sekolah
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['siswa']);
$siswa       = get_logged_siswa($conn, (int) $currentUser['id_user']);

if (!$siswa) {
    set_flash('danger', 'Profil siswa tidak ditemukan.');
    redirect('auth/logout.php');
}

$idSiswa      = (int) $siswa['id_siswa'];
$idKelas      = (int) ($siswa['id_kelas'] ?? 0);
$activePeriod = get_active_academic_period($conn);
$idSemester   = (int) $activePeriod['id_semester'];
$pageTitle    = 'Dashboard Siswa';
$activePage   = 'dashboard';
$needChart    = true;

// Rata-rata nilai semester aktif
$qAvg = $conn->prepare(
    "SELECT ROUND(AVG(n.nilai), 2) AS rata
     FROM nilai n
     INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
     WHERE n.id_siswa = ? AND mg.id_semester = ?"
);
$qAvg->bind_param('ii', $idSiswa, $idSemester);
$qAvg->execute();
$rataNilai = $qAvg->get_result()->fetch_assoc()['rata'];
$qAvg->close();

// Persentase kehadiran
$qAbs = $conn->prepare(
    "SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS hadir
     FROM absensi WHERE id_siswa = ?"
);
$qAbs->bind_param('i', $idSiswa);
$qAbs->execute();
$absRow       = $qAbs->get_result()->fetch_assoc();
$totalAbs     = (int) ($absRow['total'] ?? 0);
$hadirAbs     = (int) ($absRow['hadir'] ?? 0);
$persenHadir  = $totalAbs > 0 ? round(($hadirAbs / $totalAbs) * 100, 1) : 100.0;
$qAbs->close();

// Jadwal kelas
$jadwalList = [];
if ($idKelas > 0) {
    $qJad = $conn->prepare(
        "SELECT jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan, mp.nama_mapel, g.nama_guru
         FROM jadwal_pelajaran jp
         INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
         INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
         INNER JOIN guru g ON mg.id_guru = g.id_guru
         WHERE mg.id_kelas = ? AND mg.id_semester = ?
         ORDER BY FIELD(jp.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jp.jam_mulai ASC
         LIMIT 6"
    );
    $qJad->bind_param('ii', $idKelas, $idSemester);
    $qJad->execute();
    $jadwalList = $qJad->get_result()->fetch_all(MYSQLI_ASSOC);
    $qJad->close();
}

// Grafik nilai per mapel
$chartLabels = [];
$chartValues = [];
$qChart = $conn->prepare(
    "SELECT mp.kode_mapel, ROUND(AVG(n.nilai), 2) AS rata
     FROM nilai n
     INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     WHERE n.id_siswa = ? AND mg.id_semester = ?
     GROUP BY mp.id_mapel, mp.kode_mapel
     ORDER BY mp.nama_mapel ASC"
);
$qChart->bind_param('ii', $idSiswa, $idSemester);
$qChart->execute();
$cRes = $qChart->get_result();
while ($r = $cRes->fetch_assoc()) {
    $chartLabels[] = $r['kode_mapel'];
    $chartValues[] = (float) $r['rata'];
}
$qChart->close();

$pengumumanList = $conn->query("SELECT * FROM pengumuman ORDER BY tanggal_dibuat DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div class="min-w-0">
        <div class="text-muted small mb-1">Kelas Saya</div>
        <div class="h5 fw-bold text-navy mb-0 text-truncate"><?= e($siswa['nama_kelas'] ?: '-') ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-building"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div class="min-w-0">
        <div class="text-muted small mb-1">Wali Kelas</div>
        <div class="fw-bold text-navy text-truncate"><?= e($siswa['nama_wali_kelas'] ?: '-') ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-person-badge"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Rata-rata Nilai</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= $rataNilai !== null ? number_format((float) $rataNilai, 2) : '-' ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-award"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Kehadiran</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= $totalAbs > 0 ? number_format($persenHadir, 1) . '%' : '-' ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-clipboard-check"></i></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="surface-card overflow-hidden h-100">
      <div class="px-3 px-md-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold text-navy mb-0">Jadwal Pelajaran Kelas <?= e($siswa['nama_kelas'] ?: '') ?></h2>
        <a href="<?= e(base_url('siswa/jadwal.php')) ?>" class="small text-decoration-none">Lihat Lengkap</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Hari &amp; Jam</th>
              <th>Mata Pelajaran</th>
              <th>Guru</th>
              <th class="pe-3 pe-md-4">Ruang</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($jadwalList)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada jadwal pelajaran.</td></tr>
            <?php else: ?>
              <?php foreach ($jadwalList as $j): ?>
                <tr>
                  <td class="ps-3 ps-md-4">
                    <div class="fw-semibold text-navy"><?= e($j['hari']) ?></div>
                    <div class="font-mono small text-muted"><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></div>
                  </td>
                  <td class="fw-medium"><?= e($j['nama_mapel']) ?></td>
                  <td class="small text-muted"><?= e($j['nama_guru']) ?></td>
                  <td class="pe-3 pe-md-4 small"><?= e($j['ruangan'] ?: '-') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="surface-card p-3 p-md-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0">Grafik Nilai Semester Aktif</h2>
        <a href="<?= e(base_url('siswa/nilai.php')) ?>" class="small text-decoration-none">Rincian Nilai</a>
      </div>
      <div style="height: 240px;">
        <canvas id="chartSiswaNilai"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="surface-card p-3 p-md-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h6 fw-bold text-navy mb-0">Pengumuman Sekolah Terbaru</h2>
    <a href="<?= e(base_url('siswa/pengumuman.php')) ?>" class="small text-decoration-none">Semua Pengumuman</a>
  </div>
  <?php if (empty($pengumumanList)): ?>
    <p class="text-muted small mb-0">Belum ada pengumuman.</p>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($pengumumanList as $p): ?>
        <div class="col-md-4">
          <div class="border rounded-3 p-3 h-100">
            <div class="fw-semibold text-navy small mb-1"><?= e($p['judul']) ?></div>
            <div class="text-muted mb-2" style="font-size:0.75rem;"><?= e(format_tanggal($p['tanggal_dibuat'])) ?></div>
            <p class="text-secondary small mb-0"><?= e(mb_strimwidth($p['isi'], 0, 120, '...')) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;
  const ctx = document.getElementById('chartSiswaNilai');
  if (!ctx) return;

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Rata-rata Nilai',
        data: <?= json_encode($chartValues) ?>,
        backgroundColor: '#0EA5E9',
        borderRadius: 6,
        maxBarThickness: 40
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, max: 100 },
        x: { grid: { display: false } }
      }
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
