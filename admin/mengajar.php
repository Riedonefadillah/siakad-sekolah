<?php
/**
 * Pengaturan Guru Pengampu Mata Pelajaran (Tabel mengajar)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idMengajar = (int) ($_POST['id_mengajar'] ?? 0);
        $idGuru     = (int) ($_POST['id_guru'] ?? 0);
        $idMapel    = (int) ($_POST['id_mapel'] ?? 0);
        $idKelas    = (int) ($_POST['id_kelas'] ?? 0);
        $idSemester = (int) ($_POST['id_semester'] ?? 0);

        if ($idGuru <= 0 || $idMapel <= 0 || $idKelas <= 0 || $idSemester <= 0) {
            set_flash('danger', 'Guru, mata pelajaran, kelas, dan semester wajib dipilih.');
            redirect('admin/mengajar.php');
        }

        try {
            if ($idMengajar > 0) {
                $stmt = $conn->prepare("UPDATE mengajar SET id_guru = ?, id_mapel = ?, id_kelas = ?, id_semester = ? WHERE id_mengajar = ?");
                $stmt->bind_param('iiiii', $idGuru, $idMapel, $idKelas, $idSemester, $idMengajar);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Penugasan guru pengampu berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare("INSERT INTO mengajar (id_guru, id_mapel, id_kelas, id_semester) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('iiii', $idGuru, $idMapel, $idKelas, $idSemester);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Guru pengampu berhasil ditetapkan.');
            }
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', $e->getCode() === 1062 ? 'Kombinasi guru, mapel, kelas, dan semester tersebut sudah ada.' : 'Gagal menyimpan penugasan.');
        }
        redirect('admin/mengajar.php');
    }

    if ($action === 'delete') {
        $idMengajar = (int) ($_POST['id'] ?? 0);
        if ($idMengajar > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM mengajar WHERE id_mengajar = ?");
                $stmt->bind_param('i', $idMengajar);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Penugasan pengampu berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                set_flash('danger', $e->getCode() === 1451 ? 'Penugasan ini sudah memiliki nilai siswa sehingga tidak dapat dihapus.' : 'Gagal menghapus penugasan.');
            }
        }
        redirect('admin/mengajar.php');
    }
}

$activePeriod = get_active_academic_period($conn);
$filterSem    = isset($_GET['semester']) ? (int) $_GET['semester'] : (int) $activePeriod['id_semester'];
$filterKelas  = (int) ($_GET['kelas'] ?? 0);
$search       = trim($_GET['q'] ?? '');
$editId       = (int) ($_GET['edit'] ?? 0);
$editRow      = null;

if ($editId > 0) {
    $q = $conn->prepare("SELECT * FROM mengajar WHERE id_mengajar = ? LIMIT 1");
    $q->bind_param('i', $editId);
    $q->execute();
    $editRow = $q->get_result()->fetch_assoc();
    $q->close();
}

$guruList     = $conn->query("SELECT id_guru, nama_guru, nip FROM guru ORDER BY nama_guru ASC")->fetch_all(MYSQLI_ASSOC);
$mapelList    = $conn->query("SELECT id_mapel, kode_mapel, nama_mapel FROM mata_pelajaran ORDER BY nama_mapel ASC")->fetch_all(MYSQLI_ASSOC);
$kelasList    = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY tingkat ASC, nama_kelas ASC")->fetch_all(MYSQLI_ASSOC);
$semesterList = $conn->query(
    "SELECT s.id_semester, s.nama_semester, s.status, t.nama_tahun
     FROM semester s INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     ORDER BY t.nama_tahun DESC, FIELD(s.nama_semester, 'Ganjil', 'Genap')"
)->fetch_all(MYSQLI_ASSOC);

$conditions = [];
$params     = [];
$types      = '';

if ($filterSem > 0) {
    $conditions[] = "mg.id_semester = ?";
    $params[]     = $filterSem;
    $types       .= 'i';
}
if ($filterKelas > 0) {
    $conditions[] = "mg.id_kelas = ?";
    $params[]     = $filterKelas;
    $types       .= 'i';
}
if ($search !== '') {
    $conditions[] = "(g.nama_guru LIKE ? OR mp.nama_mapel LIKE ? OR k.nama_kelas LIKE ?)";
    $like         = '%' . $search . '%';
    $params[]     = $like;
    $params[]     = $like;
    $params[]     = $like;
    $types       .= 'sss';
}

$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$cStmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM mengajar mg
     INNER JOIN guru g ON mg.id_guru = g.id_guru
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     {$whereSql}"
);
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 10);

$sql = "SELECT mg.*, g.nama_guru, mp.kode_mapel, mp.nama_mapel, k.nama_kelas,
               s.nama_semester, t.nama_tahun
        FROM mengajar mg
        INNER JOIN guru g ON mg.id_guru = g.id_guru
        INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
        INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
        INNER JOIN semester s ON mg.id_semester = s.id_semester
        INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
        {$whereSql}
        ORDER BY k.nama_kelas ASC, mp.nama_mapel ASC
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
$mengajarList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Guru Pengampu Mata Pelajaran';
$activePage = 'mengajar';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editRow ? 'Ubah Guru Pengampu' : 'Tetapkan Guru Pengampu' ?></h2>
        <?php if ($editRow): ?>
          <a href="<?= e(base_url('admin/mengajar.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_mengajar" value="<?= (int) ($editRow['id_mengajar'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Semester / Tahun Ajaran <span class="text-danger">*</span></label>
          <select name="id_semester" class="form-select form-select-sm" required>
            <?php foreach ($semesterList as $sem): ?>
              <?php $selSem = (int) ($editRow['id_semester'] ?? $activePeriod['id_semester']); ?>
              <option value="<?= (int) $sem['id_semester'] ?>" <?= $selSem === (int) $sem['id_semester'] ? 'selected' : '' ?>>
                <?= e($sem['nama_tahun']) ?> - <?= e($sem['nama_semester']) ?> <?= $sem['status'] === 'aktif' ? '(Aktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Guru Pengampu <span class="text-danger">*</span></label>
          <select name="id_guru" class="form-select form-select-sm" required>
            <option value="">-- Pilih Guru --</option>
            <?php foreach ($guruList as $g): ?>
              <option value="<?= (int) $g['id_guru'] ?>" <?= ((int) ($editRow['id_guru'] ?? 0) === (int) $g['id_guru']) ? 'selected' : '' ?>>
                <?= e($g['nama_guru']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Mata Pelajaran <span class="text-danger">*</span></label>
          <select name="id_mapel" class="form-select form-select-sm" required>
            <option value="">-- Pilih Mata Pelajaran --</option>
            <?php foreach ($mapelList as $m): ?>
              <option value="<?= (int) $m['id_mapel'] ?>" <?= ((int) ($editRow['id_mapel'] ?? 0) === (int) $m['id_mapel']) ? 'selected' : '' ?>>
                <?= e($m['kode_mapel']) ?> - <?= e($m['nama_mapel']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Kelas <span class="text-danger">*</span></label>
          <select name="id_kelas" class="form-select form-select-sm" required>
            <option value="">-- Pilih Kelas --</option>
            <?php foreach ($kelasList as $k): ?>
              <option value="<?= (int) $k['id_kelas'] ?>" <?= ((int) ($editRow['id_kelas'] ?? 0) === (int) $k['id_kelas']) ? 'selected' : '' ?>>
                <?= e($k['nama_kelas']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editRow ? 'Simpan Perubahan' : 'Simpan Penugasan' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom">
        <h2 class="h6 fw-bold text-navy mb-3">Daftar Guru Pengampu</h2>
        <form method="get" class="row g-2">
          <div class="col-sm-4">
            <select name="semester" class="form-select form-select-sm">
              <option value="0">Semua Semester</option>
              <?php foreach ($semesterList as $sem): ?>
                <option value="<?= (int) $sem['id_semester'] ?>" <?= $filterSem === (int) $sem['id_semester'] ? 'selected' : '' ?>>
                  <?= e($sem['nama_tahun']) ?> (<?= e($sem['nama_semester']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-3">
            <select name="kelas" class="form-select form-select-sm">
              <option value="0">Semua Kelas</option>
              <?php foreach ($kelasList as $k): ?>
                <option value="<?= (int) $k['id_kelas'] ?>" <?= $filterKelas === (int) $k['id_kelas'] ? 'selected' : '' ?>>
                  <?= e($k['nama_kelas']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-3">
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari guru/mapel...">
          </div>
          <div class="col-sm-2 d-flex gap-1">
            <button type="submit" class="btn btn-outline-secondary btn-sm flex-fill">Filter</button>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Kelas</th>
              <th>Mata Pelajaran</th>
              <th>Guru Pengampu</th>
              <th>Periode</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($mengajarList)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data guru pengampu pada filter ini.</td></tr>
            <?php else: ?>
              <?php foreach ($mengajarList as $row): ?>
                <tr>
                  <td class="ps-3 ps-md-4 fw-semibold text-navy"><?= e($row['nama_kelas']) ?></td>
                  <td>
                    <div class="fw-medium"><?= e($row['nama_mapel']) ?></div>
                    <div class="text-muted font-mono" style="font-size:0.75rem;"><?= e($row['kode_mapel']) ?></div>
                  </td>
                  <td class="small"><?= e($row['nama_guru']) ?></td>
                  <td class="small text-muted"><?= e($row['nama_tahun']) ?> &middot; <?= e($row['nama_semester']) ?></td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $row['id_mengajar'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $row['id_mengajar'] ?>" data-delete-label="<?= e($row['nama_mapel'] . ' - ' . $row['nama_kelas']) ?>">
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
          <?= render_pagination($paging['page'], $paging['total_pages'], [
              'semester' => $filterSem,
              'kelas'    => $filterKelas ?: '',
              'q'        => $search,
          ]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
