<?php
require_once 'koneksi.php';

// Menangkap filter dari GET
$search_jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$filter_tersedia = isset($_GET['tersedia']) ? $_GET['tersedia'] : '';
$harga_max = isset($_GET['harga_max']) ? (int)$_GET['harga_max'] : 300000;

// Query dasar dengan filter
$query = "
    SELECT f.*, t.nama_tipe, tp.tipe_hari, tp.harga_per_jam,
           COALESCE((
               SELECT COUNT(*) 
               FROM v_slot_tersedia_hari_ini v 
               WHERE v.id_fasilitas = f.id_fasilitas AND v.status_slot = 'Tersedia'
           ), 0) as slot_kosong_count
    FROM fasilitas_olahraga f 
    JOIN tipe_fasilitas t ON f.id_tipe = t.id_tipe 
    LEFT JOIN tarif_per_jam tp ON f.id_fasilitas = tp.id_fasilitas 
    WHERE f.status_aktif = true
";

$conditions = [];
$params = [];

if (!empty($search_jenis)) {
    if (is_array($search_jenis)) {
        // Jika array (dari checkboxes)
        $in_clause = [];
        foreach ($search_jenis as $i => $j) {
            $key = ":jenis_" . $i;
            $in_clause[] = $key;
            $params[$key] = $j;
        }
        $conditions[] = "LOWER(t.nama_tipe) IN (" . implode(", ", $in_clause) . ")";
    } else {
        // Jika string tunggal (dari search bar beranda)
        $conditions[] = "LOWER(t.nama_tipe) = LOWER(:jenis)";
        $params[':jenis'] = $search_jenis;
    }
}

if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

// Urutan default
$query .= " ORDER BY f.id_fasilitas ASC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $raw_data = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil data fasilitas: " . $e->getMessage());
}

// Grouping data fasilitas dan tarif
$daftar_fasilitas = [];
foreach ($raw_data as $row) {
    $id = $row['id_fasilitas'];
    if (!isset($daftar_fasilitas[$id])) {
        $daftar_fasilitas[$id] = [
            'id_fasilitas' => $row['id_fasilitas'],
            'nama_fasilitas' => $row['nama_fasilitas'],
            'nama_tipe' => $row['nama_tipe'],
            'kapasitas' => $row['kapasitas'],
            'deskripsi' => $row['deskripsi'],
            'slot_kosong_count' => $row['slot_kosong_count'],
            'tarif' => []
        ];
    }
    if ($row['tipe_hari']) {
        $daftar_fasilitas[$id]['tarif'][strtolower($row['tipe_hari'])] = $row['harga_per_jam'];
    }
}

// Filter ketersediaan dan harga di level PHP agar lebih akurat dengan grouping tarif
foreach ($daftar_fasilitas as $id => $fac) {
    // Filter ketersediaan
    if ($filter_tersedia === 'on' && $fac['slot_kosong_count'] == 0) {
        unset($daftar_fasilitas[$id]);
        continue;
    }
    
    // Filter harga max (cek weekday atau weekend tarif)
    $weekday_price = isset($fac['tarif']['weekday']) ? $fac['tarif']['weekday'] : 0;
    $weekend_price = isset($fac['tarif']['weekend']) ? $fac['tarif']['weekend'] : 0;
    if ($weekday_price > $harga_max && $weekend_price > $harga_max) {
        unset($daftar_fasilitas[$id]);
    }
}

// List tipe fasilitas untuk checkboxes di sidebar
try {
    $tipe_stmt = $pdo->query("SELECT DISTINCT nama_tipe FROM tipe_fasilitas ORDER BY nama_tipe ASC");
    $tipe_list = $tipe_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $tipe_list = [];
}
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Daftar Fasilitas Olahraga - Lapangin</title>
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
        input[type=range]::-webkit-slider-runnable-track {
            width: 100%;
            height: 4px;
            cursor: pointer;
            background: #32353b;
            border-radius: 2px;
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
<main class="flex-1 max-w-7xl mx-auto w-full px-container-padding py-section-gap flex flex-col lg:flex-row gap-12">
<!-- Sidebar Filter Area -->
<aside class="w-full lg:w-72 shrink-0 space-y-8 sticky top-[100px] h-fit">
<form action="daftar_fasilitas.php" method="GET" class="space-y-8">
<div class="flex items-center justify-between pb-4 border-b border-outline-variant/20">
<h2 class="font-headline-md text-headline-md text-primary">Filter</h2>
<a href="daftar_fasilitas.php" class="font-label-sm text-label-sm text-surface-tint hover:underline">Reset</a>
</div>
<!-- Ketersediaan Toggle -->
<div class="space-y-4">
<h3 class="font-headline-sm text-headline-sm text-on-surface">Ketersediaan</h3>
<label class="flex items-center justify-between cursor-pointer group">
<span class="font-body-sm text-body-sm text-on-surface-variant group-hover:text-primary transition-colors">Hanya tampilkan yang tersedia</span>
<div class="relative">
<input name="tersedia" value="on" class="sr-only peer" type="checkbox" <?= $filter_tersedia === 'on' ? 'checked' : '' ?> onchange="this.form.submit()">
<div class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-background after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-surface-tint"></div>
</div>
</label>
</div>
<!-- Jenis Fasilitas Checkboxes -->
<div class="space-y-4">
<h3 class="font-headline-sm text-headline-sm text-on-surface">Jenis Fasilitas</h3>
<div class="space-y-3">
<?php foreach ($tipe_list as $tipe): 
    $checked = false;
    if (is_array($search_jenis) && in_array(strtolower($tipe), array_map('strtolower', $search_jenis))) {
        $checked = true;
    } elseif (is_string($search_jenis) && strtolower($search_jenis) === strtolower($tipe)) {
        $checked = true;
    }
    ?>
    <label class="flex items-center gap-3 cursor-pointer group">
    <input name="jenis[]" value="<?= htmlspecialchars($tipe) ?>" class="w-5 h-5 rounded border-outline-variant bg-surface-container focus:ring-surface-tint focus:ring-offset-background text-surface-tint" type="checkbox" <?= $checked ? 'checked' : '' ?> onchange="this.form.submit()">
    <span class="font-body-sm text-body-sm text-on-surface-variant group-hover:text-primary transition-colors"><?= htmlspecialchars(ucfirst($tipe)) ?></span>
    </label>
<?php endforeach; ?>
</div>
</div>
<!-- Rentang Harga Slider -->
<div class="space-y-4">
<div class="flex justify-between items-end">
<h3 class="font-headline-sm text-headline-sm text-on-surface">Maks. Harga</h3>
<span class="font-label-sm text-label-sm text-on-surface-variant">Per Jam</span>
</div>
<div class="space-y-6">
<input name="harga_max" class="w-full appearance-none bg-transparent" max="300000" min="50000" step="10000" type="range" value="<?= $harga_max ?>" oninput="document.getElementById('price-val').innerText = 'Rp ' + Number(this.value).toLocaleString('id-ID')">
<div class="flex items-center justify-between gap-4">
<div class="bg-surface-container-low border border-outline-variant/30 rounded-lg px-3 py-2 flex-1">
<span class="font-label-sm text-label-sm text-on-surface-variant block mb-1">Min</span>
<span class="font-body-sm text-body-sm text-primary">Rp 50.000</span>
</div>
<div class="text-on-surface-variant">-</div>
<div class="bg-surface-container-low border border-outline-variant/30 rounded-lg px-3 py-2 flex-1">
<span class="font-label-sm text-label-sm text-on-surface-variant block mb-1">Maks</span>
<span id="price-val" class="font-body-sm text-body-sm text-primary"><?= formatRupiah($harga_max) ?></span>
</div>
</div>
</div>
</div>
<button type="submit" class="w-full bg-surface-container-highest hover:bg-surface-bright text-primary font-label-md text-label-md py-3 rounded-lg transition-colors border border-outline-variant/20">
                Terapkan Filter
            </button>
</form>
</aside>
<!-- Main Facility Grid -->
<section class="flex-1 space-y-6">
<!-- Results Header -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
<p class="font-body-md text-body-md text-on-surface-variant">Menampilkan <span class="text-primary font-bold"><?= count($daftar_fasilitas) ?></span> fasilitas tersedia</p>
<div class="flex items-center gap-2">
<span class="font-label-sm text-label-sm text-on-surface-variant">Urutkan:</span>
<select class="bg-surface-container-low border-outline-variant/30 text-primary font-body-sm text-body-sm rounded-lg focus:ring-surface-tint focus:ring-border-surface-tint">
<option>Rekomendasi</option>
<option>Harga Terendah</option>
</select>
</div>
</div>
<!-- Grid Layout -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">

<?php if (empty($daftar_fasilitas)): ?>
    <div class="col-span-full text-center py-16 bg-surface-container-low border border-outline-variant/10 rounded-xl text-on-surface-variant">
        Fasilitas tidak ditemukan atau tidak cocok dengan filter.
    </div>
<?php else: ?>
    <?php foreach ($daftar_fasilitas as $fac): 
        // Dummy images based on facility type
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
        
        $isAvailable = $fac['slot_kosong_count'] > 0;
        $weekdayPrice = isset($fac['tarif']['weekday']) ? formatRupiah($fac['tarif']['weekday']) : 'N/A';
        $weekendPrice = isset($fac['tarif']['weekend']) ? formatRupiah($fac['tarif']['weekend']) : 'N/A';
        ?>
        <!-- Facility Card -->
        <div class="bg-surface-container-low rounded-xl overflow-hidden border border-outline-variant/20 hover:border-surface-tint/50 transition-all duration-300 group hover:shadow-[0_0_30px_rgba(162,216,1,0.05)] flex flex-col">
        <div class="relative h-48 w-full overflow-hidden bg-surface-container-highest">
        <?php if (!$isAvailable): ?>
            <div class="absolute inset-0 bg-black/40 z-10"></div>
        <?php endif; ?>
        <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 <?= !$isAvailable ? 'opacity-70' : '' ?>" src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($fac['nama_fasilitas']) ?>">
        
        <?php if ($isAvailable): ?>
            <div class="absolute top-4 right-4 font-label-sm text-label-sm px-3 py-1 rounded-full bg-primary-container text-on-primary-container font-bold shadow-lg shadow-black/20 backdrop-blur-sm">
                Tersedia
            </div>
        <?php else: ?>
            <div class="absolute top-4 right-4 z-20 font-label-sm text-label-sm px-3 py-1 rounded-full bg-error-container text-on-error-container font-bold shadow-lg shadow-black/20 backdrop-blur-sm flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]">block</span>
                Penuh Hari Ini
            </div>
        <?php endif; ?>
        </div>
        
        <div class="p-card-padding flex-1 flex flex-col <?= !$isAvailable ? 'opacity-80' : '' ?>">
        <div class="flex justify-between items-start gap-4 mb-2">
            <h3 class="font-headline-sm text-headline-sm text-primary group-hover:text-surface-tint transition-colors line-clamp-2"><?= htmlspecialchars($fac['nama_fasilitas']) ?></h3>
            <div class="flex items-center gap-1 bg-surface-container-highest px-2 py-1 rounded-md shrink-0">
                <span class="material-symbols-outlined text-[16px] text-surface-tint">star</span>
                <span class="font-label-sm text-label-sm text-primary">4.8</span>
            </div>
        </div>
        
        <div class="flex flex-wrap gap-3 mb-6">
            <div class="flex items-center gap-1.5 text-on-surface-variant font-body-sm text-body-sm">
                <span class="material-symbols-outlined text-[18px]">group</span>
                <span>Maks. <?= htmlspecialchars($fac['kapasitas']) ?> Orang</span>
            </div>
            <div class="flex items-center gap-1.5 text-on-surface-variant font-body-sm text-body-sm">
                <span class="material-symbols-outlined text-[18px]">location_on</span>
                <span><?= htmlspecialchars(ucfirst($fac['nama_tipe'])) ?> Facility</span>
            </div>
        </div>
        
        <div class="mt-auto space-y-4">
            <div class="flex gap-2">
                <div class="bg-surface-container flex-1 rounded-lg p-2 border border-outline-variant/10">
                    <span class="block font-label-sm text-label-sm text-on-surface-variant mb-0.5">Weekday</span>
                    <span class="font-label-md text-label-md text-primary"><?= $weekdayPrice ?><span class="font-body-sm text-body-sm text-on-surface-variant font-normal">/jam</span></span>
                </div>
                <div class="bg-surface-container flex-1 rounded-lg p-2 border border-outline-variant/10">
                    <span class="block font-label-sm text-label-sm text-on-surface-variant mb-0.5">Weekend</span>
                    <span class="font-label-md text-label-md text-primary"><?= $weekendPrice ?><span class="font-body-sm text-body-sm text-on-surface-variant font-normal">/jam</span></span>
                </div>
            </div>
            <?php if ($isAvailable): ?>
                <a href="booking.php?id_fasilitas=<?= $fac['id_fasilitas'] ?>" class="w-full bg-surface-tint text-background font-label-md text-label-md py-3 rounded-lg hover:brightness-110 transition-all font-bold block text-center">Booking Sekarang</a>
            <?php else: ?>
                <button class="w-full bg-surface-container-highest text-on-surface-variant font-label-md text-label-md py-3 rounded-lg cursor-not-allowed border border-outline-variant/20 flex items-center justify-center gap-2" disabled>
                    <span class="material-symbols-outlined text-[18px]">notifications</span>
                    Ingatkan Jika Tersedia
                </button>
            <?php endif; ?>
        </div>
        </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</div>
</section>
</main>
</body></html>
