<?php
require_once 'koneksi.php';

$id_anggota = $_SESSION['id_anggota'];

// 1. Fetch Active Membership status
try {
    $member_query = "
        SELECT pm.*, jk.nama_jenis, jk.diskon_persen, jk.durasi_hari 
        FROM paket_membership pm 
        JOIN jenis_keanggotaan jk ON pm.id_jenis = jk.id_jenis 
        WHERE pm.id_anggota = :id_anggota AND pm.status_aktif = true 
        LIMIT 1
    ";
    $member_stmt = $pdo->prepare($member_query);
    $member_stmt->execute([':id_anggota' => $id_anggota]);
    $active_membership = $member_stmt->fetch();
} catch (PDOException $e) {
    $active_membership = null;
}

$membership_name = 'Non-Member';
$member_id = '-';
$days_left = 0;
$progress_percent = 0;
$expired_date_formatted = '-';
$active_jenis_id = 0;

if ($active_membership) {
    $active_jenis_id = (int)$active_membership['id_jenis'];
    $membership_name = $active_membership['nama_jenis'];
    $member_id = 'LAP-' . str_pad($active_membership['id_paket'], 4, '0', STR_PAD_LEFT) . '-' . strtoupper(substr($membership_name, 0, 3));
    
    $expired_time = strtotime($active_membership['tanggal_expired']);
    $now = time();
    $days_left = ceil(($expired_time - $now) / (60 * 60 * 24));
    if ($days_left < 0) $days_left = 0;
    
    $durasi = (int)$active_membership['durasi_hari'];
    $progress_percent = $durasi > 0 ? min(100, max(0, ($days_left / $durasi) * 100)) : 0;
    $expired_date_formatted = formatTanggalIndonesia($active_membership['tanggal_expired']);
}

// 2. Fetch All Membership Types
try {
    $types_stmt = $pdo->query("SELECT * FROM jenis_keanggotaan ORDER BY harga_paket ASC");
    $membership_types = $types_stmt->fetchAll();
} catch (PDOException $e) {
    $membership_types = [];
}

// Fitur mapping untuk masing-masing tipe membership (agar visual tetap premium)
$fitur_map = [
    'reguler' => [
        'Akses reguler ke lapangan',
        'Layanan customer support standar'
    ],
    'gold' => [
        'Prioritas slot booking 2 hari awal',
        'Gratis air mineral (2 botol/visit)',
        'Loker VIP khusus'
    ],
    'platinum' => [
        'Prioritas slot booking 1 minggu awal',
        'Gratis air mineral unlimited',
        'Akses Lounge VIP & Parkir Khusus'
    ]
];
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Keanggotaan &amp; Membership - Lapangin</title>
<!-- Fonts -->
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Plus+Jakarta+Sans:wght@600;700;800&amp;display=swap" rel="stylesheet">
<!-- Material Symbols -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .glow-effect-gold {
            box-shadow: 0 0 50px -10px rgba(255, 181, 157, 0.15);
        }
        .glow-effect {
            box-shadow: 0 0 50px -10px rgba(162, 216, 1, 0.1);
        }
    </style>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "surface-tint": "#a2d801",
                    "surface": "#101319",
                    "tertiary-fixed-dim": "#4ae176",
                    "error": "#ffb4ab",
                    "primary-fixed-dim": "#a2d801",
                    "on-surface-variant": "#c3c9ae",
                    "secondary-fixed": "#ffdbd0",
                    "inverse-surface": "#e1e2ea",
                    "inverse-on-surface": "#2d3037",
                    "surface-dim": "#101319",
                    "background": "#101319",
                    "primary": "#ffffff",
                    "on-secondary": "#5d1900",
                    "on-tertiary-fixed": "#002109",
                    "primary-container": "#bdf532",
                    "inverse-primary": "#4c6700",
                    "tertiary-fixed": "#6bff8f",
                    "on-tertiary": "#003915",
                    "on-primary-fixed-variant": "#384e00",
                    "primary-fixed": "#bdf532",
                    "tertiary": "#ffffff",
                    "secondary": "#ffb59d",
                    "on-secondary-fixed": "#390c00",
                    "on-primary-fixed": "#141f00",
                    "surface-container-highest": "#32353b",
                    "on-secondary-container": "#ffddd2",
                    "on-tertiary-container": "#007432",
                    "tertiary-container": "#6bff8f",
                    "on-error": "#690005",
                    "secondary-fixed-dim": "#ffb59d",
                    "surface-variant": "#32353b",
                    "on-primary-container": "#516e00",
                    "surface-container-high": "#272a30",
                    "surface-container-low": "#191c22",
                    "on-surface": "#e1e2ea",
                    "surface-container-lowest": "#0b0e14",
                    "on-tertiary-fixed-variant": "#005321",
                    "surface-container": "#1d2026",
                    "on-primary": "#263500",
                    "surface-bright": "#363940",
                    "error-container": "#93000a",
                    "on-background": "#e1e2ea",
                    "outline-variant": "#434934",
                    "on-secondary-fixed-variant": "#832600",
                    "on-error-container": "#ffdad6",
                    "outline": "#8d937b",
                    "secondary-container": "#b83900"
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
                    "card-padding": "20px",
                    "base": "8px",
                    "container-padding": "24px"
            },
            "fontFamily": {
                    "body-md": ["Inter"],
                    "headline-lg": ["Plus Jakarta Sans"],
                    "body-sm": ["Inter"],
                    "body-lg": ["Inter"],
                    "display-lg": ["Plus Jakarta Sans"],
                    "label-md": ["Inter"],
                    "display-lg-mobile": ["Plus Jakarta Sans"],
                    "headline-sm": ["Plus Jakarta Sans"],
                    "headline-md": ["Plus Jakarta Sans"],
                    "label-sm": ["Inter"]
            },
            "fontSize": {
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "headline-lg": ["32px", {"lineHeight": "40px", "fontWeight": "700"}],
                    "body-sm": ["14px", {"lineHeight": "20px", "fontWeight": "400"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                    "label-md": ["14px", {"lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600"}],
                    "display-lg-mobile": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                    "headline-sm": ["20px", {"lineHeight": "28px", "fontWeight": "600"}],
                    "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "700"}],
                    "label-sm": ["12px", {"lineHeight": "14px", "fontWeight": "500"}]
            }
          },
        }
      }
    </script>
</head>
<body class="bg-background text-on-background min-h-screen flex flex-col font-body-md selection:bg-surface-tint/30 selection:text-surface-tint antialiased">
<?php include 'navbar.php'; ?>

<main class="flex-grow max-w-7xl mx-auto w-full px-container-padding py-section-gap flex flex-col gap-section-gap">

<?php if (isset($_GET['upgrade']) && $_GET['upgrade'] === 'sukses'): ?>
<div class="bg-tertiary-container/10 border border-tertiary-container/40 text-tertiary-container px-4 py-3 rounded-lg font-body-sm text-body-sm flex items-center gap-2">
    <span class="material-symbols-outlined text-[20px]">check_circle</span>
    Upgrade membership berhasil! Status keanggotaan Anda telah diperbarui.
</div>
<?php elseif (isset($_GET['info']) && $_GET['info'] === 'sudah_aktif'): ?>
<div class="bg-secondary/10 border border-secondary/40 text-secondary px-4 py-3 rounded-lg font-body-sm text-body-sm flex items-center gap-2">
    <span class="material-symbols-outlined text-[20px]">info</span>
    Paket ini sudah menjadi membership aktif Anda.
</div>
<?php endif; ?>

<!-- Active Membership Status Header -->
<section class="bg-surface-container-low rounded-xl p-card-padding border border-outline-variant/20 glow-effect-gold flex flex-col md:flex-row gap-gutter items-center justify-between">
<div class="flex flex-col gap-base">
<p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Status Keanggotaan Aktif</p>
<div class="flex items-center gap-3">
<span class="material-symbols-outlined text-secondary text-4xl" style="font-variation-settings: 'FILL' 1;">workspace_premium</span>
<h2 class="font-headline-lg text-headline-lg text-secondary"><?= htmlspecialchars($membership_name) ?> Member</h2>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">ID: <?= htmlspecialchars($member_id) ?></p>
</div>

<?php if ($active_membership): ?>
<div class="w-full md:w-1/3 flex flex-col gap-2">
<div class="flex justify-between font-label-sm text-label-sm">
<span class="text-on-surface">Masa Berlaku</span>
<span class="text-secondary">Sisa <?= $days_left ?> Hari</span>
</div>
<div class="w-full bg-surface-container-highest rounded-full h-2 overflow-hidden">
<div class="bg-secondary h-2 rounded-full" style="width: <?= $progress_percent ?>%;"></div>
</div>
<p class="font-label-sm text-label-sm text-on-surface-variant text-right">Berakhir <?= $expired_date_formatted ?></p>
</div>
<?php else: ?>
<div class="w-full md:w-1/3 flex flex-col items-center md:items-end justify-center">
    <p class="font-body-sm text-body-sm text-on-surface-variant mb-2">Anda belum terdaftar dalam paket membership.</p>
    <a href="#pricing" class="bg-surface-tint text-background px-4 py-2 rounded font-bold text-label-md">Pilih Paket</a>
</div>
<?php endif; ?>
</section>

<!-- Pricing Cards -->
<section id="pricing" class="flex flex-col gap-8">
<div class="text-center flex flex-col gap-4">
<h1 class="font-display-lg text-display-lg text-primary md:font-display-lg font-display-lg-mobile text-display-lg-mobile">Pilih Paket Membership</h1>
<p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl mx-auto">Tingkatkan pengalaman olahraga Anda dengan fasilitas premium dan prioritas booking.</p>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8">

<?php foreach ($membership_types as $type): 
    $typeName = $type['nama_jenis'];
    $typeNameLower = strtolower($typeName);
    
    // Penyesuaian tema warna & efek glow berdasarkan tier membership
    $borderColor = 'border-outline-variant/20';
    $textColor = 'text-primary';
    $btnClass = 'border-2 border-outline text-on-surface hover:border-surface-tint hover:text-surface-tint';
    $badgeText = '';
    $cardClass = 'bg-surface-container';
    
    if ($typeNameLower === 'gold') {
        $borderColor = 'border-secondary/30 scale-105 z-10 glow-effect-gold';
        $textColor = 'text-secondary';
        $btnClass = 'bg-secondary text-surface font-bold hover:brightness-110';
        $badgeText = 'Paling Populer';
        $cardClass = 'bg-surface-container-high';
    } elseif ($typeNameLower === 'platinum') {
        $borderColor = 'border-surface-tint/30 glow-effect';
        $textColor = 'text-surface-tint';
        $btnClass = 'bg-surface-tint text-surface font-bold hover:brightness-110';
        $cardClass = 'bg-surface-container';
    }
    
    $isUserCurrentTier = ($active_jenis_id === (int)$type['id_jenis']);
    
    // Generate pricing string (e.g. 150000 -> Rp 150k)
    $priceK = ($type['harga_paket'] / 1000) . 'k';
    ?>
    <!-- Membership Tier Card -->
    <div class="<?= $cardClass ?> rounded-xl p-6 border <?= $borderColor ?> flex flex-col gap-6 relative">
    <?php if (!empty($badgeText)): ?>
        <div class="absolute -top-4 left-1/2 transform -translate-x-1/2 bg-secondary text-surface font-label-sm text-label-sm px-3 py-1 rounded-full font-bold uppercase tracking-wide"><?= htmlspecialchars($badgeText) ?></div>
    <?php endif; ?>
    
    <div class="flex flex-col gap-2">
    <h3 class="font-headline-md text-headline-md <?= $textColor ?>"><?= htmlspecialchars($typeName) ?></h3>
    <div class="flex items-baseline gap-1">
    <span class="font-headline-lg text-headline-lg text-primary">Rp <?= $priceK ?></span>
    <span class="font-body-sm text-body-sm text-on-surface-variant">/<?= $type['durasi_hari'] ?> hari</span>
    </div>
    </div>
    <div class="h-px w-full bg-outline-variant/20"></div>
    <ul class="flex flex-col gap-4 flex-grow">
    <!-- Diskon item wajib -->
    <li class="flex items-start gap-3">
        <span class="material-symbols-outlined <?= $textColor ?> text-xl" style="font-variation-settings: 'FILL' 1;">check_circle</span>
        <span class="font-body-md text-body-md text-on-surface">Diskon booking <?= $type['diskon_persen'] ?>%</span>
    </li>
    
    <!-- Fitur dari map -->
    <?php if (isset($fitur_map[$typeNameLower])): ?>
        <?php foreach ($fitur_map[$typeNameLower] as $feat): ?>
            <li class="flex items-start gap-3">
                <span class="material-symbols-outlined <?= $textColor ?> text-xl" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                <span class="font-body-md text-body-md text-on-surface"><?= htmlspecialchars($feat) ?></span>
            </li>
        <?php endforeach; ?>
    <?php endif; ?>
    </ul>
    
    <?php if ($isUserCurrentTier): ?>
        <button class="w-full py-3 rounded-md bg-surface-variant text-on-surface-variant/80 font-label-md text-label-md font-bold cursor-default" disabled>Paket Aktif Anda</button>
    <?php else: ?>
        <a href="upgrade.php?id_jenis=<?= (int)$type['id_jenis'] ?>" class="w-full py-3 rounded-md <?= $btnClass ?> font-label-md text-label-md transition-all text-center block">Pilih <?= htmlspecialchars($typeName) ?></a>
    <?php endif; ?>
    </div>
<?php endforeach; ?>

</div>
</section>
</main>
<!-- Footer -->
<footer class="bg-surface-container-lowest dark:bg-surface-container-lowest w-full py-section-gap border-t border-outline-variant/10 flat no shadows">
<div class="max-w-7xl mx-auto px-container-padding flex flex-col md:flex-row justify-between items-center gap-base">
<span class="font-display-lg text-surface-tint opacity-80 text-2xl" style="font-size: 24px; line-height: 28px;">Lapangin</span>
<div class="flex gap-4">
<a class="text-on-surface-variant font-label-sm text-label-sm hover:text-surface-tint transition-colors" href="#">Tentang Kami</a>
<a class="text-on-surface-variant font-label-sm text-label-sm hover:text-surface-tint transition-colors" href="#">Pusat Bantuan</a>
<a class="text-on-surface-variant font-label-sm text-label-sm hover:text-surface-tint transition-colors" href="#">Ketentuan Layanan</a>
<a class="text-on-surface-variant font-label-sm text-label-sm hover:text-surface-tint transition-colors" href="#">Kebijakan Privasi</a>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">© 2024 Lapangin. Premium Sports Facility Marketplace.</p>
</div>
</footer>
</body></html>
