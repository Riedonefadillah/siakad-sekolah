<?php
/**
 * Manajemen Data Jurusan (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idJurusan   = (int) ($_POST['id_jurusan'] ?? 0);
        $kode        = strtoupper(trim($_POST['kode_jurusan'] ?? ''));
        $nama        = trim($_POST['nama_jurusan'] ?? '');
        $keterangan  = trim($_POST['keterangan'] ?? '');

        if ($kode === '' || $nama === '') {
            set_flash('danger', 'Kode dan nama jurusan wajib diisi.');
            redirect('admin/jurusan.php');
        }

        try {
            if ($idJurusan > 0) {
                $stmt = $conn->prepare("UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, keterangan = ? WHERE id_jurusan = ?");
                $stmt->bind_param('sssi', $kode, $nama, $keterangan, $idJurusan);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data jurusan berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare("INSERT INTO jurusan (kode_jurusan, nama_jurusan, keterangan) VALUES (?, ?, ?)");
                $stmt->bind_param('sss', $kode, $nama, $keterangan);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Jurusan baru berhasil ditambahkan.');
            }
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', $e->getCode() === 1062 ? 'Kode jurusan sudah digunakan.' : 'Gagal menyimpan jurusan: ' . $e->getMessage());
        }
        redirect('admin/jurusan.php');
    }

    if ($action === 'delete') {
        $idJurusan = (int) ($_POST['id'] ?? 0);
        if ($idJurusan > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM jurusan WHERE id_jurusan = ?");
                $stmt->bind_param('i', $idJurusan);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data jurusan berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                set_flash('danger', 'Gagal menghapus jurusan: ' . $e->getMessage());
            }
        }
        redirect('admin/jurusan.php');
    }
}

$search      = trim($_GET['q'] ?? '');
$editId      = (int) ($_GET['edit'] ?? 0);
$editJurusan = null;

if ($editId > 0) {
    $qEdit = $conn->prepare("SELECT * FROM jurusan WHERE id_jurusan = ? LIMIT 1");
    $qEdit->bind_param('i', $editId);
    $qEdit->execute();
    $editJurusan = $qEdit->get_result()->fetch_assoc();
    $qEdit->close();
}

$whereSql = '';
$params   = [];
$types    = '';
if ($search !== '') {
    $whereSql = "WHERE j.kode_jurusan LIKE ? OR j.nama_jurusan LIKE ?";
    $like     = '%' . $search . '%';
    $params   = [$like, $like];
    $types    = 'ss';
}

$cStmt = $conn->prepare("SELECT COUNT(*) AS total FROM jurusan j {$whereSql}");
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 10);

$sql = "SELECT j.*, COUNT(k.id_kelas) AS jumlah_kelas
        FROM jurusan j
        LEFT JOIN kelas k ON j.id_jurusan = k.id_jurusan
        {$whereSql}
        GROUP BY j.id_jurusan
        ORDER BY j.kode_jurusan ASC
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
$jurusanList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Data Jurusan';
$activePage = 'jurusan';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editJurusan ? 'Ubah Jurusan' : 'Tambah Jurusan' ?></h2>
        <?php if ($editJurusan): ?>
          <a href="<?= e(base_url('admin/jurusan.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_jurusan" value="<?= (int) ($editJurusan['id_jurusan'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Kode Jurusan <span class="text-danger">*</span></label>
          <input type="text" name="kode_jurusan" class="form-control form-control-sm font-mono" value="<?= e($editJurusan['kode_jurusan'] ?? '') ?>" placeholder="IPA / IPS / RPL" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Jurusan <span class="text-danger">*</span></label>
          <input type="text" name="nama_jurusan" class="form-control form-control-sm" value="<?= e($editJurusan['nama_jurusan'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Keterangan</label>
          <textarea name="keterangan" rows="3" class="form-control form-control-sm"><?= e($editJurusan['keterangan'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editJurusan ? 'Simpan Perubahan' : 'Simpan Jurusan' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold text-navy mb-0">Daftar Jurusan</h2>
        <form method="get" class="d-flex gap-2">
          <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari kode atau nama jurusan...">
          <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
          <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/jurusan.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
          <?php endif; ?>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Kode</th>
              <th>Nama Jurusan &amp; Keterangan</th>
              <th class="text-end">Jumlah Kelas</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($jurusanList)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data jurusan.</td></tr>
            <?php else: ?>
              <?php foreach ($jurusanList as $j): ?>
                <tr>
                  <td class="ps-3 ps-md-4 font-mono fw-semibold text-navy"><?= e($j['kode_jurusan']) ?></td>
                  <td>
                    <div class="fw-semibold text-navy"><?= e($j['nama_jurusan']) ?></div>
                    <div class="text-muted small"><?= e($j['keterangan'] ?: '-') ?></div>
                  </td>
                  <td class="text-end tabular-nums"><?= (int) $j['jumlah_kelas'] ?></td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $j['id_jurusan'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $j['id_jurusan'] ?>" data-delete-label="<?= e($j['nama_jurusan']) ?>">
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
