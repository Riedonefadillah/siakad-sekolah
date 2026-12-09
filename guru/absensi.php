<?php
/**
 * Input Absensi Siswa & Rekap Kehadiran (Guru Pengampu)
 */

declare(strict_types=1);

require_once __DIR__ . '/../auth/cek_login.php';
$currentUser = require_role(['guru']);
$guru        = get_logged_guru($conn, (int) $currentUser['id_user']);
$idGuru      = (int) ($guru['id_guru'] ?? 0);

$statusOptions = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

// Ambil semua jadwal pelajaran yang diampu oleh guru ini
$qJad = $conn->prepare(
    "SELECT jp.id_jadpal, jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan,
            mg.id_mengajar, mg.id_kelas, k.nama_kelas, mp.nama_mapel, s.nama_semester, t.nama_tahun
     FROM jadwal_pelajaran jp
     INNER JOIN mengajar mg ON jp.id_mengajar = mg.id_mengajar
     INNER JOIN kelas k ON mg.id_kelas = k.id_kelas
     INNER JOIN mata_pelajaran mp ON mg.id_mapel = mp.id_mapel
     INNER JOIN semester s ON mg.id_semester = s.id_semester
     INNER JOIN tahun_ajaran t ON s.id_tahaj = t.id_tahaj
     WHERE mg.id_guru = ?
     ORDER BY s.status = 'aktif' DESC, FIELD(jp.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), jp.jam_mulai ASC"
);
$qJad->bind_param('i', $idGuru);
$qJad->execute();
$jadwalList = $qJad->get_result()->fetch_all(MYSQLI_ASSOC);
$qJad->close();

$jadwalMap = [];
foreach ($jadwalList as $j) {
    $jadwalMap[(int) $j['id_jadpal']] = $j;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_absensi') {
        $idJadpal   = (int) ($_POST['id_jadpal'] ?? 0);
        $tanggal    = trim($_POST['tanggal'] ?? date('Y-m-d'));
        $statusArr  = $_POST['status'] ?? [];
        $ketArr     = $_POST['keterangan'] ?? [];

        if (!isset($jadwalMap[$idJadpal]) || $tanggal === '') {
            set_flash('danger', 'Jadwal pelajaran tidak valid atau bukan milik Anda.');
            redirect('guru/absensi.php');
        }

        $targetKelasId = (int) $jadwalMap[$idJadpal]['id_kelas'];

        try {
            $conn->begin_transaction();

            $qValid = $conn->prepare("SELECT id_siswa FROM siswa WHERE id_kelas = ? AND status = 'aktif'");
            $qValid->bind_param('i', $targetKelasId);
            $qValid->execute();
            $validSet = array_flip(array_map('intval', array_column($qValid->get_result()->fetch_all(MYSQLI_ASSOC), 'id_siswa')));
            $qValid->close();

            $upsert = $conn->prepare(
                "INSERT INTO absensi (id_siswa, id_jadpal, tanggal, status, keterangan)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan)"
            );

            $count = 0;
            foreach ($statusArr as $rawSiswaId => $st) {
                $idSiswa = (int) $rawSiswaId;
                if (!isset($validSet[$idSiswa]) || !in_array($st, $statusOptions, true)) {
                    continue;
                }
                $ket      = trim((string) ($ketArr[$rawSiswaId] ?? ''));
                $ketParam = $ket !== '' ? $ket : null;
                $upsert->bind_param('iisss', $idSiswa, $idJadpal, $tanggal, $st, $ketParam);
                $upsert->execute();
                $count++;
            }
            $upsert->close();

            $conn->commit();
            set_flash('success', 'Absensi sebanyak ' . $count . ' siswa pada ' . format_tanggal($tanggal) . ' berhasil disimpan.');
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('danger', 'Gagal menyimpan absensi: ' . $e->getMessage());
        }
        redirect('guru/absensi.php?id_jadpal=' . $idJadpal . '&tanggal=' . urlencode($tanggal));
    }
}

$selectedJadpal = (int) ($_GET['id_jadpal'] ?? (int) ($jadwalList[0]['id_jadpal'] ?? 0));
$selectedTanggal = trim($_GET['tanggal'] ?? date('Y-m-d'));

if ($selectedJadpal > 0 && !isset($jadwalMap[$selectedJadpal])) {
    set_flash('danger', 'Anda tidak berhak mengakses jadwal tersebut.');
    redirect('guru/absensi.php');
}

$siswaFormList = [];
$rekapList     = [];

if ($selectedJadpal > 0 && isset($jadwalMap[$selectedJadpal])) {
    $kelasId = (int) $jadwalMap[$selectedJadpal]['id_kelas'];

    // Ambil siswa + status absensi existing pada tanggal tersebut (jika sudah diisi)
    $qForm = $conn->prepare(
        "SELECT s.id_siswa, s.nis, s.nama_siswa, a.status AS absen_status, a.keterangan AS absen_ket
         FROM siswa s
         LEFT JOIN absensi a ON a.id_siswa = s.id_siswa AND a.id_jadpal = ? AND a.tanggal = ?
         WHERE s.id_kelas = ? AND s.status = 'aktif'
         ORDER BY s.nama_siswa ASC"
    );
    $qForm->bind_param('isi', $selectedJadpal, $selectedTanggal, $kelasId);
    $qForm->execute();
    $siswaFormList = $qForm->get_result()->fetch_all(MYSQLI_ASSOC);
    $qForm->close();

    // Rekap absensi seluruh pertemuan pada jadwal ini
    $qRekap = $conn->prepare(
        "SELECT s.nis, s.nama_siswa,
                SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS j_hadir,
                SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS j_izin,
                SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS j_sakit,
                SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) AS j_alpa
         FROM siswa s
         LEFT JOIN absensi a ON a.id_siswa = s.id_siswa AND a.id_jadpal = ?
         WHERE s.id_kelas = ? AND s.status = 'aktif'
         GROUP BY s.id_siswa, s.nis, s.nama_siswa
         ORDER BY s.nama_siswa ASC"
    );
    $qRekap->bind_param('ii', $selectedJadpal, $kelasId);
    $qRekap->execute();
    $rekapList = $qRekap->get_result()->fetch_all(MYSQLI_ASSOC);
    $qRekap->close();
}

$pageTitle  = 'Absensi & Rekap Kehadiran';
$activePage = 'absensi';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="surface-card p-3 p-md-4 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-6">
      <label class="form-label small fw-medium">Jadwal Mengajar</label>
      <select name="id_jadpal" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php if (empty($jadwalList)): ?>
          <option value="0">Belum ada jadwal mengajar</option>
        <?php else: ?>
          <?php foreach ($jadwalList as $j): ?>
            <option value="<?= (int) $j['id_jadpal'] ?>" <?= $selectedJadpal === (int) $j['id_jadpal'] ? 'selected' : '' ?>>
              <?= e($j['hari']) ?> (<?= e(substr($j['jam_mulai'], 0, 5)) ?>) &middot; <?= e($j['nama_kelas']) ?> &middot; <?= e($j['nama_mapel']) ?>
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-medium">Tanggal Pertemuan</label>
      <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= e($selectedTanggal) ?>">
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-navy btn-sm w-100">Muat Daftar Hadir</button>
    </div>
  </form>
</div>

<?php if ($selectedJadpal > 0): ?>
  <div class="row g-4">
    <!-- Form Input Absensi -->
    <div class="col-lg-7">
      <div class="surface-card overflow-hidden">
        <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h2 class="h6 fw-bold text-navy mb-0">Input Absensi Pertemuan</h2>
            <div class="text-muted small"><?= e(format_tanggal($selectedTanggal)) ?></div>
          </div>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="markAllHadirBtn">Set Semua Hadir</button>
        </div>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_absensi">
          <input type="hidden" name="id_jadpal" value="<?= $selectedJadpal ?>">
          <input type="hidden" name="tanggal" value="<?= e($selectedTanggal) ?>">

          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th class="ps-3 ps-md-4">Siswa</th>
                  <th>Status Kehadiran</th>
                  <th class="pe-3 pe-md-4">Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($siswaFormList)): ?>
                  <tr><td colspan="3" class="text-center text-muted py-4">Tidak ada siswa aktif di kelas ini.</td></tr>
                <?php else: ?>
                  <?php foreach ($siswaFormList as $sf): ?>
                    <?php $curStat = $sf['absen_status'] ?: 'Hadir'; ?>
                    <tr>
                      <td class="ps-3 ps-md-4">
                        <div class="fw-medium text-navy"><?= e($sf['nama_siswa']) ?></div>
                        <div class="font-mono text-muted" style="font-size:0.75rem;"><?= e($sf['nis']) ?></div>
                      </td>
                      <td>
                        <select name="status[<?= (int) $sf['id_siswa'] ?>]" class="form-select form-select-sm absen-status-select">
                          <?php foreach ($statusOptions as $st): ?>
                            <option value="<?= $st ?>" <?= $curStat === $st ? 'selected' : '' ?>><?= $st ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td class="pe-3 pe-md-4">
                        <input type="text" name="keterangan[<?= (int) $sf['id_siswa'] ?>]" class="form-control form-control-sm" value="<?= e($sf['absen_ket'] ?? '') ?>" placeholder="Opsional...">
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="p-3 p-md-4 border-top text-end">
            <button type="submit" class="btn btn-navy btn-sm" <?= empty($siswaFormList) ? 'disabled' : '' ?>>
              <i class="bi bi-check2-circle me-1"></i>Simpan Absensi
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Rekap Absensi -->
    <div class="col-lg-5">
      <div class="surface-card overflow-hidden">
        <div class="p-3 p-md-4 border-bottom">
          <h2 class="h6 fw-bold text-navy mb-0">Rekap Kehadiran Kelas Ini</h2>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th class="ps-3 ps-md-4">Siswa</th>
                <th class="text-end">H</th>
                <th class="text-end">I</th>
                <th class="text-end">S</th>
                <th class="text-end pe-3 pe-md-4">A</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rekapList)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data rekap.</td></tr>
              <?php else: ?>
                <?php foreach ($rekapList as $rk): ?>
                  <tr>
                    <td class="ps-3 ps-md-4 small fw-medium text-navy"><?= e($rk['nama_siswa']) ?></td>
                    <td class="text-end tabular-nums text-success fw-semibold"><?= (int) $rk['j_hadir'] ?></td>
                    <td class="text-end tabular-nums text-warning"><?= (int) $rk['j_izin'] ?></td>
                    <td class="text-end tabular-nums text-info"><?= (int) $rk['j_sakit'] ?></td>
                    <td class="text-end pe-3 pe-md-4 tabular-nums text-danger fw-semibold"><?= (int) $rk['j_alpa'] ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const btn = document.getElementById('markAllHadirBtn');
  if (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.absen-status-select').forEach(function (sel) {
        if (sel instanceof HTMLSelectElement) {
          sel.value = 'Hadir';
        }
      });
    });
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
