<?php
/**
 * Komponen Sidebar Navigasi Berdasarkan Role Pengguna
 * Variabel opsional: $activePage
 */

declare(strict_types=1);

$activePage = $activePage ?? '';
$role       = $_SESSION['role'] ?? '';

$menus = [];

if ($role === 'admin') {
    $menus = [
        'Utama' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'url' => 'admin/dashboard.php'],
        ],
        'Master Data' => [
            ['key' => 'guru', 'label' => 'Data Guru', 'icon' => 'bi-person-workspace', 'url' => 'admin/guru.php'],
            ['key' => 'siswa', 'label' => 'Data Siswa', 'icon' => 'bi-people', 'url' => 'admin/siswa.php'],
            ['key' => 'jurusan', 'label' => 'Data Jurusan', 'icon' => 'bi-diagram-3', 'url' => 'admin/jurusan.php'],
            ['key' => 'kelas', 'label' => 'Kelas & Wali Kelas', 'icon' => 'bi-building', 'url' => 'admin/kelas.php'],
            ['key' => 'mapel', 'label' => 'Mata Pelajaran', 'icon' => 'bi-book', 'url' => 'admin/mapel.php'],
        ],
        'Akademik & Jadwal' => [
            ['key' => 'tahun_ajaran', 'label' => 'Tahun Ajaran & Semester', 'icon' => 'bi-calendar-range', 'url' => 'admin/tahun_ajaran.php'],
            ['key' => 'mengajar', 'label' => 'Guru Pengampu', 'icon' => 'bi-journal-check', 'url' => 'admin/mengajar.php'],
            ['key' => 'jadwal', 'label' => 'Jadwal Pelajaran', 'icon' => 'bi-clock-history', 'url' => 'admin/jadwal.php'],
            ['key' => 'laporan', 'label' => 'Laporan Nilai & Absensi', 'icon' => 'bi-file-earmark-bar-graph', 'url' => 'admin/laporan.php'],
        ],
        'Sistem & Informasi' => [
            ['key' => 'pengumuman', 'label' => 'Pengumuman Sekolah', 'icon' => 'bi-megaphone', 'url' => 'admin/pengumuman.php'],
            ['key' => 'users', 'label' => 'Manajemen Akun', 'icon' => 'bi-shield-lock', 'url' => 'admin/users.php'],
        ],
    ];
} elseif ($role === 'guru') {
    $menus = [
        'Utama' => [
            ['key' => 'dashboard', 'label' => 'Dashboard Guru', 'icon' => 'bi-speedometer2', 'url' => 'guru/dashboard.php'],
            ['key' => 'profil', 'label' => 'Profil Pribadi', 'icon' => 'bi-person-badge', 'url' => 'guru/profil.php'],
        ],
        'Kegiatan Mengajar' => [
            ['key' => 'kelas_saya', 'label' => 'Kelas yang Diajar', 'icon' => 'bi-building', 'url' => 'guru/kelas_saya.php'],
            ['key' => 'jadwal', 'label' => 'Jadwal Mengajar', 'icon' => 'bi-calendar-week', 'url' => 'guru/jadwal.php'],
            ['key' => 'siswa', 'label' => 'Daftar Siswa', 'icon' => 'bi-people', 'url' => 'guru/siswa.php'],
            ['key' => 'nilai', 'label' => 'Kelola Nilai Siswa', 'icon' => 'bi-award', 'url' => 'guru/nilai.php'],
            ['key' => 'absensi', 'label' => 'Absensi & Rekap', 'icon' => 'bi-clipboard-check', 'url' => 'guru/absensi.php'],
        ],
        'Informasi' => [
            ['key' => 'pengumuman', 'label' => 'Pengumuman Sekolah', 'icon' => 'bi-megaphone', 'url' => 'guru/pengumuman.php'],
        ],
    ];
} elseif ($role === 'siswa') {
    $menus = [
        'Utama' => [
            ['key' => 'dashboard', 'label' => 'Dashboard Siswa', 'icon' => 'bi-speedometer2', 'url' => 'siswa/dashboard.php'],
            ['key' => 'profil', 'label' => 'Profil Pribadi', 'icon' => 'bi-person-circle', 'url' => 'siswa/profil.php'],
        ],
        'Akademik Saya' => [
            ['key' => 'kelas', 'label' => 'Kelas & Wali Kelas', 'icon' => 'bi-building', 'url' => 'siswa/kelas.php'],
            ['key' => 'jadwal', 'label' => 'Jadwal Pelajaran', 'icon' => 'bi-calendar-week', 'url' => 'siswa/jadwal.php'],
            ['key' => 'nilai', 'label' => 'Nilai Akademik', 'icon' => 'bi-award', 'url' => 'siswa/nilai.php'],
            ['key' => 'absensi', 'label' => 'Riwayat Absensi', 'icon' => 'bi-clipboard-data', 'url' => 'siswa/absensi.php'],
        ],
        'Informasi' => [
            ['key' => 'pengumuman', 'label' => 'Pengumuman Sekolah', 'icon' => 'bi-megaphone', 'url' => 'siswa/pengumuman.php'],
        ],
    ];
}

$roleLabel = match ($role) {
    'admin' => 'Administrator',
    'guru'  => 'Portal Guru',
    'siswa' => 'Portal Siswa',
    default => 'Portal',
};
?>
<aside class="app-sidebar" id="appSidebar">
  <div class="sidebar-brand d-flex align-items-center justify-content-between">
    <a href="<?= e(base_url(role_home_path($role))) ?>" class="d-flex align-items-center gap-2 text-decoration-none text-white">
      <img src="<?= e(base_url('assets/img/school-crest.svg')) ?>" alt="Logo" width="34" height="34">
      <div>
        <div class="fw-bold lh-sm" style="font-size:0.95rem;">SIAKAD</div>
        <div class="text-white-50" style="font-size:0.72rem;"><?= e($roleLabel) ?></div>
      </div>
    </a>
    <button type="button" class="btn btn-sm text-white-50 d-lg-none" id="sidebarCloseBtn" aria-label="Tutup menu">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <nav class="sidebar-nav" aria-label="Menu Utama">
    <?php foreach ($menus as $section => $items): ?>
      <div class="sidebar-section-label"><?= e($section) ?></div>
      <?php foreach ($items as $item): ?>
        <?php $isActive = ($activePage === $item['key']) ? ' active' : ''; ?>
        <a href="<?= e(base_url($item['url'])) ?>" class="sidebar-link<?= $isActive ?>">
          <i class="bi <?= e($item['icon']) ?>"></i>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= e(base_url('index.php')) ?>" class="sidebar-link mb-1">
      <i class="bi bi-globe"></i>
      <span>Portal Sekolah</span>
    </a>
    <a href="<?= e(base_url('auth/logout.php')) ?>" class="sidebar-link text-danger-emphasis mb-0" style="color:#FCA5A5 !important;">
      <i class="bi bi-box-arrow-left"></i>
      <span>Keluar Sistem</span>
    </a>
  </div>
</aside>
