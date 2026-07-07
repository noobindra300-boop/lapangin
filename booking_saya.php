<?php
require_once 'koneksi.php';

$id_anggota = $_SESSION['id_anggota'];

// 1. Fetch Membership Status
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
    $membership = $member_stmt->fetch();
} catch (PDOException $e) {
    $membership = null;
}

// Menghitung detail membership jika ada
$membership_name = 'Non-Member';
$member_id = 'LPG-REG-0000';
$days_left = 0;
$progress_percent = 0;
$expired_date_formatted = '-';

if ($membership) {
    $membership_name = $membership['nama_jenis'];
    $member_id = 'LPG-' . strtoupper(substr($membership_name, 0, 3)) . '-' . str_pad($membership['id_paket'], 4, '0', STR_PAD_LEFT);
    
    $expired_time = strtotime($membership['tanggal_expired']);
    $now = time();
    $days_left = ceil(($expired_time - $now) / (60 * 60 * 24));
    if ($days_left < 0) $days_left = 0;
    
    $durasi = (int)$membership['durasi_hari'];
    $progress_percent = $durasi > 0 ? min(100, max(0, ($days_left / $durasi) * 100)) : 0;
    $expired_date_formatted = formatTanggalIndonesia($membership['tanggal_expired']);
}

// 2. Fetch Riwayat Booking
try {
    $riwayat_query = "
        SELECT * FROM v_riwayat_penggunaan 
        WHERE id_anggota = :id_anggota 
        ORDER BY tanggal_booking DESC, jam_mulai DESC
    ";
    $riwayat_stmt = $pdo->prepare($riwayat_query);
    $riwayat_stmt->execute([':id_anggota' => $id_anggota]);
    $riwayat_list = $riwayat_stmt->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil riwayat booking: " . $e->getMessage());
}

// Klasifikasi booking: Aktif vs Riwayat
$booking_aktif = [];
$booking_riwayat = [];

foreach ($riwayat_list as $row) {
    $status = strtolower($row['status_booking']);
    if ($status === 'terkonfirmasi' || $status === 'menunggu pembayaran' || $status === 'pending') {
        $booking_aktif[] = $row;
    } else {
        $booking_riwayat[] = $row;
    }
}
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Booking Saya - Lapangin</title>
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
<!-- Main Content Canvas -->
<main class="max-w-7xl mx-auto px-container-padding py-section-gap flex flex-col gap-section-gap w-full">
<!-- Page Header -->
<header>
<h1 class="font-display-lg text-display-lg text-primary mb-2 hidden md:block">Booking Saya</h1>
<h1 class="font-display-lg-mobile text-display-lg-mobile text-primary mb-2 md:hidden">Booking Saya</h1>
<p class="font-body-lg text-body-lg text-on-surface-variant">Kelola jadwal olahraga dan riwayat pemesanan Anda.</p>
</header>
<!-- Bento Layout: Active Bookings (Left/Main) & Sidebar (Right) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
<!-- Left Column: Active Bookings -->
<section class="lg:col-span-2 flex flex-col gap-6">
<h2 class="font-headline-md text-headline-md text-primary flex items-center gap-2">
<span class="material-symbols-outlined text-surface-tint" style="font-variation-settings: 'FILL' 1;">calendar_clock</span>
                    Jadwal Aktif
                </h2>

<?php if (empty($booking_aktif)): ?>
    <div class="bg-surface-container rounded-xl p-8 border border-outline-variant/20 text-center text-on-surface-variant">
        Belum ada jadwal booking yang aktif. <a href="daftar_fasilitas.php" class="text-surface-tint hover:underline">Cari Lapangan</a>.
    </div>
<?php else: ?>
    <?php foreach ($booking_aktif as $book): 
        // Dummy images based on facility type
        $imageMap = [
            'badminton' => 'images/badminton.jpg',            
            'futsal' => 'images/futsal.jpg',
            'tenis' => 'images/tennis.jpg',
            'gym' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC6vXEdeNEvpjort_QlL2y7iyqmxo4tBdLU5zdO9oOYudmUiySAh-amwzqKT0SvnifsRQI4zKYsNuaeVizkZJ0KgSzWNcPqOaTT0kFb8dTtBXjCaccn9sc__7vTq3WMcQTRc3byb44IVcNgRSHLNRYfWo4-G5Sf8oAfIONLVpJ9vtRzp07Z0cDZx0XBn2xCufj3D2PFxwMlH6gAzEIcToxSaJKsowY_rQm-ds7FBo5OASFq2IPfzGxDHH6HY-A8TijN_CmXUqIMh0Zk'
        ];
        
        $facNameLower = strtolower($book['nama_fasilitas']);
        $imageUrl = $imageMap['futsal']; // Default fallback
        foreach ($imageMap as $key => $val) {
            if (strpos($facNameLower, $key) !== false) {
                $imageUrl = $val;
                break;
            }
        }
        
        $statusStr = ucwords($book['status_booking']);
        $statusColor = 'text-surface-tint border-surface-tint/30';
        $glowColor = 'bg-surface-tint/10';
        if (strtolower($statusStr) === 'menunggu pembayaran') {
            $statusColor = 'text-secondary border-secondary/30';
            $glowColor = 'bg-secondary/10';
        }
        ?>
        <!-- Booking Card -->
        <article class="bg-surface-container rounded-xl p-card-padding border border-outline-variant/20 hover:border-surface-tint/50 transition-colors duration-300 shadow-[0_4px_30px_rgba(162,216,1,0.02)] hover:shadow-[0_4px_40px_rgba(162,216,1,0.08)] flex flex-col md:flex-row gap-6 relative overflow-hidden group">
        <!-- Status Glow (Ambient) -->
        <div class="absolute -top-20 -right-20 w-40 h-40 <?= $glowColor ?> rounded-full blur-[40px] opacity-50 group-hover:opacity-100 transition-opacity"></div>
        <!-- Image -->
        <div class="w-full md:w-48 h-48 md:h-auto rounded-lg overflow-hidden shrink-0 relative">
        <img class="w-full h-full object-cover" src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($book['nama_fasilitas']) ?>">
        <!-- Status Badge Overlay -->
        <div class="absolute top-3 right-3 bg-surface-container/90 backdrop-blur-sm border <?= $statusColor ?> px-3 py-1 rounded-full flex items-center gap-1.5 shadow-lg">
        <span class="w-2 h-2 rounded-full bg-current animate-pulse"></span>
        <span class="font-label-sm text-label-sm uppercase tracking-wider font-bold"><?= htmlspecialchars($statusStr) ?></span>
        </div>
        </div>
        <!-- Details -->
        <div class="flex-1 flex flex-col justify-between z-10">
        <div>
        <h3 class="font-headline-sm text-headline-sm text-primary mb-1 group-hover:text-surface-tint transition-colors"><?= htmlspecialchars($book['nama_fasilitas']) ?></h3>
        <p class="font-body-sm text-body-sm text-on-surface-variant mb-4 flex items-center gap-1">
        <span class="material-symbols-outlined text-[16px]">payments</span>
        <span>Total Biaya: <?= formatRupiah($book['total_biaya']) ?></span>
        </p>
        <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-surface p-3 rounded-lg border border-outline-variant/10">
        <p class="font-label-sm text-label-sm text-on-surface-variant mb-1">Tanggal</p>
        <p class="font-body-md text-body-md text-primary font-semibold"><?= formatTanggalIndonesia($book['tanggal_booking']) ?></p>
        </div>
        <div class="bg-surface p-3 rounded-lg border border-outline-variant/10">
        <p class="font-label-sm text-label-sm text-on-surface-variant mb-1">Waktu</p>
        <p class="font-body-md text-body-md text-primary font-semibold"><?= formatWaktuIndonesia($book['jam_mulai']) ?> - <?= formatWaktuIndonesia($book['jam_selesai']) ?></p>
        </div>
        </div>
        </div>
        <!-- Actions -->
        <div class="flex gap-3">
        <a href="rincian.php?id_booking=<?= (int)$book['id_booking'] ?>" class="flex-1 text-center bg-surface-tint text-background font-label-md text-label-md font-bold py-2.5 rounded-lg hover:brightness-110 transition-all shadow-[0_0_15px_rgba(162,216,1,0.2)]">Rincian Booking</a>
        </div>
        </div>
        </article>
    <?php endforeach; ?>
<?php endif; ?>

</section>
<!-- Right Column: Sidebar (Membership & History Summary) -->
<aside class="flex flex-col gap-8">
<!-- Section 2: Membership Summary Card -->
<section>
<div class="bg-gradient-to-br from-surface-container to-[#1a2010] rounded-xl p-card-padding border border-surface-tint/30 shadow-[0_8px_40px_rgba(162,216,1,0.08)] relative overflow-hidden group">
<!-- Decorative bg -->
<div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGRlZnM+PHBhdHRlcm4gaWQ9ImEiIHdpZHRoPSI0MCIgaGVpZ2h0PSI0MCIgcGF0dGVyblVuaXRzPSJ1c2VyU3BhY2VPblVzZSI+PHBhdGggZD0iTTAgNDBoNDBWMEgweiIgZmlsbD0ibm9uZSIvPjxwYXRoIGQ9Ik0wIDIwaDQwTTIwIDB2NDAiIHN0cm9rZT0icmdiYSgxNjIsMjE2LDEsMC4wNSkiIHN0cm9rZS13aWR0aD0iMScvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNhKSIvPjwvc3ZnPg==')] opacity-50"></div>
<div class="relative z-10">
<div class="flex justify-between items-start mb-6">
<div>
<p class="font-label-sm text-label-sm text-surface-tint uppercase tracking-widest font-bold mb-1">Status Member</p>
<h3 class="font-headline-md text-headline-md text-primary flex items-center gap-2">
                                        <?= htmlspecialchars($membership_name) ?>
                                        <?php if ($membership): ?>
                                            <span class="material-symbols-outlined text-surface-tint" style="font-variation-settings: 'FILL' 1;">verified</span>
                                        <?php endif; ?>
</h3>
</div>
<div class="w-10 h-10 rounded-full bg-surface-tint/10 flex items-center justify-center border border-surface-tint/20">
<span class="material-symbols-outlined text-surface-tint">sports_tennis</span>
</div>
</div>
<div class="mb-4">
<p class="font-label-sm text-label-sm text-on-surface-variant mb-1">ID Member</p>
<p class="font-body-md text-body-md text-primary font-mono tracking-wider"><?= htmlspecialchars($member_id) ?></p>
</div>
<!-- Progress Bar -->
<div>
<div class="flex justify-between font-label-sm text-label-sm mb-2">
<span class="text-on-surface-variant">Masa Berlaku</span>
<span class="text-surface-tint font-bold"><?= $days_left ?> Hari Lagi</span>
</div>
<div class="h-2 w-full bg-surface-variant rounded-full overflow-hidden">
<div class="h-full bg-surface-tint rounded-full shadow-[0_0_10px_rgba(162,216,1,0.5)]" style="width: <?= $progress_percent ?>%;"></div>
</div>
<p class="font-label-sm text-label-sm text-on-surface-variant mt-2 text-right">Berakhir <?= $expired_date_formatted ?></p>
</div>
</div>
</div>
</section>

<!-- Section 3: Recent History Mini-List -->
<section>
<div class="flex justify-between items-center mb-4">
<h2 class="font-headline-sm text-headline-sm text-primary">Riwayat Terakhir</h2>
</div>
<div class="flex flex-col gap-3">

<?php if (empty($booking_riwayat)): ?>
    <div class="text-center py-6 text-on-surface-variant font-body-sm text-body-sm bg-surface-container rounded-lg">
        Belum ada riwayat booking sebelumnya.
    </div>
<?php else: ?>
    <?php foreach ($booking_riwayat as $history): 
        $statusHist = strtolower($history['status_booking']);
        $sportIcon = 'sports_tennis';
        if (strpos(strtolower($history['nama_fasilitas']), 'futsal') !== false) {
            $sportIcon = 'sports_soccer';
        } elseif (strpos(strtolower($history['nama_fasilitas']), 'basket') !== false) {
            $sportIcon = 'sports_basketball';
        }
        
        $statusColor = 'text-on-surface-variant';
        if ($statusHist === 'batal') {
            $statusColor = 'text-error';
        } elseif ($statusHist === 'selesai') {
            $statusColor = 'text-tertiary-fixed-dim';
        }
        ?>
        <!-- History Item -->
        <a href="rincian.php?id_booking=<?= (int)$history['id_booking'] ?>" class="bg-surface-container-high rounded-lg p-3 flex items-center justify-between border border-outline-variant/10 hover:border-outline-variant/30 transition-colors cursor-pointer group">
        <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded bg-surface flex items-center justify-center border border-outline-variant/20 group-hover:border-surface-tint/30 transition-colors">
        <span class="material-symbols-outlined text-on-surface-variant group-hover:text-surface-tint transition-colors" style="font-variation-settings: 'FILL' 0;"><?= $sportIcon ?></span>
        </div>
        <div>
        <p class="font-label-md text-label-md text-primary"><?= htmlspecialchars($history['nama_fasilitas']) ?></p>
        <p class="font-label-sm text-label-sm text-on-surface-variant"><?= formatTanggalIndonesia($history['tanggal_booking']) ?></p>
        </div>
        </div>
        <div class="text-right">
        <p class="font-label-sm text-label-sm <?= $statusColor ?> mb-0.5"><?= htmlspecialchars(ucwords($history['status_booking'])) ?></p>
        <p class="font-label-md text-label-md text-primary font-bold"><?= formatRupiah($history['total_biaya']) ?></p>
        </div>
        </a>
    <?php endforeach; ?>
<?php endif; ?>

</div>
</section>
</aside>
</div>
</main>
</body></html>
