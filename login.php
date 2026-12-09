<?php
/**
 * Halaman Login Terpadu SIAKAD Sekolah
 * Role pengguna ditentukan otomatis dari database.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    $dest = match ($_SESSION['role']) {
        'admin' => 'admin/dashboard.php',
        'guru'  => 'guru/dashboard.php',
        'siswa' => 'siswa/dashboard.php',
        default => '',
    };
    if ($dest !== '') {
        redirect($dest);
    }
}

$flash  = get_flash();
$period = get_active_academic_period($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk SIAKAD — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="login-body">
  <div class="container-fluid min-vh-100 p-0">
    <div class="row g-0 min-vh-100">
      <!-- Panel Kiri: Identitas Sekolah -->
      <div class="col-lg-6 d-none d-lg-flex flex-column justify-content-between login-brand-panel p-5 text-white">
        <div class="d-flex align-items-center justify-content-between">
          <a href="<?= e(base_url('index.php')) ?>" class="d-flex align-items-center gap-3 text-decoration-none text-white">
            <img src="<?= e(base_url('assets/img/school-crest.svg')) ?>" alt="Logo Sekolah" width="44" height="44">
            <div>
              <div class="fw-bold fs-5 lh-sm">SMA Nusantara</div>
              <div class="small text-white-50">Sistem Informasi Akademik Terpadu</div>
            </div>
          </a>
          <a href="<?= e(base_url('index.php')) ?>" class="btn btn-sm btn-outline-light border-white border-opacity-25">
            <i class="bi bi-arrow-left me-1"></i>Portal Sekolah
          </a>
        </div>

        <div class="my-auto py-5" style="max-width: 480px;">
          <p class="text-sky-accent fw-semibold small mb-2">Portal Akademik Sekolah</p>
          <h1 class="display-6 fw-bold mb-3" style="text-wrap: balance;">Kelola Data Akademik, Nilai, dan Kehadiran dalam Satu Portal</h1>
          <p class="text-white-50 mb-4" style="line-height: 1.7;">
            Satu pintu masuk untuk Administrator, Guru Pengampu, dan Siswa. Hak akses diarahkan otomatis berdasarkan akun yang terdaftar di sistem.
          </p>
          <div class="border-top border-white border-opacity-10 pt-4 d-flex gap-4">
            <div>
              <div class="small text-white-50">Tahun Ajaran Aktif</div>
              <div class="fw-semibold font-mono"><?= e($period['nama_tahun']) ?></div>
            </div>
            <div class="vr opacity-25"></div>
            <div>
              <div class="small text-white-50">Semester</div>
              <div class="fw-semibold"><?= e($period['nama_semester']) ?></div>
            </div>
          </div>
        </div>

        <div class="small text-white-50">
          &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; Hak Cipta Dilindungi
        </div>
      </div>

      <!-- Panel Kanan: Form Login -->
      <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5 bg-white">
        <div class="w-100" style="max-width: 410px;">
          <div class="d-flex d-lg-none align-items-center justify-content-between mb-4">
            <a href="<?= e(base_url('index.php')) ?>" class="d-flex align-items-center gap-2 text-decoration-none">
              <img src="<?= e(base_url('assets/img/school-crest.svg')) ?>" alt="Logo Sekolah" width="36" height="36">
              <div>
                <div class="fw-bold text-navy lh-sm">SMA Nusantara</div>
                <div class="small text-muted">SIAKAD Portal</div>
              </div>
            </a>
            <a href="<?= e(base_url('index.php')) ?>" class="btn btn-light btn-sm border">
              <i class="bi bi-arrow-left me-1"></i>Portal
            </a>
          </div>

          <h2 class="h4 fw-bold text-navy mb-1">Masuk ke Akun SIAKAD</h2>
          <p class="text-muted small mb-4">Masukkan username dan kata sandi Anda. Role pengguna ditentukan otomatis dari database.</p>

          <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show small" role="alert">
              <?= e($flash['message']) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          <?php endif; ?>

          <form action="<?= e(base_url('auth/login_process.php')) ?>" method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label for="username" class="form-label fw-medium small text-navy">Username</label>
              <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                <input
                  type="text"
                  class="form-control border-start-0 ps-0"
                  id="username"
                  name="username"
                  placeholder="Masukkan username"
                  autocomplete="username"
                  required
                  autofocus
                >
                <div class="invalid-feedback">Username wajib diisi.</div>
              </div>
            </div>

            <div class="mb-4">
              <label for="password" class="form-label fw-medium small text-navy">Kata Sandi</label>
              <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                <input
                  type="password"
                  class="form-control border-start-0 border-end-0 ps-0"
                  id="password"
                  name="password"
                  placeholder="Masukkan kata sandi"
                  autocomplete="current-password"
                  required
                >
                <button
                  class="btn btn-outline-secondary border-start-0 bg-light text-muted"
                  type="button"
                  id="togglePasswordBtn"
                  aria-label="Tampilkan atau sembunyikan kata sandi"
                >
                  <i class="bi bi-eye" id="togglePasswordIcon"></i>
                </button>
                <div class="invalid-feedback">Kata sandi wajib diisi.</div>
              </div>
            </div>

            <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
              <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Sistem
            </button>
          </form>

          <!-- Informasi Akun Uji Coba -->
          <div class="mt-4 pt-4 border-top">
            <button
              class="btn btn-link btn-sm text-decoration-none p-0 text-muted d-flex align-items-center gap-1"
              type="button"
              data-bs-toggle="collapse"
              data-bs-target="#demoAccountsCollapse"
              aria-expanded="false"
            >
              <i class="bi bi-info-circle"></i>
              <span>Lihat Akun Uji Coba (Admin, Guru, Siswa)</span>
            </button>
            <div class="collapse mt-3" id="demoAccountsCollapse">
              <div class="border rounded-3 p-3 bg-light small">
                <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                  <span><strong>Administrator:</strong> <code>admin</code> / <code>admin123</code></span>
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 quick-fill-btn" data-user="admin" data-pass="admin123">Isi</button>
                </div>
                <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                  <span><strong>Guru:</strong> <code>guru1</code> / <code>guru123</code></span>
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 quick-fill-btn" data-user="guru1" data-pass="guru123">Isi</button>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-1">
                  <span><strong>Siswa:</strong> <code>siswa1</code> / <code>siswa123</code></span>
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 quick-fill-btn" data-user="siswa1" data-pass="siswa123">Isi</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
