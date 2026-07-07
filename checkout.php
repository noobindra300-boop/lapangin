<?php
require_once 'koneksi.php';

// Redirect jika session booking kosong
if (empty($_SESSION['booking_temp'])) {
    header("Location: daftar_fasilitas.php");
    exit;
}

$id_anggota = $_SESSION['id_anggota'];
$booking_temp = &$_SESSION['booking_temp'];

$tanggal = $booking_temp['tanggal'];
$jam_mulai = $booking_temp['jam_mulai'];
$jam_selesai = $booking_temp['jam_selesai'];

// Jika ada pelatih di-POST dari halaman sebelumnya, simpan ke session
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pelatih'])) {
    $id_pelatih = (int)$_POST['id_pelatih'];
    if ($id_pelatih > 0) {
        $booking_temp['id_pelatih'] = $id_pelatih;
    } else {
        $booking_temp['id_pelatih'] = null;
    }
}

// Ambil info pelatih jika ada
$coach = null;
$biaya_pelatih = 0;
if (!empty($booking_temp['id_pelatih'])) {
    try {
        $c_stmt = $pdo->prepare("SELECT * FROM pelatih WHERE id_pelatih = :id_pelatih");
        $c_stmt->execute([':id_pelatih' => $booking_temp['id_pelatih']]);
        $coach = $c_stmt->fetch();
        if ($coach) {
            $biaya_pelatih = (float)$coach['tarif_per_jam'] * $booking_temp['total_jam'];
        }
    } catch (PDOException $e) {
        // Fallback
    }
}
$booking_temp['biaya_pelatih'] = $biaya_pelatih;

$biaya_lapangan = (float)$booking_temp['biaya_lapangan'];
$total_pembayaran = $biaya_lapangan + $biaya_pelatih;

// Fetch Facility Details
try {
    $fac_stmt = $pdo->prepare("SELECT f.*, t.nama_tipe FROM fasilitas_olahraga f JOIN tipe_fasilitas t ON f.id_tipe = t.id_tipe WHERE f.id_fasilitas = :id_fasilitas");
    $fac_stmt->execute([':id_fasilitas' => $booking_temp['id_fasilitas']]);
    $facility = $fac_stmt->fetch();
} catch (PDOException $e) {
    $facility = null;
}

// Proses Pembayaran (Konfirmasi)
$error_message = '';
if (isset($_GET['action']) && $_GET['action'] === 'pay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode_bayar = isset($_POST['metode_pembayaran']) ? $_POST['metode_pembayaran'] : 'QRIS';
    
    try {
        $pdo->beginTransaction();
        
        // Panggil PROCEDURE proses_booking(id_fasilitas, id_anggota, tanggal, jam_mulai, jam_selesai, metode_bayar)
        // Di PostgreSQL, panggil procedure menggunakan CALL
        $stmt = $pdo->prepare("CALL proses_booking(:id_fasilitas, :id_anggota, :tanggal, :jam_mulai, :jam_selesai, :metode_bayar)");
        $stmt->execute([
            ':id_fasilitas' => $booking_temp['id_fasilitas'],
            ':id_anggota' => $id_anggota,
            ':tanggal' => $booking_temp['tanggal'],
            ':jam_mulai' => $booking_temp['jam_mulai'],
            ':jam_selesai' => $booking_temp['jam_selesai'],
            ':metode_bayar' => $metode_bayar
        ]);
        
        // Cari ID Booking terakhir yang baru di-insert untuk user ini
        $b_stmt = $pdo->prepare("
            SELECT id_booking FROM booking_fasilitas 
            WHERE id_fasilitas = :id_fasilitas AND id_anggota = :id_anggota 
            ORDER BY id_booking DESC LIMIT 1
        ");
        $b_stmt->execute([
            ':id_fasilitas' => $booking_temp['id_fasilitas'],
            ':id_anggota' => $id_anggota
        ]);
        $id_booking = $b_stmt->fetchColumn();
        
        // Jika ada pelatih pendamping, insert ke tabel booking_pelatih
        if ($id_booking && !empty($booking_temp['id_pelatih'])) {
            $bp_stmt = $pdo->prepare("
                INSERT INTO booking_pelatih (id_booking, id_pelatih, biaya_pelatih) 
                VALUES (:id_booking, :id_pelatih, :biaya_pelatih)
            ");
            $bp_stmt->execute([
                ':id_booking' => $id_booking,
                ':id_pelatih' => $booking_temp['id_pelatih'],
                ':biaya_pelatih' => $biaya_pelatih
            ]);
        }
        
        $pdo->commit();
        
        // Bersihkan session booking temporary
        unset($_SESSION['booking_temp']);
        
        // Redirect ke riwayat booking
        header("Location: booking_saya.php?status=success");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error_message = "Gagal memproses transaksi booking: " . $e->getMessage();
    }
}

// Facility Image mapping
$imageMap = [
    'badminton' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCApLX38AzVjqYZfRY44694Mltwens-u0sLJ9A64cfrVbNwGK9pI6S9eQ1b7C2myIN76Vpurk_MWvoa3oMqzvZUhTbz6PwGZM6o7OVNxzJJHs2hRJi-Tae8vEYu64ecp5Ky-1TS6bygj_mQUGib6KRWmalhC4iMaRuI7ThsEQAegklteteGKhXLT6Y8YnWV4mI8c8ETjv7ABXtJ1VkNqTPW9tYdRs7t1qMKAv3nUtabWoH_AxF0FgYgeQ-n8ZqxBwCZHYqEv3d55Ab7',
    'futsal' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCApLX38AzVjqYZfRY44694Mltwens-u0sLJ9A64cfrVbNwGK9pI6S9eQ1b7C2myIN76Vpurk_MWvoa3oMqzvZUhTbz6PwGZM6o7OVNxzJJHs2hRJi-Tae8vEYu64ecp5Ky-1TS6bygj_mQUGib6KRWmalhC4iMaRuI7ThsEQAegklteteGKhXLT6Y8YnWV4mI8c8ETjv7ABXtJ1VkNqTPW9tYdRs7t1qMKAv3nUtabWoH_AxF0FgYgeQ-n8ZqxBwCZHYqEv3d55Ab7',
    'tenis' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuBVf6SxfoQDJ296d2PkkLH5wa1kpB_jQ7t8reshY_3YvMLJX6lTimSS7sfkWBQyqAU_vehSrj_cZr_jakvt9LkR-6keYPqDmHyoF0HR_jAVZRLIrstTuk9XYUUKo4XR1Cw1FwKmZ5AnEUKlZutMUBGzqXkhLm4EtLmA5DgZaPCkWG1GPl6RSaK3BWsUAQWXQRXgHkrl0Dh03u5MY1A3t_qBD1AM3fdrYT15HIvaEZpJlz6A3PIFT4erREQtK3UHH8vq36TcJxDnAzZ0',
    'gym' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC6vXEdeNEvpjort_QlL2y7iyqmxo4tBdLU5zdO9oOYudmUiySAh-amwzqKT0SvnifsRQI4zKYsNuaeVizkZJ0KgSzWNcPqOaTT0kFb8dTtBXjCaccn9sc__7vTq3WMcQTRc3byb44IVcNgRSHLNRYfWo4-G5Sf8oAfIONLVpJ9vtRzp07Z0cDZx0XBn2xCufj3D2PFxwMlH6gAzEIcToxSaJKsowY_rQm-ds7FBo5OASFq2IPfzGxDHH6HY-A8TijN_CmXUqIMh0Zk'
];
$imageUrl = $imageMap['futsal'];
if ($facility) {
    $typeNameLower = strtolower($facility['nama_tipe']);
    foreach ($imageMap as $key => $val) {
        if (strpos($typeNameLower, $key) !== false) {
            $imageUrl = $val;
            break;
        }
    }
}
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Selesaikan Pembayaran - Lapangin</title>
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
<body class="bg-background text-on-background font-body-md min-h-screen flex flex-col relative overflow-x-hidden">
<!-- Minimal Header -->
<header class="w-full border-b border-outline-variant/10 py-4 px-container-padding flex items-center justify-between sticky top-0 bg-background/90 backdrop-blur-md z-40">
<a class="text-on-surface-variant hover:text-surface-tint transition-colors flex items-center gap-2 group" href="booking_pelatih.php">
<span class="material-symbols-outlined group-hover:-translate-x-1 transition-transform" style="font-variation-settings: 'wght' 300;">arrow_back</span>
<span class="font-label-md text-label-md">Kembali</span>
</a>
<div class="font-display-lg-mobile text-display-lg-mobile text-surface-tint tracking-tighter" style="font-size: 24px; line-height: 28px;">Lapangin</div>
<div class="w-8 md:w-24"></div>
</header>
<!-- Main Content Canvas -->
<main class="w-full max-w-7xl mx-auto px-container-padding py-8 md:py-12 flex-grow">
<div class="mb-8">
<h1 class="font-headline-lg text-headline-lg text-on-surface mb-2">Selesaikan Pembayaran</h1>
<p class="font-body-md text-body-md text-on-surface-variant">Konfirmasi detail pemesanan fasilitas olahraga Anda.</p>
</div>

<?php if (!empty($error_message)): ?>
    <div class="mb-6 p-4 bg-error/10 border border-error/30 text-error rounded-xl font-body-md">
        <?= htmlspecialchars($error_message) ?>
    </div>
<?php endif; ?>

<form action="checkout.php?action=pay" method="POST">
<div class="grid grid-cols-1 xl:grid-cols-12 gap-gutter md:gap-8 items-start">
<!-- Left Column: Details & Payment Methods -->
<div class="xl:col-span-8 flex flex-col gap-6">
<!-- Section: Detail Fasilitas (Bento Card) -->
<section class="bg-surface-container rounded-2xl p-card-padding border border-outline-variant/20 shadow-lg shadow-surface-tint/5 flex flex-col md:flex-row gap-6 relative overflow-hidden group">
<div class="absolute inset-0 bg-gradient-to-br from-surface-tint/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
<!-- Image -->
<div class="w-full md:w-48 h-40 md:h-auto rounded-xl flex-shrink-0 bg-cover bg-center" style="background-image: url('<?= htmlspecialchars($imageUrl) ?>')"></div>
<!-- Details -->
<div class="flex flex-col justify-center flex-grow z-10">
<div class="flex items-center gap-2 mb-1">
<span class="bg-tertiary-fixed-dim/20 text-tertiary-fixed-dim px-2 py-1 rounded font-label-sm text-label-sm uppercase tracking-wider">Pemesanan</span>
<span class="font-body-sm text-body-sm text-on-surface-variant"><?= htmlspecialchars($facility ? $facility['nama_tipe'] : 'Fasilitas') ?></span>
</div>
<h2 class="font-headline-sm text-headline-sm text-on-surface mb-4"><?= htmlspecialchars($facility ? $facility['nama_fasilitas'] : 'Fasilitas') ?></h2>
<div class="grid grid-cols-2 gap-4">
<div class="flex items-start gap-3">
<span class="material-symbols-outlined text-surface-tint mt-0.5" style="font-variation-settings: 'wght' 300;">calendar_month</span>
<div>
<p class="font-label-sm text-label-sm text-on-surface-variant uppercase">Tanggal</p>
<p class="font-body-md text-body-md text-on-surface font-medium"><?= formatTanggalIndonesia($tanggal) ?></p>
</div>
</div>
<div class="flex items-start gap-3">
<span class="material-symbols-outlined text-surface-tint mt-0.5" style="font-variation-settings: 'wght' 300;">schedule</span>
<div>
<p class="font-label-sm text-label-sm text-on-surface-variant uppercase">Waktu</p>
<p class="font-body-md text-body-md text-on-surface font-medium"><?= formatWaktuIndonesia($jam_mulai) ?> - <?= formatWaktuIndonesia($jam_selesai) ?></p>
</div>
</div>
</div>
</div>
</section>

<!-- Section: Detail Pelatih (Optional) -->
<?php if ($coach): ?>
<section class="bg-surface-container rounded-2xl p-card-padding border border-outline-variant/20 shadow-lg shadow-surface-tint/5 flex items-center justify-between">
<div class="flex items-center gap-4">
<div class="w-14 h-14 rounded-full bg-cover bg-center border-2 border-surface-tint/30" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuByEP-MfTBEi25hfa0T3F0voobny3YxJfp-EQz4AgXSzgu6DyYkQET0kL8ZlVLsTKDdZruL2o58q2ECYUuKi6J_tftA169vG7Pam8ABiAPtIn99cOyggV3u3FsOnqUd2JfNsMDCs_3z6UmDyx4gyDMjXsrnupFv6wJlw8bA2yaElGvoXAay9EcKfNhyLqvKIShvrNyL_0r8ICYLYiRF6xxmVk1QUJo7ycleAVo0ZLK0LXS6mjXV5mny1knBjuQVX2Dh5ICgBYqyFzEx')"></div>
<div>
<p class="font-label-sm text-label-sm text-surface-tint uppercase mb-0.5">Pendamping Latihan</p>
<p class="font-headline-sm text-headline-sm text-on-surface leading-tight"><?= htmlspecialchars($coach['nama']) ?></p>
<p class="font-body-sm text-body-sm text-on-surface-variant"><?= htmlspecialchars($coach['spesialisasi']) ?></p>
</div>
</div>
<span class="material-symbols-outlined text-surface-tint/50 text-4xl" style="font-variation-settings: 'wght' 200;">sports</span>
</section>
<?php endif; ?>

<!-- Section: Metode Pembayaran -->
<section class="bg-surface-container rounded-2xl p-card-padding border border-outline-variant/20 shadow-lg shadow-surface-tint/5">
<h3 class="font-headline-sm text-headline-sm text-on-surface mb-6 flex items-center gap-2">
<span class="material-symbols-outlined text-surface-tint">account_balance_wallet</span>
                        Metode Pembayaran
                    </h3>
<div class="flex flex-col gap-3">
<!-- Option 1: QRIS -->
<label class="payment-option flex items-center justify-between p-4 rounded-xl border border-surface-tint bg-surface-container-low cursor-pointer hover:border-surface-tint/50 transition-all">
<div class="flex items-center gap-4">
<input type="radio" name="metode_pembayaran" value="QRIS" checked class="hidden">
<div class="w-12 h-8 bg-surface-variant rounded flex items-center justify-center border border-outline-variant/50">
<span class="font-label-sm text-label-sm font-bold text-on-surface">QRIS</span>
</div>
<div>
<p class="font-body-md text-body-md text-on-surface font-medium">QRIS (Scan to Pay)</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">Proses instan tanpa biaya tambahan</p>
</div>
</div>
<div class="radio-indicator w-6 h-6 rounded-full border-2 border-surface-tint flex items-center justify-center">
<div class="w-3 h-3 bg-surface-tint rounded-full"></div>
</div>
</label>
<!-- Option 2: GoPay -->
<label class="payment-option flex items-center justify-between p-4 rounded-xl border border-outline-variant/30 bg-surface-container-low cursor-pointer hover:border-surface-tint/50 transition-all">
<div class="flex items-center gap-4">
<input type="radio" name="metode_pembayaran" value="GoPay" class="hidden">
<div class="w-12 h-8 bg-[#00aede]/10 rounded flex items-center justify-center border border-[#00aede]/30">
<span class="font-label-sm text-label-sm font-bold text-[#00aede]">GPY</span>
</div>
<div>
<p class="font-body-md text-body-md text-on-surface font-medium">GoPay</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">Bayar otomatis dengan aplikasi GoPay</p>
</div>
</div>
<div class="radio-indicator w-6 h-6 rounded-full border border-outline-variant/50 flex items-center justify-center">
<div class="w-3 h-3 bg-transparent rounded-full"></div>
</div>
</label>
<!-- Option 3: Bank Transfer -->
<label class="payment-option flex items-center justify-between p-4 rounded-xl border border-outline-variant/30 bg-surface-container-low cursor-pointer hover:border-surface-tint/50 transition-all">
<div class="flex items-center gap-4">
<input type="radio" name="metode_pembayaran" value="Transfer Bank" class="hidden">
<div class="w-12 h-8 bg-[#ff6b00]/10 rounded flex items-center justify-center border border-[#ff6b00]/30">
<span class="font-label-sm text-label-sm font-bold text-[#ff6b00]">BNK</span>
</div>
<div>
<p class="font-body-md text-body-md text-on-surface font-medium">Transfer Bank</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">Manual transfer ke rekening virtual bank</p>
</div>
</div>
<div class="radio-indicator w-6 h-6 rounded-full border border-outline-variant/50 flex items-center justify-center">
<div class="w-3 h-3 bg-transparent rounded-full"></div>
</div>
</label>
</div>
</section>
</div>
<!-- Right Column: Cost Breakdown -->
<div class="xl:col-span-4 relative">
<div class="sticky top-28 bg-surface-container rounded-2xl p-card-padding border border-outline-variant/20 shadow-2xl flex flex-col gap-6">
<h3 class="font-headline-sm text-headline-sm text-on-surface border-b border-outline-variant/20 pb-4">Rincian Pembayaran</h3>
<div class="flex flex-col gap-4 font-body-sm text-body-sm">
<div class="flex justify-between items-center text-on-surface">
<span>Biaya Sewa Lapangan</span>
<span class="font-label-md text-label-md text-primary font-semibold"><?= formatRupiah($biaya_lapangan) ?></span>
</div>

<?php if ($coach): ?>
<div class="flex justify-between items-center text-on-surface">
<span>Biaya Pelatih (<?= $booking_temp['total_jam'] ?> jam)</span>
<span class="font-label-md text-label-md text-primary font-semibold"><?= formatRupiah($biaya_pelatih) ?></span>
</div>
<?php endif; ?>

<div class="flex justify-between items-center text-surface-tint">
<span>Biaya Layanan</span>
<span>Gratis</span>
</div>
<hr class="border-outline-variant/30 my-2">
<div class="flex justify-between items-end">
<span class="font-label-md text-label-md text-on-surface">Total Pembayaran</span>
<span class="font-headline-md text-headline-md text-surface-tint font-bold" id="total-payment"><?= formatRupiah($total_pembayaran) ?></span>
</div>
</div>
<button type="submit" class="w-full bg-surface-tint text-background font-label-md text-label-md py-4 rounded-lg font-bold hover:brightness-110 active:scale-[0.98] transition-all flex justify-center items-center gap-2 mt-4 shadow-lg shadow-surface-tint/20">
    Selesaikan Pembayaran
    <span class="material-symbols-outlined text-[20px]">check_circle</span>
</button>
</div>
</div>
</div>
</form>
</main>

<script>
function selectPayment(element) {
    // Ini akan dipanggil oleh CSS jika kita memakai DOM onClick,
    // tapi karena di radio input kita gunakan CSS input peer selector / event listener JS,
    // mari kita sinkronisasikan indicator radio-nya.
}

document.addEventListener('DOMContentLoaded', () => {
    const paymentOptions = document.querySelectorAll('.payment-option');
    
    paymentOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Reset all options
            paymentOptions.forEach(opt => {
                opt.classList.remove('border-surface-tint');
                opt.classList.add('border-outline-variant/30');
                opt.querySelector('.radio-indicator').classList.remove('border-surface-tint');
                opt.querySelector('.radio-indicator').classList.add('border-outline-variant/50');
                opt.querySelector('.radio-indicator div').classList.remove('bg-surface-tint');
                opt.querySelector('.radio-indicator div').classList.add('bg-transparent');
                opt.querySelector('input[type="radio"]').checked = false;
            });
            
            // Set selected option
            this.classList.remove('border-outline-variant/30');
            this.classList.add('border-surface-tint');
            this.querySelector('.radio-indicator').classList.remove('border-outline-variant/50');
            this.querySelector('.radio-indicator').classList.add('border-surface-tint');
            this.querySelector('.radio-indicator div').classList.remove('bg-transparent');
            this.querySelector('.radio-indicator div').classList.add('bg-surface-tint');
            this.querySelector('input[type="radio"]').checked = true;
        });
    });
});
</script>
</body></html>
