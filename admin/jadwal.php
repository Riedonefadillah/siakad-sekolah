<?php
/**
 * Manajemen Jadwal Pelajaran (Administrator)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
require_role(['admin']);

$hariOptions = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $idJadpal   = (int) ($_POST['id_jadpal'] ?? 0);
        $idMengajar = (int) ($_POST['id_mengajar'] ?? 0);
        $hari       = $_POST['hari'] ?? '';
        $jamMulai   = trim($_POST['jam_mulai'] ?? '');
        $jamSelesai = trim($_POST['jam_selesai'] ?? '');
        $ruangan    = trim($_POST['ruangan'] ?? '');

        if ($idMengajar <= 0 || !in_array($hari, $hariOptions, true) || $jamMulai === '' || $jamSelesai === '') {
            set_flash('danger', 'Penugasan mengajar, hari, jam mulai, dan jam selesai wajib diisi.');
            redirect('admin/jadwal.php');
        }
        if ($jamMulai >= $jamSelesai) {
            set_flash('danger', 'Jam selesai harus lebih akhir daripada jam mulai.');
            redirect('admin/jadwal.php');
        }

        // Ambil info kelas, guru, semester dari mengajar untuk cek bentrok
        $qMg = $conn->prepare("SELECT id_guru, id_kelas, id_semester FROM mengajar WHERE id_mengajar = ? LIMIT 1");
        $qMg->bind_param('i', $idMengajar);
        $qMg->execute();
        $mg = $qMg->get_result()->fetch_assoc();
        $qMg->close();

        if (!$mg) {
            set_flash('danger', 'Data penugasan mengajar tidak ditemukan.');
            redirect('admin/jadwal.php');
        }

        // Cek bentrok jadwal kelas atau guru pada semester dan hari yang sama
        $chkSql = "SELECT jp.id_jadpal, k.nama_kelas, g.nama_guru
                   FROM jadwal_pelajaran jp
                   INNER JOIN mengajar m ON jp.id_mengajar = m.id_mengajar
                   INNER JOIN kelas k ON m.id_kelas = k.id_kelas
                   INNER JOIN guru g ON m.id_guru = g.id_guru
                   WHERE m.id_semester = ?
                     AND jp.hari = ?
                     AND jp.id_jadpal != ?
                     AND (? < jp.jam_selesai AND ? > jp.jam_mulai)
                     AND (m.id_kelas = ? OR m.id_guru = ?)
                   LIMIT 1";
        $cStmt = $conn->prepare($chkSql);
        $idG   = (int) $mg['id_guru'];
        $idK   = (int) $mg['id_kelas'];
        $idSem = (int) $mg['id_semester'];
        $cStmt->bind_param('isissii', $idSem, $hari, $idJadpal, $jamMulai, $jamSelesai, $idK, $idG);
        $cStmt->execute();
        $conflict = $cStmt->get_result()->fetch_assoc();
        $cStmt->close();

        if ($conflict) {
            set_flash('danger', 'Jadwal bentrok dengan jadwal kelas ' . $conflict['nama_kelas'] . ' / guru ' . $conflict['nama_guru'] . ' pada hari ' . $hari . '.');
            redirect('admin/jadwal.php');
        }

        $ruangParam = $ruangan !== '' ? $ruangan : null;

        if ($idJadpal > 0) {
            $stmt = $conn->prepare("UPDATE jadwal_pelajaran SET id_mengajar = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, ruangan = ? WHERE id_jadpal = ?");
            $stmt->bind_param('issssi', $idMengajar, $hari, $jamMulai, $jamSelesai, $ruangParam, $idJadpal);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Jadwal pelajaran berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare("INSERT INTO jadwal_pelajaran (id_mengajar, hari, jam_mulai, jam_selesai, ruangan) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('issss', $idMengajar, $hari, $jamMulai, $jamSelesai, $ruangParam);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Jadwal pelajaran baru berhasil ditambahkan.');
        }
        redirect('admin/jadwal.php');
    }

    if ($action === 'delete') {
        $idJadpal = (int) ($_POST['id'] ?? 0);
        if ($idJadpal > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM jadwal_pelajaran WHERE id_jadpal = ?");
                $stmt->bind_param('i', $idJadpal);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Jadwal pelajaran berhasil dihapus.');
            } catch (mysqli_sql_exception $e) {
                set_flash('danger', $e->getCode() === 1451 ? 'Jadwal tidak dapat dihapus karena sudah tercatat pada absensi siswa.' : 'Gagal menghapus jadwal.');
            }
        }
        redirect('admin/jadwal.php');
    }
}

$activePeriod = get_active_academic_period($conn);
$filterHari   = trim($_GET['hari'] ?? '');
$filterKelas  = (int) ($_GET['kelas'] ?? 0);
$editId       = (int) ($_GET['edit'] ?? 0);
$editRow      = null;

if ($editId > 0) {
    $q = $conn->prepare("SELECT * FROM jadwal_pelajaran WHERE id_jadpal = ? LIMIT 1");
    $q->bind_param('i', $editId);
    $q->execute();
    $editRow = $q->get_result()->fetch_assoc();
    $q->close();
}

$mengajarOptions = $conn->query(
    "SELECT mg.id_mengajar, k.nama_kelas, mp.nama_mapel, g.nama_guru, s.nama_semester, t.nama_tahun
     FROM mengajar mg
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN guru g ON mg.id_guru = g.id_guru
     INNER JOIN semester s ON mg.id_semester = s.id_semester
     INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     ORDER BY s.status = 'aktif' DESC, k.nama_kelas ASC, mp.nama_mapel ASC"
)->fetch_all(MYSQLI_ASSOC);

$kelasOptions = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY tingkat ASC, nama_kelas ASC")->fetch_all(MYSQLI_ASSOC);

$conditions = [];
$params     = [];
$types      = '';

if (in_array($filterHari, $hariOptions, true)) {
    $conditions[] = "jp.hari = ?";
    $params[]     = $filterHari;
    $types       .= 's';
}
if ($filterKelas > 0) {
    $conditions[] = "mg.id_kelas = ?";
    $params[]     = $filterKelas;
    $types       .= 'i';
}

$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$cStmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM jadwal_pelajaran jp
     INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
     {$whereSql}"
);
if ($types !== '') {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$paging = paginate_params($totalRows, 12);

$sql = "SELECT jp.*, k.nama_kelas, mp.nama_mapel, g.nama_guru, s.nama_semester, t.nama_tahun
        FROM jadwal_pelajaran jp
        INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
        INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
        INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
        INNER JOIN guru g ON mg.id_guru = g.id_guru
        INNER JOIN semester s ON mg.id_semester = s.id_semester
        INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
        {$whereSql}
        ORDER BY FIELD(jp.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jp.jam_mulai ASC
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
$jadwalList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$lStmt->close();

$pageTitle  = 'Jadwal Pelajaran';
$activePage = 'jadwal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="surface-card p-3 p-md-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold text-navy mb-0"><?= $editRow ? 'Ubah Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran' ?></h2>
        <?php if ($editRow): ?>
          <a href="<?= e(base_url('admin/jadwal.php')) ?>" class="small text-decoration-none">Batal</a>
        <?php endif; ?>
      </div>
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id_jadpal" value="<?= (int) ($editRow['id_jadpal'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-medium">Kelas &amp; Mata Pelajaran (Pengampu) <span class="text-danger">*</span></label>
          <select name="id_mengajar" class="form-select form-select-sm" required>
            <option value="">-- Pilih Penugasan Mengajar --</option>
            <?php foreach ($mengajarOptions as $opt): ?>
              <option value="<?= (int) $opt['id_mengajar'] ?>" <?= ((int) ($editRow['id_mengajar'] ?? 0) === (int) $opt['id_mengajar']) ? 'selected' : '' ?>>
                <?= e($opt['nama_kelas']) ?> &middot; <?= e($opt['nama_mapel']) ?> (<?= e($opt['nama_guru']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Hari <span class="text-danger">*</span></label>
          <select name="hari" class="form-select form-select-sm" required>
            <?php foreach ($hariOptions as $h): ?>
              <option value="<?= $h ?>" <?= (($editRow['hari'] ?? '') === $h) ? 'selected' : '' ?>><?= $h ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-medium">Jam Mulai <span class="text-danger">*</span></label>
            <input type="time" name="jam_mulai" class="form-control form-control-sm font-mono" value="<?= e(isset($editRow['jam_mulai']) ? substr($editRow['jam_mulai'], 0, 5) : '07:00') ?>" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-medium">Jam Selesai <span class="text-danger">*</span></label>
            <input type="time" name="jam_selesai" class="form-control form-control-sm font-mono" value="<?= e(isset($editRow['jam_selesai']) ? substr($editRow['jam_selesai'], 0, 5) : '08:30') ?>" required>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-medium">Ruangan</label>
          <input type="text" name="ruangan" class="form-control form-control-sm" value="<?= e($editRow['ruangan'] ?? '') ?>" placeholder="Contoh: Ruang 101 / Lab RPL">
        </div>

        <button type="submit" class="btn btn-navy btn-sm w-100">
          <i class="bi bi-check2-circle me-1"></i><?= $editRow ? 'Simpan Perubahan' : 'Simpan Jadwal' ?>
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="surface-card overflow-hidden">
      <div class="p-3 p-md-4 border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h2 class="h6 fw-bold text-navy mb-0">Daftar Jadwal Pelajaran</h2>
        </div>
        <form method="get" class="row g-2">
          <div class="col-sm-4">
            <select name="hari" class="form-select form-select-sm">
              <option value="">Semua Hari</option>
              <?php foreach ($hariOptions as $h): ?>
                <option value="<?= $h ?>" <?= $filterHari === $h ? 'selected' : '' ?>><?= $h ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-5">
            <select name="kelas" class="form-select form-select-sm">
              <option value="0">Semua Kelas</option>
              <?php foreach ($kelasOptions as $k): ?>
                <option value="<?= (int) $k['id_kelas'] ?>" <?= $filterKelas === (int) $k['id_kelas'] ? 'selected' : '' ?>>
                  <?= e($k['nama_kelas']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-3 d-flex gap-1">
            <button type="submit" class="btn btn-outline-secondary btn-sm flex-fill">Filter</button>
            <?php if ($filterHari !== '' || $filterKelas > 0): ?>
              <a href="<?= e(base_url('admin/jadwal.php')) ?>" class="btn btn-light btn-sm border">Reset</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th class="ps-3 ps-md-4">Hari &amp; Jam</th>
              <th>Kelas</th>
              <th>Mata Pelajaran &amp; Guru</th>
              <th>Ruangan</th>
              <th class="text-end pe-3 pe-md-4">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($jadwalList)): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal pelajaran.</td></tr>
            <?php else: ?>
              <?php foreach ($jadwalList as $j): ?>
                <tr>
                  <td class="ps-3 ps-md-4">
                    <div class="fw-semibold text-navy"><?= e($j['hari']) ?></div>
                    <div class="font-mono small text-muted"><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></div>
                  </td>
                  <td class="fw-medium small"><?= e($j['nama_kelas']) ?></td>
                  <td>
                    <div class="fw-medium text-navy"><?= e($j['nama_mapel']) ?></div>
                    <div class="small text-muted"><?= e($j['nama_guru']) ?></div>
                  </td>
                  <td class="small"><?= e($j['ruangan'] ?: '-') ?></td>
                  <td class="text-end pe-3 pe-md-4 text-nowrap">
                    <a href="?edit=<?= (int) $j['id_jadpal'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-light btn-sm border text-danger" data-delete-id="<?= (int) $j['id_jadpal'] ?>" data-delete-label="Jadwal <?= e($j['nama_mapel'] . ' (' . $j['hari'] . ')') ?>">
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
              'hari'  => $filterHari,
              'kelas' => $filterKelas ?: '',
          ]) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
