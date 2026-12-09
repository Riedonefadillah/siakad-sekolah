<?php
/**
 * Manajemen Kelas & Wali Kelas (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idKelas   = (int) ($_POST['id_kelas'] ?? 0);
        $namaKelas = trim($_POST['nama_kelas'] ?? '');
        $tingkat   = $_POST['tingkat'] ?? '';
        $idJurusan = (int) ($_POST['id_jurusan'] ?? 0);
        $idGuru    = (int) ($_POST['id_guru'] ?? 0);

        if ($namaKelas === '' || !in_array($tingkat, ['X', 'XI', 'XII'], true)) {
            set_flash('danger', 'Nama kelas dan tingkat wajib diisi.');
            redirect('admin/kelas.php');
        }

        $jurParam  = $idJurusan > 0 ? $idJurusan : null;
        $guruParam = $idGuru > 0 ? $idGuru : null;

        try {
            if ($idKelas > 0) {
                $stmt = $conn->prepare("UPDATE kelas SET id_jurusan = ?, id_guru = ?, nama_kelas = ?, tingkat = ? WHERE id_kelas = ?");
                $stmt->bind_param('iissi', $jurParam, $guruParam, $namaKelas, $tingkat, $idKelas);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data kelas dan wali kelas berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare("INSERT INTO kelas (id_jurusan, id_guru, nama_kelas, tingkat) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('iiss', $jurParam, $guruParam, $namaKelas, $tingkat);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Kelas baru berhasil ditambahkan.');
            }
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Gagal menyimpan data kelas: ' . $e->getMessage());
        }
        redirect('admin/kelas.php');
    }

    if ($action === 'delete') {
        $idKelas = (int) ($_POST['id'] ?? 0);
        if ($idKelas > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM kelas WHERE id_kelas = ?");
                $stmt->bind_param('i', $idKelas);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data kelas berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                set_flash('danger', $e->getCode() === 1451 ? 'Kelas tidak dapat dihapus karena masih memiliki data jadwal/mengajar.' : 'Gagal menghapus kelas.');
            }
        }
        redirect('admin/kelas.php');
    }
}

$search    = trim($_GET['q'] ?? '');
$editId    = (int) ($_GET['edit'] ?? 0);
$editKelas = null;

if ($editId > 0) {
    $qEdit = $conn->prepare("SELECT * FROM kelas WHERE id_kelas = ? LIMIT 1");
    $qEdit->bind_param('i', $editId);
    $qEdit->execute();
    $editKelas = $qEdit->get_result()->fetch_assoc();
    $qEdit->close();
}

$jurusanList = $conn->query("SELECT id_jurusan, kode_jurusan, nama_jurusan FROM jurusan ORDER BY nama_jurusan ASC")->fetch_all(MYSQLI_ASSOC);
$guruList    = $conn->query("SELECT id_guru, nip, nama_guru FROM guru ORDER BY nama_guru ASC")->fetch_all(MYSQLI_ASSOC);

$whereSql = '';
$params   = [];
$types    = '';
if ($search !== '') {
    $whereSql = "WHERE k.nama_kelas LIKE ? OR j.nama_jurusan LIKE ? OR g.nama_guru LIKE ?";
    $like     = '%' . $search . '%';
    $params   = [$like, $like, $like];
    $types    = 'sss';
}

$cStmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM kelas k
     LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan
     LEFT JOIN guru g ON k.id_guru = g.id_guru
     {$whereSql}"
);
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 10);

$sql = "SELECT k.*, j.kode_jurusan, j.nama_jurusan, g.nama_guru AS wali_kelas,
               COUNT(s.id_siswa) AS jumlah_siswa
        FROM kelas k
        LEFT JOIN jurusan j ON k.id_jurusan = j.id_jurusan
        LEFT JOIN guru g ON k.id_guru = g.id_guru
        LEFT JOIN siswa s ON s.id_kelas = k.id_kelas AND s.status = 'aktif'
        {$whereSql}
        GROUP BY k.id_kelas
        ORDER BY k.tingkat ASC, k.nama_kelas ASC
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
$kelasList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Kelas & Wali Kelas';
$activePage = 'kelas';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editKelas ? 'Ubah Kelas & Wali Kelas' : 'Tambah Kelas Baru' ?></h2>
        <?php if ($editKelas): ?>
          <a href="<?= e(base_url('admin/kelas.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_kelas" value="<?= (int) ($editKelas['id_kelas'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Tingkat <span class="text-danger">*</span></label>
          <select name="tingkat" class="form-select form-select-sm" required>
            <option value="">Pilih Tingkat...</option>
            <?php foreach (['X', 'XI', 'XII'] as $t): ?>
              <option value="<?= $t ?>" <?= (($editKelas['tingkat'] ?? '') === $t) ? 'selected' : '' ?>>Kelas <?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Kelas <span class="text-danger">*</span></label>
          <input type="text" name="nama_kelas" class="form-control form-control-sm" value="<?= e($editKelas['nama_kelas'] ?? '') ?>" placeholder="Contoh: X IPA 1" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Jurusan</label>
          <select name="id_jurusan" class="form-select form-select-sm">
            <option value="0">-- Pilih Jurusan --</option>
            <?php foreach ($jurusanList as $j): ?>
              <option value="<?= (int) $j['id_jurusan'] ?>" <?= ((int) ($editKelas['id_jurusan'] ?? 0) === (int) $j['id_jurusan']) ? 'selected' : '' ?>>
                <?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Wali Kelas</label>
          <select name="id_guru" class="form-select form-select-sm">
            <option value="0">-- Belum ditentukan --</option>
            <?php foreach ($guruList as $g): ?>
              <option value="<?= (int) $g['id_guru'] ?>" <?= ((int) ($editKelas['id_guru'] ?? 0) === (int) $g['id_guru']) ? 'selected' : '' ?>>
                <?= e($g['nama_guru']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editKelas ? 'Simpan Perubahan' : 'Simpan Kelas' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold text-navy mb-0">Daftar Kelas &amp; Wali Kelas</h2>
        <form method="get" class="d-flex gap-2">
          <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari kelas, jurusan, atau wali kelas...">
          <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
          <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/kelas.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Nama Kelas</th>
              <th>Tingkat</th>
              <th>Jurusan</th>
              <th>Wali Kelas</th>
              <th class="text-end">Siswa</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($kelasList)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data kelas.</td></tr>
            <?php else: ?>
              <?php foreach ($kelasList as $k): ?>
                <tr>
                  <td class="ps-3 ps-md-4 fw-semibold text-navy"><?= e($k['nama_kelas']) ?></td>
                  <td class="font-mono small"><?= e($k['tingkat']) ?></td>
                  <td class="small"><?= e($k['nama_jurusan'] ?: '-') ?></td>
                  <td class="small"><?= e($k['wali_kelas'] ?: 'Belum ditentukan') ?></td>
                  <td class="text-end tabular-nums"><?= (int) $k['jumlah_siswa'] ?></td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $k['id_kelas'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $k['id_kelas'] ?>" data-delete-label="<?= e($k['nama_kelas']) ?>">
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
