<?php
require_once 'koneksi.php';

// 1. Fetch Today's Stats
// Catatan: v_ringkasan_pendapatan_harian hanya menghitung booking berstatus
// Terkonfirmasi/Selesai DAN pendapatan hanya dihitung dari pembayaran yang
// sudah Lunas. Booking yang baru dibuat (status Terkonfirmasi tapi
// pembayaran masih Pending) tetap terhitung sebagai booking, tapi
// pendapatannya akan tampil Rp 0 sampai pembayaran dikonfirmasi Lunas.
$today = date('Y-m-d');
try {
    $today_stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_pendapatan), 0) as pendapatan_hari_ini,
               COALESCE(SUM(total_booking), 0) as booking_hari_ini
        FROM v_ringkasan_pendapatan_harian 
        WHERE tanggal_booking = :today
    ");
    $today_stmt->execute([':today' => $today]);
    $today_stats = $today_stmt->fetch();
    
    $pendapatan_hari_ini = $today_stats['pendapatan_hari_ini'];
    $booking_hari_ini = $today_stats['booking_hari_ini'];
} catch (PDOException $e) {
    $pendapatan_hari_ini = 0;
    $booking_hari_ini = 0;
}

// 1b. Hitung juga booking hari ini yang statusnya masih 'Menunggu'
// (belum masuk view v_ringkasan_pendapatan_harian karena view itu hanya
// menghitung status Terkonfirmasi/Selesai). Ini supaya angka di dashboard
// tidak menyesatkan seolah tidak ada aktivitas sama sekali hari ini.
try {
    $menunggu_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM booking_fasilitas 
        WHERE tanggal_booking = :today AND status_booking = 'Menunggu'
    ");
    $menunggu_stmt->execute([':today' => $today]);
    $booking_menunggu_hari_ini = (int)$menunggu_stmt->fetchColumn();
} catch (PDOException $e) {
    $booking_menunggu_hari_ini = 0;
}

// 1c. Pendapatan hari ini yang statusnya masih Pending (belum Lunas),
// supaya admin tahu ada uang yang "menggantung" menunggu konfirmasi.
try {
    $pending_stmt = $pdo->prepare("
        SELECT COALESCE(SUM(p.jumlah_bayar), 0)
        FROM pembayaran_booking p
        JOIN booking_fasilitas b ON b.id_booking = p.id_booking
        WHERE b.tanggal_booking = :today AND p.status_pembayaran = 'Pending'
    ");
    $pending_stmt->execute([':today' => $today]);
    $pendapatan_pending_hari_ini = (float)$pending_stmt->fetchColumn();
} catch (PDOException $e) {
    $pendapatan_pending_hari_ini = 0;
}

// 2. Fetch Active Members Count
try {
    $member_count = $pdo->query("SELECT COUNT(*) FROM paket_membership WHERE status_aktif = true")->fetchColumn();
} catch (PDOException $e) {
    $member_count = 0;
}

// 3. Fetch All Daily Revenues from view
try {
    $revenue_stmt = $pdo->query("
        SELECT * FROM v_ringkasan_pendapatan_harian 
        ORDER BY tanggal_booking DESC, nama_fasilitas ASC
        LIMIT 20
    ");
    $revenue_list = $revenue_stmt->fetchAll();
} catch (PDOException $e) {
    $revenue_list = [];
}
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Admin Dashboard - Lapangin</title>
<!-- Fonts -->
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Plus+Jakarta+Sans:wght@600;700;800&amp;display=swap" rel="stylesheet">
<!-- Material Symbols -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<style>
        .glowing-shadow {
            box-shadow: 0 10px 40px -10px rgba(162, 216, 1, 0.05);
        }
        .glowing-shadow-strong {
            box-shadow: 0 10px 40px -10px rgba(162, 216, 1, 0.15);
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
<body class="bg-background text-on-background font-body-md min-h-screen flex">
<!-- SideNavBar -->
<nav class="bg-surface-container-low dark:bg-surface-container-low border-r border-outline-variant/20 h-screen w-64 fixed left-0 top-0 flex flex-col h-full py-base z-50">
<div class="px-4 py-6">
<h1 class="font-display-lg text-display-lg text-surface-tint tracking-tighter mb-1" style="font-size: 24px; line-height: 28px;">Admin Panel</h1>
<p class="font-label-sm text-label-sm text-on-surface-variant">Manajemen Lapangin</p>
</div>
<div class="flex-1 overflow-y-auto mt-4 px-2">
<!-- Active Tab -->
<a class="bg-secondary-container text-on-secondary-container rounded-lg mx-2 flex items-center gap-3 px-4 py-3 mb-2 font-label-md text-label-md transition-all duration-200 ease-in-out" href="dashboard_admin.php">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">dashboard</span>
                Dashboard
            </a>
<a class="text-on-surface-variant hover:bg-surface-container-high rounded-lg mx-2 flex items-center gap-3 px-4 py-3 mb-2 font-label-md text-label-md hover:text-primary hover:bg-surface-container-highest transition-all duration-200 ease-in-out" href="beranda.php">
<span class="material-symbols-outlined">home</span>
                Lihat Website
            </a>
<a class="text-on-surface-variant hover:bg-surface-container-high rounded-lg mx-2 flex items-center gap-3 px-4 py-3 mb-2 font-label-md text-label-md hover:text-primary hover:bg-surface-container-highest transition-all duration-200 ease-in-out" href="daftar_fasilitas.php">
<span class="material-symbols-outlined">sports_tennis</span>
                Fasilitas
            </a>
<a class="text-on-surface-variant hover:bg-surface-container-high rounded-lg mx-2 flex items-center gap-3 px-4 py-3 mb-2 font-label-md text-label-md hover:text-primary hover:bg-surface-container-highest transition-all duration-200 ease-in-out" href="booking_saya.php">
<span class="material-symbols-outlined">payments</span>
                Booking Saya
            </a>
</div>
</nav>

<!-- Main Content Canvas -->
<main class="ml-64 flex-1 p-container-padding max-w-7xl">
<!-- Header -->
<header class="flex justify-between items-center mb-8">
<div>
<h2 class="font-headline-lg text-headline-lg text-primary">Overview Dashboard</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Ringkasan aktivitas hari ini, <?= formatTanggalIndonesia($today) ?></p>
</div>
</header>
<!-- KPI Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter mb-section-gap">
<!-- Card 1 -->
<div class="bg-surface-container p-card-padding rounded-xl glowing-shadow border border-outline-variant/10 relative overflow-hidden">
<div class="absolute top-0 right-0 w-32 h-32 bg-surface-tint/5 rounded-full blur-2xl -mr-10 -mt-10 pointer-events-none"></div>
<div class="flex justify-between items-start mb-4">
<div>
<p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider mb-1">Pendapatan Hari Ini</p>
<h3 class="font-headline-md text-headline-md text-primary"><?= formatRupiah($pendapatan_hari_ini) ?></h3>
</div>
<div class="p-2 bg-surface-container-highest rounded-lg text-surface-tint">
<span class="material-symbols-outlined">payments</span>
</div>
</div>
<?php if ($pendapatan_pending_hari_ini > 0): ?>
<div class="flex items-center gap-1 text-secondary font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">hourglass_empty</span>
<span><?= formatRupiah($pendapatan_pending_hari_ini) ?> menunggu konfirmasi bayar</span>
</div>
<?php else: ?>
<div class="flex items-center gap-1 text-surface-tint font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">trending_up</span>
<span>Sistem Aktif</span>
</div>
<?php endif; ?>
</div>
<!-- Card 2 -->
<div class="bg-surface-container p-card-padding rounded-xl glowing-shadow border border-outline-variant/10 relative overflow-hidden">
<div class="flex justify-between items-start mb-4">
<div>
<p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider mb-1">Booking Hari Ini</p>
<h3 class="font-headline-md text-headline-md text-primary"><?= $booking_hari_ini + $booking_menunggu_hari_ini ?></h3>
</div>
<div class="p-2 bg-surface-container-highest rounded-lg text-primary">
<span class="material-symbols-outlined">calendar_month</span>
</div>
</div>
<?php if ($booking_menunggu_hari_ini > 0): ?>
<div class="flex items-center gap-1 text-secondary font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">hourglass_empty</span>
<span><?= $booking_menunggu_hari_ini ?> booking masih Menunggu</span>
</div>
<?php else: ?>
<div class="flex items-center gap-1 text-surface-tint font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">trending_up</span>
<span>Sistem Aktif</span>
</div>
<?php endif; ?>
</div>
<!-- Card 3 -->
<div class="bg-surface-container p-card-padding rounded-xl glowing-shadow border border-outline-variant/10 relative overflow-hidden">
<div class="flex justify-between items-start mb-4">
<div>
<p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider mb-1">Tingkat Okupansi</p>
<h3 class="font-headline-md text-headline-md text-primary">76%</h3>
</div>
<div class="p-2 bg-surface-container-highest rounded-lg text-tertiary-container">
<span class="material-symbols-outlined">data_usage</span>
</div>
</div>
<div class="w-full bg-surface-container-highest h-1.5 rounded-full mt-2 overflow-hidden">
<div class="bg-tertiary-container h-full rounded-full" style="width: 76%"></div>
</div>
</div>
<!-- Card 4 -->
<div class="bg-surface-container p-card-padding rounded-xl glowing-shadow border border-outline-variant/10 relative overflow-hidden">
<div class="flex justify-between items-start mb-4">
<div>
<p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider mb-1">Anggota Aktif</p>
<h3 class="font-headline-md text-headline-md text-primary"><?= number_format($member_count) ?></h3>
</div>
<div class="p-2 bg-surface-container-highest rounded-lg text-secondary">
<span class="material-symbols-outlined">group</span>
</div>
</div>
<div class="flex items-center gap-1 text-surface-tint font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">trending_up</span>
<span>Anggota terdaftar</span>
</div>
</div>
</div>

<!-- Table Section: Ringkasan Pendapatan Harian -->
<div class="bg-surface-container rounded-xl border border-outline-variant/10 glowing-shadow overflow-hidden mb-section-gap">
<div class="p-card-padding flex justify-between items-center border-b border-outline-variant/10">
<div>
<h3 class="font-headline-sm text-headline-sm text-primary">Ringkasan Pendapatan Harian per Fasilitas</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Menampilkan 20 riwayat terbaru dari seluruh tanggal (bukan hanya hari ini)</p>
</div>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-lowest text-on-surface-variant font-label-sm text-label-sm border-b border-outline-variant/10">
<th class="p-4 font-medium uppercase tracking-wider">Tanggal</th>
<th class="p-4 font-medium uppercase tracking-wider">Fasilitas</th>
<th class="p-4 font-medium uppercase tracking-wider">Total Booking</th>
<th class="p-4 font-medium uppercase tracking-wider text-right">Total Pendapatan</th>
</tr>
</thead>
<tbody class="font-body-sm text-body-sm text-primary">

<?php if (empty($revenue_list)): ?>
    <tr class="border-b border-outline-variant/5">
        <td colspan="4" class="p-8 text-center text-on-surface-variant">Belum ada aktivitas pendapatan terekam dalam database.</td>
    </tr>
<?php else: ?>
    <?php foreach ($revenue_list as $rev): ?>
        <tr class="border-b border-outline-variant/5 hover:bg-surface-container-high transition-colors">
        <td class="p-4"><?= formatTanggalIndonesia($rev['tanggal_booking']) ?></td>
        <td class="p-4 font-semibold text-surface-tint"><?= htmlspecialchars($rev['nama_fasilitas']) ?></td>
        <td class="p-4"><?= htmlspecialchars($rev['total_booking']) ?> Booking</td>
        <td class="p-4 text-right font-bold"><?= formatRupiah($rev['total_pendapatan']) ?></td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>

</tbody>
</table>
</div>
</div>
</main>
</body></html>