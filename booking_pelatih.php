<?php
require_once 'koneksi.php';

// Simpan data booking ke session jika dikirim dari booking.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_fasilitas'])) {
    $_SESSION['booking_temp'] = [
        'id_fasilitas' => (int)$_POST['id_fasilitas'],
        'tanggal' => $_POST['tanggal'],
        'jam_mulai' => $_POST['jam_mulai'],
        'jam_selesai' => $_POST['jam_selesai'],
        'total_jam' => (int)$_POST['total_jam']
    ];
}

// Redirect jika session booking kosong
$mode_browse = empty($_SESSION['booking_temp']);

if (!$mode_browse) {
    $booking_temp = $_SESSION['booking_temp'];
    $id_fasilitas = $booking_temp['id_fasilitas'];
    $tanggal = $booking_temp['tanggal'];
    $jam_mulai = $booking_temp['jam_mulai'];
    $jam_selesai = $booking_temp['jam_selesai'];
    $total_jam = $booking_temp['total_jam'];
    $id_anggota = $_SESSION['id_anggota'] ?? null;
}

if (!$mode_browse) {
    // 1. Fetch Facility Name
    try {
        $fac_stmt = $pdo->prepare("SELECT nama_fasilitas FROM fasilitas_olahraga WHERE id_fasilitas = :id_fasilitas");
        $fac_stmt->execute([':id_fasilitas' => $id_fasilitas]);
        $nama_fasilitas = $fac_stmt->fetchColumn();
    } catch (PDOException $e) {
        $nama_fasilitas = "Fasilitas Olahraga";
    }

    // 2. Calculate Facility Cost using hitung_biaya_booking()
    $biaya_lapangan = 0;
    try {
        $cost_stmt = $pdo->prepare("SELECT hitung_biaya_booking(:id_fasilitas, :jam_mulai, :jam_selesai, :id_anggota, :tanggal)");
        $cost_stmt->execute([
            ':id_fasilitas' => $id_fasilitas,
            ':jam_mulai' => $jam_mulai,
            ':jam_selesai' => $jam_selesai,
            ':id_anggota' => $id_anggota,
            ':tanggal' => $tanggal
        ]);
        $biaya_lapangan = (float)$cost_stmt->fetchColumn();
    } catch (PDOException $e) {
        try {
            $is_weekend = (date('N', strtotime($tanggal)) >= 6);
            $tipe_hari = $is_weekend ? 'weekend' : 'weekday';
            $tarif_stmt = $pdo->prepare("SELECT harga_per_jam FROM tarif_per_jam WHERE id_fasilitas = :id_fasilitas AND tipe_hari = :tipe_hari");
            $tarif_stmt->execute([':id_fasilitas' => $id_fasilitas, ':tipe_hari' => $tipe_hari]);
            $harga_per = (float)$tarif_stmt->fetchColumn();
            if (!$harga_per) $harga_per = 150000;
            $biaya_lapangan = $harga_per * $total_jam;
        } catch (PDOException $ex) {
            $biaya_lapangan = 150000 * $total_jam;
        }
    }

    // Save biaya lapangan to session
    $_SESSION['booking_temp']['biaya_lapangan'] = $biaya_lapangan;
}
// 3. Fetch Trainers List
try {
    $pelatih_stmt = $pdo->query("SELECT * FROM pelatih ORDER BY rating DESC");
    $daftar_pelatih = $pelatih_stmt->fetchAll();
} catch (PDOException $e) {
    $daftar_pelatih = [];
}
?>
<!DOCTYPE html><html class="dark" lang="id"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Pilih Pelatih Pendamping - Lapangin</title>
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
<body class="bg-surface text-on-surface antialiased selection:bg-surface-tint selection:text-surface flex flex-col min-h-screen">
<?php include 'navbar.php'; ?>

<!-- Main Content Canvas -->
<main class="flex-grow w-full max-w-7xl mx-auto px-container-padding py-section-gap grid grid-cols-1 lg:grid-cols-12 gap-section-gap">
<!-- Left Column: Trainer Selection -->
<section class="<?= $mode_browse ? 'lg:col-span-12' : 'lg:col-span-8' ?> space-y-gutter">
<header class="mb-8">
<h1 class="font-display-lg-mobile md:font-display-lg text-headline-lg-mobile md:text-headline-lg text-primary mb-2">Pilih Pelatih Profesional</h1>
<p class="font-body-md text-body-md text-on-surface-variant">Tingkatkan performa Anda dengan bimbingan pelatih berpengalaman (Opsional).</p>
</header>

<!-- Trainer Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-gutter">

<?php if (empty($daftar_pelatih)): ?>
    <div class="col-span-full py-8 text-center text-on-surface-variant">
        Tidak ada pelatih yang tersedia saat ini.
    </div>
<?php else: ?>
    <?php foreach ($daftar_pelatih as $coach): 
        // Dummy images based on specialty or name
        $imageMap = [
            'budi' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuA4wWWSVdscStEcCzfGi-Qk3QepOaBdV9Z0pR5bRBy2Gd8rdh7nx-0iAXx5cXf1tLu3jsa2WG1zHXm3fOseq4_xl6n3FfVhPrvT457l5bLcV8ZygmZZbLRjTyoihg6gZZdYzGgTPBsJw3rze8D9iyr1RbJH42k0gkID8rOOh1pQrwvDbjP9wigU_WeqJkup_jCBG9tkZCRuogfmQs1MT5g4TeeUR66quXSyjcU60G21dnswJyjV7gvBJd9cEKee5aSFY1wrch1Zgxxw',
            'siska' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuC2v69_741ghqfS9_I6n1MxH6GLHyMppZs3ddQd4JAPj9CnA4rT3orCxellzMnulr0RDDLJNxMGkAnv2kCAwFwgrS_iY8z4dY7d063zZVKgY9nfzOIWWgxiEjw4-v8DpwZK42OnASDDEhWyEheCayZC2OQvNyJ7O13Wu3mj6YaRuxdH3vkxpkDtBi1O02HC4GUa0fuF7xpNMXAx0nj_D45Owu5k82dq2kFFwV4AgkHQiR8gwIfAcpKB3KoH8puQBEG_IKyA8j4xCHuK'
        ];
        
        $coachKey = strpos(strtolower($coach['nama']), 'budi') !== false ? 'budi' : 'siska';
        $imageUrl = isset($imageMap[$coachKey]) ? $imageMap[$coachKey] : $imageMap['budi'];
        ?>
        <!-- Trainer Card -->
        <div data-id="<?= $coach['id_pelatih'] ?>" data-name="<?= htmlspecialchars($coach['nama']) ?>" data-specialty="<?= htmlspecialchars($coach['spesialisasi']) ?>" data-rate="<?= $coach['tarif_per_jam'] ?>" class="trainer-card bg-surface-container-low rounded-xl p-card-padding border border-outline-variant/20 hover:border-surface-tint/50 hover:bg-surface-container-high cursor-pointer transition-all flex flex-col justify-between">
        <div>
        <div class="flex items-start gap-4 mb-4">
        <div class="w-20 h-20 rounded-lg overflow-hidden shrink-0">
        <img class="w-full h-full object-cover" src="<?= $imageUrl ?>" alt="<?= htmlspecialchars($coach['nama']) ?>">
        </div>
        <div class="flex-grow">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-1"><?= htmlspecialchars($coach['nama']) ?></h3>
        <p class="font-label-sm text-label-sm text-surface-tint mb-2 uppercase"><?= htmlspecialchars($coach['spesialisasi']) ?></p>
        <div class="flex items-center gap-1 text-tertiary-fixed-dim">
        <span class="material-symbols-outlined icon-filled text-sm">star</span>
        <span class="font-label-sm text-label-sm"><?= number_format($coach['rating'], 1) ?> Rating</span>
        </div>
        </div>
        </div>
        </div>
        
        <div class="flex justify-between items-end border-t border-outline-variant/30 pt-4 mt-4">
        <div>
        <p class="font-body-sm text-body-sm text-on-surface-variant mb-1">Tarif / Jam</p>
        <p class="font-headline-sm text-headline-sm text-primary"><?= formatRupiah($coach['tarif_per_jam']) ?></p>
        </div>
        <span class="material-symbols-outlined text-outline-variant check-icon">radio_button_unchecked</span>
        </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</div>
</section>

<!-- Right Column: Order Summary Sticky -->
<?php if (!$mode_browse): ?>
<aside class="lg:col-span-4 relative">
<div class="sticky top-[100px] bg-surface-container rounded-xl p-card-padding border border-outline-variant/20 shadow-2xl shadow-black/50 flex flex-col gap-6">
<h2 class="font-headline-md text-headline-md text-primary border-b border-outline-variant/20 pb-4">Ringkasan Biaya</h2>
<!-- Line Items -->
<div class="space-y-4">
<div class="flex justify-between items-start">
<div>
<p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($nama_fasilitas) ?></p>
<p class="font-body-sm text-body-sm text-on-surface-variant"><?= formatTanggalIndonesia($tanggal) ?> • <?= formatWaktuIndonesia($jam_mulai) ?> - <?= formatWaktuIndonesia($jam_selesai) ?></p>
</div>
<p class="font-body-md text-body-md text-primary font-bold"><?= formatRupiah($biaya_lapangan) ?></p>
</div>

<!-- Dynamic Trainer Item -->
<div id="trainer-summary-item" class="flex justify-between items-start hidden">
<div>
<p class="font-body-md text-body-md text-surface-tint font-medium flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">sports</span> Pelatih: <span id="summary-trainer-name">Budi Santoso</span>
</p>
<p class="font-body-sm text-body-sm text-on-surface-variant"><?= $total_jam ?> Jam Sesi</p>
</div>
<p class="font-body-md text-body-md text-primary font-bold" id="summary-trainer-cost">Rp 0</p>
</div>
</div>

<!-- Total -->
<div class="border-t border-outline-variant/30 pt-4 flex justify-between items-end">
<p class="font-body-lg text-body-lg text-on-surface">Total Pembayaran</p>
<p class="font-headline-lg-mobile md:font-headline-lg text-headline-lg-mobile md:text-headline-lg text-surface-tint font-bold" id="summary-total-cost" data-base="<?= $biaya_lapangan ?>"><?= formatRupiah($biaya_lapangan) ?></p>
</div>

<!-- Form CTA -->
<form action="checkout.php" method="POST" id="confirm-form">
    <input type="hidden" name="id_pelatih" id="input-id-pelatih" value="">
    <button type="submit" class="w-full bg-surface-tint text-background font-label-md text-label-md py-4 rounded-lg font-bold hover:brightness-110 active:scale-[0.98] transition-all flex justify-center items-center gap-2 mt-4 shadow-lg shadow-surface-tint/20">
        Konfirmasi Booking
        <span class="material-symbols-outlined">arrow_forward</span>
    </button>
</form>
</div>
</aside>
<?php endif; ?>
</main>
<!-- Footer -->
<footer class="bg-surface-container-lowest dark:bg-surface-container-lowest w-full py-section-gap border-t border-outline-variant/10 mt-auto">
<div class="max-w-7xl mx-auto px-container-padding flex flex-col md:flex-row justify-between items-center gap-base">
<div class="font-display-lg text-surface-tint opacity-80" style="font-size: 24px; line-height: 28px;">Lapangin</div>
<div class="font-body-sm text-body-sm text-on-surface-variant mt-4 md:mt-0 text-center md:text-right">
    © 2024 Lapangin. Premium Sports Facility Marketplace.
</div>
</div>
</footer>

<?php if (!$mode_browse): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.trainer-card');
    const summaryItem = document.getElementById('trainer-summary-item');
    const summaryTrainerName = document.getElementById('summary-trainer-name');
    const summaryTrainerCost = document.getElementById('summary-trainer-cost');
    const summaryTotalCost = document.getElementById('summary-total-cost');
    const inputIdPelatih = document.getElementById('input-id-pelatih');
    
    const baseFieldCost = parseFloat(summaryTotalCost.getAttribute('data-base'));
    const totalHours = <?= $total_jam ?>;

    let selectedTrainerId = null;

    cards.forEach(card => {
        card.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const rate = parseFloat(this.getAttribute('data-rate'));
            
            if (selectedTrainerId === id) {
                // Deselect
                this.classList.remove('border-2', 'border-surface-tint', 'bg-surface-container-high', 'shadow-[0_0_30px_rgba(162,216,1,0.1)]');
                this.classList.add('border', 'border-outline-variant/20', 'bg-surface-container-low');
                this.querySelector('.check-icon').innerText = 'radio_button_unchecked';
                this.querySelector('.check-icon').classList.remove('text-surface-tint');
                this.querySelector('.check-icon').classList.add('text-outline-variant');
                
                selectedTrainerId = null;
                inputIdPelatih.value = '';
                
                summaryItem.classList.add('hidden');
                
                // Reset Total Cost
                summaryTotalCost.innerText = 'Rp ' + baseFieldCost.toLocaleString('id-ID');
            } else {
                // Reset others
                cards.forEach(c => {
                    c.classList.remove('border-2', 'border-surface-tint', 'bg-surface-container-high', 'shadow-[0_0_30px_rgba(162,216,1,0.1)]');
                    c.classList.add('border', 'border-outline-variant/20', 'bg-surface-container-low');
                    c.querySelector('.check-icon').innerText = 'radio_button_unchecked';
                    c.querySelector('.check-icon').classList.remove('text-surface-tint');
                    c.querySelector('.check-icon').classList.add('text-outline-variant');
                });
                
                // Select this
                this.classList.remove('border', 'border-outline-variant/20', 'bg-surface-container-low');
                this.classList.add('border-2', 'border-surface-tint', 'bg-surface-container-high', 'shadow-[0_0_30px_rgba(162,216,1,0.1)]');
                this.querySelector('.check-icon').innerText = 'check_circle';
                this.querySelector('.check-icon').classList.remove('text-outline-variant');
                this.querySelector('.check-icon').classList.add('text-surface-tint');
                
                selectedTrainerId = id;
                inputIdPelatih.value = id;
                
                // Calculate trainer cost
                const trainerCost = rate * totalHours;
                const grandTotal = baseFieldCost + trainerCost;
                
                summaryTrainerName.innerText = name;
                summaryTrainerCost.innerText = 'Rp ' + trainerCost.toLocaleString('id-ID');
                summaryItem.classList.remove('hidden');
                
                summaryTotalCost.innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
            }
        });
    });
});
</script>
<?php endif; ?>
</body></html>
