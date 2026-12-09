<?php
/**
 * Komponen Top Navbar & Flash Notification Bersama
 */

declare(strict_types=1);

$pageTitle    = $pageTitle ?? 'Dashboard';
$role         = $_SESSION['role'] ?? '';
$namaLengkap  = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna');
$activePeriod = get_active_academic_period($conn);
$flash        = get_flash();

// Ambil 4 pengumuman terbaru untuk dropdown notifikasi nyata
$notifRows = [];
$notifRes  = $conn->query("SELECT id_pengumuman, judul, tanggal_dibuat FROM pengumuman ORDER BY tanggal_dibuat DESC LIMIT 4");
while ($row = $notifRes->fetch_assoc()) {
    $notifRows[] = $row;
}

$pengumumanUrl = match ($role) {
    'admin' => base_url('admin/pengumuman.php'),
    'guru'  => base_url('guru/pengumuman.php'),
    'siswa' => base_url('siswa/pengumuman.php'),
    default => base_url('index.php#pengumuman'),
};

$profilUrl = match ($role) {
    'admin' => base_url('admin/users.php'),
    'guru'  => base_url('guru/profil.php'),
    'siswa' => base_url('siswa/profil.php'),
    default => base_url('login.php'),
};
?>
<div class="app-main">
  <header class="app-topbar d-flex align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3 min-w-0">
      <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggleBtn" aria-label="Buka menu">
        <i class="bi bi-list fs-5"></i>
      </button>
      <div class="min-w-0">
        <h1 class="h6 fw-bold text-navy mb-0 text-truncate"><?= e($pageTitle) ?></h1>
        <div class="text-muted d-none d-sm-block" style="font-size:0.75rem;">
          TA <?= e($activePeriod['nama_tahun']) ?> &middot; Semester <?= e($activePeriod['nama_semester']) ?>
        </div>
      </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-shrink-0">
      <!-- Notifikasi Pengumuman -->
      <div class="dropdown">
        <button
          class="btn btn-light btn-sm border position-relative"
          type="button"
          data-bs-toggle="dropdown"
          aria-expanded="false"
          aria-label="Pengumuman Terbaru"
        >
          <i class="bi bi-bell"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width: 310px;">
          <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
            <span class="fw-semibold small text-navy">Pengumuman Terbaru</span>
            <a href="<?= e($pengumumanUrl) ?>" class="small text-decoration-none">Lihat Semua</a>
          </div>
          <?php if (empty($notifRows)): ?>
            <div class="p-3 text-muted small text-center">Belum ada pengumuman.</div>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php foreach ($notifRows as $n): ?>
                <a href="<?= e($pengumumanUrl) ?>" class="list-group-item list-group-item-action py-2 px-3">
                  <div class="small fw-medium text-dark text-truncate"><?= e($n['judul']) ?></div>
                  <div class="text-muted" style="font-size:0.72rem;"><?= e(format_tanggal($n['tanggal_dibuat'])) ?></div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Menu Akun -->
      <div class="dropdown">
        <button
          class="btn btn-light btn-sm border d-flex align-items-center gap-2"
          type="button"
          data-bs-toggle="dropdown"
          aria-expanded="false"
        >
          <i class="bi bi-person-circle text-navy"></i>
          <span class="d-none d-md-inline small fw-medium text-truncate" style="max-width:160px;"><?= e($namaLengkap) ?></span>
          <i class="bi bi-chevron-down small text-muted"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
          <li class="px-3 py-2 border-bottom">
            <div class="fw-semibold small text-navy"><?= e($namaLengkap) ?></div>
            <div class="text-muted" style="font-size:0.75rem;">@<?= e($_SESSION['username'] ?? '') ?> &middot; <?= e(ucfirst($role)) ?></div>
          </li>
          <li>
            <a class="dropdown-item small py-2" href="<?= e($profilUrl) ?>">
              <i class="bi bi-person me-2"></i><?= $role === 'admin' ? 'Manajemen Akun' : 'Profil Saya' ?>
            </a>
          </li>
          <li><hr class="dropdown-divider my-1"></li>
          <li>
            <a class="dropdown-item small py-2 text-danger" href="<?= e(base_url('auth/logout.php')) ?>">
              <i class="bi bi-box-arrow-right me-2"></i>Keluar
            </a>
          </li>
        </ul>
      </div>
    </div>
  </header>

  <main class="app-content">
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show small mb-4" id="flashAlert" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>
