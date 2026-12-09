<?php
/**
 * Dashboard Guru SIAKAD Sekolah
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['guru']);
$guru        = get_logged_guru($conn, (int) $currentUser['id_user']);

if (!$guru) {
    set_flash('danger', 'Profil guru tidak ditemukan.');
    redirect('auth/logout.php');
}

$idGuru       = (int) $guru['id_guru'];
$activePeriod = get_active_academic_period($conn);
$idSemester   = (int) $activePeriod['id_semester'];
$pageTitle    = 'Dashboard Guru';
$activePage   = 'dashboard';
$needChart    = true;

// Statistik Guru pada semester aktif
$qKls = $conn->prepare("SELECT COUNT(DISTINCT id_kelas) AS c FROM mengajar WHERE id_guru = ? AND id_semester = ?");
$qKls->bind_param('ii', $idGuru, $idSemester);
$qKls->execute();
$totalKelasDiajar = (int) ($qKls->get_result()->fetch_assoc()['c'] ?? 0);
$qKls->close();

$qMapel = $conn->prepare("SELECT COUNT(DISTINCT id_mapel) AS c FROM mengajar WHERE id_guru = ? AND id_semester = ?");
$qMapel->bind_param('ii', $idGuru, $idSemester);
$qMapel->execute();
$totalMapelDiajar = (int) ($qMapel->get_result()->fetch_assoc()['c'] ?? 0);
$qMapel->close();

$qJad = $conn->prepare(
    "SELECT COUNT(*) AS c
     FROM jadwal_pelajaran jp
     INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
     WHERE mg.id_guru = ? AND mg.id_semester = ?"
);
$qJad->bind_param('ii', $idGuru, $idSemester);
$qJad->execute();
$totalJadwal = (int) ($qJad->get_result()->fetch_assoc()['c'] ?? 0);
$qJad->close();

// Wali kelas
$qWali = $conn->prepare("SELECT nama_kelas FROM kelas WHERE id_guru = ?");
$qWali->bind_param('i', $idGuru);
$qWali->execute();
$waliRows = $qWali->get_result()->fetch_all(MYSQLI_ASSOC);
$qWali->close();
$waliLabel = $waliRows ? implode(', ', array_column($waliRows, 'nama_kelas')) : 'Bukan Wali Kelas';

// Jadwal Mengajar Guru
$qJadList = $conn->prepare(
    "SELECT jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan, k.nama_kelas, mp.nama_mapel
     FROM jadwal_pelajaran jp
     INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     WHERE mg.id_guru = ? AND mg.id_semester = ?
     ORDER BY FIELD(jp.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jp.jam_mulai ASC
     LIMIT 6"
);
$qJadList->bind_param('ii', $idGuru, $idSemester);
$qJadList->execute();
$jadwalList = $qJadList->get_result()->fetch_all(MYSQLI_ASSOC);
$qJadList->close();

// Rata-rata nilai per kelas-mapel yang diajar guru untuk chart
$chartLabels = [];
$chartValues = [];
$qChart = $conn->prepare(
    "SELECT CONCAT(k.nama_kelas, ' · ', mp.kode_mapel) AS label, ROUND(AVG(n.nilai), 2) AS rata
     FROM mengajar mg
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     LEFT JOIN nilai n ON n.id_mengajar = mg.id_mengajar
     WHERE mg.id_guru = ? AND mg.id_semester = ?
     GROUP BY mg.id_mengajar, k.nama_kelas, mp.kode_mapel
     ORDER BY k.nama_kelas ASC"
);
$qChart->bind_param('ii', $idGuru, $idSemester);
$qChart->execute();
$cRes = $qChart->get_result();
while ($r = $cRes->fetch_assoc()) {
    $chartLabels[] = $r['label'];
    $chartValues[] = (float) ($r['rata'] ?? 0);
}
$qChart->close();

// Pengumuman terbaru
$pengumumanList = $conn->query("SELECT * FROM pengumuman ORDER BY tanggal_dibuat DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Kelas Diajar</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= $totalKelasDiajar ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-building"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Mata Pelajaran</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= $totalMapelDiajar ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-book"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Sesi Mengajar / Minggu</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= $totalJadwal ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-calendar-week"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div class="min-w-0">
        <div class="text-muted small mb-1">Tugas Wali Kelas</div>
        <div class="fw-bold text-navy text-truncate"><?= e($waliLabel) ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-person-check"></i></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="surface-card overflow-hidden h-100">
      <div class="px-3 px-md-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold text-navy mb-0">Jadwal Mengajar Semester Aktif</h2>
        <a href="<?= e(base_url('guru/jadwal.php')) ?>" class="small text-decoration-none">Lihat Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Hari &amp; Jam</th>
              <th>Kelas</th>
              <th>Mata Pelajaran</th>
              <th class="pe-3 pe-md-4">Ruangan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($jadwalList)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada jadwal mengajar di semester aktif.</td></tr>
            <?php else: ?>
              <?php foreach ($jadwalList as $j): ?>
                <tr>
                  <td class="ps-3 ps-md-4">
                    <div class="fw-semibold text-navy"><?= e($j['hari']) ?></div>
                    <div class="font-mono small text-muted"><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></div>
                  </td>
                  <td class="fw-medium"><?= e($j['nama_kelas']) ?></td>
                  <td class="small"><?= e($j['nama_mapel']) ?></td>
                  <td class="pe-3 pe-md-4 small text-muted"><?= e($j['ruangan'] ?: '-') ?></td>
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
        <h2 class="h6 fw-bold text-navy mb-0">Rata-rata Nilai Kelas Ampuan</h2>
        <a href="<?= e(base_url('guru/nilai.php')) ?>" class="small text-decoration-none">Input Nilai</a>
      </div>
      <div style="height: 240px;">
        <canvas id="chartGuruNilai"></canvas>
      </div>
    </div>
  </div>
</div>

<div class="surface-card p-3 p-md-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h6 fw-bold text-navy mb-0">Pengumuman Sekolah Terbaru</h2>
    <a href="<?= e(base_url('guru/pengumuman.php')) ?>" class="small text-decoration-none">Semua Pengumuman</a>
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
  const ctx = document.getElementById('chartGuruNilai');
  if (!ctx) return;

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Rata-rata Nilai',
        data: <?= json_encode($chartValues) ?>,
        backgroundColor: '#0B1F3A',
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
