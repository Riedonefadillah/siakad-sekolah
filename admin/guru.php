<?php
/**
 * Manajemen Data Guru (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idGuru       = (int) ($_POST['id_guru'] ?? 0);
        $nip          = trim($_POST['nip'] ?? '');
        $namaGuru     = trim($_POST['nama_guru'] ?? '');
        $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
        $email        = trim($_POST['email'] ?? '');
        $noHp         = trim($_POST['no_hp'] ?? '');
        $alamat       = trim($_POST['alamat'] ?? '');
        $buatAkun     = isset($_POST['buat_akun']) && $_POST['buat_akun'] === '1';
        $usernameAkun = trim($_POST['username_akun'] ?? '');
        $passwordAkun = (string) ($_POST['password_akun'] ?? '');

        if ($namaGuru === '' || !in_array($jenisKelamin, ['L', 'P'], true)) {
            set_flash('danger', 'Nama guru dan jenis kelamin wajib diisi.');
            redirect('admin/guru.php');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Format alamat email tidak valid.');
            redirect('admin/guru.php');
        }

        $nipParam   = $nip !== '' ? $nip : null;
        $emailParam = $email !== '' ? $email : null;
        $hpParam    = $noHp !== '' ? $noHp : null;
        $almParam   = $alamat !== '' ? $alamat : null;

        try {
            $conn->begin_transaction();

            if ($idGuru > 0) {
                $stmt = $conn->prepare(
                    "UPDATE guru SET nip = ?, nama_guru = ?, jenis_kelamin = ?, email = ?, no_hp = ?, alamat = ?
                     WHERE id_guru = ?"
                );
                $stmt->bind_param('ssssssi', $nipParam, $namaGuru, $jenisKelamin, $emailParam, $hpParam, $almParam, $idGuru);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data guru berhasil diperbarui.');
            } else {
                $idUserParam = null;
                if ($buatAkun) {
                    if ($usernameAkun === '' || strlen($passwordAkun) < 6) {
                        throw new RuntimeException('Username dan password minimal 6 karakter wajib diisi untuk membuat akun.');
                    }
                    $hashed = password_hash($passwordAkun, PASSWORD_BCRYPT);
                    $role   = 'guru';
                    $status = 'aktif';
                    $uStmt  = $conn->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, ?, ?)");
                    $uStmt->bind_param('ssss', $usernameAkun, $hashed, $role, $status);
                    $uStmt->execute();
                    $idUserParam = (int) $conn->insert_id;
                    $uStmt->close();
                }

                $stmt = $conn->prepare(
                    "INSERT INTO guru (id_user, nip, nama_guru, jenis_kelamin, email, no_hp, alamat)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('issssss', $idUserParam, $nipParam, $namaGuru, $jenisKelamin, $emailParam, $hpParam, $almParam);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data guru baru berhasil ditambahkan.');
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $msg = $e->getMessage();
            if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
                $msg = 'NIP atau username sudah terdaftar di sistem.';
            }
            set_flash('danger', 'Gagal menyimpan data guru: ' . $msg);
        }
        redirect('admin/guru.php');
    }

    if ($action === 'delete') {
        $idGuru = (int) ($_POST['id'] ?? 0);
        if ($idGuru > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM guru WHERE id_guru = ?");
                $stmt->bind_param('i', $idGuru);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Data guru berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() === 1451) {
                    set_flash('danger', 'Guru tidak dapat dihapus karena masih tercatat mengampu mata pelajaran.');
                } else {
                    set_flash('danger', 'Gagal menghapus guru: ' . $e->getMessage());
                }
            }
        }
        redirect('admin/guru.php');
    }
}

$search    = trim($_GET['q'] ?? '');
$editId    = (int) ($_GET['edit'] ?? 0);
$editGuru  = null;

if ($editId > 0) {
    $qEdit = $conn->prepare("SELECT * FROM guru WHERE id_guru = ? LIMIT 1");
    $qEdit->bind_param('i', $editId);
    $qEdit->execute();
    $editGuru = $qEdit->get_result()->fetch_assoc();
    $qEdit->close();
}

$whereSql = '';
$params   = [];
$types    = '';

if ($search !== '') {
    $whereSql = "WHERE g.nama_guru LIKE ? OR g.nip LIKE ? OR g.email LIKE ?";
    $like     = '%' . $search . '%';
    $params   = [$like, $like, $like];
    $types    = 'sss';
}

$countSql = "SELECT COUNT(*) AS total FROM guru g {$whereSql}";
$cStmt    = $conn->prepare($countSql);
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 10);

$listSql = "SELECT g.*, u.username, u.status AS user_status
            FROM guru g
            LEFT JOIN users u ON g.id_user = u.id_user
            {$whereSql}
            ORDER BY g.nama_guru ASC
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
$guruList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Data Guru';
$activePage = 'guru';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <!-- Form Tambah / Edit Guru -->
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editGuru ? 'Ubah Data Guru' : 'Tambah Guru Baru' ?></h2>
        <?php if ($editGuru): ?>
          <a href="<?= e(base_url('admin/guru.php')) ?>" class="small text-decoration-none">Batal Edit</a>
        <?php endif; ?>
      </div>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_guru" value="<?= (int) ($editGuru['id_guru'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">NIP</label>
          <input type="text" name="nip" class="form-control form-control-sm font-mono" value="<?= e($editGuru['nip'] ?? '') ?>" placeholder="Contoh: 198403122010011001">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
          <input type="text" name="nama_guru" class="form-control form-control-sm" value="<?= e($editGuru['nama_guru'] ?? '') ?>" required>
          <div class="invalid-feedback">Nama guru wajib diisi.</div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Jenis Kelamin <span class="text-danger">*</span></label>
          <select name="jenis_kelamin" class="form-select form-select-sm" required>
            <option value="">Pilih...</option>
            <option value="L" <?= (($editGuru['jenis_kelamin'] ?? '') === 'L') ? 'selected' : '' ?>>Laki-laki</option>
            <option value="P" <?= (($editGuru['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>Perempuan</option>
          </select>
          <div class="invalid-feedback">Pilih jenis kelamin.</div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Email</label>
          <input type="email" name="email" class="form-control form-control-sm" value="<?= e($editGuru['email'] ?? '') ?>" placeholder="nama@sekolah.sch.id">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Nomor HP</label>
          <input type="text" name="no_hp" class="form-control form-control-sm font-mono" value="<?= e($editGuru['no_hp'] ?? '') ?>" placeholder="0812xxxxxxxx">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Alamat</label>
          <textarea name="alamat" rows="2" class="form-control form-control-sm"><?= e($editGuru['alamat'] ?? '') ?></textarea>
        </div>

        <?php if (!$editGuru): ?>
          <div class="border rounded-3 p-3 bg-light mb-3">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="buat_akun" value="1" id="buatAkunGuruCheck">
              <label class="form-check-label small fw-semibold text-navy" for="buatAkunGuruCheck">
                Buat akun login guru sekaligus
              </label>
            </div>
            <div id="akunGuruFields" class="d-none">
              <div class="mb-2">
                <label class="form-label small mb-1">Username Login</label>
                <input type="text" name="username_akun" class="form-control form-control-sm" placeholder="Contoh: guru_baru">
              </div>
              <div>
                <label class="form-label small mb-1">Password Awal</label>
                <input type="password" name="password_akun" class="form-control form-control-sm" placeholder="Minimal 6 karakter">
              </div>
            </div>
          </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editGuru ? 'Simpan Perubahan' : 'Simpan Guru' ?>
        </button>
      </form>
    </div>
  </div>

  <!-- Tabel Data Guru -->
  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h2 class="h6 fw-bold text-navy mb-0">Daftar Guru</h2>
          <div class="text-muted small">Total: <span class="tabular-nums fw-medium"><?= $totalRows ?></span> guru</div>
        </div>
        <form method="get" class="d-flex gap-2">
          <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari NIP, nama, atau email...">
          <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
          <?php if ($search !== ''): ?>
            <a href="<?= e(base_url('admin/guru.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">NIP</th>
              <th>Nama Guru</th>
              <th>Kontak</th>
              <th>Akun Login</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($guruList)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data guru ditemukan.</td></tr>
            <?php else: ?>
              <?php foreach ($guruList as $g): ?>
                <tr>
                  <td class="ps-3 ps-md-4 font-mono small"><?= e($g['nip'] ?: '-') ?></td>
                  <td>
                    <div class="fw-semibold text-navy"><?= e($g['nama_guru']) ?></div>
                    <div class="text-muted small"><?= $g['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
                  </td>
                  <td class="small">
                    <div><?= e($g['email'] ?: '-') ?></div>
                    <div class="text-muted font-mono"><?= e($g['no_hp'] ?: '-') ?></div>
                  </td>
                  <td class="small">
                    <?php if ($g['username']): ?>
                      <span class="font-mono text-navy">@<?= e($g['username']) ?></span>
                    <?php else: ?>
                      <span class="text-muted">Belum terhubung</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $g['id_guru'] ?>" class="btn btn-light btn-sm border" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <button
                      type="button"
                      class="btn btn-light btn-sm border text-danger"
                      data-delete-id="<?= (int) $g['id_guru'] ?>"
                      data-delete-label="<?= e($g['nama_guru']) ?>"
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
          <?= render_pagination($paging['page'], $paging['total_pages'], ['q' => $search]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const chk = document.getElementById('buatAkunGuruCheck');
  const box = document.getElementById('akunGuruFields');
  if (chk && box) {
    chk.addEventListener('change', function () {
      box.classList.toggle('d-none', !chk.checked);
    });
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
