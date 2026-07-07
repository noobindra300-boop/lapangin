<?php
require_once 'koneksi.php';

$id_fasilitas = isset($_GET['id_fasilitas']) ? (int)$_GET['id_fasilitas'] : 0;
if ($id_fasilitas <= 0) {
    header("Location: daftar_fasilitas.php");
    exit;
}

// 1. Fetch Facility Details
try {
    $fac_query = "
        SELECT f.*, t.nama_tipe 
        FROM fasilitas_olahraga f
        JOIN tipe_fasilitas t ON f.id_tipe = t.id_tipe
        WHERE f.id_fasilitas = :id_fasilitas AND f.status_aktif = true
    ";
    $fac_stmt = $pdo->prepare($fac_query);
    $fac_stmt->execute([':id_fasilitas' => $id_fasilitas]);
    $facility = $fac_stmt->fetch();
    
    if (!$facility) {
        header("Location: daftar_fasilitas.php");
        exit;
    }
} catch (PDOException $e) {
    die("Gagal mengambil detail fasilitas: " . $e->getMessage());
}

// 2. Setup 7-Day Dynamic Calendar
$selected_date = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$days = [];
$hari_indo = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

for ($i = 0; $i < 7; $i++) {
    $time = strtotime("+$i days");
    $date_val = date('Y-m-d', $time);
    $day_name = $hari_indo[(int)date('w', $time)];
    $day_num = date('d', $time);
    $days[] = [
        'date' => $date_val,
        'day_name' => $day_name,
        'day_num' => $day_num,
        'is_active' => $date_val === $selected_date
    ];
}

// 3. Fetch Tariff based on Selected Date
$is_weekend = (date('N', strtotime($selected_date)) >= 6); // 6: Sabtu, 7: Minggu
$tipe_hari = $is_weekend ? 'weekend' : 'weekday';

try {
    $tarif_stmt = $pdo->prepare("SELECT harga_per_jam FROM tarif_per_jam WHERE id_fasilitas = :id_fasilitas AND tipe_hari = :tipe_hari");
    $tarif_stmt->execute([
        ':id_fasilitas' => $id_fasilitas,
        ':tipe_hari' => $tipe_hari
    ]);
    $harga_per_jam = $tarif_stmt->fetchColumn();
    if (!$harga_per_jam) {
        $harga_per_jam = 150000; // Fallback
    }
} catch (PDOException $e) {
    $harga_per_jam = 150000;
}

// 4. Fetch Available Slots
$slots_data = [];
// Inisialisasi slot default 06:00 sampai 22:00
for ($h = 6; $h <= 22; $h++) {
    $jam = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
    $slots_data[$jam] = true; // Default tersedia
}

if ($selected_date === date('Y-m-d')) {
    // Gunakan view v_slot_tersedia_hari_ini untuk hari ini
    try {
        $slot_stmt = $pdo->prepare("SELECT jam_slot, status_slot FROM v_slot_tersedia_hari_ini WHERE id_fasilitas = :id_fasilitas");
        $slot_stmt->execute([':id_fasilitas' => $id_fasilitas]);
        while ($row = $slot_stmt->fetch()) {
            $jam = date('H:i', strtotime($row['jam_slot']));
            if (isset($slots_data[$jam])) {
                $slots_data[$jam] = strtolower($row['status_slot']) === 'kosong';
            }
        }
    } catch (PDOException $e) {
        // Fallback
    }
} else {
    // Cek manual berdasarkan booking yang sudah ada pada tanggal terpilih
    try {
        $booked_stmt = $pdo->prepare("
            SELECT jam_mulai, jam_selesai 
            FROM booking_fasilitas 
            WHERE id_fasilitas = :id_fasilitas 
              AND tanggal_booking = :tanggal 
              AND status_booking != 'Batal'
        ");
        $booked_stmt->execute([
            ':id_fasilitas' => $id_fasilitas,
            ':tanggal' => $selected_date
        ]);
        $bookings = $booked_stmt->fetchAll();
        
        foreach ($bookings as $b) {
            $start = (int)date('H', strtotime($b['jam_mulai']));
            $end = (int)date('H', strtotime($b['jam_selesai']));
            for ($h = $start; $h < $end; $h++) {
                $jam = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
                if (isset($slots_data[$jam])) {
                    $slots_data[$jam] = false; // Terisi
                }
            }
        }
    } catch (PDOException $e) {
        // Fallback
    }
}

// Image fallback
$imageMap = [
    'badminton' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuANBDVsRAFPvR4zF19_ZrVMPsHGZwkCf_w5a5F5VfhdQPo8vrKstNdq5hqMwU0YQuLMYS3WTUQSu3UsMk_Ga2y9feQMaVz7fGVPRlWCGoJTv9ZEeDEWYvPAIMqnPNZEwKkeuX93gpqyGtMpaUJbDdtm4omEMPB28e8NoUrbWX8_V8i3lPwkbny2lbWz6ILEUy7tjtyDk6rs2QiP8f-MICga6pgPWnHg1nFVnKABpcxi67PfA35L4seXsDazB_gCgUqrgpNIfqb4YgfT',
    'futsal' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuANBDVsRAFPvR4zF19_ZrVMPsHGZwkCf_w5a5F5VfhdQPo8vrKstNdq5hqMwU0YQuLMYS3WTUQSu3UsMk_Ga2y9feQMaVz7fGVPRlWCGoJTv9ZEeDEWYvPAIMqnPNZEwKkeuX93gpqyGtMpaUJbDdtm4omEMPB28e8NoUrbWX8_V8i3lPwkbny2lbWz6ILEUy7tjtyDk6rs2QiP8f-MICga6pgPWnHg1nFVnKABpcxi67PfA35L4seXsDazB_gCgUqrgpNIfqb4YgfT',
    'tenis' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuBVf6SxfoQDJ296d2PkkLH5wa1kpB_jQ7t8reshY_3YvMLJX6lTimSS7sfkWBQyqAU_vehSrj_cZr_jakvt9LkR-6keYPqDmHyoF0HR_jAVZRLIrstTuk9XYUUKo4XR1Cw1FwKmZ5AnEUKlZutMUBGzqXkhLm4EtLmA5DgZaPCkWG1GPl6RSaK3BWsUAQWXQRXgHkrl0Dh03u5MY1A3t_qBD1AM3fdrYT15HIvaEZpJlz6A3PIFT4erREQtK3UHH8vq36TcJxDnAzZ0',
    'gym' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC6vXEdeNEvpjort_QlL2y7iyqmxo4tBdLU5zdO9oOYudmUiySAh-amwzqKT0SvnifsRQI4zKYsNuaeVizkZJ0KgSzWNcPqOaTT0kFb8dTtBXjCaccn9sc__7vTq3WMcQTRc3byb44IVcNgRSHLNRYfWo4-G5Sf8oAfIONLVpJ9vtRzp07Z0cDZx0XBn2xCufj3D2PFxwMlH6gAzEIcToxSaJKsowY_rQm-ds7FBo5OASFq2IPfzGxDHH6HY-A8TijN_CmXUqIMh0Zk'
];

$typeNameLower = strtolower($facility['nama_tipe']);
$imageUrl = $imageMap['futsal'];
foreach ($imageMap as $key => $val) {
    if (strpos($typeNameLower, $key) !== false) {
        $imageUrl = $val;
        break;
    }
}
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Detail Fasilitas &amp; Booking Slot - Lapangin</title>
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
        .icon-filled {
            font-variation-settings: 'FILL' 1;
        }
        .hide-scroll::-webkit-scrollbar {
            display: none;
        }
        .hide-scroll {
            -ms-overflow-style: none;
            scrollbar-width: none;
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
<body class="bg-surface text-on-surface antialiased selection:bg-surface-tint selection:text-surface font-body-md">
<?php include 'navbar.php'; ?>
<!-- Main Content Canvas -->
<main class="w-full max-w-7xl mx-auto px-container-padding py-section-gap">
<!-- Hero Header Image -->
<div class="w-full h-[409px] md:h-[500px] rounded-[24px] overflow-hidden relative mb-12 shadow-2xl shadow-surface-tint/5 group">
<div class="w-full h-full bg-cover bg-center transform group-hover:scale-105 transition-transform duration-700 ease-out" style="background-image: url('<?= htmlspecialchars($imageUrl) ?>')"></div>
<!-- Gradient Overlay -->
<div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/40 to-transparent"></div>
<!-- Badges overlayed on image -->
<div class="absolute bottom-6 left-6 flex gap-3">
<span class="bg-surface-tint/20 backdrop-blur-md text-surface-tint font-label-sm text-label-sm px-3 py-1 rounded-full border border-surface-tint/30 flex items-center gap-1 uppercase tracking-wider">
<span class="material-symbols-outlined text-[16px]">verified</span> Premium
                </span>
<span class="bg-surface-container/60 backdrop-blur-md text-primary font-label-sm text-label-sm px-3 py-1 rounded-full border border-outline-variant/30 flex items-center gap-1 uppercase tracking-wider">
                    <?= htmlspecialchars($facility['nama_tipe']) ?>
                </span>
</div>
</div>
<!-- Asymmetric Layout Grid -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter lg:gap-10">
<!-- Left Column: Details & Selection -->
<div class="lg:col-span-8 flex flex-col gap-10">
<!-- Title & Basic Info -->
<section>
<div class="flex flex-col md:flex-row md:items-start justify-between gap-4 mb-4">
<div>
<h1 class="font-display-lg-mobile md:font-display-lg text-display-lg-mobile md:text-display-lg text-primary mb-2"><?= htmlspecialchars($facility['nama_fasilitas']) ?></h1>
<div class="flex items-center gap-4 font-body-sm text-body-sm text-on-surface-variant">
<div class="flex items-center gap-1 text-tertiary-fixed-dim">
<span class="material-symbols-outlined icon-filled text-[18px]">star</span>
<span class="font-bold">4.9</span>
<span class="text-on-surface-variant/60">(128 Ulasan)</span>
</div>
<div class="flex items-center gap-1">
<span class="material-symbols-outlined text-[18px]">location_on</span>
<span>Fasilitas Olahraga Premium</span>
</div>
</div>
</div>
</div>
<p class="font-body-md text-body-md text-on-surface-variant max-w-2xl mt-4">
    <?= htmlspecialchars($facility['deskripsi']) ?>
</p>
</section>
<!-- Amenities -->
<section class="grid grid-cols-2 md:grid-cols-4 gap-4">
<div class="bg-surface-container border border-outline-variant/10 rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:bg-surface-container-high transition-colors duration-300">
<div class="w-10 h-10 rounded-full bg-surface-variant flex items-center justify-center text-surface-tint mb-1">
<span class="material-symbols-outlined text-[20px]">groups</span>
</div>
<span class="font-headline-sm text-headline-sm text-primary text-[16px]">Kapasitas</span>
<span class="font-body-sm text-body-sm text-on-surface-variant"><?= htmlspecialchars($facility['kapasitas']) ?> Orang</span>
</div>
<div class="bg-surface-container border border-outline-variant/10 rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:bg-surface-container-high transition-colors duration-300">
<div class="w-10 h-10 rounded-full bg-surface-variant flex items-center justify-center text-surface-tint mb-1">
<span class="material-symbols-outlined text-[20px]">local_parking</span>
</div>
<span class="font-headline-sm text-headline-sm text-primary text-[16px]">Parkir Luas</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Gratis 2 Jam</span>
</div>
<div class="bg-surface-container border border-outline-variant/10 rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:bg-surface-container-high transition-colors duration-300">
<div class="w-10 h-10 rounded-full bg-surface-variant flex items-center justify-center text-surface-tint mb-1">
<span class="material-symbols-outlined text-[20px]">restaurant</span>
</div>
<span class="font-headline-sm text-headline-sm text-primary text-[16px]">Kantin</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Makanan &amp; Minuman</span>
</div>
<div class="bg-surface-container border border-outline-variant/10 rounded-xl p-4 flex flex-col items-center text-center gap-2 hover:bg-surface-container-high transition-colors duration-300">
<div class="w-10 h-10 rounded-full bg-surface-variant flex items-center justify-center text-surface-tint mb-1">
<span class="material-symbols-outlined text-[20px]">lock</span>
</div>
<span class="font-headline-sm text-headline-sm text-primary text-[16px]">Locker</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Kunci Digital</span>
</div>
</section>
<hr class="border-outline-variant/20">
<!-- Booking Selection Section -->
<section>
<h2 class="font-headline-md text-headline-md text-primary mb-6 flex items-center gap-2">
<span class="material-symbols-outlined text-surface-tint">calendar_today</span>
                        Pilih Jadwal
                    </h2>
<!-- Horizontal Date Calendar -->
<div class="flex overflow-x-auto gap-3 py-2 hide-scroll w-full mb-8" id="date-scroll">
<?php foreach ($days as $d): ?>
    <a href="booking.php?id_fasilitas=<?= $id_fasilitas ?>&tanggal=<?= $d['date'] ?>" class="flex-shrink-0 w-[72px] h-[88px] rounded-xl flex flex-col items-center justify-center gap-1 transition-all <?= $d['is_active'] ? 'bg-surface-tint text-surface shadow-lg shadow-surface-tint/20 scale-100' : 'bg-surface-container border border-outline-variant/30 text-on-surface-variant hover:border-surface-tint/50 hover:bg-surface-container-high' ?>">
    <span class="font-label-sm text-label-sm uppercase <?= $d['is_active'] ? 'text-surface font-bold' : 'text-on-surface-variant' ?>"><?= $d['day_name'] ?></span>
    <span class="font-headline-md text-headline-md -mt-1 <?= $d['is_active'] ? 'text-surface font-extrabold' : 'font-bold' ?>"><?= $d['day_num'] ?></span>
    <?php if ($d['is_active']): ?>
        <span class="w-1 h-1 rounded-full bg-surface mt-1"></span>
    <?php endif; ?>
    </a>
<?php endforeach; ?>
</div>
<!-- Time Slot Grid -->
<div class="mb-4 flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface-variant">Pilih Waktu (Bisa pilih berurutan)</span>
<!-- Legend -->
<div class="flex gap-4 font-label-sm text-label-sm">
<div class="flex items-center gap-1.5 text-on-surface-variant"><div class="w-3 h-3 rounded bg-surface-tint/10 border border-surface-tint"></div> Tersedia</div>
<div class="flex items-center gap-1.5 text-on-surface-variant"><div class="w-3 h-3 rounded bg-surface-variant"></div> Terisi</div>
</div>
</div>
<div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3" id="time-grid">
<?php foreach ($slots_data as $jam => $tersedia): ?>
    <?php if ($tersedia): ?>
        <button type="button" data-time="<?= $jam ?>" class="slot-btn h-12 rounded-lg border border-surface-tint/30 text-surface-tint font-label-md text-label-md hover:bg-surface-tint/10 hover:border-surface-tint transition-all duration-200">
            <?= htmlspecialchars($jam) ?>
        </button>
    <?php else: ?>
        <button type="button" class="h-12 rounded-lg bg-surface-variant text-on-surface-variant/50 font-label-md text-label-md cursor-not-allowed line-through" disabled>
            <?= htmlspecialchars($jam) ?>
        </button>
    <?php endif; ?>
<?php endforeach; ?>
</div>
</section>
</div>
<!-- Right Column: Sticky Pricing Panel -->
<div class="lg:col-span-4 relative">
<div class="sticky top-28 bg-surface-container-high rounded-[20px] p-card-padding border border-outline-variant/10 shadow-2xl shadow-surface-tint/5 flex flex-col gap-6">
<div>
<h3 class="font-headline-sm text-headline-sm text-primary mb-1">Rincian Booking</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant"><?= htmlspecialchars($facility['nama_fasilitas']) ?></p>
</div>
<!-- Selected Schedule Summary -->
<div class="bg-surface-container rounded-lg p-4 border border-outline-variant/20 flex gap-4 items-start">
<div class="w-12 h-12 rounded-lg bg-surface-tint/10 flex items-center justify-center text-surface-tint flex-shrink-0">
<span class="material-symbols-outlined">schedule</span>
</div>
<div>
<p class="font-label-sm text-label-sm text-on-surface-variant mb-1">Jadwal Terpilih</p>
<p class="font-headline-sm text-headline-sm text-primary leading-tight"><?= formatTanggalIndonesia($selected_date) ?></p>
<div class="flex flex-wrap gap-2 mt-2" id="selected-slots-display">
    <span class="text-on-surface-variant text-body-sm italic">Belum memilih jam</span>
</div>
</div>
</div>
<!-- Price Breakdown -->
<div class="flex flex-col gap-3 font-body-sm text-body-sm">
<div class="flex justify-between items-center text-on-surface">
<span>Harga per jam</span>
<span class="font-label-md text-label-md" id="price-per-hour-val" data-price="<?= $harga_per_jam ?>"><?= formatRupiah($harga_per_jam) ?></span>
</div>
<div class="flex justify-between items-center text-on-surface">
<span>Total durasi</span>
<span class="font-label-md text-label-md" id="total-duration-display">0 Jam</span>
</div>
<div class="flex justify-between items-center text-on-surface text-surface-tint">
<span>Biaya Layanan</span>
<span>Gratis</span>
</div>
<hr class="border-outline-variant/30 my-1">
<div class="flex justify-between items-end">
<span class="font-label-md text-label-md text-primary">Total Pembayaran</span>
<span class="font-headline-md text-headline-md text-surface-tint font-bold" id="total-payment-display">Rp 0</span>
</div>
</div>

<!-- Form Lanjut Booking -->
<form action="booking_pelatih.php" method="POST" id="booking-form">
    <input type="hidden" name="id_fasilitas" value="<?= $id_fasilitas ?>">
    <input type="hidden" name="tanggal" value="<?= $selected_date ?>">
    <input type="hidden" name="jam_mulai" id="input-jam-mulai">
    <input type="hidden" name="jam_selesai" id="input-jam-selesai">
    <input type="hidden" name="total_jam" id="input-total-jam" value="0">
    <button type="submit" id="btn-submit-booking" class="w-full h-12 bg-surface-tint text-surface rounded-lg font-headline-sm text-headline-sm font-bold hover:brightness-110 transition-all active:scale-95 shadow-lg shadow-surface-tint/20 flex items-center justify-center gap-2 opacity-50 cursor-not-allowed" disabled>
        Lanjut Booking
        <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
    </button>
</form>
<p class="text-center font-body-sm text-body-sm text-on-surface-variant/60 -mt-2">
    Pilih pelatih pendamping pada langkah selanjutnya.
</p>
</div>
</div>
</div>
</main>
<!-- Footer -->
<footer class="bg-surface-container-lowest dark:bg-surface-container-lowest w-full py-section-gap border-t border-outline-variant/10">
<div class="max-w-7xl mx-auto px-container-padding flex flex-col md:flex-row justify-between items-center gap-base">
<div class="flex flex-col items-center md:items-start gap-2">
<span class="font-display-lg text-display-lg text-surface-tint opacity-80" style="font-size: 24px; line-height: 28px;">Lapangin</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">© 2024 Lapangin. Premium Sports Facility Marketplace.</p>
</div>
</div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const slots = document.querySelectorAll('.slot-btn');
    const selectedDisplay = document.getElementById('selected-slots-display');
    const totalDurationDisplay = document.getElementById('total-duration-display');
    const totalPaymentDisplay = document.getElementById('total-payment-display');
    const inputJamMulai = document.getElementById('input-jam-mulai');
    const inputJamSelesai = document.getElementById('input-jam-selesai');
    const inputTotalJam = document.getElementById('input-total-jam');
    const btnSubmit = document.getElementById('btn-submit-booking');
    const pricePerHour = parseInt(document.getElementById('price-per-hour-val').getAttribute('data-price'));

    let selectedHours = [];

    slots.forEach(slot => {
        slot.addEventListener('click', function() {
            const time = this.getAttribute('data-time');
            
            if (this.classList.contains('selected')) {
                // Deselect
                this.classList.remove('selected', 'bg-primary-container', 'text-on-primary-container', 'border-2', 'border-primary', 'shadow-[0_0_15px_rgba(162,216,1,0.3)]', 'transform', 'scale-105');
                this.classList.add('border', 'border-surface-tint/30', 'text-surface-tint');
                selectedHours = selectedHours.filter(h => h !== time);
            } else {
                // Select
                this.classList.remove('border', 'border-surface-tint/30', 'text-surface-tint');
                this.classList.add('selected', 'bg-primary-container', 'text-on-primary-container', 'border-2', 'border-primary', 'shadow-[0_0_15px_rgba(162,216,1,0.3)]', 'transform', 'scale-105');
                selectedHours.push(time);
            }
            
            // Sort selected hours chronologically
            selectedHours.sort();
            
            updateBookingSummary();
        });
    });

    function updateBookingSummary() {
        if (selectedHours.length === 0) {
            selectedDisplay.innerHTML = '<span class="text-on-surface-variant text-body-sm italic">Belum memilih jam</span>';
            totalDurationDisplay.innerText = '0 Jam';
            totalPaymentDisplay.innerText = 'Rp 0';
            inputJamMulai.value = '';
            inputJamSelesai.value = '';
            inputTotalJam.value = '0';
            btnSubmit.disabled = true;
            btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
            return;
        }

        // Cari jam mulai dan jam selesai
        // Mengubah string jam 'HH:mm' menjadi integer jam untuk kalkulasi rentang
        const hourIntegers = selectedHours.map(t => parseInt(t.split(':')[0]));
        const minHour = Math.min(...hourIntegers);
        const maxHour = Math.max(...hourIntegers);
        
        const jamMulaiStr = String(minHour).padStart(2, '0') + ':00';
        // Jam selesai adalah maxHour + 1 jam
        const jamSelesaiStr = String(maxHour + 1).padStart(2, '0') + ':00';
        
        // Total durasi adalah rentang dari minHour ke maxHour + 1
        const totalDuration = (maxHour + 1) - minHour;
        const totalCost = totalDuration * pricePerHour;

        // Render UI
        selectedDisplay.innerHTML = `<span class="bg-surface-tint text-surface font-label-sm text-label-sm px-2 py-0.5 rounded font-bold">${jamMulaiStr} - ${jamSelesaiStr}</span>`;
        totalDurationDisplay.innerText = `${totalDuration} Jam`;
        totalPaymentDisplay.innerText = 'Rp ' + totalCost.toLocaleString('id-ID');

        // Set hidden inputs
        inputJamMulai.value = jamMulaiStr + ':00'; // PostgreSQL format TIME (HH:mm:ss)
        inputJamSelesai.value = jamSelesaiStr + ':00';
        inputTotalJam.value = totalDuration;

        btnSubmit.disabled = false;
        btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
    }
});
</script>
</body></html>
