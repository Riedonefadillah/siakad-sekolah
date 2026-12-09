<?php
/**
 * Pengumuman Sekolah (Siswa)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['siswa']);

$search   = trim($_GET['q'] ?? '');
$whereSql = '';
$params   = [];
$types    = '';

if ($search !== '') {
    $whereSql = "WHERE p.judul LIKE ? OR p.isi LIKE ?";
    $like     = '%' . $search . '%';
    $params   = [$like, $like];
    $types    = 'ss';
}

$cStmt = $conn->prepare("SELECT COUNT(*) AS total FROM pengumuman p {$whereSql}");
if ($types !== '') { $cStmt->bind_param($types, ...$params); }
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 8);

$lStmt = $conn->prepare(
    "SELECT p.*, u.username
     FROM pengumuman p LEFT JOIN users u ON p.id_user = u.id_user
     {$whereSql}
     ORDER BY p.tanggal_dibuat DESC
     LIMIT ? OFFSET ?"
);
if ($types !== '') {
    $fullTypes  = $types . 'ii';
    $fullParams = array_merge($params, [$paging['per_page'], $paging['offset']]);
    $lStmt->bind_param($fullTypes, ...$fullParams);
} else {
    $lStmt->bind_param('ii', $paging['per_page'], $paging['offset']);
}
$lStmt->execute();
$pengumumanList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Pengumuman Sekolah';
$activePage = 'pengumuman';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4">
  <form method="get" class="d-flex gap-2">
    <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari pengumuman sekolah...">
    <button type="submit" class="btn btn-navy btn-sm px-3">Cari</button>
    <?php if ($search !== ''): ?>
      <a href="<?= e(base_url('siswa/pengumuman.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
    <?php endif; ?>
  </form>
</div>

<div class="d-flex flex-column gap-3">
  <?php if (empty($pengumumanList)): ?>
    <div class="surface-card p-4 text-center text-muted small">Belum ada pengumuman sekolah.</div>
  <?php else: ?>
    <?php foreach ($pengumumanList as $p): ?>
      <div class="surface-card p-3 p-md-4">
        <h2 class="h6 fw-bold text-navy mb-1"><?= e($p['judul']) ?></h2>
        <div class="text-muted small mb-2">
          <?= e(format_tanggal($p['tanggal_dibuat'])) ?> &middot; oleh <?= e($p['username'] ?: 'Administrator') ?>
        </div>
        <p class="text-secondary small mb-0" style="white-space: pre-line; line-height:1.65;"><?= e($p['isi']) ?></p>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php if ($paging['total_pages'] > 1): ?>
  <div class="mt-4 d-flex justify-content-end">
    <?= render_pagination($paging['page'], $paging['total_pages'], ['q' => $search]) ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
