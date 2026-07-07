<?php
$is_logged_in = isset($_SESSION['id_anggota']);
$nama_user = $_SESSION['nama'] ?? 'User';
$current = basename($_SERVER['PHP_SELF']);

function navClass($page, $current) {
    if ($page === $current) {
        return 'text-surface-tint font-bold border-b-2 border-surface-tint pb-1 font-headline-sm text-headline-sm px-3 py-2';
    }
    return 'text-on-surface-variant hover:text-primary transition-colors font-headline-sm text-headline-sm hover:bg-surface-container-highest transition-all duration-200 px-3 py-2 rounded-lg';
}
?>
<header class="bg-surface/95 dark:bg-surface/95 backdrop-blur-md docked full-width top-0 sticky z-50 border-b border-outline-variant/30 shadow-lg shadow-surface-tint/5">
<div class="flex justify-between items-center w-full px-container-padding py-4 max-w-7xl mx-auto">
<a class="font-display-lg text-display-lg text-surface-tint tracking-tighter hover:opacity-80 transition-opacity" href="beranda.php" style="font-size: 28px; line-height: 32px;">Lapangin</a>
<nav class="hidden md:flex gap-8 items-center">
<a class="<?= navClass('beranda.php', $current) ?>" href="beranda.php">Beranda</a>
<a class="<?= navClass('daftar_fasilitas.php', $current) ?>" href="daftar_fasilitas.php">Fasilitas</a>
<a class="<?= navClass('booking_pelatih.php', $current) ?>" href="booking_pelatih.php">Pelatih</a>
<a class="<?= navClass('keanggotaan.php', $current) ?>" href="keanggotaan.php">Membership</a>
<a class="<?= navClass('booking_saya.php', $current) ?>" href="booking_saya.php">Booking Saya</a>
</nav>
<div class="hidden md:flex items-center gap-4">
<a href="dashboard_admin.php" class="font-label-md text-label-md text-on-surface-variant hover:text-primary transition-colors hover:bg-surface-container-highest px-4 py-2 rounded-lg">Admin Panel</a>

<?php if ($is_logged_in): ?>
<div class="relative">
    <button onclick="document.getElementById('user-dropdown').classList.toggle('hidden')" class="flex items-center gap-2">
        <div class="w-9 h-9 rounded-full bg-surface-container-highest flex items-center justify-center text-primary font-bold"><?= strtoupper(substr($nama_user,0,1)) ?></div>
        <span class="font-label-md text-label-md text-on-surface hidden lg:inline"><?= htmlspecialchars(explode(' ', $nama_user)[0]) ?></span>
        <span class="material-symbols-outlined text-on-surface-variant text-[18px]">expand_more</span>
    </button>
    <div id="user-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-surface-container-low border border-outline-variant/20 rounded-xl shadow-2xl shadow-black/40 py-2 z-50">
        <a href="profil.php" class="flex items-center gap-3 px-4 py-2.5 text-on-surface hover:bg-surface-container-highest transition-colors"><span class="material-symbols-outlined text-[18px]">person</span> Profil Saya</a>
        <a href="booking_saya.php" class="flex items-center gap-3 px-4 py-2.5 text-on-surface hover:bg-surface-container-highest transition-colors"><span class="material-symbols-outlined text-[18px]">event</span> Booking Saya</a>
        <a href="keanggotaan.php" class="flex items-center gap-3 px-4 py-2.5 text-on-surface hover:bg-surface-container-highest transition-colors"><span class="material-symbols-outlined text-[18px]">card_membership</span> Status Membership</a>
        <hr class="border-outline-variant/20 my-2">
        <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 text-error hover:bg-error/10 transition-colors"><span class="material-symbols-outlined text-[18px]">logout</span> Logout</a>
    </div>
</div>
<?php else: ?>
<a href="login.php" class="font-label-md text-label-md text-on-surface-variant hover:text-primary transition-colors px-4 py-2 rounded-lg">Masuk</a>
<a href="daftar.php" class="font-label-md text-label-md bg-surface-tint text-background px-6 py-2.5 rounded-full font-bold scale-95 active:scale-90 transition-transform hover:brightness-110">Daftar</a>
<?php endif; ?>

</div>
</div>
</header>