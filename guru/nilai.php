<?php
/**
 * Kelola Nilai Siswa (Guru Pengampu)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['guru']);
$guru        = get_logged_guru($conn, (int) $currentUser['id_user']);
$idGuru      = (int) ($guru['id_guru'] ?? 0);

$jenisOptions = ['Tugas', 'UH', 'UTS', 'UAS', 'Praktik'];

// Ambil daftar penugasan mengajar milik guru ini
$qAmpu = $conn->prepare(
    "SELECT mg.id_mengajar, mg.id_kelas, k.nama_kelas, mp.nama_mapel, mp.kode_mapel, s.nama_semester, t.nama_tahun
     FROM mengajar mg
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN semester s ON mg.id_semester = s.id_semester
     INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     WHERE mg.id_guru = ?
     ORDER BY s.status = 'aktif' DESC, k.nama_kelas ASC, mp.nama_mapel ASC"
);
$qAmpu->bind_param('i', $idGuru);
$qAmpu->execute();
$ampuList = $qAmpu->get_result()->fetch_all(MYSQLI_ASSOC);
$qAmpu->close();

$ampuMap = [];
foreach ($ampuList as $a) {
    $ampuMap[(int) $a['id_mengajar']] = $a;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'batch_save') {
        $idMengajar    = (int) ($_POST['id_mengajar'] ?? 0);
        $jenisNilai    = $_POST['jenis_nilai'] ?? '';
        $namaPenilaian = trim($_POST['nama_penilaian'] ?? '');
        $tanggal       = trim($_POST['tanggal'] ?? date('Y-m-d'));
        $nilaiInputs   = $_POST['nilai'] ?? [];

        if (!isset($ampuMap[$idMengajar]) || !in_array($jenisNilai, $jenisOptions, true)) {
            set_flash('danger', 'Kelas/mata pelajaran tidak valid atau bukan tanggung jawab Anda.');
            redirect('guru/nilai.php');
        }
        if ($namaPenilaian === '') {
            set_flash('danger', 'Nama penilaian wajib diisi (contoh: Tugas 1 atau UTS).');
            redirect('guru/nilai.php?id_mengajar=' . $idMengajar);
        }

        $idKelasTarget = (int) $ampuMap[$idMengajar]['id_kelas'];

        try {
            $conn->begin_transaction();

            // Validasi daftar id_siswa yang benar-benar berada di kelas tersebut
            $qValid = $conn->prepare("SELECT id_siswa FROM siswa WHERE id_kelas = ? AND status = 'aktif'");
            $qValid->bind_param('i', $idKelasTarget);
            $qValid->execute();
            $validSiswaIds = array_column($qValid->get_result()->fetch_all(MYSQLI_ASSOC), 'id_siswa');
            $qValid->close();
            $validSet = array_flip(array_map('intval', $validSiswaIds));

            $ins = $conn->prepare(
                "INSERT INTO nilai (id_siswa, id_mengajar, jenis_nilai, nama_penilaian, nilai, tanggal)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $savedCount = 0;
            foreach ($nilaiInputs as $rawSiswaId => $rawNilai) {
                $idSiswa = (int) $rawSiswaId;
                $valStr  = trim((string) $rawNilai);
                if ($valStr === '' || !isset($validSet[$idSiswa])) {
                    continue;
                }
                if (!is_numeric($valStr) || (float) $valStr < 0 || (float) $valStr > 100) {
                    throw new RuntimeException('Nilai harus berupa angka antara 0 hingga 100.');
                }
                $nilaiNum = round((float) $valStr, 2);
                $ins->bind_param('iissds', $idSiswa, $idMengajar, $jenisNilai, $namaPenilaian, $nilaiNum, $tanggal);
                $ins->execute();
                $savedCount++;
            }
            $ins->close();

            if ($savedCount === 0) {
                throw new RuntimeException('Isi minimal satu nilai siswa sebelum menyimpan.');
            }

            $conn->commit();
            set_flash('success', $savedCount . ' data nilai siswa berhasil disimpan.');
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('danger', 'Gagal menyimpan nilai: ' . $e->getMessage());
        }
        redirect('guru/nilai.php?id_mengajar=' . $idMengajar);
    }

    if ($action === 'update_single') {
        $idNilai       = (int) ($_POST['id_nilai'] ?? 0);
        $idMengajar    = (int) ($_POST['id_mengajar'] ?? 0);
        $jenisNilai    = $_POST['jenis_nilai'] ?? '';
        $namaPenilaian = trim($_POST['nama_penilaian'] ?? '');
        $nilaiRaw      = trim((string) ($_POST['nilai'] ?? ''));
        $tanggal       = trim($_POST['tanggal'] ?? date('Y-m-d'));

        if (!is_numeric($nilaiRaw) || (float) $nilaiRaw < 0 || (float) $nilaiRaw > 100 || !in_array($jenisNilai, $jenisOptions, true)) {
            set_flash('danger', 'Data nilai atau jenis nilai tidak valid (rentang 0 - 100).');
            redirect('guru/nilai.php?id_mengajar=' . $idMengajar);
        }

        // Pastikan kepemilikan nilai melalui join mengajar.id_guru
        $nilaiNum = round((float) $nilaiRaw, 2);
        $upd = $conn->prepare(
            "UPDATE nilai n
             INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
             SET n.jenis_nilai = ?, n.nama_penilaian = ?, n.nilai = ?, n.tanggal = ?
             WHERE n.id_nilai = ? AND mg.id_guru = ?"
        );
        $upd->bind_param('ssdsii', $jenisNilai, $namaPenilaian, $nilaiNum, $tanggal, $idNilai, $idGuru);
        $upd->execute();
        $upd->close();

        set_flash('success', 'Nilai siswa berhasil diperbarui.');
        redirect('guru/nilai.php?id_mengajar=' . $idMengajar);
    }

    if ($action === 'delete') {
        $idNilai    = (int) ($_POST['id'] ?? 0);
        $idMengajar = (int) ($_GET['id_mengajar'] ?? 0);
        $del = $conn->prepare(
            "DELETE n FROM nilai n
             INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
             WHERE n.id_nilai = ? AND mg.id_guru = ?"
        );
        $del->bind_param('ii', $idNilai, $idGuru);
        $del->execute();
        $del->close();
        set_flash('success', 'Data nilai berhasil dihapus.');
        redirect('guru/nilai.php?id_mengajar=' . $idMengajar);
    }
}

$selectedMengajar = (int) ($_GET['id_mengajar'] ?? (int) ($ampuList[0]['id_mengajar'] ?? 0));
if ($selectedMengajar > 0 && !isset($ampuMap[$selectedMengajar])) {
    set_flash('danger', 'Anda tidak memiliki izin mengelola nilai untuk penugasan tersebut.');
    redirect('guru/nilai.php');
}

$editNilaiId = (int) ($_GET['edit'] ?? 0);
$editNilai   = null;
if ($editNilaiId > 0) {
    $qEdit = $conn->prepare(
        "SELECT n.*, s.nama_siswa, s.nis
         FROM nilai n
         INNER JOIN siswa s ON n.id_siswa = s.id_siswa
         INNER JOIN mengajar mg ON n.id_mengajar = mg.id_mengajar
         WHERE n.id_nilai = ? AND mg.id_guru = ? LIMIT 1"
    );
    $qEdit->bind_param('ii', $editNilaiId, $idGuru);
    $qEdit->execute();
    $editNilai = $qEdit->get_result()->fetch_assoc();
    $qEdit->close();
}

$siswaKelas = [];
$nilaiList  = [];
$search     = trim($_GET['q'] ?? '');
$paging     = ['page' => 1, 'total_pages' => 1, 'total_rows' => 0];

if ($selectedMengajar > 0 && isset($ampuMap[$selectedMengajar])) {
    $targetKelasId = (int) $ampuMap[$selectedMengajar]['id_kelas'];
    $qSk = $conn->prepare("SELECT id_siswa, nis, nama_siswa FROM siswa WHERE id_kelas = ? AND status = 'aktif' ORDER BY nama_siswa ASC");
    $qSk->bind_param('i', $targetKelasId);
    $qSk->execute();
    $siswaKelas = $qSk->get_result()->fetch_all(MYSQLI_ASSOC);
    $qSk->close();

    $conds  = ["n.id_mengajar = ?"];
    $params = [$selectedMengajar];
    $types  = 'i';
    if ($search !== '') {
        $conds[]  = "(s.nama_siswa LIKE ? OR s.nis LIKE ? OR n.nama_penilaian LIKE ?)";
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types   .= 'sss';
    }
    $whereSql = 'WHERE ' . implode(' AND ', $conds);

    $cStmt = $conn->prepare("SELECT COUNT(*) AS total FROM nilai n INNER JOIN siswa s ON n.id_siswa = s.id_siswa {$whereSql}");
    $cStmt->bind_param($types, ...$params);
    $cStmt->execute();
    $totalRows = (int) ($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $cStmt->close();

    $paging = paginate_params($totalRows, 12);

    $lStmt = $conn->prepare(
        "SELECT n.*, s.nis, s.nama_siswa
         FROM nilai n
         INNER JOIN siswa s ON n.id_siswa = s.id_siswa
         {$whereSql}
         ORDER BY n.tanggal DESC, s.nama_siswa ASC
         LIMIT ? OFFSET ?"
    );
    $fullTypes  = $types . 'ii';
    $fullParams = array_merge($params, [$paging['per_page'], $paging['offset']]);
    $lStmt->bind_param($fullTypes, ...$fullParams);
    $lStmt->execute();
    $nilaiList = $lStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $lStmt->close();
}

$pageTitle  = 'Kelola Nilai Siswa';
$activePage = 'nilai';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Pilih Kelas & Mapel -->
<div class="surface-card p-3 p-md-4 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-8">
      <label class="form-label small fw-medium">Pilih Kelas &amp; Mata Pelajaran yang Diampu</label>
      <select name="id_mengajar" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php if (empty($ampuList)): ?>
          <option value="0">Belum ada penugasan mengajar</option>
        <?php else: ?>
          <?php foreach ($ampuList as $a): ?>
            <option value="<?= (int) $a['id_mengajar'] ?>" <?= $selectedMengajar === (int) $a['id_mengajar'] ? 'selected' : '' ?>>
              <?= e($a['nama_kelas']) ?> &middot; <?= e($a['nama_mapel']) ?> (<?= e($a['nama_tahun']) ?> - <?= e($a['nama_semester']) ?>)
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>
    <div class="col-md-4">
      <button type="submit" class="btn btn-navy btn-sm w-100">Muat Data Kelas</button>
    </div>
  </form>
</div>

<?php if ($selectedMengajar > 0): ?>
  <div class="row g-4">
    <!-- Form Input Massal atau Edit Satuan -->
    <div class="col-lg-5">
      <?php if ($editNilai): ?>
        <div class="surface-card p-3 p-md-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold text-navy mb-0">Ubah Nilai Siswa</h2>
            <a href="?id_mengajar=<?= $selectedMengajar ?>" class="small text-decoration-none">Batal</a>
          </div>
          <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_single">
            <input type="hidden" name="id_nilai" value="<?= (int) $editNilai['id_nilai'] ?>">
            <input type="hidden" name="id_mengajar" value="<?= $selectedMengajar ?>">

            <div class="mb-3">
              <div class="text-muted small">Siswa</div>
              <div class="fw-semibold text-navy"><?= e($editNilai['nama_siswa']) ?> (<?= e($editNilai['nis']) ?>)</div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label small fw-medium">Jenis Nilai</label>
                <select name="jenis_nilai" class="form-select form-select-sm" required>
                  <?php foreach ($jenisOptions as $j): ?>
                    <option value="<?= $j ?>" <?= $editNilai['jenis_nilai'] === $j ? 'selected' : '' ?>><?= $j ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label small fw-medium">Tanggal</label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($editNilai['tanggal'] ?: date('Y-m-d')) ?>" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Penilaian</label>
              <input type="text" name="nama_penilaian" class="form-control form-control-sm" value="<?= e($editNilai['nama_penilaian'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nilai (0 - 100)</label>
              <input type="number" name="nilai" step="0.01" min="0" max="100" class="form-control form-control-sm font-mono" value="<?= e($editNilai['nilai']) ?>" required>
            </div>
            <button type="submit" class="btn btn-navy btn-sm w-100">Simpan Perubahan Nilai</button>
          </form>
        </div>
      <?php else: ?>
        <div class="surface-card p-3 p-md-4">
          <h2 class="h6 fw-bold text-navy mb-3">Input Nilai Kelas</h2>
          <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="batch_save">
            <input type="hidden" name="id_mengajar" value="<?= $selectedMengajar ?>">

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label small fw-medium">Jenis Nilai <span class="text-danger">*</span></label>
                <select name="jenis_nilai" class="form-select form-select-sm" required>
                  <?php foreach ($jenisOptions as $j): ?>
                    <option value="<?= $j ?>"><?= $j ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label small fw-medium">Tanggal <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Penilaian <span class="text-danger">*</span></label>
              <input type="text" name="nama_penilaian" class="form-control form-control-sm" placeholder="Contoh: Ulangan Harian 2" required>
            </div>

            <div class="border rounded-3 overflow-hidden mb-3">
              <table class="table table-sm mb-0">
                <thead>
                  <tr>
                    <th class="ps-3">Siswa</th>
                    <th class="pe-3 text-end" style="width: 110px;">Nilai</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($siswaKelas)): ?>
                    <tr><td colspan="2" class="text-center text-muted py-3 small">Belum ada siswa aktif di kelas ini.</td></tr>
                  <?php else: ?>
                    <?php foreach ($siswaKelas as $sk): ?>
                      <tr>
                        <td class="ps-3">
                          <div class="small fw-medium text-navy"><?= e($sk['nama_siswa']) ?></div>
                          <div class="font-mono text-muted" style="font-size:0.72rem;"><?= e($sk['nis']) ?></div>
                        </td>
                        <td class="pe-3">
                          <input type="number" name="nilai[<?= (int) $sk['id_siswa'] ?>]" step="0.01" min="0" max="100" class="form-control form-control-sm text-end font-mono" placeholder="0-100">
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <button type="submit" class="btn btn-navy btn-sm w-100" <?= empty($siswaKelas) ? 'disabled' : '' ?>>
              <i class="bi bi-check2-circle me-1"></i>Simpan Nilai Siswa
            </button>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <!-- Daftar Nilai Tersimpan -->
    <div class="col-lg-7">
      <div class="surface-card overflow-hidden">
        <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h2 class="h6 fw-bold text-navy mb-0">Daftar Nilai Tersimpan</h2>
          <form method="get" class="d-flex gap-2">
            <input type="hidden" name="id_mengajar" value="<?= $selectedMengajar ?>">
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari siswa / penilaian...">
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
          </form>
        </div>

        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th class="ps-3 ps-md-4">Siswa</th>
                <th>Penilaian</th>
                <th class="text-end">Nilai</th>
                <th>Tanggal</th>
                <th class="text-end pe-3 pe-md-4">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($nilaiList)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada nilai yang diinputkan.</td></tr>
              <?php else: ?>
                <?php foreach ($nilaiList as $n): ?>
                  <tr>
                    <td class="ps-3 ps-md-4">
                      <div class="fw-medium text-navy"><?= e($n['nama_siswa']) ?></div>
                      <div class="font-mono text-muted" style="font-size:0.75rem;"><?= e($n['nis']) ?></div>
                    </td>
                    <td class="small">
                      <span class="fw-semibold"><?= e($n['jenis_nilai']) ?></span> &middot; <?= e($n['nama_penilaian'] ?: '-') ?>
                    </td>
                    <td class="text-end font-mono fw-bold <?= (float) $n['nilai'] >= 75 ? 'text-navy' : 'text-danger' ?>">
                      <?= number_format((float) $n['nilai'], 2) ?>
                    </td>
                    <td class="small text-muted"><?= e(format_tanggal($n['tanggal'])) ?></td>
                    <td class="text-end pe-3 pe-md-4 text-nowrap">
                      <a href="?id_mengajar=<?= $selectedMengajar ?>&edit=<?= (int) $n['id_nilai'] ?>" class="btn btn-light btn-sm border"><i class="bi bi-pencil"></i></a>
                      <button
                        type="button"
                        class="btn btn-light btn-sm border text-danger"
                        data-delete-id="<?= (int) $n['id_nilai'] ?>"
                        data-delete-label="Nilai <?= e($n['nama_siswa']) ?>"
                        data-delete-url="?id_mengajar=<?= $selectedMengajar ?>"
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
            <?= render_pagination($paging['page'], $paging['total_pages'], ['id_mengajar' => $selectedMengajar, 'q' => $search]) ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
