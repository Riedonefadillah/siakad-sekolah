<?php
/**
 * Daftar Siswa Berdasarkan Kelas yang Diajar / Diwalikan Guru
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['guru']);
$guru        = get_logged_guru($conn, (int) $currentUser['id_user']);
$idGuru      = (int) ($guru['id_guru'] ?? 0);

// Hanya kelas yang diajar atau diwalikan oleh guru yang login
$qKelas = $conn->prepare(
    "SELECT DISTINCT k.id_kelas, k.nama_kelas, k.tingkat
     FROM kelas k
     LEFT JOIN mengajar mg ON mg.id_kelas = k.id_kelas
     WHERE mg.id_guru = ? OR k.id_guru = ?
     ORDER BY k.tingkat ASC, k.nama_kelas ASC"
);
$qKelas->bind_param('ii', $idGuru, $idGuru);
$qKelas->execute();
$kelasDiampu = $qKelas->get_result()->fetch_all(MYSQLI_ASSOC);
$qKelas->close();

$allowedKelasIds = array_map(static fn($r) => (int) $r['id_kelas'], $kelasDiampu);

$filterKelas = (int) ($_GET['kelas'] ?? ($allowedKelasIds[0] ?? 0));
if ($filterKelas > 0 && !in_array($filterKelas, $allowedKelasIds, true)) {
    set_flash('danger', 'Anda tidak memiliki izin melihat daftar siswa di kelas tersebut.');
    redirect('guru/siswa.php');
}

$search    = trim($_GET['q'] ?? '');
$siswaList = [];
$paging    = ['page' => 1, 'total_pages' => 1, 'total_rows' => 0];

if (!empty($allowedKelasIds)) {
    $conditions = ["s.status = 'aktif'"];
    $params     = [];
    $types      = '';

    if ($filterKelas > 0) {
        $conditions[] = "s.id_kelas = ?";
        $params[]     = $filterKelas;
        $types       .= 'i';
    } else {
        $placeholders = implode(',', array_fill(0, count($allowedKelasIds), '?'));
        $conditions[] = "s.id_kelas IN ({$placeholders})";
        foreach ($allowedKelasIds as $kid) {
            $params[] = $kid;
            $types   .= 'i';
        }
    }

    if ($search !== '') {
        $conditions[] = "(s.nama_siswa LIKE ? OR s.nis LIKE ? OR s.nisn LIKE ?)";
        $like         = '%' . $search . '%';
        $params[]     = $like;
        $params[]     = $like;
        $params[]     = $like;
        $types       .= 'sss';
    }

    $whereSql = 'WHERE ' . implode(' AND ', $conditions);

    $cStmt = $conn->prepare("SELECT COUNT(*) AS total FROM siswa s {$whereSql}");
    $cStmt->bind_param($types, ...$params);
    $cStmt->execute();
    $totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $cStmt->close();

    $paging = paginate_params($totalRows, 15);

    $lStmt = $conn->prepare(
        "SELECT s.*, k.nama_kelas
         FROM siswa s
         INNER JOIN kelas k ON s.id_kelas = k.id_kelas
         {$whereSql}
         ORDER BY k.nama_kelas ASC, s.nama_siswa ASC
         LIMIT ? OFFSET ?"
    );
    $fullTypes  = $types . 'ii';
    $fullParams = array_merge($params, [$paging['per_page'], $paging['offset']]);
    $lStmt->bind_param($fullTypes, ...$fullParams);
    $lStmt->execute();
    $siswaList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $lStmt->close();
}

$pageTitle  = 'Daftar Siswa Kelas Ampuan';
$activePage = 'siswa';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small fw-medium">Pilih Kelas Ampuan</label>
      <select name="kelas" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php if (empty($kelasDiampu)): ?>
          <option value="0">Belum ada kelas ampu</option>
        <?php else: ?>
          <?php foreach ($kelasDiampu as $k): ?>
            <option value="<?= (int) $k['id_kelas'] ?>" <?= $filterKelas === (int) $k['id_kelas'] ? 'selected' : '' ?>>
              <?= e($k['nama_kelas']) ?>
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label small fw-medium">Cari Siswa</label>
      <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari nama, NIS, atau NISN...">
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-navy btn-sm flex-fill">Cari</button>
      <?php if ($search !== ''): ?>
        <a href="?kelas=<?= $filterKelas ?>" class="btn btn-light btn-sm border">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="surface-card overflow-hidden">
  <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
    <h2 class="h6 fw-bold text-navy mb-0">Daftar Siswa Aktif</h2>
    <span class="small text-muted tabular-nums"><?= (int) $paging['total_rows'] ?> siswa</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th class="ps-3 ps-md-4">NIS</th>
          <th>NISN</th>
          <th>Nama Siswa</th>
          <th>L/P</th>
          <th>Kelas</th>
          <th class="pe-3 pe-md-4">Kontak</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($siswaList)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada siswa untuk kelas ini.</td></tr>
        <?php else: ?>
          <?php foreach ($siswaList as $s): ?>
            <tr>
              <td class="ps-3 ps-md-4 font-mono small fw-semibold text-navy"><?= e($s['nis']) ?></td>
              <td class="font-mono small text-muted"><?= e($s['nisn'] ?: '-') ?></td>
              <td class="fw-medium text-navy"><?= e($s['nama_siswa']) ?></td>
              <td class="small"><?= e($s['jenis_kelamin']) ?></td>
              <td class="small"><?= e($s['nama_kelas']) ?></td>
              <td class="pe-3 pe-md-4 font-mono small text-muted"><?= e($s['no_hp'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($paging['total_pages'] > 1): ?>
    <div class="p-3 border-top d-flex justify-content-between align-items-center">
      <div class="small text-muted">Halaman <?= $paging['page'] ?> dari <?= $paging['total_pages'] ?></div>
      <?= render_pagination($paging['page'], $paging['total_pages'], ['kelas' => $filterKelas, 'q' => $search]) ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
