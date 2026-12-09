<?php
/**
 * Utility pembuat hash password Bcrypt untuk SIAKAD Sekolah.
 * Jalankan via CLI: php database/generate_hash.php password_anda
 * Atau akses via browser saat pengembangan lokal.
 */

if (PHP_SAPI === 'cli') {
    $plain = $argv[1] ?? 'admin123';
    echo "Password : {$plain}" . PHP_EOL;
    echo "Hash     : " . password_hash($plain, PASSWORD_BCRYPT) . PHP_EOL;
    exit;
}

$plain = $_POST['password'] ?? '';
$hash  = $plain !== '' ? password_hash($plain, PASSWORD_BCRYPT) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Generator Password Hash — SIAKAD Sekolah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
  <div class="container" style="max-width: 560px;">
    <div class="card border shadow-sm">
      <div class="card-body p-4">
        <h5 class="fw-bold mb-1" style="color:#0B1F3A;">Generator Password Hash (Bcrypt)</h5>
        <p class="text-muted small mb-4">Gunakan hasil hash di bawah untuk kolom <code>password</code> pada tabel <code>users</code>.</p>
        <form method="post">
          <div class="mb-3">
            <label class="form-label fw-semibold">Password Plaintext</label>
            <input type="text" name="password" class="form-control" value="<?= htmlspecialchars($plain, ENT_QUOTES, 'UTF-8') ?>" placeholder="Contoh: admin123" required>
          </div>
          <button type="submit" class="btn btn-primary w-100" style="background-color:#0B1F3A;border-color:#0B1F3A;">Generate Hash</button>
        </form>
        <?php if ($hash !== ''): ?>
          <div class="mt-4">
            <label class="form-label fw-semibold small text-muted">Hasil <code>password_hash()</code>:</label>
            <textarea class="form-control font-monospace small" rows="3" readonly onclick="this.select()"><?= htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
