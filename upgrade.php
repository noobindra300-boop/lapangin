<?php
require_once 'koneksi.php';

// Wajib login
if (!isset($_SESSION['id_anggota'])) {
    header('Location: login.php');
    exit;
}
$id_anggota = $_SESSION['id_anggota'];

// Ambil id_jenis yang mau dipilih (dari query string keanggotaan.php)
$id_jenis = isset($_GET['id_jenis']) ? (int)$_GET['id_jenis'] : (isset($_POST['id_jenis']) ? (int)$_POST['id_jenis'] : 0);

if ($id_jenis <= 0) {
    header('Location: keanggotaan.php');
    exit;
}

// Ambil detail paket tujuan
$stmt = $pdo->prepare("SELECT * FROM jenis_keanggotaan WHERE id_jenis = :id_jenis LIMIT 1");
$stmt->execute([':id_jenis' => $id_jenis]);
$paket_tujuan = $stmt->fetch();

if (!$paket_tujuan) {
    header('Location: keanggotaan.php');
    exit;
}

// Ambil membership aktif user saat ini (kalau ada)
$stmt = $pdo->prepare("
    SELECT pm.*, jk.nama_jenis 
    FROM paket_membership pm 
    JOIN jenis_keanggotaan jk ON pm.id_jenis = jk.id_jenis 
    WHERE pm.id_anggota = :id_anggota AND pm.status_aktif = true 
    LIMIT 1
");
$stmt->execute([':id_anggota' => $id_anggota]);
$membership_lama = $stmt->fetch();

$current_label = $membership_lama ? $membership_lama['nama_jenis'] : 'Reguler';

// Cegah upgrade ke paket yang sama dengan yang sedang aktif
if ($membership_lama && (int)$membership_lama['id_jenis'] === $id_jenis) {
    header('Location: keanggotaan.php?info=sudah_aktif');
    exit;
}

$error = '';
$sukses = false;

// Proses submit konfirmasi & bayar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode_bayar = trim($_POST['payment'] ?? 'QRIS');

    try {
        $pdo->beginTransaction();

        // Nonaktifkan membership lama (kalau ada)
        if ($membership_lama) {
            $nonaktif = $pdo->prepare("UPDATE paket_membership SET status_aktif = false WHERE id_paket = :id_paket");
            $nonaktif->execute([':id_paket' => $membership_lama['id_paket']]);
        }

        // Insert membership baru
        $tanggal_mulai = date('Y-m-d');
        $tanggal_expired = date('Y-m-d', strtotime('+' . (int)$paket_tujuan['durasi_hari'] . ' days'));

        $insert = $pdo->prepare("
            INSERT INTO paket_membership (id_anggota, id_jenis, tanggal_mulai, tanggal_expired, status_aktif) 
            VALUES (:id_anggota, :id_jenis, :tanggal_mulai, :tanggal_expired, true)
        ");
        $insert->execute([
            ':id_anggota' => $id_anggota,
            ':id_jenis' => $id_jenis,
            ':tanggal_mulai' => $tanggal_mulai,
            ':tanggal_expired' => $tanggal_expired
        ]);

        $pdo->commit();
        $sukses = true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Gagal memproses upgrade: ' . $e->getMessage();
    }
}

if ($sukses) {
    header('Location: keanggotaan.php?upgrade=sukses');
    exit;
}

// Hitung tanggal untuk ditampilkan di modal (preview, belum disimpan)
$preview_mulai = date('Y-m-d');
$preview_expired = date('Y-m-d', strtotime('+' . (int)$paket_tujuan['durasi_hari'] . ' days'));
?>
<!DOCTYPE html>

<html class="dark" lang="id"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Konfirmasi Upgrade Membership | Lapangin</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "surface": "#101319",
                        "surface-tint": "#a2d801",
                        "on-surface": "#e1e2ea",
                        "secondary-container": "#b83900",
                        "tertiary-container": "#6bff8f",
                        "secondary": "#ffb59d",
                        "on-error-container": "#ffdad6",
                        "surface-variant": "#32353b",
                        "primary-fixed-dim": "#a2d801",
                        "on-surface-variant": "#c3c9ae",
                        "background": "#101319",
                        "primary-fixed": "#bdf532",
                        "error-container": "#93000a",
                        "surface-container-lowest": "#0b0e14",
                        "secondary-fixed": "#ffdbd0",
                        "surface-container-highest": "#32353b",
                        "outline": "#8d937b",
                        "surface-container-low": "#191c22",
                        "on-tertiary-container": "#007432",
                        "outline-variant": "#434934",
                        "secondary-fixed-dim": "#ffb59d",
                        "primary": "#ffffff",
                        "on-tertiary-fixed": "#002109",
                        "on-primary-container": "#516e00",
                        "on-primary-fixed-variant": "#384e00",
                        "on-tertiary": "#003915",
                        "on-secondary": "#5d1900",
                        "inverse-surface": "#e1e2ea",
                        "surface-container": "#1d2026",
                        "on-secondary-fixed": "#390c00",
                        "surface-bright": "#363940",
                        "inverse-primary": "#4c6700",
                        "tertiary-fixed-dim": "#4ae176",
                        "surface-container-high": "#272a30",
                        "tertiary-fixed": "#6bff8f",
                        "inverse-on-surface": "#2d3037",
                        "surface-dim": "#101319",
                        "primary-container": "#bdf532",
                        "on-primary": "#263500",
                        "on-background": "#e1e2ea",
                        "tertiary": "#ffffff",
                        "on-error": "#690005",
                        "on-tertiary-fixed-variant": "#005321",
                        "on-secondary-fixed-variant": "#832600",
                        "on-secondary-container": "#ffddd2",
                        "on-primary-fixed": "#141f00",
                        "error": "#ffb4ab"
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
                        "card-padding": "20px",
                        "gutter": "16px",
                        "base": "8px"
                    },
                    "fontFamily": {
                        "headline-sm": ["Plus Jakarta Sans"],
                        "headline-md": ["Plus Jakarta Sans"],
                        "label-md": ["Inter"],
                        "display-lg-mobile": ["Plus Jakarta Sans"],
                        "label-sm": ["Inter"],
                        "headline-lg": ["Plus Jakarta Sans"],
                        "body-md": ["Inter"],
                        "body-lg": ["Inter"],
                        "display-lg": ["Plus Jakarta Sans"],
                        "body-sm": ["Inter"]
                    },
                    "fontSize": {
                        "headline-sm": ["20px", { "lineHeight": "28px", "fontWeight": "600" }],
                        "headline-md": ["24px", { "lineHeight": "32px", "fontWeight": "700" }],
                        "label-md": ["14px", { "lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600" }],
                        "display-lg-mobile": ["32px", { "lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "800" }],
                        "label-sm": ["12px", { "lineHeight": "14px", "fontWeight": "500" }],
                        "headline-lg": ["32px", { "lineHeight": "40px", "fontWeight": "700" }],
                        "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                        "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                        "display-lg": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800" }],
                        "body-sm": ["14px", { "lineHeight": "20px", "fontWeight": "400" }]
                    }
                },
            },
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .modal-blur {
            backdrop-filter: blur(12px);
            background-color: rgba(11, 14, 20, 0.85);
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #32353b;
            border-radius: 10px;
        }
        .peach-gradient {
            background: linear-gradient(135deg, #ffb59d 0%, #b83900 100%);
        }
        .gold-glow {
            box-shadow: 0 10px 30px -10px rgba(184, 57, 0, 0.4);
        }
    </style>
</head>
<body class="bg-surface font-body-md text-on-surface">
<!-- Mock Background Page -->
<div class="fixed inset-0 overflow-hidden pointer-events-none select-none z-0">
<div class="w-full h-full p-container-padding">
<header class="flex justify-between items-center py-4">
<div class="font-headline-md text-headline-md font-bold text-primary-fixed-dim">Lapangin</div>
<div class="flex gap-4">
<span class="material-symbols-outlined text-on-surface-variant">notifications</span>
<span class="material-symbols-outlined text-on-surface-variant">shopping_cart</span>
</div>
</header>
<div class="grid grid-cols-2 gap-4 mt-8">
<div class="h-48 bg-surface-container rounded-xl"></div>
<div class="h-48 bg-surface-container rounded-xl"></div>
<div class="h-96 col-span-2 bg-surface-container rounded-xl"></div>
</div>
</div>
</div>
<!-- Modal Backdrop -->
<div class="fixed inset-0 modal-blur flex items-center justify-center z-50 p-4">
<!-- Modal Container -->
<div class="bg-surface-container w-full max-w-[480px] max-h-[921px] rounded-xl flex flex-col shadow-2xl overflow-hidden border border-outline-variant">
<!-- Header -->
<div class="px-container-padding py-6 flex justify-between items-center border-b border-outline-variant">
<h1 class="font-headline-sm text-headline-sm text-on-surface">Konfirmasi Upgrade Membership</h1>
<a href="keanggotaan.php" class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-surface-container-highest transition-colors active:scale-95">
<span class="material-symbols-outlined text-on-surface-variant">close</span>
</a>
</div>

<form action="upgrade.php" method="POST">
<input type="hidden" name="id_jenis" value="<?= (int)$id_jenis ?>">

<!-- Scrollable Content -->
<div class="flex-1 overflow-y-auto custom-scrollbar px-container-padding py-6 space-y-6">

<?php if ($error): ?>
<div class="p-4 rounded-lg bg-error-container/20 border border-error/30 text-error font-body-sm text-body-sm">
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<!-- Selection Summary (Gold Card) -->
<div class="peach-gradient p-6 rounded-xl gold-glow text-surface relative overflow-hidden">
<div class="absolute -right-4 -bottom-4 opacity-10">
<span class="material-symbols-outlined text-[120px]" style="font-variation-settings: 'FILL' 1;">workspace_premium</span>
</div>
<div class="relative z-10">
<div class="flex items-center gap-3 mb-2">
<span class="material-symbols-outlined text-surface" style="font-variation-settings: 'FILL' 1;">workspace_premium</span>
<span class="font-headline-sm text-headline-sm font-bold"><?= htmlspecialchars($paket_tujuan['nama_jenis']) ?> Member</span>
</div>
<div class="font-headline-md text-headline-md font-extrabold mb-4"><?= formatRupiah($paket_tujuan['harga_paket']) ?> <span class="text-label-md font-medium">/ <?= (int)$paket_tujuan['durasi_hari'] ?> Hari</span></div>
<ul class="space-y-2">
<li class="flex items-center gap-2 text-body-sm font-medium">
<span class="material-symbols-outlined text-[18px]">check_circle</span>
                                Diskon <?= htmlspecialchars($paket_tujuan['diskon_persen']) ?>% semua lapangan
                            </li>
</ul>
</div>
</div>
<!-- Upgrade Info (Transition) -->
<div class="bg-surface-container-low p-4 rounded-xl flex items-center justify-center gap-6 border border-outline-variant">
<div class="flex flex-col items-center gap-1">
<span class="text-label-sm text-on-surface-variant uppercase">Current</span>
<div class="px-3 py-1 bg-surface-variant text-on-surface rounded-full text-label-md font-bold"><?= htmlspecialchars($current_label) ?></div>
</div>
<span class="material-symbols-outlined text-secondary">trending_flat</span>
<div class="flex flex-col items-center gap-1">
<span class="text-label-sm text-secondary uppercase">Upgrade</span>
<div class="px-3 py-1 bg-secondary text-surface rounded-full text-label-md font-bold"><?= htmlspecialchars($paket_tujuan['nama_jenis']) ?></div>
</div>
</div>
<!-- Payment Details -->
<div class="space-y-3">
<h3 class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Informasi Pembayaran</h3>
<div class="bg-surface-container-high rounded-xl p-4 space-y-3 border border-outline-variant">
<div class="flex justify-between items-center">
<span class="text-body-sm text-on-surface-variant">Tanggal Mulai</span>
<span class="text-body-sm text-on-surface font-medium"><?= formatTanggalIndonesia($preview_mulai) ?> (Hari ini)</span>
</div>
<div class="flex justify-between items-center">
<span class="text-body-sm text-on-surface-variant">Berlaku Hingga</span>
<span class="text-body-sm text-on-surface font-medium"><?= formatTanggalIndonesia($preview_expired) ?></span>
</div>
<div class="pt-3 border-t border-outline-variant flex justify-between items-center">
<span class="text-body-md text-on-surface font-semibold">Total Pembayaran</span>
<span class="font-headline-sm text-headline-sm text-secondary"><?= formatRupiah($paket_tujuan['harga_paket']) ?></span>
</div>
</div>
</div>
<!-- Payment Methods -->
<div class="space-y-3">
<h3 class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Pilih Metode Pembayaran</h3>
<div class="space-y-2">
<!-- QRIS -->
<label class="group relative flex items-center p-4 bg-surface-container-high rounded-xl border border-outline-variant cursor-pointer hover:bg-surface-variant transition-all has-[:checked]:border-secondary has-[:checked]:bg-secondary/5">
<input checked class="hidden" name="payment" type="radio" value="QRIS"/>
<div class="w-10 h-10 flex items-center justify-center bg-surface-container-highest rounded-lg group-hover:bg-surface-container transition-colors">
<span class="material-symbols-outlined text-secondary">qr_code_2</span>
</div>
<div class="ml-4 flex-1">
<p class="text-body-md font-bold text-on-surface">QRIS</p>
<p class="text-label-sm text-on-surface-variant">DANA, OVO, ShopeePay, LinkAja</p>
</div>
<div class="w-5 h-5 rounded-full border-2 border-outline group-has-[:checked]:border-secondary group-has-[:checked]:bg-secondary flex items-center justify-center transition-all">
<div class="w-2 h-2 bg-surface rounded-full opacity-0 group-has-[:checked]:opacity-100"></div>
</div>
</label>
<!-- GoPay / E-Wallet -->
<label class="group relative flex items-center p-4 bg-surface-container-high rounded-xl border border-outline-variant cursor-pointer hover:bg-surface-variant transition-all has-[:checked]:border-secondary has-[:checked]:bg-secondary/5">
<input class="hidden" name="payment" type="radio" value="E-Wallet"/>
<div class="w-10 h-10 flex items-center justify-center bg-surface-container-highest rounded-lg group-hover:bg-surface-container transition-colors">
<span class="material-symbols-outlined text-secondary">account_balance_wallet</span>
</div>
<div class="ml-4 flex-1">
<p class="text-body-md font-bold text-on-surface">GoPay / E-Wallet</p>
<p class="text-label-sm text-on-surface-variant">Konfirmasi instan via aplikasi Gojek</p>
</div>
<div class="w-5 h-5 rounded-full border-2 border-outline group-has-[:checked]:border-secondary group-has-[:checked]:bg-secondary flex items-center justify-center transition-all">
<div class="w-2 h-2 bg-surface rounded-full opacity-0 group-has-[:checked]:opacity-100"></div>
</div>
</label>
<!-- Bank Transfer -->
<label class="group relative flex items-center p-4 bg-surface-container-high rounded-xl border border-outline-variant cursor-pointer hover:bg-surface-variant transition-all has-[:checked]:border-secondary has-[:checked]:bg-secondary/5">
<input class="hidden" name="payment" type="radio" value="Transfer"/>
<div class="w-10 h-10 flex items-center justify-center bg-surface-container-highest rounded-lg group-hover:bg-surface-container transition-colors">
<span class="material-symbols-outlined text-secondary">account_balance</span>
</div>
<div class="ml-4 flex-1">
<p class="text-body-md font-bold text-on-surface">Virtual Account</p>
<p class="text-label-sm text-on-surface-variant">BCA, Mandiri, BNI, BRI</p>
</div>
<div class="w-5 h-5 rounded-full border-2 border-outline group-has-[:checked]:border-secondary group-has-[:checked]:bg-secondary flex items-center justify-center transition-all">
<div class="w-2 h-2 bg-surface rounded-full opacity-0 group-has-[:checked]:opacity-100"></div>
</div>
</label>
</div>
</div>
</div>
<!-- Footer -->
<div class="p-container-padding space-y-3 bg-surface-container">
<button type="submit" class="w-full py-4 bg-secondary text-surface font-headline-sm rounded-xl font-bold shadow-lg shadow-secondary/20 hover:brightness-110 active:scale-[0.98] transition-all">
                    Konfirmasi &amp; Bayar
                </button>
<a href="keanggotaan.php" class="block w-full py-2 text-center text-on-surface-variant font-label-md hover:text-on-surface transition-colors">
                    Batal
                </a>
</div>
</form>
</div>
</div>
<!-- Script for simple interaction -->
<script>
        document.querySelectorAll('label').forEach(label => {
            label.addEventListener('click', () => {
                const radio = label.querySelector('input[type="radio"]');
                if(radio) radio.checked = true;
            });
        });
    </script>
</body></html>
