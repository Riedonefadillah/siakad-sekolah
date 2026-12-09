<?php
/**
 * Manajemen Pengumuman Sekolah (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idPeng = (int) ($_POST['id_pengumuman'] ?? 0);
        $judul  = trim($_POST['judul'] ?? '');
        $isi    = trim($_POST['isi'] ?? '');
        $userId = (int) $currentUser['id_user'];

        if ($judul === '' || $isi === '') {
            set_flash('danger', 'Judul dan isi pengumuman wajib diisi.');
            redirect('admin/pengumuman.php');
        }

        if ($idPeng > 0) {
            $stmt = $conn->prepare("UPDATE pengumuman SET judul = ?, isi = ? WHERE id_pengumuman = ?");
            $stmt->bind_param('ssi', $judul, $isi, $idPeng);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Pengumuman berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare("INSERT INTO pengumuman (id_user, judul, isi) VALUES (?, ?, ?)");
            $stmt->bind_param('iss', $userId, $judul, $isi);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Pengumuman baru berhasil dipublikasikan.');
        }
        redirect('admin/pengumuman.php');
    }

    if ($action === 'delete') {
        $idPeng = (int) ($_POST['id'] ?? 0);
        if ($idPeng > 0) {
            $stmt = $conn->prepare("DELETE FROM pengumuman WHERE id_pengumuman = ?");
            $stmt->bind_param('i', $idPeng);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Pengumuman berhasil dihapus.');
        }
        redirect('admin/pengumuman.php');
    }
}

$search   = trim($_GET['q'] ?? '');
$editId   = (int) ($_GET['edit'] ?? 0);
$editPeng = null;

if ($editId > 0) {
    $q = $conn->prepare("SELECT * FROM pengumuman WHERE id_pengumuman = ? LIMIT 1");
    $q->bind_param('i', $editId);
    $q->execute();
    $editPeng = $q->get_result()->fetch_assoc();
    $q->close();
}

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

$sql = "SELECT p.*, u.username
        FROM pengumuman p
        LEFT JOIN users u ON p.id_user = u.id_user
        {$whereSql}
        ORDER BY p.tanggal_dibuat DESC
        LIMIT ? OFFSET ?";
$lStmt = $conn->prepare($sql);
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

<div class="row g-4">
  <div class="col-lg-5">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editPeng ? 'Ubah Pengumuman' : 'Buat Pengumuman Baru' ?></h2>
        <?php if ($editPeng): ?>
          <a href="<?= e(base_url('admin/pengumuman.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_pengumuman" value="<?= (int) ($editPeng['id_pengumuman'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Judul Pengumuman <span class="text-danger">*</span></label>
          <input type="text" name="judul" class="form-control form-control-sm" value="<?= e($editPeng['judul'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Isi Pengumuman <span class="text-danger">*</span></label>
          <textarea name="isi" rows="6" class="form-control form-control-sm" required><?= e($editPeng['isi'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-megaphone me-1"></i><?= $editPeng ? 'Simpan Perubahan' : 'Publikasikan Pengumuman' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold text-navy mb-0">Daftar Pengumuman</h2>
        <form method="get" class="d-flex gap-2">
          <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari pengumuman...">
          <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
          <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/pengumuman.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <div class="divide-y">
        <?php if (empty($pengumumanList)): ?>
          <div class="p-4 text-center text-muted small">Belum ada pengumuman.</div>
        <?php else: ?>
          <?php foreach ($pengumumanList as $idx => $p): ?>
            <div class="p-3 p-md-4 <?= $idx > 0 ? 'border-top' : '' ?>">
              <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                  <h3 class="h6 fw-bold text-navy mb-1"><?= e($p['judul']) ?></h3>
                  <div class="text-muted small mb-2">
                    <?= e(format_tanggal($p['tanggal_dibuat'])) ?> &middot; Diposting oleh <?= e($p['username'] ?: 'Administrator') ?>
                  </div>
                </div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <a href="?edit=<?= (int) $p['id_pengumuman'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                  <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $p['id_pengumuman'] ?>" data-delete-label="<?= e($p['judul']) ?>">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
              <p class="text-secondary small mb-0" style="white-space: pre-line;"><?= e($p['isi']) ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if ($paging['total_pages'] > 1): ?>
        <div class="p-3 border-top d-flex justify-content-between align-items-center">
          <div class="small text-muted">Halaman <?= $paging['page'] ?> dari <?= $paging['total_pages'] ?></div>
          <?= render_pagination($paging['page'], $paging['total_pages'], ['q' => $search]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
