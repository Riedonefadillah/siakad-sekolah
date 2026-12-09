<?php
/**
 * Portal Akademik Terpadu Sekolah (Satu Portal Utama Sebelum Login)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$flash        = get_flash();
$period       = get_active_academic_period($conn);
$isLoggedIn   = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$dashboardUrl = $isLoggedIn
    ? match ($_SESSION['role']) {
        'admin' => base_url('admin/dashboard.php'),
        'guru'  => base_url('guru/dashboard.php'),
        'siswa' => base_url('siswa/dashboard.php'),
        default => base_url('login.php'),
    }
    : base_url('login.php');

// Data ringkasan sekolah nyata dari MySQL
$totalSiswa   = (int) ($conn->query("SELECT COUNT(*) AS c FROM siswa WHERE status = 'aktif'")->fetch_assoc()['c'] ?? 0);
$totalGuru    = (int) ($conn->query("SELECT COUNT(*) AS c FROM guru")->fetch_assoc()['c'] ?? 0);
$totalKelas   = (int) ($conn->query("SELECT COUNT(*) AS c FROM kelas")->fetch_assoc()['c'] ?? 0);
$totalMapel   = (int) ($conn->query("SELECT COUNT(*) AS c FROM mata_pelajaran")->fetch_assoc()['c'] ?? 0);

// Data jurusan dari MySQL
$jurusanList = $conn->query("SELECT kode_jurusan, nama_jurusan, keterangan FROM jurusan ORDER BY kode_jurusan ASC")->fetch_all(MYSQLI_ASSOC);

// Pengumuman sekolah terbaru dari MySQL
$searchPengumuman = trim($_GET['q'] ?? '');
if ($searchPengumuman !== '') {
    $like  = '%' . $searchPengumuman . '%';
    $qPeng = $conn->prepare(
        "SELECT p.*, u.username
         FROM pengumuman p LEFT JOIN users u ON p.id_user = u.id_user
         WHERE p.judul LIKE ? OR p.isi LIKE ?
         ORDER BY p.tanggal_dibuat DESC LIMIT 6"
    );
    $qPeng->bind_param('ss', $like, $like);
    $qPeng->execute();
    $pengumumanList = $qPeng->get_result()->fetch_all(MYSQLI_ASSOC);
    $qPeng->close();
} else {
    $pengumumanList = $conn->query(
        "SELECT p.*, u.username
         FROM pengumuman p LEFT JOIN users u ON p.id_user = u.id_user
         ORDER BY p.tanggal_dibuat DESC LIMIT 6"
    )->fetch_all(MYSQLI_ASSOC);
}

// Ringkasan jadwal pelajaran aktif
$idSemAktif = (int) $period['id_semester'];
$qJad = $conn->prepare(
    "SELECT jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan, k.nama_kelas, mp.nama_mapel, g.nama_guru
     FROM jadwal_pelajaran jp
     INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN guru g ON mg.id_guru = g.id_guru
     WHERE mg.id_semester = ?
     ORDER BY FIELD(jp.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jp.jam_mulai ASC
     LIMIT 8"
);
$qJad->bind_param('i', $idSemAktif);
$qJad->execute();
$jadwalList = $qJad->get_result()->fetch_all(MYSQLI_ASSOC);
$qJad->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Akademik — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">
  <!-- Top Bar 3 Zona -->
  <header class="bg-white border-bottom sticky-top">
    <div class="container py-3 d-flex align-items-center justify-content-between gap-4">
      <a href="<?= e(base_url('index.php')) ?>" class="d-flex align-items-center gap-2 text-decoration-none text-navy fw-bold fs-6 text-nowrap flex-shrink-0">
        <img src="<?= e(base_url('assets/img/school-crest.svg')) ?>" alt="Logo" width="32" height="32">
        <span>SMA Nusantara</span>
      </a>

      <nav class="d-none md-flex d-md-flex align-items-center gap-4 small fw-medium">
        <a href="#beranda" class="text-decoration-none text-secondary text-nowrap">Beranda</a>
        <a href="#akademik" class="text-decoration-none text-secondary text-nowrap">Program Jurusan</a>
        <a href="#pengumuman" class="text-decoration-none text-secondary text-nowrap">Pengumuman</a>
        <a href="#jadwal" class="text-decoration-none text-secondary text-nowrap">Jadwal Aktif</a>
      </nav>

      <div class="flex-shrink-0">
        <a href="<?= e($dashboardUrl) ?>" class="btn btn-navy btn-sm px-3 py-2 fw-semibold text-nowrap">
          <?php if ($isLoggedIn): ?>
            <i class="bi bi-speedometer2 me-1"></i>Buka Dashboard
          <?php else: ?>
            <i class="bi bi-box-arrow-in-right me-1"></i>Masuk SIAKAD
          <?php endif; ?>
        </a>
      </div>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="container pt-3">
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show small mb-0" id="flashAlert" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    </div>
  <?php endif; ?>

  <!-- Hero Section -->
  <section id="beranda" class="login-brand-panel text-white py-5">
    <div class="container py-lg-4">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <p class="text-sky-accent fw-semibold small mb-2">
            Portal Akademik Terpadu &middot; TA <?= e($period['nama_tahun']) ?> &middot; Semester <?= e($period['nama_semester']) ?>
          </p>
          <h1 class="display-5 fw-bold mb-3" style="text-wrap: balance;">
            Sistem Informasi Akademik SMA Nusantara
          </h1>
          <p class="text-white-50 fs-6 mb-4" style="max-width: 600px; line-height: 1.7;">
            Satu portal resmi bagi sivitas akademika untuk mengakses informasi akademik, pengumuman sekolah, jadwal pembelajaran, pengelolaan nilai, dan rekap kehadiran secara terintegrasi.
          </p>
          <div class="d-flex flex-wrap align-items-center gap-3">
            <a href="<?= e($dashboardUrl) ?>" class="btn btn-sky px-4 py-2 fw-semibold">
              <?= $isLoggedIn ? 'Lanjut ke Dashboard Saya' : 'Masuk ke SIAKAD' ?>
            </a>
            <a href="#pengumuman" class="btn btn-outline-light border-white border-opacity-25 px-4 py-2">
              Lihat Pengumuman
            </a>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="bg-white text-dark rounded-4 p-4 border">
            <div class="fw-bold text-navy mb-1">Ringkasan Akademik Sekolah</div>
            <div class="text-muted small mb-3">Data aktual tahun ajaran <?= e($period['nama_tahun']) ?></div>
            <div class="row g-3">
              <div class="col-6">
                <div class="border rounded-3 p-3">
                  <div class="text-muted small">Siswa Aktif</div>
                  <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalSiswa) ?></div>
                </div>
              </div>
              <div class="col-6">
                <div class="border rounded-3 p-3">
                  <div class="text-muted small">Tenaga Pendidik</div>
                  <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalGuru) ?></div>
                </div>
              </div>
              <div class="col-6">
                <div class="border rounded-3 p-3">
                  <div class="text-muted small">Rombongan Kelas</div>
                  <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalKelas) ?></div>
                </div>
              </div>
              <div class="col-6">
                <div class="border rounded-3 p-3">
                  <div class="text-muted small">Mata Pelajaran</div>
                  <div class="h4 fw-bold text-navy mb-0 tabular-nums"><?= number_format($totalMapel) ?></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Program Jurusan & Layanan Portal -->
  <section id="akademik" class="py-5 bg-white border-bottom">
    <div class="container">
      <div class="row align-items-end mb-4 g-3">
        <div class="col-md-8">
          <p class="text-primary fw-semibold small mb-1">Kurikulum &amp; Kompetensi</p>
          <h2 class="h4 fw-bold text-navy mb-0">Program Jurusan &amp; Peminatan</h2>
        </div>
        <div class="col-md-4 text-md-end text-muted small">
          Terintegrasi dengan rombongan belajar aktif
        </div>
      </div>

      <div class="row g-3">
        <?php if (empty($jurusanList)): ?>
          <div class="col-12 text-muted small">Belum ada data jurusan.</div>
        <?php else: ?>
          <?php foreach ($jurusanList as $idx => $jur): ?>
            <div class="col-md-4">
              <div class="surface-card p-4 h-100">
                <div class="font-mono small text-muted mb-1">0<?= $idx + 1 ?> &middot; <?= e($jur['kode_jurusan']) ?></div>
                <h3 class="h6 fw-bold text-navy mb-2"><?= e($jur['nama_jurusan']) ?></h3>
                <p class="small text-secondary mb-0"><?= e($jur['keterangan'] ?: '-') ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Pengumuman Sekolah -->
  <section id="pengumuman" class="py-5">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <p class="text-primary fw-semibold small mb-1">Informasi Resmi</p>
          <h2 class="h4 fw-bold text-navy mb-0">Pengumuman Sekolah</h2>
        </div>
        <form method="get" action="#pengumuman" class="d-flex gap-2">
          <input type="text" name="q" class="form-control form-control-sm" value="<?= e($searchPengumuman) ?>" placeholder="Cari pengumuman...">
          <button type="submit" class="btn btn-navy btn-sm">Cari</button>
          <?php if ($searchPengumuman !== ''): ?>
            <a href="<?= e(base_url('index.php#pengumuman')) ?>" class="btn btn-light btn-sm border">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <div class="row g-3">
        <?php if (empty($pengumumanList)): ?>
          <div class="col-12">
            <div class="surface-card p-4 text-center text-muted small">Belum ada pengumuman yang sesuai.</div>
          </div>
        <?php else: ?>
          <?php foreach ($pengumumanList as $p): ?>
            <div class="col-md-6 col-lg-4">
              <div class="surface-card p-4 h-100 d-flex flex-column">
                <div class="text-muted small mb-2">
                  <?= e(format_tanggal($p['tanggal_dibuat'])) ?> &middot; <?= e($p['username'] ?: 'Administrator') ?>
                </div>
                <h3 class="h6 fw-bold text-navy mb-2"><?= e($p['judul']) ?></h3>
                <p class="small text-secondary mb-0 flex-grow-1" style="line-height: 1.65;">
                  <?= e($p['isi']) ?>
                </p>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Jadwal Pelajaran Ringkas -->
  <section id="jadwal" class="py-5 bg-white border-top">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <p class="text-primary fw-semibold small mb-1">Agenda Pembelajaran</p>
          <h2 class="h4 fw-bold text-navy mb-0">Jadwal Pelajaran Semester <?= e($period['nama_semester']) ?></h2>
        </div>
        <a href="<?= e($dashboardUrl) ?>" class="btn btn-outline-secondary btn-sm">
          <?= $isLoggedIn ? 'Lihat Jadwal Lengkap di Dashboard' : 'Masuk untuk Jadwal Lengkap' ?>
        </a>
      </div>

      <div class="surface-card overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th class="ps-4">Hari &amp; Jam</th>
                <th>Kelas</th>
                <th>Mata Pelajaran</th>
                <th>Guru Pengampu</th>
                <th class="pe-4">Ruangan</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($jadwalList)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal pelajaran yang dipublikasikan.</td></tr>
              <?php else: ?>
                <?php foreach ($jadwalList as $j): ?>
                  <tr>
                    <td class="ps-4">
                      <span class="fw-semibold text-navy"><?= e($j['hari']) ?></span>
                      <span class="text-muted mx-1">&middot;</span>
                      <span class="font-mono small text-muted"><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></span>
                    </td>
                    <td class="fw-medium"><?= e($j['nama_kelas']) ?></td>
                    <td class="fw-medium text-navy"><?= e($j['nama_mapel']) ?></td>
                    <td class="small text-muted"><?= e($j['nama_guru']) ?></td>
                    <td class="pe-4 small"><?= e($j['ruangan'] ?: '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="bg-navy text-white-50 py-4 mt-auto">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3 small">
      <div>
        <span class="text-white fw-semibold"><?= e(APP_NAME) ?></span> &middot; Sistem Informasi Akademik Terpadu
      </div>
      <div class="d-flex align-items-center gap-3">
        <a href="#pengumuman" class="text-white-50 text-decoration-none">Pengumuman</a>
        <a href="<?= e($dashboardUrl) ?>" class="text-sky-accent text-decoration-none fw-semibold">
          <?= $isLoggedIn ? 'Dashboard' : 'Masuk SIAKAD' ?>
        </a>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
