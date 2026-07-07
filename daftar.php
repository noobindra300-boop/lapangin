<?php
require_once 'koneksi.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    $setuju = isset($_POST['terms']);

    if ($nama_lengkap === '' || $email === '' || $no_hp === '' || $password === '') {
        $error = 'Semua kolom wajib diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter';
    } elseif ($password !== $konfirmasi_password) {
        $error = 'Konfirmasi password tidak cocok';
    } elseif (!$setuju) {
        $error = 'Anda harus menyetujui Syarat & Ketentuan';
    } else {
        try {
            $cek_stmt = $pdo->prepare("SELECT id_anggota FROM anggota WHERE email = :email LIMIT 1");
            $cek_stmt->execute([':email' => $email]);

            if ($cek_stmt->fetch()) {
                $error = 'Email sudah terdaftar, silakan masuk';
            } else {
                $hash_password = password_hash($password, PASSWORD_DEFAULT);

                $insert_stmt = $pdo->prepare("
                    INSERT INTO anggota (nama, email, no_hp, password_hash, tanggal_daftar)
                    VALUES (:nama_lengkap, :email, :no_hp, :password, CURRENT_DATE)
                    RETURNING id_anggota
                ");
                $insert_stmt->execute([
                    ':nama_lengkap' => $nama_lengkap,
                    ':email' => $email,
                    ':no_hp' => $no_hp,
                    ':password' => $hash_password
                ]);
                $baru = $insert_stmt->fetch();

                $_SESSION['id_anggota'] = $baru['id_anggota'];
                $_SESSION['nama'] = $nama_lengkap;
                $_SESSION['email'] = $email;

                header('Location: beranda.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html class="dark" lang="id"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Daftar - Lapangin</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "surface-container": "#1d2026",
                    "on-error": "#690005",
                    "surface-variant": "#32353b",
                    "primary-fixed-dim": "#a2d801",
                    "inverse-surface": "#e1e2ea",
                    "surface-tint": "#a2d801",
                    "error": "#ffb4ab",
                    "on-secondary-fixed": "#390c00",
                    "on-secondary-container": "#ffddd2",
                    "error-container": "#93000a",
                    "secondary-fixed-dim": "#ffb59d",
                    "secondary": "#ffb59d",
                    "surface": "#101319",
                    "on-surface": "#e1e2ea",
                    "primary-container": "#bdf532",
                    "inverse-primary": "#4c6700",
                    "tertiary": "#ffffff",
                    "on-tertiary-container": "#007432",
                    "on-primary-fixed": "#141f00",
                    "surface-container-lowest": "#0b0e14",
                    "on-secondary-fixed-variant": "#832600",
                    "outline-variant": "#434934",
                    "on-tertiary-fixed-variant": "#005321",
                    "on-surface-variant": "#c3c9ae",
                    "surface-dim": "#101319",
                    "surface-container-high": "#272a30",
                    "tertiary-container": "#6bff8f",
                    "on-tertiary": "#003915",
                    "background": "#101319",
                    "on-secondary": "#5d1900",
                    "on-error-container": "#ffdad6",
                    "outline": "#8d937b",
                    "secondary-container": "#b83900",
                    "on-tertiary-fixed": "#002109",
                    "surface-container-low": "#191c22",
                    "surface-container-highest": "#32353b",
                    "on-primary-container": "#516e00",
                    "secondary-fixed": "#ffdbd0",
                    "primary": "#ffffff",
                    "inverse-on-surface": "#2d3037",
                    "on-primary-fixed-variant": "#384e00",
                    "on-background": "#e1e2ea",
                    "tertiary-fixed-dim": "#4ae176",
                    "on-primary": "#263500",
                    "tertiary-fixed": "#6bff8f",
                    "surface-bright": "#363940",
                    "primary-fixed": "#bdf532"
            },
            "borderRadius": {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "0.75rem",
                    "full": "9999px"
            },
            "spacing": {
                    "section-gap": "64px",
                    "gutter": "16px",
                    "container-padding": "24px",
                    "card-padding": "20px",
                    "base": "8px"
            },
            "fontFamily": {
                    "headline-md": ["Plus Jakarta Sans"],
                    "label-md": ["Inter"],
                    "display-lg": ["Plus Jakarta Sans"],
                    "display-lg-mobile": ["Plus Jakarta Sans"],
                    "body-lg": ["Inter"],
                    "body-sm": ["Inter"],
                    "headline-lg": ["Plus Jakarta Sans"],
                    "label-sm": ["Inter"],
                    "body-md": ["Inter"],
                    "headline-sm": ["Plus Jakarta Sans"]
            },
            "fontSize": {
                    "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "700"}],
                    "label-md": ["14px", {"lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600"}],
                    "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                    "display-lg-mobile": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "body-sm": ["14px", {"lineHeight": "20px", "fontWeight": "400"}],
                    "headline-lg": ["32px", {"lineHeight": "40px", "fontWeight": "700"}],
                    "label-sm": ["12px", {"lineHeight": "14px", "fontWeight": "500"}],
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "headline-sm": ["20px", {"lineHeight": "28px", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
      body {
        background-color: #101319;
        color: #e1e2ea;
        font-family: 'Inter', sans-serif;
      }
      .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
      }
      .bg-blur-sports {
        position: fixed;
        inset: 0;
        z-index: -1;
        background-size: cover;
        background-position: center;
        filter: blur(8px) brightness(0.3);
        transform: scale(1.1);
      }
      .glass-card {
        background: rgba(29, 32, 38, 0.85);
        backdrop-filter: blur(12px);
      }
    </style>
</head>
<body class="min-h-screen flex flex-col selection:bg-surface-tint selection:text-surface">
<div class="bg-blur-sports" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuAznE67-3oPJOD0A4KY1gJ8BVHZriVC3BZveVRW_GEu97j7Iv0mI6wNpdN_BSTmj-w-zI_ZBtZSqxpmX2F4T6zQdOpBHjlAr33ziU8VY0_6vXlfX75I0_W_brVrhXDAdFpyxA0GYN7Gmp0FQdUKKPOi95s2KewNxXlF72TrHIYHcSPabvprbXw_Zu-QGqUsWTG1w9Tuam_3KCCbB90KXp8pz4LSkqZtmxMQVXBFiSLDh203g5xsB2emlcm4wkAWj79PJlMzHeOny1r2')"></div>
<header class="bg-surface/95 dark:bg-surface/95 backdrop-blur-md docked full-width top-0 sticky z-50 border-b border-outline-variant/30 shadow-lg shadow-surface-tint/5">
<div class="flex justify-between items-center w-full px-container-padding py-4 max-w-7xl mx-auto">
<div class="font-display-lg text-surface-tint tracking-tighter">Lapangin</div>
<nav class="hidden md:flex items-center space-x-8">
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="beranda.php">Beranda</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="daftar_fasilitas.php">Fasilitas</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="booking_pelatih.php">Pelatih</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="keanggotaan.php">Membership</a>
</nav>
<div class="flex items-center gap-4">
<a class="hidden sm:block text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md px-4 py-2" href="login.php">Masuk</a>
<a class="bg-surface-tint text-surface font-bold px-6 py-2 rounded-lg scale-95 active:scale-90 transition-transform hover:bg-primary-container" href="daftar.php">Daftar</a>
</div>
</div>
</header>
<main class="flex-grow flex items-center justify-center py-section-gap px-container-padding">
<div class="w-full max-w-md glass-card rounded-xl p-8 border border-outline-variant/20 shadow-2xl shadow-black/50">
<div class="text-center mb-8">
<h1 class="font-headline-lg text-headline-lg text-primary mb-2">Buat Akun Baru</h1>
<p class="font-body-md text-body-md text-on-surface-variant">Bergabunglah dengan komunitas atlet elit kami hari ini.</p>
</div>
<?php if ($error): ?>
<div class="mb-6 flex items-center gap-3 p-4 rounded-lg bg-error-container/20 border border-error/30 text-error">
<span class="material-symbols-outlined text-[20px]">error</span>
<span class="font-label-sm text-label-sm"><?= htmlspecialchars($error) ?></span>
</div>
<?php endif; ?>
<form action="daftar.php" method="POST" class="space-y-5">
<div class="space-y-2">
<label class="font-label-md text-label-md text-on-surface-variant block ml-1">Nama Lengkap</label>
<div class="relative group">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant group-focus-within:text-surface-tint transition-colors">person</span>
<input class="w-full bg-surface border border-outline-variant/50 rounded-lg py-3 pl-12 pr-4 text-on-surface focus:outline-none focus:border-surface-tint focus:ring-1 focus:ring-surface-tint transition-all font-body-md text-body-md" name="nama_lengkap" placeholder="Masukkan nama lengkap Anda" type="text" required value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"/>
</div>
</div>
<div class="space-y-2">
<label class="font-label-md text-label-md text-on-surface-variant block ml-1">Email</label>
<div class="relative group">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant group-focus-within:text-surface-tint transition-colors">mail</span>
<input class="w-full bg-surface border border-outline-variant/50 rounded-lg py-3 pl-12 pr-4 text-on-surface focus:outline-none focus:border-surface-tint focus:ring-1 focus:ring-surface-tint transition-all font-body-md text-body-md" name="email" placeholder="contoh@email.com" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
</div>
</div>
<div class="space-y-2">
<label class="font-label-md text-label-md text-on-surface-variant block ml-1">Nomor HP</label>
<div class="relative group">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant group-focus-within:text-surface-tint transition-colors">call</span>
<input class="w-full bg-surface border border-outline-variant/50 rounded-lg py-3 pl-12 pr-4 text-on-surface focus:outline-none focus:border-surface-tint focus:ring-1 focus:ring-surface-tint transition-all font-body-md text-body-md" name="no_hp" placeholder="0812 XXXX XXXX" type="tel" required value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"/>
</div>
</div>
<div class="space-y-2">
<label class="font-label-md text-label-md text-on-surface-variant block ml-1">Password</label>
<div class="relative group">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant group-focus-within:text-surface-tint transition-colors">lock</span>
<input class="w-full bg-surface border border-outline-variant/50 rounded-lg py-3 pl-12 pr-4 text-on-surface focus:outline-none focus:border-surface-tint focus:ring-1 focus:ring-surface-tint transition-all font-body-md text-body-md" name="password" placeholder="Min. 8 karakter" type="password" required minlength="8"/>
</div>
</div>
<div class="space-y-2">
<label class="font-label-md text-label-md text-on-surface-variant block ml-1">Konfirmasi Password</label>
<div class="relative group">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant group-focus-within:text-surface-tint transition-colors">lock</span>
<input class="w-full bg-surface border border-outline-variant/50 rounded-lg py-3 pl-12 pr-4 text-on-surface focus:outline-none focus:border-surface-tint focus:ring-1 focus:ring-surface-tint transition-all font-body-md text-body-md" name="konfirmasi_password" placeholder="Ulangi password Anda" type="password" required minlength="8"/>
</div>
</div>
<div class="flex items-center gap-3 pt-2">
<input class="custom-checkbox w-5 h-5 rounded border-outline-variant/50 bg-surface focus:ring-offset-surface focus:ring-surface-tint" id="terms" name="terms" type="checkbox"/>
<label class="font-body-sm text-body-sm text-on-surface-variant cursor-pointer select-none" for="terms">
                        Saya menyetujui <a class="text-surface-tint hover:underline" href="#">Syarat &amp; Ketentuan</a>
</label>
</div>
<button class="w-full bg-surface-tint hover:bg-primary-container text-surface font-bold py-4 rounded-lg shadow-lg shadow-surface-tint/20 transition-all duration-300 transform active:scale-[0.98] font-headline-sm text-headline-sm mt-4" type="submit">
                    Daftar Sekarang
                </button>
</form>
<div class="mt-8 text-center">
<p class="font-body-md text-body-md text-on-surface-variant">
                    Sudah punya akun? 
                    <a class="text-surface-tint font-semibold hover:underline ml-1" href="login.php">Masuk di sini</a>
</p>
</div>
</div>
</main>
<footer class="bg-surface-container-lowest dark:bg-surface-container-lowest w-full py-section-gap border-t border-outline-variant/10">
<div class="max-w-7xl mx-auto px-container-padding flex flex-col md:flex-row justify-between items-center gap-base">
<div class="flex flex-col items-center md:items-start gap-2">
<div class="font-display-lg text-surface-tint opacity-80">Lapangin</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">© 2024 Lapangin. Premium Sports Facility Marketplace.</p>
</div>
</div>
</footer>
</body></html>
