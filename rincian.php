<?php
require_once 'koneksi.php';

// Wajib login
if (!isset($_SESSION['id_anggota'])) {
    header('Location: login.php');
    exit;
}

$id_anggota = $_SESSION['id_anggota'];
$id_booking = isset($_GET['id_booking']) ? (int)$_GET['id_booking'] : 0;
$error = '';

if ($id_booking <= 0) {
    header('Location: booking_saya.php');
    exit;
}

// ================== PROSES BATALKAN BOOKING ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'batalkan') {
    try {
        $cek = $pdo->prepare("SELECT status_booking FROM booking_fasilitas WHERE id_booking = :id AND id_anggota = :id_anggota");
        $cek->execute([':id' => $id_booking, ':id_anggota' => $id_anggota]);
        $b = $cek->fetch();

        if ($b && in_array(strtolower($b['status_booking']), ['menunggu', 'terkonfirmasi'])) {
            $upd = $pdo->prepare("UPDATE booking_fasilitas SET status_booking = 'Dibatalkan' WHERE id_booking = :id AND id_anggota = :id_anggota");
            $upd->execute([':id' => $id_booking, ':id_anggota' => $id_anggota]);
            header('Location: booking_saya.php?status=cancelled');
            exit;
        } else {
            $error = 'Booking ini tidak dapat dibatalkan.';
        }
    } catch (PDOException $e) {
        $error = 'Gagal membatalkan booking. Silakan coba lagi.';
    }
}

// ================== FETCH DETAIL BOOKING ==================
try {
    $stmt = $pdo->prepare("
        SELECT b.*, f.nama_fasilitas, f.id_tipe, t.nama_tipe
        FROM booking_fasilitas b
        JOIN fasilitas_olahraga f ON f.id_fasilitas = b.id_fasilitas
        JOIN tipe_fasilitas t ON t.id_tipe = f.id_tipe
        WHERE b.id_booking = :id AND b.id_anggota = :id_anggota
        LIMIT 1
    ");
    $stmt->execute([':id' => $id_booking, ':id_anggota' => $id_anggota]);
    $booking = $stmt->fetch();
} catch (PDOException $e) {
    $booking = null;
}

if (!$booking) {
    header('Location: booking_saya.php');
    exit;
}

// ================== FETCH DATA PELATIH (JIKA ADA) ==================
try {
    $pelatih_stmt = $pdo->prepare("
        SELECT bp.*, p.nama AS nama_pelatih, p.spesialisasi
        FROM booking_pelatih bp
        JOIN pelatih p ON p.id_pelatih = bp.id_pelatih
        WHERE bp.id_booking = :id
        LIMIT 1
    ");
    $pelatih_stmt->execute([':id' => $id_booking]);
    $pelatih = $pelatih_stmt->fetch();
} catch (PDOException $e) {
    $pelatih = null;
}

// ================== FETCH DATA PEMBAYARAN ==================
try {
    $bayar_stmt = $pdo->prepare("
        SELECT * FROM pembayaran_booking WHERE id_booking = :id ORDER BY id_pembayaran DESC LIMIT 1
    ");
    $bayar_stmt->execute([':id' => $id_booking]);
    $pembayaran = $bayar_stmt->fetch();
} catch (PDOException $e) {
    $pembayaran = null;
}

// ================== FETCH MEMBERSHIP AKTIF (UNTUK DISKON) ==================
try {
    $mem_stmt = $pdo->prepare("
        SELECT jk.nama_jenis, jk.diskon_persen
        FROM paket_membership pm
        JOIN jenis_keanggotaan jk ON pm.id_jenis = jk.id_jenis
        WHERE pm.id_anggota = :id_anggota AND pm.status_aktif = true
        LIMIT 1
    ");
    $mem_stmt->execute([':id_anggota' => $id_anggota]);
    $membership = $mem_stmt->fetch();
} catch (PDOException $e) {
    $membership = null;
}

// ================== HITUNG RINCIAN BIAYA ==================
$biaya_pelatih = $pelatih ? (float)$pelatih['biaya_pelatih'] : 0;
$total_biaya = (float)$booking['total_biaya'];
$biaya_lapangan = $total_biaya - $biaya_pelatih; // total_biaya sudah termasuk diskon dari saat booking dibuat

$diskon_persen = 0;
$diskon_nominal = 0;
if ($membership && (float)$membership['diskon_persen'] > 0) {
    $diskon_persen = (float)$membership['diskon_persen'];
    // Estimasi nominal diskon berdasarkan subtotal sebelum diskon
    $subtotal_sebelum_diskon = ($biaya_lapangan + $biaya_pelatih) / (1 - ($diskon_persen / 100));
    $diskon_nominal = $subtotal_sebelum_diskon - ($biaya_lapangan + $biaya_pelatih);
}

// ================== ID BOOKING DISPLAY ==================
$id_booking_display = 'LPG-BK-' . str_pad($booking['id_booking'], 5, '0', STR_PAD_LEFT);

// ================== STATUS BOOKING & WARNA BADGE ==================
$status = strtolower($booking['status_booking']);
$status_label = ucwords($booking['status_booking']);
$status_badge_class = 'bg-surface-container-highest text-on-surface-variant';
if ($status === 'terkonfirmasi') {
    $status_badge_class = 'bg-surface-tint/20 text-surface-tint';
} elseif ($status === 'selesai') {
    $status_badge_class = 'bg-tertiary-fixed/20 text-tertiary-fixed';
} elseif ($status === 'menunggu') {
    $status_badge_class = 'bg-secondary/20 text-secondary';
} elseif ($status === 'dibatalkan') {
    $status_badge_class = 'bg-error/20 text-error';
} elseif ($status === 'expired') {
    $status_badge_class = 'bg-outline-variant/40 text-on-surface-variant';
}

$bisa_dibatalkan = in_array($status, ['menunggu', 'terkonfirmasi']);

// ================== STATUS PEMBAYARAN & ICON METODE ==================
$metode_icon = 'payments';
$metode_label = '-';
$status_bayar_label = '-';
$status_bayar_class = 'bg-surface-container-highest text-on-surface-variant';
$tanggal_bayar_formatted = '-';

if ($pembayaran) {
    $metode_label = $pembayaran['metode_pembayaran'];
    $metode_lower = strtolower($metode_label);
    if ($metode_lower === 'qris') $metode_icon = 'qr_code_2';
    elseif ($metode_lower === 'e-wallet') $metode_icon = 'account_balance_wallet';
    elseif ($metode_lower === 'transfer') $metode_icon = 'account_balance';
    elseif ($metode_lower === 'tunai') $metode_icon = 'payments';

    $status_bayar_label = $pembayaran['status_pembayaran'];
    $sb_lower = strtolower($status_bayar_label);
    if ($sb_lower === 'lunas') {
        $status_bayar_class = 'bg-tertiary-fixed text-on-tertiary';
    } elseif ($sb_lower === 'pending') {
        $status_bayar_class = 'bg-secondary/80 text-on-secondary';
    } elseif ($sb_lower === 'gagal') {
        $status_bayar_class = 'bg-error text-on-error';
    }

    if ($pembayaran['tanggal_bayar']) {
        $tanggal_bayar_formatted = formatTanggalIndonesia($pembayaran['tanggal_bayar']) . ', ' . date('H:i', strtotime($pembayaran['tanggal_bayar']));
    }
}

// ================== ICON OLAHRAGA ==================
$sport_icon = 'sports_tennis';
$tipe_lower = strtolower($booking['nama_tipe']);
if (strpos($tipe_lower, 'futsal') !== false) $sport_icon = 'sports_soccer';
elseif (strpos($tipe_lower, 'basket') !== false) $sport_icon = 'sports_basketball';
elseif (strpos($tipe_lower, 'gym') !== false) $sport_icon = 'fitness_center';
?>
<!DOCTYPE html>
<html class="dark" lang="id"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Rincian Booking - Lapangin</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "surface-container-highest": "#32353b",
                        "on-primary-container": "#516e00",
                        "background": "#101319",
                        "on-secondary": "#5d1900",
                        "secondary-fixed-dim": "#ffb59d",
                        "surface-tint": "#a2d801",
                        "primary-container": "#bdf532",
                        "outline": "#8d937b",
                        "on-secondary-fixed-variant": "#832600",
                        "surface-container-lowest": "#0b0e14",
                        "inverse-primary": "#4c6700",
                        "surface-bright": "#363940",
                        "tertiary": "#ffffff",
                        "tertiary-container": "#6bff8f",
                        "error": "#ffb4ab",
                        "primary": "#ffffff",
                        "primary-fixed": "#bdf532",
                        "surface-variant": "#32353b",
                        "secondary-container": "#b83900",
                        "surface-container-high": "#272a30",
                        "on-primary-fixed-variant": "#384e00",
                        "inverse-on-surface": "#2d3037",
                        "inverse-surface": "#e1e2ea",
                        "primary-fixed-dim": "#a2d801",
                        "surface": "#101319",
                        "on-secondary-container": "#ffddd2",
                        "on-tertiary": "#003915",
                        "surface-dim": "#101319",
                        "outline-variant": "#434934",
                        "on-primary-fixed": "#141f00",
                        "on-tertiary-container": "#007432",
                        "on-surface": "#e1e2ea",
                        "on-secondary-fixed": "#390c00",
                        "surface-container-low": "#191c22",
                        "secondary-fixed": "#ffdbd0",
                        "on-primary": "#263500",
                        "on-error-container": "#ffdad6",
                        "tertiary-fixed-dim": "#4ae176",
                        "error-container": "#93000a",
                        "on-tertiary-fixed-variant": "#005321",
                        "on-background": "#e1e2ea",
                        "tertiary-fixed": "#6bff8f",
                        "surface-container": "#1d2026",
                        "on-tertiary-fixed": "#002109",
                        "on-surface-variant": "#c3c9ae",
                        "secondary": "#ffb59d",
                        "on-error": "#690005"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "base": "8px",
                        "gutter": "16px",
                        "section-gap": "64px",
                        "card-padding": "20px",
                        "container-padding": "24px"
                    },
                    "fontFamily": {
                        "label-md": ["Inter"],
                        "body-sm": ["Inter"],
                        "display-lg": ["Plus Jakarta Sans"],
                        "label-sm": ["Inter"],
                        "headline-md": ["Plus Jakarta Sans"],
                        "headline-lg": ["Plus Jakarta Sans"],
                        "headline-sm": ["Plus Jakarta Sans"],
                        "body-md": ["Inter"],
                        "body-lg": ["Inter"],
                        "display-lg-mobile": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "label-md": ["14px", {"lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600"}],
                        "body-sm": ["14px", {"lineHeight": "20px", "fontWeight": "400"}],
                        "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                        "label-sm": ["12px", {"lineHeight": "14px", "fontWeight": "500"}],
                        "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "700"}],
                        "headline-lg": ["32px", {"lineHeight": "40px", "fontWeight": "700"}],
                        "headline-sm": ["20px", {"lineHeight": "28px", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                        "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                        "display-lg-mobile": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "800"}]
                    }
                },
            },
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }
        .modal-overlay {
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
        }
        @media (max-width: 768px) {
            .modal-container {
                transform: translateY(100%);
                animation: slide-up 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }
        }
        @keyframes slide-up {
            to { transform: translateY(0); }
        }
        .glow-soft {
            box-shadow: 0 20px 40px -15px rgba(162, 216, 1, 0.15);
        }
    </style>
</head>
<body class="bg-background text-on-surface min-h-screen">
<!-- TopNavBar -->
<header class="w-full sticky top-0 z-50 bg-surface-container-low/80 backdrop-blur-md shadow-sm">
<nav class="flex justify-between items-center px-container-padding py-4 max-w-7xl mx-auto">
<a href="beranda.php" class="font-headline-lg text-headline-lg font-extrabold text-primary-fixed dark:text-primary-fixed-dim tracking-tight">Lapangin</a>
<div class="hidden md:flex gap-8 items-center">
<a class="text-on-surface-variant dark:text-on-surface-variant font-medium hover:text-primary-fixed dark:hover:text-primary-fixed-dim transition-colors duration-200" href="beranda.php">Beranda</a>
<a class="text-on-surface-variant dark:text-on-surface-variant font-medium hover:text-primary-fixed dark:hover:text-primary-fixed-dim transition-colors duration-200" href="daftar_fasilitas.php">Fasilitas</a>
<a class="text-on-surface-variant dark:text-on-surface-variant font-medium hover:text-primary-fixed dark:hover:text-primary-fixed-dim transition-colors duration-200" href="booking_pelatih.php">Pelatih</a>
<a class="text-on-surface-variant dark:text-on-surface-variant font-medium hover:text-primary-fixed dark:hover:text-primary-fixed-dim transition-colors duration-200" href="keanggotaan.php">Membership</a>
<a class="text-primary-fixed dark:text-primary-fixed-dim font-bold border-b-2 border-primary-fixed pb-1" href="booking_saya.php">Booking Saya</a>
</div>
</nav>
</header>

<!-- Modal Backdrop -->
<div class="fixed inset-0 z-[100] modal-overlay flex items-center justify-center md:p-4 p-0">
<!-- Modal Container -->
<div class="modal-container bg-surface-container w-full max-w-[600px] md:h-auto max-h-[92vh] h-full md:rounded-xl rounded-t-3xl overflow-hidden flex flex-col glow-soft shadow-2xl relative">
<!-- Header -->
<div class="flex items-center justify-between px-container-padding py-5 border-b border-outline-variant/30 shrink-0">
<h2 class="font-headline-md text-headline-md text-on-surface">Rincian Booking</h2>
<a href="booking_saya.php" class="w-10 h-10 rounded-full flex items-center justify-center hover:bg-surface-container-highest transition-colors">
<span class="material-symbols-outlined text-on-surface-variant">close</span>
</a>
</div>

<!-- Scrollable Body -->
<div class="overflow-y-auto flex-1 px-container-padding py-6">

<?php if ($error): ?>
<div class="mb-6 bg-error-container/20 border border-error/30 text-error rounded-lg px-4 py-3 flex items-center gap-2">
    <span class="material-symbols-outlined text-[20px]">error</span>
    <span class="font-body-sm text-body-sm"><?= htmlspecialchars($error) ?></span>
</div>
<?php endif; ?>

<!-- Facility Info -->
<div class="mb-8">
<div class="flex items-center gap-3 mb-1">
<h1 class="font-headline-lg text-headline-lg text-on-surface"><?= htmlspecialchars($booking['nama_fasilitas']) ?></h1>
<span class="<?= $status_badge_class ?> px-3 py-1 rounded-full text-label-sm font-bold uppercase tracking-wider"><?= htmlspecialchars($status_label) ?></span>
</div>
<div class="flex items-center gap-2 text-on-surface-variant">
<span class="material-symbols-outlined text-primary-fixed-dim" style="font-size: 18px;"><?= $sport_icon ?></span>
<span class="font-body-md text-body-md"><?= htmlspecialchars($booking['nama_tipe']) ?></span>
</div>
</div>

<!-- Details Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-gutter mb-8">
<div class="flex items-start gap-4 p-4 rounded-xl bg-surface-container-low border border-outline-variant/20">
<span class="material-symbols-outlined text-primary-fixed-dim bg-primary-fixed-dim/10 p-2 rounded-lg">calendar_month</span>
<div>
<p class="text-on-surface-variant text-label-sm font-label-sm mb-1 uppercase tracking-wider">Tanggal Booking</p>
<p class="text-on-surface font-headline-sm text-headline-sm"><?= formatTanggalIndonesia($booking['tanggal_booking']) ?></p>
</div>
</div>
<div class="flex items-start gap-4 p-4 rounded-xl bg-surface-container-low border border-outline-variant/20">
<span class="material-symbols-outlined text-primary-fixed-dim bg-primary-fixed-dim/10 p-2 rounded-lg">schedule</span>
<div>
<p class="text-on-surface-variant text-label-sm font-label-sm mb-1 uppercase tracking-wider">Waktu</p>
<p class="text-on-surface font-headline-sm text-headline-sm"><?= formatWaktuIndonesia($booking['jam_mulai']) ?> - <?= formatWaktuIndonesia($booking['jam_selesai']) ?></p>
</div>
</div>
<?php if ($pelatih): ?>
<div class="flex items-start gap-4 p-4 rounded-xl bg-surface-container-low border border-outline-variant/20">
<span class="material-symbols-outlined text-primary-fixed-dim bg-primary-fixed-dim/10 p-2 rounded-lg">sports</span>
<div>
<p class="text-on-surface-variant text-label-sm font-label-sm mb-1 uppercase tracking-wider">Pelatih</p>
<p class="text-on-surface font-headline-sm text-headline-sm"><?= htmlspecialchars($pelatih['nama_pelatih']) ?></p>
</div>
</div>
<?php endif; ?>
<div class="flex items-start gap-4 p-4 rounded-xl bg-surface-container-low border border-outline-variant/20">
<span class="material-symbols-outlined text-primary-fixed-dim bg-primary-fixed-dim/10 p-2 rounded-lg">confirmation_number</span>
<div>
<p class="text-on-surface-variant text-label-sm font-label-sm mb-1 uppercase tracking-wider">ID Booking</p>
<p class="text-on-surface font-headline-sm text-headline-sm"><?= htmlspecialchars($id_booking_display) ?></p>
</div>
</div>
</div>

<!-- Cost Breakdown Section -->
<div class="bg-surface-container-low p-card-padding rounded-xl border border-outline-variant/20 mb-8">
<h3 class="font-label-md text-label-md text-on-surface-variant uppercase tracking-widest mb-4">Rincian Biaya</h3>
<div class="space-y-3">
<div class="flex justify-between font-body-md text-body-md text-on-surface">
<span>Sewa Lapangan</span>
<span><?= formatRupiah($biaya_lapangan) ?></span>
</div>
<?php if ($pelatih): ?>
<div class="flex justify-between font-body-md text-body-md text-on-surface">
<span>Jasa Pelatih (<?= htmlspecialchars($pelatih['nama_pelatih']) ?>)</span>
<span><?= formatRupiah($biaya_pelatih) ?></span>
</div>
<?php endif; ?>
<?php if ($diskon_persen > 0): ?>
<div class="flex justify-between font-body-md text-body-md text-primary-fixed-dim">
<span>Diskon <?= htmlspecialchars($membership['nama_jenis']) ?> Member (<?= rtrim(rtrim(number_format($diskon_persen, 1), '0'), '.') ?>%)</span>
<span>-<?= formatRupiah($diskon_nominal) ?></span>
</div>
<?php endif; ?>
<div class="h-px bg-outline-variant/30 my-4"></div>
<div class="flex justify-between items-end">
<span class="text-on-surface font-bold">Total Biaya</span>
<span class="text-primary-fixed-dim font-headline-md text-headline-md"><?= formatRupiah($total_biaya) ?></span>
</div>
</div>
</div>

<!-- Payment Info Section -->
<div class="space-y-4 px-2">
<h3 class="font-label-md text-label-md text-on-surface-variant uppercase tracking-widest">Informasi Pembayaran</h3>
<?php if ($pembayaran): ?>
<div class="flex flex-col gap-3">
<div class="flex items-center justify-between">
<div class="flex items-center gap-3">
<span class="material-symbols-outlined text-on-surface-variant"><?= $metode_icon ?></span>
<span class="text-on-surface font-body-md">Metode: <span class="font-bold"><?= htmlspecialchars($metode_label) ?></span></span>
</div>
<span class="<?= $status_bayar_class ?> px-3 py-1 rounded-full text-label-sm font-bold"><?= htmlspecialchars($status_bayar_label) ?></span>
</div>
<div class="flex items-center gap-3 text-on-surface-variant">
<span class="material-symbols-outlined" style="font-size: 20px;">history</span>
<span class="text-body-sm font-body-sm">Tanggal Bayar: <?= htmlspecialchars($tanggal_bayar_formatted) ?></span>
</div>
</div>
<?php else: ?>
<p class="font-body-sm text-body-sm text-on-surface-variant">Belum ada data pembayaran untuk booking ini.</p>
<?php endif; ?>
</div>

</div>

<!-- Footer -->
<div class="px-container-padding py-6 border-t border-outline-variant/30 flex gap-4 bg-surface-container shrink-0">
<?php if ($bisa_dibatalkan): ?>
<form action="rincian.php?id_booking=<?= (int)$booking['id_booking'] ?>" method="POST" class="flex-1" onsubmit="return confirm('Yakin ingin membatalkan booking ini?');">
<input type="hidden" name="action" value="batalkan"/>
<button type="submit" class="w-full px-6 py-3 rounded-lg border-1.5 border-error text-error font-bold hover:bg-error/10 transition-colors active:scale-95 duration-150">
                    Batalkan Booking
                </button>
</form>
<?php endif; ?>
<a href="booking_saya.php" class="flex-1 text-center px-6 py-3 rounded-lg bg-primary-fixed text-on-primary font-bold hover:brightness-110 shadow-lg shadow-primary-fixed/20 transition-all active:scale-95 duration-150">
                Tutup
            </a>
</div>
</div>
</div>
</body></html>
