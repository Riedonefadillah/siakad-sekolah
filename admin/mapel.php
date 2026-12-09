<?php
/**
 * Manajemen Mata Pelajaran (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idMapel   = (int) ($_POST['id_mapel'] ?? 0);
        $kode      = strtoupper(trim($_POST['kode_mapel'] ?? ''));
        $nama      = trim($_POST['nama_mapel'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($kode === '' || $nama === '') {
            set_flash('danger', 'Kode dan nama mata pelajaran wajib diisi.');
            redirect('admin/mapel.php');
        }

        try {
            if ($idMapel > 0) {
                $stmt = $conn->prepare("UPDATE mata_pelajaran SET kode_mapel = ?, nama_mapel = ?, deskripsi = ? WHERE id_mapel = ?");
                $stmt->bind_param('sssi', $kode, $nama, $deskripsi, $idMapel);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Mata pelajaran berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare("INSERT INTO mata_pelajaran (kode_mapel, nama_mapel, deskripsi) VALUES (?, ?, ?)");
                $stmt->bind_param('sss', $kode, $nama, $deskripsi);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Mata pelajaran baru berhasil ditambahkan.');
            }
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', $e->getCode() === 1062 ? 'Kode mata pelajaran sudah terdaftar.' : 'Gagal menyimpan mata pelajaran.');
        }
        redirect('admin/mapel.php');
    }

    if ($action === 'delete') {
        $idMapel = (int) ($_POST['id'] ?? 0);
        if ($idMapel > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM mata_pelajaran WHERE id_mapel = ?");
                $stmt->bind_param('i', $idMapel);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Mata pelajaran berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                set_flash('danger', $e->getCode() === 1451 ? 'Mata pelajaran masih digunakan dalam penugasan mengajar.' : 'Gagal menghapus mata pelajaran.');
            }
        }
        redirect('admin/mapel.php');
    }
}

$search    = trim($_GET['q'] ?? '');
$editId    = (int) ($_GET['edit'] ?? 0);
$editMapel = null;

if ($editId > 0) {
    $qEdit = $conn->prepare("SELECT * FROM mata_pelajaran WHERE id_mapel = ? LIMIT 1");
    $qEdit->bind_param('i', $editId);
    $qEdit->execute();
    $editMapel = $qEdit->get_result()->fetch_assoc();
    $qEdit->close();
}

$whereSql = '';
$params   = [];
$types    = '';
if ($search !== '') {
    $whereSql = "WHERE kode_mapel LIKE ? OR nama_mapel LIKE ?";
    $like     = '%' . $search . '%';
    $params   = [$like, $like];
    $types    = 'ss';
}

$cStmt = $conn->prepare("SELECT COUNT(*) AS total FROM mata_pelajaran {$whereSql}");
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 10);

$lStmt = $conn->prepare("SELECT * FROM mata_pelajaran {$whereSql} ORDER BY kode_mapel ASC LIMIT ? OFFSET ?");
if ($types !== '') {
    $fullTypes  = $types . 'ii';
    $fullParams = array_merge($params, [$paging['per_page'], $paging['offset']]);
    $lStmt->bind_param($fullTypes, ...$fullParams);
} else {
    $lStmt->bind_param('ii', $paging['per_page'], $paging['offset']);
}
$lStmt->execute();
$mapelList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Mata Pelajaran';
$activePage = 'mapel';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editMapel ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran' ?></h2>
        <?php if ($editMapel): ?>
          <a href="<?= e(base_url('admin/mapel.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_mapel" value="<?= (int) ($editMapel['id_mapel'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Kode Mapel <span class="text-danger">*</span></label>
          <input type="text" name="kode_mapel" class="form-control form-control-sm font-mono" value="<?= e($editMapel['kode_mapel'] ?? '') ?>" placeholder="Contoh: MTK-01" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Mata Pelajaran <span class="text-danger">*</span></label>
          <input type="text" name="nama_mapel" class="form-control form-control-sm" value="<?= e($editMapel['nama_mapel'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Deskripsi</label>
          <textarea name="deskripsi" rows="3" class="form-control form-control-sm"><?= e($editMapel['deskripsi'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editMapel ? 'Simpan Perubahan' : 'Simpan Mata Pelajaran' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold text-navy mb-0">Daftar Mata Pelajaran</h2>
        <form method="get" class="d-flex gap-2">
          <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari kode atau nama mapel...">
          <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
          <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/mapel.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
          <?php endif; ?>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Kode</th>
              <th>Mata Pelajaran &amp; Deskripsi</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($mapelList)): ?>
              <tr><td colspan="3" class="text-center text-muted py-4">Belum ada data mata pelajaran.</td></tr>
            <?php else: ?>
              <?php foreach ($mapelList as $m): ?>
                <tr>
                  <td class="ps-3 ps-md-4 font-mono fw-semibold text-navy"><?= e($m['kode_mapel']) ?></td>
                  <td>
                    <div class="fw-semibold text-navy"><?= e($m['nama_mapel']) ?></div>
                    <div class="text-muted small"><?= e($m['deskripsi'] ?: '-') ?></div>
                  </td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $m['id_mapel'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $m['id_mapel'] ?>" data-delete-label="<?= e($m['nama_mapel']) ?>">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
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
