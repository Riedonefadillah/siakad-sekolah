<?php
/**
 * Komponen Footer, Modal Konfirmasi Hapus Global, dan Script Bersama
 */

declare(strict_types=1);

$needChart = $needChart ?? false;
?>
  </main>

  <footer class="app-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
    <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Seluruh hak cipta dilindungi.</span>
    <span>Sistem Informasi Akademik Sekolah</span>
  </footer>
</div><!-- /.app-main -->
</div><!-- /.app-shell -->

<!-- Modal Konfirmasi Hapus Global -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <form method="post" id="confirmDeleteForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="confirmDeleteAction" value="delete">
        <input type="hidden" name="id" id="confirmDeleteId" value="">
        <div class="modal-header border-bottom">
          <h5 class="modal-title h6 fw-bold text-navy" id="confirmDeleteLabel">Konfirmasi Penghapusan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body small text-secondary" id="confirmDeleteMessage">
          Apakah Anda yakin ingin menghapus data ini?
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus Data</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($needChart): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
