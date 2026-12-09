<?php
/**
 * Manajemen Data Siswa (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idSiswa      = (int) ($_POST['id_siswa'] ?? 0);
        $nis          = trim($_POST['nis'] ?? '');
        $nisn         = trim($_POST['nisn'] ?? '');
        $namaSiswa    = trim($_POST['nama_siswa'] ?? '');
        $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
        $tanggalLahir = trim($_POST['tanggal_lahir'] ?? '');
        $idKelas      = (int) ($_POST['id_kelas'] ?? 0);
        $noHp         = trim($_POST['no_hp'] ?? '');
        $alamat       = trim($_POST['alamat'] ?? '');
        $status       = $_POST['status'] ?? 'aktif';
        $buatAkun     = isset($_POST['buat_akun']) && $_POST['buat_akun'] === '1';
        $usernameAkun = trim($_POST['username_akun'] ?? '');
        $passwordAkun = (string) ($_POST['password_akun'] ?? '');

        if ($nis === '' || $namaSiswa === '' || !in_array($jenisKelamin, ['L', 'P'], true)) {
            set_flash('danger', 'NIS, nama siswa, dan jenis kelamin wajib diisi.');
            redirect('admin/siswa.php');
        }
        if (!in_array($status, ['aktif', 'lulus', 'keluar'], true)) {
            $status = 'aktif';
        }

        $nisnParam  = $nisn !== '' ? $nisn : null;
        $tglParam   = $tanggalLahir !== '' ? $tanggalLahir : null;
        $kelasParam = $idKelas > 0 ? $idKelas : null;
        $hpParam    = $noHp !== '' ? $noHp : null;
        $almParam   = $alamat !== '' ? $alamat : null;

        try {
            $conn->begin_transaction();

            if ($idSiswa > 0) {
                $stmt = $conn->prepare(
                    "UPDATE siswa
                     SET id_kelas = ?, nis = ?, nisn = ?, nama_siswa = ?, jenis_kelamin = ?,
                         tanggal_lahir = ?, alamat = ?, no_hp = ?, status = ?
                     WHERE id_siswa = ?"
                );
                $stmt->bind_param(
                    'issssssssi',
                    $kelasParam,
                    $nis,
                    $nisnParam,
                    $namaSiswa,
                    $jenisKelamin,
                    $tglParam,
                    $almParam,
                    $hpParam,
                    $status,
                    $idSiswa
                );
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data siswa berhasil diperbarui.');
            } else {
                $idUserParam = null;
                if ($buatAkun) {
                    if ($usernameAkun === '' || strlen($passwordAkun) < 6) {
                        throw new RuntimeException('Username dan password minimal 6 karakter wajib diisi untuk membuat akun.');
                    }
                    $hashed = password_hash($passwordAkun, PASSWORD_BCRYPT);
                    $role   = 'siswa';
                    $uStat  = 'aktif';
                    $uStmt  = $conn->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, ?, ?)");
                    $uStmt->bind_param('ssss', $usernameAkun, $hashed, $role, $uStat);
                    $uStmt->execute();
                    $idUserParam = (int) $conn->insert_id;
                    $uStmt->close();
                }

                $stmt = $conn->prepare(
                    "INSERT INTO siswa (id_user, id_kelas, nis, nisn, nama_siswa, jenis_kelamin, tanggal_lahir, alamat, no_hp, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    'iissssssss',
                    $idUserParam,
                    $kelasParam,
                    $nis,
                    $nisnParam,
                    $namaSiswa,
                    $jenisKelamin,
                    $tglParam,
                    $almParam,
                    $hpParam,
                    $status
                );
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data siswa baru berhasil ditambahkan.');
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $msg = $e->getMessage();
            if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
                $msg = 'NIS, NISN, atau username sudah terdaftar.';
            }
            set_flash('danger', 'Gagal menyimpan data siswa: ' . $msg);
        }
        redirect('admin/siswa.php');
    }

    if ($action === 'delete') {
        $idSiswa = (int) ($_POST['id'] ?? 0);
        if ($idSiswa > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM siswa WHERE id_siswa = ?");
                $stmt->bind_param('i', $idSiswa);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data siswa berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1451) {
                    set_flash('danger', 'Siswa tidak dapat dihapus karena memiliki riwayat nilai atau absensi. Ubah status menjadi Keluar/Lulus.');
                } else {
                    set_flash('danger', 'Gagal menghapus siswa: ' . $e->getMessage());
                }
            }
        }
        redirect('admin/siswa.php');
    }
}

$search      = trim($_GET['q'] ?? '');
$filterKelas = (int) ($_GET['kelas'] ?? 0);
$filterStat  = trim($_GET['status'] ?? '');
$editId      = (int) ($_GET['edit'] ?? 0);
$editSiswa   = null;

if ($editId > 0) {
    $qEdit = $conn->prepare("SELECT * FROM siswa WHERE id_siswa = ? LIMIT 1");
    $qEdit->bind_param('i', $editId);
    $qEdit->execute();
    $editSiswa = $qEdit->get_result()->fetch_assoc();
    $qEdit->close();
}

$kelasOptions = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY tingkat ASC, nama_kelas ASC")->fetch_all(MYSQLI_ASSOC);

$conditions = [];
$params     = [];
$types      = '';

if ($search !== '') {
    $conditions[] = "(s.nama_siswa LIKE ? OR s.nis LIKE ? OR s.nisn LIKE ?)";
    $like         = '%' . $search . '%';
    $params[]     = $like;
    $params[]     = $like;
    $params[]     = $like;
    $types       .= 'sss';
}
if ($filterKelas > 0) {
    $conditions[] = "s.id_kelas = ?";
    $params[]     = $filterKelas;
    $types       .= 'i';
}
if (in_array($filterStat, ['aktif', 'lulus', 'keluar'], true)) {
    $conditions[] = "s.status = ?";
    $params[]     = $filterStat;
    $types       .= 's';
}

$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$cStmt = $conn->prepare("SELECT COUNT(*) AS total FROM siswa s {$whereSql}");
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 10);

$listSql = "SELECT s.*, k.nama_kelas, u.username
            FROM siswa s
            LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
            LEFT JOIN users u ON s.id_user = u.id_user
            {$whereSql}
            ORDER BY k.nama_kelas ASC, s.nama_siswa ASC
            LIMIT ? OFFSET ?";
$lStmt = $conn->prepare($listSql);
if ($types !== '') {
    $fullTypes  = $types . 'ii';
    $fullParams = array_merge($params, [$paging['per_page'], $paging['offset']]);
    $lStmt->bind_param($fullTypes, ...$fullParams);
} else {
    $lStmt->bind_param('ii', $paging['per_page'], $paging['offset']);
}
$lStmt->execute();
$siswaList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Data Siswa';
$activePage = 'siswa';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editSiswa ? 'Ubah Data Siswa' : 'Tambah Siswa Baru' ?></h2>
        <?php if ($editSiswa): ?>
          <a href="<?= e(base_url('admin/siswa.php')) ?>" class="small text-decoration-none">Batal Edit</a>
        <?php endif; ?>
      </div>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_siswa" value="<?= (int) ($editSiswa['id_siswa'] ?? 0) ?>">

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">NIS <span class="text-danger">*</span></label>
            <input type="text" name="nis" class="form-control form-control-sm font-mono" value="<?= e($editSiswa['nis'] ?? '') ?>" required>
            <div class="invalid-feedback">NIS wajib diisi.</div>
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">NISN</label>
            <input type="text" name="nisn" class="form-control form-control-sm font-mono" value="<?= e($editSiswa['nisn'] ?? '') ?>">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="nama_siswa" class="form-control form-control-sm" value="<?= e($editSiswa['nama_siswa'] ?? '') ?>" required>
          <div class="invalid-feedback">Nama siswa wajib diisi.</div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Jenis Kelamin <span class="text-danger">*</span></label>
            <select name="jenis_kelamin" class="form-select form-select-sm" required>
              <option value="">Pilih...</option>
              <option value="L" <?= (($editSiswa['jenis_kelamin'] ?? '') === 'L') ? 'selected' : '' ?>>Laki-laki</option>
              <option value="P" <?= (($editSiswa['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>Perempuan</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" class="form-control form-control-sm" value="<?= e($editSiswa['tanggal_lahir'] ?? '') ?>">
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-7">
            <label class="form-label small fw-medium">Kelas</label>
            <select name="id_kelas" class="form-select form-select-sm">
              <option value="0">-- Belum ditentukan --</option>
              <?php foreach ($kelasOptions as $k): ?>
                <option value="<?= (int) $k['id_kelas'] ?>" <?= ((int) ($editSiswa['id_kelas'] ?? 0) === (int) $k['id_kelas']) ? 'selected' : '' ?>>
                  <?= e($k['nama_kelas']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-5">
            <label class="form-label small fw-medium">Status</label>
            <select name="status" class="form-select form-select-sm">
              <?php foreach (['aktif' => 'Aktif', 'lulus' => 'Lulus', 'keluar' => 'Keluar'] as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= (($editSiswa['status'] ?? 'aktif') === $val) ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Nomor HP</label>
          <input type="text" name="no_hp" class="form-control form-control-sm font-mono" value="<?= e($editSiswa['no_hp'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Alamat</label>
          <textarea name="alamat" rows="2" class="form-control form-control-sm"><?= e($editSiswa['alamat'] ?? '') ?></textarea>
        </div>

        <?php if (!$editSiswa): ?>
          <div class="border rounded-3 p-3 bg-light mb-3">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="buat_akun" value="1" id="buatAkunSiswaCheck">
              <label class="form-check-label small fw-semibold text-navy" for="buatAkunSiswaCheck">
                Buat akun login siswa sekaligus
              </label>
            </div>
            <div id="akunSiswaFields" class="d-none">
              <div class="mb-2">
                <label class="form-label small mb-1">Username Login</label>
                <input type="text" name="username_akun" class="form-control form-control-sm" placeholder="Contoh: siswa_baru">
              </div>
              <div>
                <label class="form-label small mb-1">Password Awal</label>
                <input type="password" name="password_akun" class="form-control form-control-sm" placeholder="Minimal 6 karakter">
              </div>
            </div>
          </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editSiswa ? 'Simpan Perubahan' : 'Simpan Siswa' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <h2 class="h6 fw-bold text-navy mb-0">Daftar Siswa</h2>
            <div class="text-muted small">Total: <span class="tabular-nums fw-medium"><?= $totalRows ?></span> siswa</div>
          </div>
        </div>
        <form method="get" class="row g-2">
          <div class="col-sm-5">
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari NIS, NISN, atau nama...">
          </div>
          <div class="col-sm-3">
            <select name="kelas" class="form-select form-select-sm">
              <option value="0">Semua Kelas</option>
              <?php foreach ($kelasOptions as $k): ?>
                <option value="<?= (int) $k['id_kelas'] ?>" <?= $filterKelas === (int) $k['id_kelas'] ? 'selected' : '' ?>>
                  <?= e($k['nama_kelas']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-2">
            <select name="status" class="form-select form-select-sm">
              <option value="">Status</option>
              <option value="aktif" <?= $filterStat === 'aktif' ? 'selected' : '' ?>>Aktif</option>
              <option value="lulus" <?= $filterStat === 'lulus' ? 'selected' : '' ?>>Lulus</option>
              <option value="keluar" <?= $filterStat === 'keluar' ? 'selected' : '' ?>>Keluar</option>
            </select>
          </div>
          <div class="col-sm-2 d-flex gap-1">
            <button type="submit" class="btn btn-outline-secondary btn-sm flex-fill">Filter</button>
            <?php if ($search !== '' || $filterKelas > 0 || $filterStat !== ''): ?>
              <a href="<?= e(base_url('admin/siswa.php')) ?>" class="btn btn-light btn-sm border" title="Reset"><i class="bi bi-x"></i></a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">NIS / NISN</th>
              <th>Nama Siswa</th>
              <th>Kelas</th>
              <th>Status</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($siswaList)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data siswa ditemukan.</td></tr>
            <?php else: ?>
              <?php foreach ($siswaList as $s): ?>
                <tr>
                  <td class="ps-3 ps-md-4">
                    <div class="font-mono small fw-semibold text-navy"><?= e($s['nis']) ?></div>
                    <div class="font-mono text-muted" style="font-size:0.75rem;"><?= e($s['nisn'] ?: '-') ?></div>
                  </td>
                  <td>
                    <div class="fw-semibold text-navy"><?= e($s['nama_siswa']) ?></div>
                    <div class="text-muted small">
                      <?= $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>
                      <?= $s['username'] ? ' &middot; @' . e($s['username']) : '' ?>
                    </div>
                  </td>
                  <td class="small fw-medium"><?= e($s['nama_kelas'] ?: 'Belum diatur') ?></td>
                  <td>
                    <span class="status-text status-<?= e($s['status']) ?>">
                      <?= e(ucfirst($s['status'])) ?>
                    </span>
                  </td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $s['id_siswa'] ?>" class="btn btn-light btn-sm border" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <button
                      type="button"
                      class="btn btn-light btn-sm border text-danger"
                      data-delete-id="<?= (int) $s['id_siswa'] ?>"
                      data-delete-label="<?= e($s['nama_siswa']) ?>"
                      title="Hapus"
                    >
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
              'q'      => $search,
              'kelas'  => $filterKelas ?: '',
              'status' => $filterStat,
          ]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const chk = document.getElementById('buatAkunSiswaCheck');
  const box = document.getElementById('akunSiswaFields');
  if (chk && box) {
    chk.addEventListener('change', function () {
      box.classList.toggle('d-none', !chk.checked);
    });
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
