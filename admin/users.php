<?php
/**
 * Manajemen Akun Pengguna & Hak Akses (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idUser    = (int) ($_POST['id_user'] ?? 0);
        $username  = trim($_POST['username'] ?? '');
        $role      = $_POST['role'] ?? '';
        $status    = $_POST['status'] ?? 'aktif';
        $password  = (string) ($_POST['password'] ?? '');
        $linkGuru  = (int) ($_POST['link_id_guru'] ?? 0);
        $linkSiswa = (int) ($_POST['link_id_siswa'] ?? 0);

        if ($username === '' || !in_array($role, ['admin', 'guru', 'siswa'], true)) {
            set_flash('danger', 'Username dan role pengguna wajib valid.');
            redirect('admin/users.php');
        }
        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = 'aktif';
        }
        if ($idUser === (int) $currentUser['id_user'] && $status === 'nonaktif') {
            set_flash('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            redirect('admin/users.php');
        }
        if ($idUser === 0 && strlen($password) < 6) {
            set_flash('danger', 'Password minimal 6 karakter wajib diisi untuk akun baru.');
            redirect('admin/users.php');
        }

        try {
            $conn->begin_transaction();

            if ($idUser > 0) {
                if ($password !== '') {
                    if (strlen($password) < 6) {
                        throw new RuntimeException('Password baru minimal 6 karakter.');
                    }
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ?, status = ? WHERE id_user = ?");
                    $stmt->bind_param('ssssi', $username, $hash, $role, $status, $idUser);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, role = ?, status = ? WHERE id_user = ?");
                    $stmt->bind_param('sssi', $username, $role, $status, $idUser);
                }
                $stmt->execute();
                $stmt->close();
                $targetUserId = $idUser;
                set_flash('success', 'Data akun pengguna berhasil diperbarui.');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('ssss', $username, $hash, $role, $status);
                $stmt->execute();
                $targetUserId = (int) $conn->insert_id;
                $stmt->close();
                set_flash('success', 'Akun pengguna baru berhasil dibuat.');
            }

            if ($role === 'guru' && $linkGuru > 0) {
                $uG = $conn->prepare("UPDATE guru SET id_user = ? WHERE id_guru = ?");
                $uG->bind_param('ii', $targetUserId, $linkGuru);
                $uG->execute();
                $uG->close();
            }
            if ($role === 'siswa' && $linkSiswa > 0) {
                $uS = $conn->prepare("UPDATE siswa SET id_user = ? WHERE id_siswa = ?");
                $uS->bind_param('ii', $targetUserId, $linkSiswa);
                $uS->execute();
                $uS->close();
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $msg = ($e instanceof mysqli_sql_exception && $e->getCode() === 1062)
                ? 'Username sudah digunakan atau profil sudah terhubung dengan akun lain.'
                : $e->getMessage();
            set_flash('danger', 'Gagal menyimpan akun: ' . $msg);
        }
        redirect('admin/users.php');
    }

    if ($action === 'delete') {
        $idUser = (int) ($_POST['id'] ?? 0);
        if ($idUser === (int) $currentUser['id_user']) {
            set_flash('danger', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
            redirect('admin/users.php');
        }
        if ($idUser > 0) {
            try {
                $conn->begin_transaction();
                $u1 = $conn->prepare("UPDATE guru SET id_user = NULL WHERE id_user = ?");
                $u1->bind_param('i', $idUser);
                $u1->execute();
                $u1->close();

                $stmt = $conn->prepare("DELETE FROM users WHERE id_user = ?");
                $stmt->bind_param('i', $idUser);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
                set_flash('success', 'Akun pengguna berhasil dihapus.');
            } catch (Throwable $e) {
                $conn->rollback();
                set_flash('danger', 'Gagal menghapus akun: ' . $e->getMessage());
            }
        }
        redirect('admin/users.php');
    }
}

$search     = trim($_GET['q'] ?? '');
$filterRole = trim($_GET['role'] ?? '');
$editId     = (int) ($_GET['edit'] ?? 0);
$editUser   = null;

if ($editId > 0) {
    $q = $conn->prepare("SELECT id_user, username, role, status FROM users WHERE id_user = ? LIMIT 1");
    $q->bind_param('i', $editId);
    $q->execute();
    $editUser = $q->get_result()->fetch_assoc();
    $q->close();
}

$unlinkedGuru  = $conn->query("SELECT id_guru, nama_guru, nip FROM guru WHERE id_user IS NULL ORDER BY nama_guru ASC")->fetch_all(MYSQLI_ASSOC);
$unlinkedSiswa = $conn->query("SELECT id_siswa, nama_siswa, nis FROM siswa WHERE id_user IS NULL ORDER BY nama_siswa ASC")->fetch_all(MYSQLI_ASSOC);

$conditions = [];
$params     = [];
$types      = '';
if ($search !== '') {
    $conditions[] = "(u.username LIKE ? OR g.nama_guru LIKE ? OR s.nama_siswa LIKE ?)";
    $like         = '%' . $search . '%';
    $params[]     = $like;
    $params[]     = $like;
    $params[]     = $like;
    $types       .= 'sss';
}
if (in_array($filterRole, ['admin', 'guru', 'siswa'], true)) {
    $conditions[] = "u.role = ?";
    $params[]     = $filterRole;
    $types       .= 's';
}
$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$cStmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM users u
     LEFT JOIN guru g ON g.id_user = u.id_user
     LEFT JOIN siswa s ON s.id_user = u.id_user
     {$whereSql}"
);
if ($types !== '') { $cStmt->bind_param($types, ...$params); }
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 10);

$sql = "SELECT u.id_user, u.username, u.role, u.status, u.created_at,
               g.nama_guru, s.nama_siswa
        FROM users u
        LEFT JOIN guru g ON g.id_user = u.id_user
        LEFT JOIN siswa s ON s.id_user = u.id_user
        {$whereSql}
        ORDER BY FIELD(u.role, 'admin', 'guru', 'siswa'), u.username ASC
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
$usersList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Manajemen Akun Pengguna';
$activePage = 'users';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editUser ? 'Ubah Akun Pengguna' : 'Buat Akun Baru' ?></h2>
        <?php if ($editUser): ?>
          <a href="<?= e(base_url('admin/users.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_user" value="<?= (int) ($editUser['id_user'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Username <span class="text-danger">*</span></label>
          <input type="text" name="username" class="form-control form-control-sm" value="<?= e($editUser['username'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">
            Password <?= $editUser ? '<span class="text-muted">(Kosongkan jika tidak diubah)</span>' : '<span class="text-danger">*</span>' ?>
          </label>
          <input type="password" name="password" class="form-control form-control-sm" <?= $editUser ? '' : 'required minlength="6"' ?> placeholder="Minimal 6 karakter">
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Hak Akses (Role)</label>
            <select name="role" id="userRoleSelect" class="form-select form-select-sm" required>
              <?php foreach (['admin' => 'Admin', 'guru' => 'Guru', 'siswa' => 'Siswa'] as $rVal => $rLbl): ?>
                <option value="<?= $rVal ?>" <?= (($editUser['role'] ?? 'siswa') === $rVal) ? 'selected' : '' ?>><?= $rLbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Status Akun</label>
            <select name="status" class="form-select form-select-sm">
              <option value="aktif" <?= (($editUser['status'] ?? 'aktif') === 'aktif') ? 'selected' : '' ?>>Aktif</option>
              <option value="nonaktif" <?= (($editUser['status'] ?? '') === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>

        <div class="mb-3 d-none" id="linkGuruWrap">
          <label class="form-label small fw-medium">Hubungkan ke Profil Guru (Opsional)</label>
          <select name="link_id_guru" class="form-select form-select-sm">
            <option value="0">-- Tidak diubah --</option>
            <?php foreach ($unlinkedGuru as $ug): ?>
              <option value="<?= (int) $ug['id_guru'] ?>"><?= e($ug['nama_guru']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3 d-none" id="linkSiswaWrap">
          <label class="form-label small fw-medium">Hubungkan ke Profil Siswa (Opsional)</label>
          <select name="link_id_siswa" class="form-select form-select-sm">
            <option value="0">-- Tidak diubah --</option>
            <?php foreach ($unlinkedSiswa as $us): ?>
              <option value="<?= (int) $us['id_siswa'] ?>"><?= e($us['nis']) ?> - <?= e($us['nama_siswa']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editUser ? 'Simpan Perubahan' : 'Buat Akun' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h2 class="h6 fw-bold text-navy mb-0">Daftar Akun Pengguna</h2>
        </div>
        <form method="get" class="row g-2">
          <div class="col-sm-6">
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari username atau nama...">
          </div>
          <div class="col-sm-3">
            <select name="role" class="form-select form-select-sm">
              <option value="">Semua Role</option>
              <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
              <option value="guru" <?= $filterRole === 'guru' ? 'selected' : '' ?>>Guru</option>
              <option value="siswa" <?= $filterRole === 'siswa' ? 'selected' : '' ?>>Siswa</option>
            </select>
          </div>
          <div class="col-sm-3 d-flex gap-1">
            <button type="submit" class="btn btn-outline-secondary btn-sm flex-fill">Filter</button>
            <?php if ($search !== '' || $filterRole !== ''): ?>
              <a href="<?= e(base_url('admin/users.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Username</th>
              <th>Role</th>
              <th>Profil Terhubung</th>
              <th>Status</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($usersList)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada akun pengguna.</td></tr>
            <?php else: ?>
              <?php foreach ($usersList as $u): ?>
                <tr>
                  <td class="ps-3 ps-md-4 font-mono fw-semibold text-navy">@<?= e($u['username']) ?></td>
                  <td class="small fw-medium"><?= e(ucfirst($u['role'])) ?></td>
                  <td class="small">
                    <?php
                      if ($u['role'] === 'admin') {
                          echo 'Administrator Sistem';
                      } elseif ($u['nama_guru']) {
                          echo e($u['nama_guru']);
                      } elseif ($u['nama_siswa']) {
                          echo e($u['nama_siswa']);
                      } else {
                          echo '<span class="text-muted">Belum terhubung</span>';
                      }
                    ?>
                  </td>
                  <td>
                    <span class="status-text status-<?= e($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span>
                  </td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $u['id_user'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                    <?php if ((int) $u['id_user'] !== (int) $currentUser['id_user']): ?>
                      <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $u['id_user'] ?>" data-delete-label="@<?= e($u['username']) ?>">
                        <i class="bi bi-trash"></i>
                      </button>
                    <?php endif; ?>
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
          <?= render_pagination($paging['page'], $paging['total_pages'], ['q' => $search, 'role' => $filterRole]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const roleSelect = document.getElementById('userRoleSelect');
  const guruWrap = document.getElementById('linkGuruWrap');
  const siswaWrap = document.getElementById('linkSiswaWrap');

  function syncRoleLink() {
    if (!roleSelect || !guruWrap || !siswaWrap) return;
    guruWrap.classList.toggle('d-none', roleSelect.value !== 'guru');
    siswaWrap.classList.toggle('d-none', roleSelect.value !== 'siswa');
  }

  if (roleSelect) {
    roleSelect.addEventListener('change', syncRoleLink);
    syncRoleLink();
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
