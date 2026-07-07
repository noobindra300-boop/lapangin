<?php
require_once 'koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM anggota WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $anggota = $stmt->fetch();

            if ($anggota && password_verify($password, $anggota['password_hash'])) {
                $_SESSION['id_anggota'] = $anggota['id_anggota'];
                $_SESSION['nama'] = $anggota['nama'];
                $_SESSION['email'] = $anggota['email'];

                header('Location: beranda.php');
                exit;
            } else {
                $error = 'Email atau password salah';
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
<title>Masuk | Lapangin</title>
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
        body { background-color: #101319; color: #e1e2ea; }
        .glass-card { background-color: #1d2026; backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.05); }
        .input-glow:focus-within { border-color: #a2d801; box-shadow: 0 0 10px rgba(162, 216, 1, 0.2); }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="font-body-md selection:bg-surface-tint selection:text-surface overflow-x-hidden">
<header class="bg-surface/95 dark:bg-surface/95 backdrop-blur-md docked full-width top-0 sticky z-50 border-b border-outline-variant/30 shadow-lg shadow-surface-tint/5">
<div class="flex justify-between items-center w-full px-container-padding py-4 max-w-7xl mx-auto">
<div class="font-display-lg text-surface-tint tracking-tighter">Lapangin</div>
<nav class="hidden md:flex gap-8 items-center">
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="beranda.php">Beranda</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="daftar_fasilitas.php">Fasilitas</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="booking_pelatih.php">Pelatih</a>
<a class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md" href="keanggotaan.php">Membership</a>
</nav>
<div class="flex items-center gap-4">
<a class="text-on-surface-variant hover:text-primary transition-colors font-label-md text-label-md px-4 py-2" href="login.php">Masuk</a>
<a class="bg-surface-tint text-surface font-bold px-6 py-2 rounded-lg scale-95 active:scale-90 transition-transform font-label-md text-label-md" href="daftar.php">Daftar</a>
</div>
</div>
</header>
<main class="relative min-h-[calc(100vh-80px-200px)] flex items-center justify-center py-section-gap overflow-hidden">
<div class="absolute inset-0 z-0">
<div class="absolute inset-0 bg-gradient-to-b from-surface via-transparent to-surface z-10 opacity-80"></div>
<div class="bg-cover bg-center w-full h-full opacity-40 scale-110 blur-sm" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuBMipkHNun78f1caeDPjYDdV565MM76AzVqYQY4HSKTgcJPwYCtG-gHscE8-7SyprGlkWop0FPfSR12jPg88P-mO2vpMeICY1a4pGWLrSJo5PznqHqErc-3DUVdTdZWEvU7CCV1Cg9gg0oYNEhFUEtNZUA5I1uDC4tUFIZpiIPt_C2wNqc6pL86K78DFCWypCSFkUJGj-Dz9sT3jhOpDTpLSk8NY4h0GonAtmqe4VPBvgydal7GO-3XjHYcfr6nkHPi-Kl0Auf9fjtP')"></div>
</div>
<div class="relative z-20 w-full max-w-md px-container-padding">
<div class="glass-card p-8 md:p-10 rounded-xl shadow-2xl">
<div class="mb-8 text-center">
<h1 class="font-headline-lg text-headline-lg text-primary mb-2">Masuk ke Akun Anda</h1>
<p class="text-on-surface-variant font-body-sm text-body-sm">Selamat datang kembali! Silakan masuk untuk mengelola lapangan Anda.</p>
</div>
<?php if ($error): ?>
<div class="mb-6 flex items-center gap-3 p-4 rounded-lg bg-error-container/20 border border-error/30 text-error" id="error-alert">
<span class="material-symbols-outlined text-[20px]">error</span>
<span class="font-label-sm text-label-sm"><?= htmlspecialchars($error) ?></span>
</div>
<?php endif; ?>
<form action="login.php" method="POST" class="space-y-6">
<div class="space-y-2">
<label class="block font-label-md text-label-md text-on-surface-variant" for="email">Email</label>
<div class="relative flex items-center input-glow group bg-surface-container-low border border-outline-variant/30 rounded-lg transition-all duration-200">
<span class="material-symbols-outlined absolute left-4 text-on-surface-variant group-focus-within:text-surface-tint transition-colors">mail</span>
<input class="w-full bg-transparent border-none text-on-surface py-3 pl-12 pr-4 focus:ring-0 font-body-md text-body-md placeholder:text-outline/50" id="email" name="email" placeholder="nama@email.com" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
</div>
</div>
<div class="space-y-2">
<div class="flex justify-between items-center">
<label class="block font-label-md text-label-md text-on-surface-variant" for="password">Kata Sandi</label>
<a class="font-label-sm text-label-sm text-surface-tint hover:underline transition-all" href="#">Lupa password?</a>
</div>
<div class="relative flex items-center input-glow group bg-surface-container-low border border-outline-variant/30 rounded-lg transition-all duration-200">
<span class="material-symbols-outlined absolute left-4 text-on-surface-variant group-focus-within:text-surface-tint transition-colors">lock</span>
<input class="w-full bg-transparent border-none text-on-surface py-3 pl-12 pr-12 focus:ring-0 font-body-md text-body-md placeholder:text-outline/50" id="password" name="password" placeholder="••••••••" type="password" required/>
<button class="absolute right-4 text-on-surface-variant hover:text-primary" onclick="togglePassword()" type="button">
<span class="material-symbols-outlined text-[20px]" id="eye-icon">visibility</span>
</button>
</div>
</div>
<div class="flex items-center gap-2">
<input class="w-4 h-4 rounded border-outline-variant bg-surface-container-low text-surface-tint focus:ring-surface-tint" id="remember" type="checkbox"/>
<label class="font-body-sm text-body-sm text-on-surface-variant cursor-pointer select-none" for="remember">Ingat saya</label>
</div>
<button class="w-full bg-surface-tint text-surface font-bold py-4 rounded-lg shadow-lg shadow-surface-tint/20 hover:brightness-110 active:scale-[0.98] transition-all duration-200 font-label-md text-label-md" type="submit">
                        Masuk
                    </button>
</form>
<div class="mt-8 pt-8 border-t border-outline-variant/10 text-center">
<p class="font-body-sm text-body-sm text-on-surface-variant">
                        Belum punya akun? 
                        <a class="text-surface-tint font-bold hover:underline" href="daftar.php">Daftar di sini</a>
</p>
</div>
</div>
</div>
</main>
<footer class="bg-surface-container-lowest dark:bg-surface-container-lowest border-t border-outline-variant/10 w-full py-section-gap">
<div class="max-w-7xl mx-auto px-container-padding flex flex-col md:flex-row justify-between items-center gap-base">
<div class="flex flex-col items-center md:items-start gap-2">
<div class="font-display-lg text-surface-tint opacity-80">Lapangin</div>
<p class="font-body-sm text-body-sm text-on-surface-variant max-w-xs text-center md:text-left">
                    © 2024 Lapangin. Premium Sports Facility Marketplace.
                </p>
</div>
</div>
</footer>
<script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                pwd.type = 'password';
                icon.textContent = 'visibility';
            }
        }
    </script>
</body></html>
