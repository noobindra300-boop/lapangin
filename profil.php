<?php
require_once 'koneksi.php';

// Wajib login
if (!isset($_SESSION['id_anggota'])) {
    header('Location: login.php');
    exit;
}

$id_anggota = $_SESSION['id_anggota'];
$success_msg = '';
$error_msg = '';

// ==============================
// Handle Update Profil
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profil'])) {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');

    if ($nama === '' || $email === '') {
        $error_msg = 'Nama dan email wajib diisi';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE anggota SET nama = :nama, email = :email, no_hp = :no_hp WHERE id_anggota = :id");
            $stmt->execute([
                ':nama' => $nama,
                ':email' => $email,
                ':no_hp' => $no_hp,
                ':id' => $id_anggota
            ]);
            $_SESSION['nama'] = $nama;
            $_SESSION['email'] = $email;
            $success_msg = 'Profil berhasil diperbarui';
        } catch (PDOException $e) {
            $error_msg = 'Gagal memperbarui profil (email mungkin sudah dipakai)';
        }
    }
}

// ==============================
// Handle Ubah Password
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $password_konfirmasi = $_POST['password_konfirmasi'] ?? '';

    try {
        $stmt = $pdo->prepare("SELECT password_hash FROM anggota WHERE id_anggota = :id");
        $stmt->execute([':id' => $id_anggota]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password_lama, $row['password_hash'])) {
            $error_msg = 'Password lama salah';
        } elseif (strlen($password_baru) < 8) {
            $error_msg = 'Password baru minimal 8 karakter';
        } elseif ($password_baru !== $password_konfirmasi) {
            $error_msg = 'Konfirmasi password baru tidak cocok';
        } else {
            $new_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE anggota SET password_hash = :hash WHERE id_anggota = :id");
            $upd->execute([':hash' => $new_hash, ':id' => $id_anggota]);
            $success_msg = 'Password berhasil diperbarui';
        }
    } catch (PDOException $e) {
        $error_msg = 'Terjadi kesalahan sistem';
    }
}

// ==============================
// Fetch Data Anggota
// ==============================
try {
    $stmt = $pdo->prepare("SELECT * FROM anggota WHERE id_anggota = :id");
    $stmt->execute([':id' => $id_anggota]);
    $anggota = $stmt->fetch();
} catch (PDOException $e) {
    $anggota = null;
}

if (!$anggota) {
    // Data tidak ditemukan, paksa logout
    header('Location: logout.php');
    exit;
}

// ==============================
// Fetch Membership Aktif
// ==============================
try {
    $mem_stmt = $pdo->prepare("
        SELECT pm.*, jk.nama_jenis, jk.diskon_persen, jk.durasi_hari
        FROM paket_membership pm
        JOIN jenis_keanggotaan jk ON pm.id_jenis = jk.id_jenis
        WHERE pm.id_anggota = :id AND pm.status_aktif = true
        ORDER BY pm.tanggal_expired DESC
        LIMIT 1
    ");
    $mem_stmt->execute([':id' => $id_anggota]);
    $membership = $mem_stmt->fetch();
} catch (PDOException $e) {
    $membership = null;
}

$membership_name = $membership ? $membership['nama_jenis'] : 'Non-Member';
$member_id = $membership ? ('LPG-' . str_pad($membership['id_paket'], 5, '0', STR_PAD_LEFT)) : '-';
$expired_formatted = $membership ? formatTanggalIndonesia($membership['tanggal_expired']) : '-';

// ==============================
// Fetch Total Booking Selesai
// ==============================
try {
    $bk_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM booking_fasilitas 
        WHERE id_anggota = :id AND status_booking = 'Selesai'
    ");
    $bk_stmt->execute([':id' => $id_anggota]);
    $total_booking_selesai = $bk_stmt->fetchColumn();
} catch (PDOException $e) {
    $total_booking_selesai = 0;
}

// Inisial untuk avatar
$nama_display = $anggota['nama'];
$parts = preg_split('/\s+/', trim($nama_display));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));

// Badge warna berdasarkan tier membership
$badge_class = 'bg-surface-container-highest text-on-surface-variant';
if (strtolower($membership_name) === 'gold') {
    $badge_class = 'peach-gradient text-on-secondary';
} elseif (strtolower($membership_name) === 'platinum') {
    $badge_class = 'bg-primary-fixed-dim text-background';
}
?>
<!DOCTYPE html>
<html class="dark" lang="id"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Profil Saya - Lapangin</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<style>
        body {
            background-color: #101319;
            color: #e1e2ea;
            font-family: 'Inter', sans-serif;
        }
        .font-headline { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        .glowing-shadow-lime {
            box-shadow: 0 0 20px -5px rgba(162, 216, 1, 0.15);
        }
        
        .glass-card {
            background: rgba(29, 32, 38, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(162, 216, 1, 0.05);
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }

        input:focus {
            outline: none;
            border-color: #a2d801 !important;
            box-shadow: 0 0 0 2px rgba(162, 216, 1, 0.2);
        }

        .peach-gradient {
            background: linear-gradient(135deg, #ffb59d 0%, #ff8a65 100%);
        }
    </style>
<script id="tailwind-config">
        tailwind.config = {
          darkMode: "class",
          theme: {
            extend: {
              "colors": {
                      "primary-fixed-dim": "#a2d801",
                      "error": "#ffb4ab",
                      "on-primary": "#263500",
                      "inverse-on-surface": "#2d3037",
                      "on-secondary-container": "#ffddd2",
                      "tertiary": "#ffffff",
                      "on-secondary": "#5d1900",
                      "primary-fixed": "#bdf532",
                      "surface-tint": "#a2d801",
                      "background": "#101319",
                      "outline-variant": "#434934",
                      "surface-dim": "#101319",
                      "surface-container-low": "#191c22",
                      "on-tertiary-fixed": "#002109",
                      "on-error": "#690005",
                      "on-secondary-fixed": "#390c00",
                      "surface-variant": "#32353b",
                      "on-tertiary-container": "#007432",
                      "inverse-surface": "#e1e2ea",
                      "on-error-container": "#ffdad6",
                      "tertiary-fixed": "#6bff8f",
                      "surface-container": "#1d2026",
                      "tertiary-fixed-dim": "#4ae176",
                      "primary": "#ffffff",
                      "tertiary-container": "#6bff8f",
                      "secondary-container": "#b83900",
                      "surface-container-highest": "#32353b",
                      "on-tertiary-fixed-variant": "#005321",
                      "on-tertiary": "#003915",
                      "on-surface": "#e1e2ea",
                      "on-primary-fixed": "#141f00",
                      "secondary-fixed-dim": "#ffb59d",
                      "surface": "#101319",
                      "surface-container-lowest": "#0b0e14",
                      "surface-bright": "#363940",
                      "error-container": "#93000a",
                      "secondary": "#ffb59d",
                      "inverse-primary": "#4c6700",
                      "outline": "#8d937b",
                      "on-background": "#e1e2ea",
                      "on-primary-container": "#516e00",
                      "secondary-fixed": "#ffdbd0",
                      "on-primary-fixed-variant": "#384e00",
                      "on-secondary-fixed-variant": "#832600",
                      "primary-container": "#bdf532",
                      "surface-container-high": "#272a30",
                      "on-surface-variant": "#c3c9ae"
              },
              "borderRadius": {
                      "DEFAULT": "0.25rem",
                      "lg": "0.5rem",
                      "xl": "0.75rem",
                      "full": "9999px"
              },
              "spacing": {
                      "section-gap": "64px",
                      "container-padding": "24px",
                      "gutter": "16px",
                      "card-padding": "20px",
                      "base": "8px"
              },
              "fontFamily": {
                      "label-md": ["Inter"],
                      "body-lg": ["Inter"],
                      "display-lg-mobile": ["Plus Jakarta Sans"],
                      "headline-md": ["Plus Jakarta Sans"],
                      "body-sm": ["Inter"],
                      "headline-lg": ["Plus Jakarta Sans"],
                      "display-lg": ["Plus Jakarta Sans"],
                      "body-md": ["Inter"],
                      "headline-sm": ["Plus Jakarta Sans"],
                      "label-sm": ["Inter"]
              },
              "fontSize": {
                      "label-md": ["14px", {"lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600"}],
                      "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                      "display-lg-mobile": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                      "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "700"}],
                      "body-sm": ["14px", {"lineHeight": "20px", "fontWeight": "400"}],
                      "headline-lg": ["32px", {"lineHeight": "40px", "fontWeight": "700"}],
                      "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                      "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                      "headline-sm": ["20px", {"lineHeight": "28px", "fontWeight": "600"}],
                      "label-sm": ["12px", {"lineHeight": "14px", "fontWeight": "500"}]
              }
            },
          },
        }
    </script>
</head>
<body class="min-h-screen selection:bg-primary-fixed-dim selection:text-background">
<?php include 'navbar.php'; ?>

<main class="max-w-7xl mx-auto px-container-padding py-10 space-y-section-gap">

<?php if ($success_msg): ?>
<div class="bg-tertiary-container/10 border border-tertiary-fixed-dim/30 text-tertiary-fixed-dim px-6 py-4 rounded-lg flex items-center gap-3">
<span class="material-symbols-outlined">check_circle</span>
<span class="font-body-md text-body-md"><?= htmlspecialchars($success_msg) ?></span>
</div>
<?php endif; ?>
<?php if ($error_msg): ?>
<div class="bg-error-container/10 border border-error/30 text-error px-6 py-4 rounded-lg flex items-center gap-3">
<span class="material-symbols-outlined">error</span>
<span class="font-body-md text-body-md"><?= htmlspecialchars($error_msg) ?></span>
</div>
<?php endif; ?>

<!-- Hero Section Profil -->
<section class="relative">
<div class="bg-surface-container rounded-xl p-8 md:p-12 flex flex-col md:flex-row items-center md:items-start space-y-6 md:space-y-0 md:space-x-10 glowing-shadow-lime border border-outline-variant/10">
<div class="relative">
<div class="w-32 h-32 md:w-40 md:h-40 rounded-full bg-surface-container-highest flex items-center justify-center border-4 border-surface-container-high overflow-hidden">
<span class="font-headline-lg text-display-lg-mobile md:text-display-lg text-primary-fixed-dim"><?= htmlspecialchars($initials) ?></span>
</div>
</div>
<div class="flex-1 text-center md:text-left">
<div class="flex flex-col md:flex-row md:items-center md:space-x-4 mb-2">
<h1 class="font-headline-lg text-headline-lg text-on-surface"><?= htmlspecialchars($anggota['nama']) ?></h1>
<span class="<?= $badge_class ?> px-4 py-1 rounded-full text-label-md font-bold uppercase tracking-wider inline-block mt-2 md:mt-0 shadow-lg shadow-secondary/20"><?= htmlspecialchars($membership_name) ?> <?= $membership ? 'Member' : '' ?></span>
</div>
<div class="flex flex-col md:flex-row md:items-center space-y-2 md:space-y-0 md:space-x-6 text-on-surface-variant font-body-md">
<div class="flex items-center justify-center md:justify-start">
<span class="material-symbols-outlined mr-2 text-primary-fixed-dim">mail</span>
                            <?= htmlspecialchars($anggota['email']) ?>
                        </div>
<div class="flex items-center justify-center md:justify-start">
<span class="material-symbols-outlined mr-2 text-primary-fixed-dim">verified_user</span>
                            ID Member: <?= htmlspecialchars($member_id) ?>
                        </div>
</div>
</div>
</div>
</section>

<!-- Summary Widgets -->
<section class="grid grid-cols-1 md:grid-cols-3 gap-gutter">
<div class="bg-surface-container-low p-card-padding rounded-xl border border-outline-variant/10 flex items-center space-x-4 glowing-shadow-lime">
<div class="w-12 h-12 rounded-lg bg-primary-fixed-dim/10 flex items-center justify-center">
<span class="material-symbols-outlined text-primary-fixed-dim" style="font-variation-settings: 'FILL' 1;">event_available</span>
</div>
<div>
<p class="text-on-surface-variant text-label-sm uppercase font-bold tracking-widest">Total Booking</p>
<p class="text-on-surface font-headline-md text-headline-md"><?= (int)$total_booking_selesai ?> <span class="text-body-sm font-normal text-on-surface-variant">Selesai</span></p>
</div>
</div>
<div class="bg-surface-container-low p-card-padding rounded-xl border border-outline-variant/10 flex items-center space-x-4 glowing-shadow-lime">
<div class="w-12 h-12 rounded-lg bg-secondary/10 flex items-center justify-center">
<span class="material-symbols-outlined text-secondary" style="font-variation-settings: 'FILL' 1;">workspace_premium</span>
</div>
<div>
<p class="text-on-surface-variant text-label-sm uppercase font-bold tracking-widest">Status Membership</p>
<p class="text-on-surface font-headline-md text-headline-md"><?= htmlspecialchars($membership_name) ?></p>
</div>
</div>
<div class="bg-surface-container-low p-card-padding rounded-xl border border-outline-variant/10 flex items-center space-x-4 glowing-shadow-lime">
<div class="w-12 h-12 rounded-lg bg-primary-fixed-dim/10 flex items-center justify-center">
<span class="material-symbols-outlined text-primary-fixed-dim" style="font-variation-settings: 'FILL' 1;">calendar_month</span>
</div>
<div>
<p class="text-on-surface-variant text-label-sm uppercase font-bold tracking-widest">Masa Berlaku</p>
<p class="text-on-surface font-headline-md text-headline-md"><?= htmlspecialchars($expired_formatted) ?></p>
</div>
</div>
</section>

<!-- Main Content Forms -->
<section class="grid grid-cols-1 lg:grid-cols-2 gap-section-gap">
<!-- Card Informasi Akun -->
<div class="space-y-8">
<div class="flex items-center space-x-2">
<span class="w-2 h-8 bg-primary-fixed-dim rounded-full"></span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Informasi Akun</h2>
</div>
<form method="POST" action="profil.php" class="bg-surface-container-high p-8 rounded-xl border border-outline-variant/10 space-y-6">
<div class="space-y-2">
<label class="text-label-md text-on-surface-variant block">Nama Lengkap</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">person</span>
<input class="w-full bg-surface-container-highest border border-outline-variant rounded-lg py-3 pl-12 pr-4 text-on-surface font-body-md transition-all" type="text" name="nama" value="<?= htmlspecialchars($anggota['nama']) ?>" required/>
</div>
</div>
<div class="space-y-2">
<label class="text-label-md text-on-surface-variant block">Email</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">mail</span>
<input class="w-full bg-surface-container-highest border border-outline-variant rounded-lg py-3 pl-12 pr-4 text-on-surface font-body-md transition-all" type="email" name="email" value="<?= htmlspecialchars($anggota['email']) ?>" required/>
</div>
</div>
<div class="space-y-2">
<label class="text-label-md text-on-surface-variant block">Nomor Telepon</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">call</span>
<input class="w-full bg-surface-container-highest border border-outline-variant rounded-lg py-3 pl-12 pr-4 text-on-surface font-body-md transition-all" type="text" name="no_hp" value="<?= htmlspecialchars($anggota['no_hp'] ?? '') ?>"/>
</div>
</div>
<div class="space-y-2">
<label class="text-label-md text-on-surface-variant block">Tanggal Bergabung</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">history</span>
<input class="w-full bg-surface-container-low border border-outline-variant/30 rounded-lg py-3 pl-12 pr-4 text-on-surface-variant font-body-md cursor-not-allowed" disabled="" type="text" value="<?= htmlspecialchars(formatTanggalIndonesia($anggota['tanggal_daftar'])) ?>"/>
</div>
</div>
<button type="submit" name="update_profil" value="1" class="w-full bg-primary-fixed-dim text-background font-label-md py-4 rounded-lg hover:brightness-110 active:scale-[0.98] transition-all shadow-lg shadow-primary-fixed-dim/10">
                        Simpan Perubahan
                    </button>
</form>
</div>
<!-- Card Ubah Password -->
<div class="space-y-8">
<div class="flex items-center space-x-2">
<span class="w-2 h-8 bg-secondary rounded-full"></span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Keamanan Akun</h2>
</div>
<form method="POST" action="profil.php" class="bg-surface-container-high p-8 rounded-xl border border-outline-variant/10 space-y-6">
<div class="space-y-2">
<label class="text-label-md text-on-surface-variant block">Password Lama</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">lock</span>
<input class="w-full bg-surface-container-highest border border-outline-variant rounded-lg py-3 pl-12 pr-12 text-on-surface font-body-md transition-all" placeholder="••••••••" type="password" name="password_lama" required/>
<button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-primary-fixed-dim">
<span class="material-symbols-outlined">visibility</span>
</button>
</div>
</div>
<div class="space-y-2">
<label class="text-label-md text-on-surface-variant block">Password Baru</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">vpn_key</span>
<input class="w-full bg-surface-container-highest border border-outline-variant rounded-lg py-3 pl-12 pr-12 text-on-surface font-body-md transition-all" placeholder="••••••••" type="password" name="password_baru" minlength="8" required/>
<button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-primary-fixed-dim">
<span class="material-symbols-outlined">visibility</span>
</button>
</div>
<p class="text-label-sm text-on-surface-variant mt-1">Minimal 8 karakter dengan kombinasi angka dan simbol.</p>
</div>
<div class="space-y-2">
<label class="text-label-md text-on-surface-variant block">Konfirmasi Password Baru</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">check_circle</span>
<input class="w-full bg-surface-container-highest border border-outline-variant rounded-lg py-3 pl-12 pr-12 text-on-surface font-body-md transition-all" placeholder="••••••••" type="password" name="password_konfirmasi" required/>
</div>
</div>
<button type="submit" name="update_password" value="1" class="w-full border-2 border-primary-fixed-dim text-primary-fixed-dim font-label-md py-4 rounded-lg hover:bg-primary-fixed-dim/5 transition-all">
                        Perbarui Password
                    </button>
</form>
</div>
</section>
</main>
<!-- Footer -->
<footer class="bg-surface-container-lowest border-t border-outline-variant mt-20">
<div class="max-w-7xl mx-auto px-container-padding pb-10 pt-10 text-center">
<p class="font-body-sm text-body-sm text-on-surface-variant">© 2024 Lapangin. All rights reserved.</p>
</div>
</footer>
<script>
        // Password Toggle Script
        document.querySelectorAll('button .material-symbols-outlined').forEach(btn => {
            if (btn.innerText === 'visibility') {
                btn.parentElement.addEventListener('click', function(e) {
                    e.preventDefault();
                    const input = this.parentElement.querySelector('input');
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.querySelector('span').innerText = 'visibility_off';
                    } else {
                        input.type = 'password';
                        this.querySelector('span').innerText = 'visibility';
                    }
                });
            }
        });

        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                if(input.parentElement.previousElementSibling) input.parentElement.previousElementSibling.classList.add('text-primary-fixed-dim');
            });
            input.addEventListener('blur', () => {
                if(input.parentElement.previousElementSibling) input.parentElement.previousElementSibling.classList.remove('text-primary-fixed-dim');
            });
        });
    </script>
</body></html>
