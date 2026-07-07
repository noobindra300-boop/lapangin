<?php
require_once 'koneksi.php';

// Fetch fasilitas olahraga aktif beserta tipe dan harga minimum, serta cek ketersediaan slot hari ini
try {
    $query = "
        SELECT f.*, t.nama_tipe, MIN(tp.harga_per_jam) as harga_mulai,
               COALESCE((
                   SELECT COUNT(*) 
                   FROM v_slot_tersedia_hari_ini v 
                   WHERE v.id_fasilitas = f.id_fasilitas AND v.status_slot = 'Tersedia'
               ), 0) as slot_kosong_count
        FROM fasilitas_olahraga f 
        JOIN tipe_fasilitas t ON f.id_tipe = t.id_tipe 
        LEFT JOIN tarif_per_jam tp ON f.id_fasilitas = tp.id_fasilitas 
        WHERE f.status_aktif = true 
        GROUP BY f.id_fasilitas, t.nama_tipe
        ORDER BY f.created_at DESC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $daftar_fasilitas = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil data fasilitas: " . $e->getMessage());
}
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Lapangin - Temukan Lapangan Olahraga</title>
<!-- Material Symbols -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&amp;family=Plus+Jakarta+Sans:wght@100..900&amp;display=swap" rel="stylesheet">
<style>
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 24px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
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
                        "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                        "headline-lg": ["32px", { "lineHeight": "40px", "fontWeight": "700" }],
                        "body-sm": ["14px", { "lineHeight": "20px", "fontWeight": "400" }],
                        "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                        "display-lg": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800" }],
                        "label-md": ["14px", { "lineHeight": "16px", "letterSpacing": "0.05em", "fontWeight": "600" }],
                        "display-lg-mobile": ["32px", { "lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "800" }],
                        "headline-sm": ["20px", { "lineHeight": "28px", "fontWeight": "600" }],
                        "headline-md": ["24px", { "lineHeight": "32px", "fontWeight": "700" }],
                        "label-sm": ["12px", { "lineHeight": "14px", "fontWeight": "500" }]
                    }
                },
            },
        }
    </script>
</head>
<body class="bg-background text-on-background antialiased selection:bg-surface-tint selection:text-surface">
<?php include 'navbar.php'; ?>
<main>
<!-- Hero Section -->
<section class="relative min-h-[819px] flex flex-col justify-center overflow-hidden">
<!-- Background Image with Gradient Overlay -->
<div class="absolute inset-0 z-0">
<div class="absolute inset-0 bg-gradient-to-b from-surface/40 via-surface/80 to-background z-10"></div>
<div class="w-full h-full bg-cover bg-center" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuB_e_Jdm_L_dMK-7dbj5q4jsu6YVAr21P9UP5clrFrOCrGAZtshA5vIkpmtt003N-twjJUNz_tbTXoraF1ssf3sWk28QkGd9vgavlnWs8QOQtyhyfUv_LkU3FnMsNt6HdV0KJcpGWMkvXbf6-dRJKcv6KtTGBceTDZRKH1kbeiGtRoa86NxkPwhO3zb85uXug9perUH9xdgbwVrUUEulXWOSadUgaImOD4BM6JpDhPHYdJvKNWHVRcNxtOc1zHvZDEaAcRTgf180KqR')"></div>
</div>
<div class="relative z-20 w-full max-w-7xl mx-auto px-container-padding flex flex-col items-center text-center mt-[-10vh]">
<h1 class="font-display-lg-mobile text-display-lg-mobile md:font-display-lg md:text-display-lg text-primary max-w-4xl mb-8 leading-tight">
                    Temukan Lapangan Olahraga <br>
<span class="text-transparent bg-clip-text bg-gradient-to-r from-surface-tint to-tertiary-fixed-dim">Terbaik di Sekitarmu</span>
</h1>
<!-- Search Bar Container -->
<div class="w-full max-w-4xl bg-surface-container-high/80 backdrop-blur-xl p-4 rounded-xl border border-outline-variant/30 shadow-[0_10px_40px_rgba(162,216,1,0.05)]">
<form action="daftar_fasilitas.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
<!-- Facility Type -->
<div class="flex-1 w-full flex flex-col text-left">
<label class="font-label-sm text-label-sm text-on-surface-variant mb-2 px-1">Jenis Fasilitas</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">sports_tennis</span>
<select name="jenis" class="w-full bg-surface-container-low border border-outline/20 text-primary font-body-md text-body-md rounded-lg pl-12 pr-4 py-3 appearance-none focus:outline-none focus:border-surface-tint focus:ring-1 focus:ring-surface-tint transition-colors">
<option value="">Semua Olahraga</option>
<option value="badminton">Badminton</option>
<option value="futsal">Futsal</option>
<option value="tenis">Tenis</option>
<option value="gym">Gym &amp; Fitness</option>
</select>
</div>
</div>
<!-- Date Selection -->
<div class="flex-1 w-full flex flex-col text-left">
<label class="font-label-sm text-label-sm text-on-surface-variant mb-2 px-1">Tanggal</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">calendar_month</span>
<input name="tanggal" class="w-full bg-surface-container-low border border-outline/20 text-primary font-body-md text-body-md rounded-lg pl-12 pr-4 py-3 focus:outline-none focus:border-surface-tint focus:ring-1 focus:ring-surface-tint transition-colors [color-scheme:dark]" type="date" value="<?= date('Y-m-d') ?>">
</div>
</div>
<!-- Search Action -->
<div class="w-full md:w-auto pt-2 md:pt-0">
<button class="w-full h-[48px] bg-surface-tint text-surface font-label-md text-label-md px-8 rounded-lg hover:bg-primary-container transition-colors flex items-center justify-center gap-2" type="submit">
<span class="material-symbols-outlined" style="font-size: 20px;">search</span>
                                Cari &amp; Booking
                            </button>
</div>
</form>
</div>
</div>
</section>
<!-- Featured Facilities -->
<section class="py-section-gap w-full max-w-7xl mx-auto px-container-padding relative z-20">
<div class="flex justify-between items-end mb-10">
<div>
<h2 class="font-headline-lg text-headline-lg text-primary">Fasilitas Pilihan</h2>
<p class="font-body-md text-body-md text-on-surface-variant mt-2">Lapangan premium dengan ketersediaan tinggi minggu ini.</p>
</div>
<a class="hidden md:flex items-center gap-1 text-surface-tint font-label-md text-label-md hover:text-primary transition-colors group" href="daftar_fasilitas.php">
                    Lihat Semua
                    <span class="material-symbols-outlined group-hover:translate-x-1 transition-transform" style="font-size: 18px;">arrow_forward</span>
</a>
</div>
<!-- Bento Grid Layout -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

<?php if (empty($daftar_fasilitas)): ?>
    <div class="col-span-full text-center py-12 text-on-surface-variant">
        Tidak ada fasilitas olahraga aktif saat ini.
    </div>
<?php else: ?>
    <?php foreach ($daftar_fasilitas as $fac): 
        // Dummy images based on facility type to preserve aesthetic excellence
        $imageMap = [
            'badminton' => 'images/badminton.jpg',            
            'futsal' => 'images/futsal.jpg',
            'tenis' => 'images/tennis.jpg',
            'gym' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC6vXEdeNEvpjort_QlL2y7iyqmxo4tBdLU5zdO9oOYudmUiySAh-amwzqKT0SvnifsRQI4zKYsNuaeVizkZJ0KgSzWNcPqOaTT0kFb8dTtBXjCaccn9sc__7vTq3WMcQTRc3byb44IVcNgRSHLNRYfWo4-G5Sf8oAfIONLVpJ9vtRzp07Z0cDZx0XBn2xCufj3D2PFxwMlH6gAzEIcToxSaJKsowY_rQm-ds7FBo5OASFq2IPfzGxDHH6HY-A8TijN_CmXUqIMh0Zk'
        ];
        
        $typeNameLower = strtolower($fac['nama_tipe']);
        $imageUrl = $imageMap['badminton']; // Default fallback
        foreach ($imageMap as $key => $val) {
            if (strpos($typeNameLower, $key) !== false) {
                $imageUrl = $val;
                break;
            }
        }
        
        // Status ketersediaan berdasarkan slot kosong
        $isAvailable = $fac['slot_kosong_count'] > 0;
        ?>
        <!-- Card -->
        <div class="group bg-surface-container border border-outline-variant/20 rounded-xl overflow-hidden hover:shadow-[0_8px_30px_rgba(162,216,1,0.08)] transition-all duration-300 flex flex-col">
        <div class="relative h-48 w-full overflow-hidden">
        <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($fac['nama_fasilitas']) ?>">
        
        <?php if ($isAvailable): ?>
            <div class="absolute top-3 right-3 bg-tertiary-fixed-dim/20 text-tertiary-fixed-dim border border-tertiary-fixed-dim/50 backdrop-blur-md px-2 py-1 rounded font-label-sm text-label-sm uppercase flex items-center gap-1">
                <span class="w-1.5 h-1.5 bg-tertiary-fixed-dim rounded-full animate-pulse"></span>
                Tersedia
            </div>
        <?php else: ?>
            <div class="absolute top-3 right-3 bg-error/20 text-error border border-error/50 backdrop-blur-md px-2 py-1 rounded font-label-sm text-label-sm uppercase flex items-center gap-1">
                <span class="w-1.5 h-1.5 bg-error rounded-full"></span>
                Penuh
            </div>
        <?php endif; ?>
        </div>
        <div class="p-card-padding flex flex-col flex-grow">
        <div class="text-on-surface-variant font-label-sm text-label-sm mb-1 uppercase tracking-wider"><?= htmlspecialchars($fac['nama_tipe']) ?></div>
        <h3 class="font-headline-sm text-headline-sm text-primary mb-2 line-clamp-1"><?= htmlspecialchars($fac['nama_fasilitas']) ?></h3>
        <div class="flex items-center gap-1 text-on-surface-variant mb-4">
        <span class="material-symbols-outlined" style="font-size: 16px;">location_on</span>
        <span class="font-body-sm text-body-sm text-on-surface">Kapasitas <?= htmlspecialchars($fac['kapasitas']) ?> org</span>
        </div>
        <div class="mt-auto flex justify-between items-center border-t border-outline-variant/20 pt-4">
        <div class="font-label-md text-label-md text-surface-tint">
            <?= formatRupiah($fac['harga_mulai']) ?><span class="text-on-surface-variant font-body-sm text-body-sm font-normal">/jam</span>
        </div>
        <?php if ($isAvailable): ?>
            <a href="booking.php?id_fasilitas=<?= $fac['id_fasilitas'] ?>" class="w-8 h-8 rounded-full border border-surface-tint text-surface-tint flex items-center justify-center group-hover:bg-surface-tint group-hover:text-surface transition-colors">
            <span class="material-symbols-outlined" style="font-size: 18px;">arrow_forward</span>
            </a>
        <?php else: ?>
            <button class="w-8 h-8 rounded-full border border-outline-variant text-outline-variant flex items-center justify-center opacity-50 cursor-not-allowed" disabled>
            <span class="material-symbols-outlined" style="font-size: 18px;">block</span>
            </button>
        <?php endif; ?>
        </div>
        </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</div>
<div class="mt-8 flex justify-center md:hidden">
<a class="inline-flex items-center gap-2 text-surface-tint font-label-md text-label-md bg-surface-container px-6 py-3 rounded-full border border-surface-tint/30" href="daftar_fasilitas.php">
                    Lihat Semua
                    <span class="material-symbols-outlined" style="font-size: 18px;">arrow_forward</span>
</a>
</div>
</section>
</main>
<!-- Footer Component -->
<footer class="bg-surface-container-lowest dark:bg-surface-container-lowest w-full py-section-gap border-t border-outline-variant/10 flat no shadows opacity-100 hover:opacity-80 transition-opacity">
<div class="max-w-7xl mx-auto px-container-padding flex flex-col md:flex-row justify-between items-center gap-base">
<!-- Brand & Copyright -->
<div class="flex flex-col items-center md:items-start gap-2">
<div class="font-display-lg text-surface-tint opacity-80" style="font-size: 24px; line-height: 28px;">
                    Lapangin
                </div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
                    © 2024 Lapangin. Premium Sports Facility Marketplace.
                </p>
</div>
<!-- Links -->
<nav class="flex flex-wrap justify-center gap-6 mt-4 md:mt-0 font-label-sm text-label-sm">
<a class="text-on-surface-variant hover:text-surface-tint transition-colors" href="#">Tentang Kami</a>
<a class="text-on-surface-variant hover:text-surface-tint transition-colors" href="#">Pusat Bantuan</a>
<a class="text-on-surface-variant hover:text-surface-tint transition-colors" href="#">Ketentuan Layanan</a>
<a class="text-on-surface-variant hover:text-surface-tint transition-colors" href="#">Kebijakan Privasi</a>
</nav>
</div>
</footer>
</body></html>
