<?php
/**
 * Dashboard Administrator SIAKAD Sekolah
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

$pageTitle  = 'Dashboard Administrator';
$activePage = 'dashboard';
$needChart  = true;

// Statistik utama
$totalSiswa = (int) ($conn->query("SELECT COUNT(*) AS c FROM siswa WHERE status = 'aktif'")->fetch_assoc()['c'] ?? 0);
$totalGuru  = (int) ($conn->query("SELECT COUNT(*) AS c FROM guru")->fetch_assoc()['c'] ?? 0);
$totalKelas = (int) ($conn->query("SELECT COUNT(*) AS c FROM kelas")->fetch_assoc()['c'] ?? 0);
$totalMapel = (int) ($conn->query("SELECT COUNT(*) AS c FROM mata_pelajaran")->fetch_assoc()['c'] ?? 0);
$period     = get_active_academic_period($conn);

// Data grafik: jumlah siswa aktif per jurusan
$jurusanLabels = [];
$jurusanCounts = [];
$resJurusan = $conn->query(
    "SELECT COALESCE(j.nama_jurusan, 'Belum Berjurusan') AS nama_jurusan, COUNT(s.id_siswa) AS total
     FROM jurusan j
     LEFT JOIN kelas k ON k.id_jurusan = j.id_jurusan
     LEFT JOIN siswa s ON s.id_kelas = k.id_kelas AND s.status = 'aktif'
     GROUP BY j.id_jurusan, j.nama_jurusan
     ORDER BY total DESC, j.nama_jurusan ASC"
);
while ($row = $resJurusan->fetch_assoc()) {
    $jurusanLabels[] = $row['nama_jurusan'];
    $jurusanCounts[] = (int) $row['total'];
}

// Data grafik: rekap absensi keseluruhan
$absenMap = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
$resAbsen = $conn->query("SELECT status, COUNT(*) AS total FROM absensi GROUP BY status");
while ($row = $resAbsen->fetch_assoc()) {
    if (isset($absenMap[$row['status']])) {
        $absenMap[$row['status']] = (int) $row['total'];
    }
}

// Pengumuman terbaru
$pengumumanList = [];
$resPeng = $conn->query(
    "SELECT p.*, u.username
     FROM pengumuman p
     LEFT JOIN users u ON p.id_user = u.id_user
     ORDER BY p.tanggal_dibuat DESC LIMIT 4"
);
while ($row = $resPeng->fetch_assoc()) {
    $pengumumanList[] = $row;
}

// Daftar kelas & jumlah siswa
$kelasSummary = [];
$resKelas = $conn->query(
    "SELECT k.id_kelas, k.nama_kelas, k.tingkat, j.kode_jurusan, g.nama_guru AS wali_kelas,
            COUNT(s.id_siswa) AS jumlah_siswa
     FROM kelas k
     LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan
     LEFT JOIN guru g ON k.id_guru = g.id_guru
     LEFT JOIN siswa s ON s.id_kelas = k.id_kelas AND s.status = 'aktif'
     GROUP BY k.id_kelas, k.nama_kelas, k.tingkat, j.kode_jurusan, g.nama_guru
     ORDER BY k.tingkat ASC, k.nama_kelas ASC
     LIMIT 6"
);
while ($row = $resKelas->fetch_assoc()) {
    $kelasSummary[] = $row;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Siswa Aktif</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalSiswa) ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-people"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Total Guru</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalGuru) ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-person-workspace"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Rombongan Kelas</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalKelas) ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-building"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card h-100 d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="text-muted small mb-1">Mata Pelajaran</div>
        <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalMapel) ?></div>
      </div>
      <div class="stat-icon-box"><i class="bi bi-book"></i></div>
    </div>
  </div>
</div>

<!-- Info Periode Aktif + Aksi Cepat -->
<div class="surface-card p-3 p-md-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
  <div>
    <div class="text-muted small">Tahun Ajaran &amp; Semester Aktif</div>
    <div class="fw-bold text-navy fs-6">
      TA <?= e($period['nama_tahun']) ?> &middot; Semester <?= e($period['nama_semester']) ?>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(base_url('admin/tahun_ajaran.php')) ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-calendar-range me-1"></i>Atur Periode
    </a>
    <a href="<?= e(base_url('admin/jadwal.php')) ?>" class="btn btn-navy btn-sm">
      <i class="bi bi-clock-history me-1"></i>Kelola Jadwal
    </a>
    <a href="<?= e(base_url('admin/laporan.php')) ?>" class="btn btn-sky btn-sm">
      <i class="bi bi-file-earmark-bar-graph me-1"></i>Laporan Akademik
    </a>
  </div>
</div>

<!-- Grafik -->
<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="surface-card p-3 p-md-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0">Distribusi Siswa Aktif per Jurusan</h2>
        <a href="<?= e(base_url('admin/siswa.php')) ?>" class="small text-decoration-none">Data Siswa</a>
      </div>
      <div style="height: 260px;">
        <canvas id="chartJurusan"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="surface-card p-3 p-md-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0">Ringkasan Kehadiran Siswa</h2>
        <a href="<?= e(base_url('admin/laporan.php')) ?>" class="small text-decoration-none">Lihat Rekap</a>
      </div>
      <div style="height: 260px;">
        <canvas id="chartAbsensi"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Tabel Kelas & Pengumuman -->
<div class="row g-3">
  <div class="col-lg-7">
    <div class="surface-card overflow-hidden h-100">
      <div class="px-3 px-md-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold text-navy mb-0">Ringkasan Kelas &amp; Wali Kelas</h2>
        <a href="<?= e(base_url('admin/kelas.php')) ?>" class="small text-decoration-none">Kelola Kelas</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Kelas</th>
              <th>Jurusan</th>
              <th>Wali Kelas</th>
              <th class="text-end pe-3 pe-md-4">Siswa Aktif</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($kelasSummary)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data kelas.</td></tr>
            <?php else: ?>
              <?php foreach ($kelasSummary as $k): ?>
                <tr>
                  <td class="ps-3 ps-md-4 fw-semibold text-navy"><?= e($k['nama_kelas']) ?></td>
                  <td class="text-muted small"><?= e($k['kode_jurusan'] ?: '-') ?></td>
                  <td class="small"><?= e($k['wali_kelas'] ?: 'Belum ditentukan') ?></td>
                  <td class="text-end pe-3 pe-md-4 tabular-nums fw-medium"><?= (int) $k['jumlah_siswa'] ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="surface-card h-100">
      <div class="px-3 px-md-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold text-navy mb-0">Pengumuman Sekolah Terbaru</h2>
        <a href="<?= e(base_url('admin/pengumuman.php')) ?>" class="small text-decoration-none">Kelola</a>
      </div>
      <div class="p-3 p-md-4">
        <?php if (empty($pengumumanList)): ?>
          <p class="text-muted small mb-0">Belum ada pengumuman yang dipublikasikan.</p>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($pengumumanList as $idx => $p): ?>
              <div class="<?= $idx > 0 ? 'pt-3 border-top' : '' ?>">
                <div class="fw-semibold text-navy small mb-1"><?= e($p['judul']) ?></div>
                <div class="text-muted mb-1" style="font-size:0.78rem;">
                  <?= e(format_tanggal($p['tanggal_dibuat'])) ?> &middot; oleh <?= e($p['username'] ?: 'Admin') ?>
                </div>
                <p class="text-secondary small mb-0">
                  <?= e(mb_strimwidth($p['isi'], 0, 110, '...')) ?>
                </p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;

  const ctxJurusan = document.getElementById('chartJurusan');
  if (ctxJurusan) {
    new Chart(ctxJurusan, {
      type: 'bar',
      data: {
        labels: <?= json_encode($jurusanLabels, JSON_UNESCAPED_UNICODE) ?>,
        datasets: [{
          label: 'Siswa Aktif',
          data: <?= json_encode($jurusanCounts) ?>,
          backgroundColor: '#0EA5E9',
          borderRadius: 6,
          maxBarThickness: 46
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  const ctxAbsensi = document.getElementById('chartAbsensi');
  if (ctxAbsensi) {
    new Chart(ctxAbsensi, {
      type: 'doughnut',
      data: {
        labels: ['Hadir', 'Izin', 'Sakit', 'Alpa'],
        datasets: [{
          data: [
            <?= (int) $absenMap['Hadir'] ?>,
            <?= (int) $absenMap['Izin'] ?>,
            <?= (int) $absenMap['Sakit'] ?>,
            <?= (int) $absenMap['Alpa'] ?>
          ],
          backgroundColor: ['#0B1F3A', '#0EA5E9', '#38BDF8', '#DC2626'],
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
          legend: { position: 'bottom' }
        }
      }
    });
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
