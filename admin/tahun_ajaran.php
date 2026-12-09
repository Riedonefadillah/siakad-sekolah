<?php
/**
 * Manajemen Tahun Ajaran & Semester (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_tahaj') {
        $idTahaj   = (int) ($_POST['id_tahaj'] ?? 0);
        $namaTahun = trim($_POST['nama_tahun'] ?? '');
        $tglMulai  = trim($_POST['tanggal_mulai'] ?? '');
        $tglSelesai = trim($_POST['tanggal_selesai'] ?? '');
        $autoSem   = isset($_POST['auto_semester']) && $_POST['auto_semester'] === '1';

        if ($namaTahun === '') {
            set_flash('danger', 'Nama tahun ajaran wajib diisi (contoh: 2026/2027).');
            redirect('admin/tahun_ajaran.php');
        }
        if ($tglMulai !== '' && $tglSelesai !== '' && $tglMulai > $tglSelesai) {
            set_flash('danger', 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
            redirect('admin/tahun_ajaran.php');
        }

        $mParam = $tglMulai !== '' ? $tglMulai : null;
        $sParam = $tglSelesai !== '' ? $tglSelesai : null;

        try {
            $conn->begin_transaction();

            if ($idTahaj > 0) {
                $stmt = $conn->prepare("UPDATE tahun_ajaran SET nama_tahun = ?, tanggal_mulai = ?, tanggal_selesai = ? WHERE id_tahaj = ?");
                $stmt->bind_param('sssi', $namaTahun, $mParam, $sParam, $idTahaj);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Tahun ajaran berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare("INSERT INTO tahun_ajaran (nama_tahun, tanggal_mulai, tanggal_selesai, status) VALUES (?, ?, ?, 'nonaktif')");
                $stmt->bind_param('sss', $namaTahun, $mParam, $sParam);
                $stmt->execute();
                $newTahajId = (int) $conn->insert_id;
                $stmt->close();

                if ($autoSem) {
                    $sStmt = $conn->prepare("INSERT INTO semester (id_tahaj, nama_semester, status) VALUES (?, 'Ganjil', 'nonaktif'), (?, 'Genap', 'nonaktif')");
                    $sStmt->bind_param('ii', $newTahajId, $newTahajId);
                    $sStmt->execute();
                    $sStmt->close();
                }
                set_flash('success', 'Tahun ajaran baru berhasil ditambahkan.');
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $msg = ($e instanceof mysqli_sql_exception && $e->getCode() === 1062)
                ? 'Nama tahun ajaran sudah terdaftar.'
                : $e->getMessage();
            set_flash('danger', 'Gagal menyimpan tahun ajaran: ' . $msg);
        }
        redirect('admin/tahun_ajaran.php');
    }

    if ($action === 'add_semester') {
        $idTahaj      = (int) ($_POST['id_tahaj'] ?? 0);
        $namaSemester = $_POST['nama_semester'] ?? '';

        if ($idTahaj <= 0 || !in_array($namaSemester, ['Ganjil', 'Genap'], true)) {
            set_flash('danger', 'Pilih tahun ajaran dan semester yang valid.');
            redirect('admin/tahun_ajaran.php');
        }

        try {
            $stmt = $conn->prepare("INSERT INTO semester (id_tahaj, nama_semester, status) VALUES (?, ?, 'nonaktif')");
            $stmt->bind_param('is', $idTahaj, $namaSemester);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Semester berhasil ditambahkan.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', $e->getCode() === 1062 ? 'Semester tersebut sudah ada pada tahun ajaran ini.' : 'Gagal menambah semester.');
        }
        redirect('admin/tahun_ajaran.php');
    }

    if ($action === 'activate_semester') {
        $idSemester = (int) ($_POST['id_semester'] ?? 0);
        if ($idSemester > 0) {
            try {
                $conn->begin_transaction();

                $q = $conn->prepare("SELECT id_tahaj FROM semester WHERE id_semester = ? LIMIT 1");
                $q->bind_param('i', $idSemester);
                $q->execute();
                $row = $q->get_result()->fetch_assoc();
                $q->close();

                if (!$row) {
                    throw new RuntimeException('Data semester tidak ditemukan.');
                }
                $idTahaj = (int) $row['id_tahaj'];

                $conn->query("UPDATE semester SET status = 'nonaktif'");
                $conn->query("UPDATE tahun_ajaran SET status = 'nonaktif'");

                $uSem = $conn->prepare("UPDATE semester SET status = 'aktif' WHERE id_semester = ?");
                $uSem->bind_param('i', $idSemester);
                $uSem->execute();
                $uSem->close();

                $uTah = $conn->prepare("UPDATE tahun_ajaran SET status = 'aktif' WHERE id_tahaj = ?");
                $uTah->bind_param('i', $idTahaj);
                $uTah->execute();
                $uTah->close();

                $conn->commit();
                set_flash('success', 'Periode tahun ajaran dan semester aktif berhasil diperbarui.');
            } catch (Throwable $e) {
                $conn->rollback();
                set_flash('danger', 'Gagal mengaktifkan semester: ' . $e->getMessage());
            }
        }
        redirect('admin/tahun_ajaran.php');
    }

    if ($action === 'delete') {
        $idTahaj = (int) ($_POST['id'] ?? 0);
        if ($idTahaj > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM tahun_ajaran WHERE id_tahaj = ?");
                $stmt->bind_param('i', $idTahaj);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Tahun ajaran berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                set_flash('danger', $e->getCode() === 1451 ? 'Tahun ajaran tidak dapat dihapus karena masih memiliki semester terkait.' : 'Gagal menghapus tahun ajaran.');
            }
        }
        redirect('admin/tahun_ajaran.php');
    }
}

$editId    = (int) ($_GET['edit'] ?? 0);
$editTahaj = null;
if ($editId > 0) {
    $q = $conn->prepare("SELECT * FROM tahun_ajaran WHERE id_tahaj = ? LIMIT 1");
    $q->bind_param('i', $editId);
    $q->execute();
    $editTahaj = $q->get_result()->fetch_assoc();
    $q->close();
}

$tahunList = $conn->query("SELECT * FROM tahun_ajaran ORDER BY nama_tahun DESC")->fetch_all(MYSQLI_ASSOC);

$semesterList = $conn->query(
    "SELECT s.*, t.nama_tahun
     FROM semester s
     INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     ORDER BY t.nama_tahun DESC, FIELD(s.nama_semester, 'Ganjil', 'Genap')"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle  = 'Tahun Ajaran & Semester';
$activePage = 'tahun_ajaran';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <!-- Form Tahun Ajaran -->
    <div class="surface-card p-3 p-md-4 mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editTahaj ? 'Ubah Tahun Ajaran' : 'Tambah Tahun Ajaran' ?></h2>
        <?php if ($editTahaj): ?>
          <a href="<?= e(base_url('admin/tahun_ajaran.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_tahaj">
        <input type="hidden" name="id_tahaj" value="<?= (int) ($editTahaj['id_tahaj'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Tahun Ajaran <span class="text-danger">*</span></label>
          <input type="text" name="nama_tahun" class="form-control form-control-sm font-mono" value="<?= e($editTahaj['nama_tahun'] ?? '') ?>" placeholder="2026/2027" required>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="<?= e($editTahaj['tanggal_mulai'] ?? '') ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="<?= e($editTahaj['tanggal_selesai'] ?? '') ?>">
          </div>
        </div>
        <?php if (!$editTahaj): ?>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="auto_semester" value="1" id="autoSemCheck" checked>
            <label class="form-check-label small" for="autoSemCheck">Otomatis buat semester Ganjil &amp; Genap</label>
          </div>
        <?php endif; ?>
        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editTahaj ? 'Simpan Perubahan' : 'Simpan Tahun Ajaran' ?>
        </button>
      </form>
    </div>

    <!-- Form Tambah Semester Manual -->
    <div class="surface-card p-3 p-md-4">
      <h2 class="h6 fw-bold text-navy mb-3">Tambah Semester</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_semester">
        <div class="mb-3">
          <label class="form-label small fw-medium">Tahun Ajaran</label>
          <select name="id_tahaj" class="form-select form-select-sm" required>
            <?php foreach ($tahunList as $t): ?>
              <option value="<?= (int) $t['id_tahaj'] ?>"><?= e($t['nama_tahun']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-medium">Semester</label>
          <select name="nama_semester" class="form-select form-select-sm" required>
            <option value="Ganjil">Ganjil</option>
            <option value="Genap">Genap</option>
          </select>
        </div>
        <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Tambah Semester</button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <!-- Tabel Semester & Aktivasi -->
    <div class="surface-card overflow-hidden mb-4">
      <div class="p-3 p-md-4 border-bottom">
        <h2 class="h6 fw-bold text-navy mb-1">Aktivasi Semester &amp; Tahun Ajaran</h2>
        <div class="text-muted small">Hanya satu tahun ajaran dan semester yang dapat aktif dalam satu waktu.</div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Tahun Ajaran</th>
              <th>Semester</th>
              <th>Status</th>
              <th class="text-end pe-3 pe-md-4">Pengaturan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($semesterList)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data semester.</td></tr>
            <?php else: ?>
              <?php foreach ($semesterList as $s): ?>
                <tr>
                  <td class="ps-3 ps-md-4 font-mono fw-semibold text-navy"><?= e($s['nama_tahun']) ?></td>
                  <td><?= e($s['nama_semester']) ?></td>
                  <td>
                    <span class="status-text status-<?= e($s['status']) ?>">
                      <?= $s['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                  </td>
                  <td class="text-end pe-3 pe-md-4">
                    <?php if ($s['status'] === 'aktif'): ?>
                      <span class="text-muted small">Sedang Berjalan</span>
                    <?php else: ?>
                      <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="activate_semester">
                        <input type="hidden" name="id_semester" value="<?= (int) $s['id_semester'] ?>">
                        <button type="submit" class="btn btn-sky btn-sm">Aktifkan</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Tabel Master Tahun Ajaran -->
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom">
        <h2 class="h6 fw-bold text-navy mb-0">Daftar Tahun Ajaran</h2>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Tahun Ajaran</th>
              <th>Periode</th>
              <th>Status</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tahunList as $t): ?>
              <tr>
                <td class="ps-3 ps-md-4 font-mono fw-semibold text-navy"><?= e($t['nama_tahun']) ?></td>
                <td class="small text-muted">
                  <?= e(format_tanggal($t['tanggal_mulai'])) ?> &ndash; <?= e(format_tanggal($t['tanggal_selesai'])) ?>
                </td>
                <td>
                  <span class="status-text status-<?= e($t['status']) ?>"><?= e(ucfirst($t['status'])) ?></span>
                </td>
                <td class="text-end pe-3 pe-md-4 text-nowrap">
                  <a href="?edit=<?= (int) $t['id_tahaj'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                  <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $t['id_tahaj'] ?>" data-delete-label="Tahun Ajaran <?= e($t['nama_tahun']) ?>">
                    <i class="bi bi-trash"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
