<?php
/**
 * =============================================================
 *  SETUP AKUN DEMO — JALANKAN SATU KALI SAJA SETELAH DEPLOY
 * =============================================================
 * Cara pakai:
 * 1. Deploy dulu semua file ini ke Railway.
 * 2. Buka: https://nama-app-kamu.up.railway.app/setup_demo.php
 * 3. Kalau muncul "Akun demo berhasil dibuat", catat email & password-nya.
 * 4. WAJIB: hapus file ini dari repo (atau rename) setelah dipakai,
 *    supaya orang lain tidak bisa membuat/reset akun demo sembarangan.
 * =============================================================
 */
require_once 'koneksi.php';

$demo_email = 'demo@lapangin.com';
$demo_password = 'demo1234';
$demo_nama = 'Akun Demo Dosen';
$demo_hp = '081200000000';

$hash = password_hash($demo_password, PASSWORD_DEFAULT);

try {
    // Cek apakah akun demo sudah ada
    $cek = $pdo->prepare("SELECT id_anggota FROM anggota WHERE email = :email");
    $cek->execute([':email' => $demo_email]);
    $existing = $cek->fetch();

    if ($existing) {
        // Update password-nya biar pasti valid & bisa dipakai ulang
        $upd = $pdo->prepare("UPDATE anggota SET password_hash = :hash WHERE email = :email");
        $upd->execute([':hash' => $hash, ':email' => $demo_email]);
        $status = "Akun demo sudah ada — password berhasil di-reset ulang.";
    } else {
        $ins = $pdo->prepare("INSERT INTO anggota (nama, email, no_hp, password_hash) VALUES (:nama, :email, :hp, :hash)");
        $ins->execute([
            ':nama' => $demo_nama,
            ':email' => $demo_email,
            ':hp' => $demo_hp,
            ':hash' => $hash
        ]);
        $status = "Akun demo berhasil dibuat!";
    }
} catch (PDOException $e) {
    die("Gagal setup akun demo: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Setup Akun Demo</title>
<style>
  body { font-family: system-ui, sans-serif; background:#101319; color:#e1e2ea; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; }
  .box { background:#1d2026; border:1px solid #333; border-radius:12px; padding:32px 40px; max-width:420px; }
  h1 { color:#a2d801; font-size:20px; }
  .cred { background:#0b0e14; padding:12px 16px; border-radius:8px; margin:8px 0; font-family:monospace; }
  .warn { color:#ffb4ab; margin-top:20px; font-size:14px; }
</style>
</head>
<body>
<div class="box">
  <h1>✅ <?= htmlspecialchars($status) ?></h1>
  <p>Gunakan kredensial berikut untuk login demo:</p>
  <div class="cred">Email: <?= htmlspecialchars($demo_email) ?></div>
  <div class="cred">Password: <?= htmlspecialchars($demo_password) ?></div>
  <p class="warn">⚠️ Setelah ini, hapus atau rename file <code>setup_demo.php</code> dari server/repo supaya tidak disalahgunakan orang lain.</p>
</div>
</body>
</html>
