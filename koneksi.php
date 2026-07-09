<?php
// Samakan timezone PHP dengan zona waktu operasional (WIB).
// Tanpa ini, server (biasanya UTC di Railway) bisa menganggap "hari ini"
// berbeda dari CURRENT_DATE di Postgres saat dini hari WIB, sehingga
// filter tanggal_booking = hari ini di dashboard bisa meleset/kosong.
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─────────────────────────────────────────────────────────
// Konfigurasi koneksi database.
// Prioritas 1: DATABASE_URL (otomatis dari plugin PostgreSQL Railway)
// Prioritas 2: PGHOST/PGPORT/dst (variabel env terpisah)
// Prioritas 3: fallback koneksi lokal untuk development
// TIDAK ADA kredensial hardcode di sini — aman di-push ke GitHub.
// ─────────────────────────────────────────────────────────
$databaseUrl = getenv('DATABASE_URL');

if ($databaseUrl) {
    $parts = parse_url($databaseUrl);
    $host = $parts['host'];
    $port = $parts['port'] ?? 5432;
    $dbname = ltrim($parts['path'], '/');
    $user = $parts['user'];
    $password = $parts['pass'];
} else {
    $host = getenv('PGHOST') ?: '127.0.0.1';
    $port = getenv('PGPORT') ?: '5432';
    $dbname = getenv('PGDATABASE') ?: 'db_booking_fasilitas';
    $user = getenv('PGUSER') ?: 'postgres';
    $password = getenv('PGPASSWORD') ?: ''; // isi manual di .env lokal, JANGAN di-commit
}

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    // Memberikan output error yang jelas jika koneksi gagal
    die("Koneksi database gagal: " . $e->getMessage());
}

// Helper: Format Rupiah (misal: 150000 -> Rp 150.000)
function formatRupiah($angka) {
    if ($angka === null || $angka === '') return 'Rp 0';
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Helper: Format Tanggal Indonesia (misal: 2026-07-06 -> 06 Juli 2026)
function formatTanggalIndonesia($dateStr) {
    if (!$dateStr) return '';
    $timestamp = strtotime($dateStr);
    $bulanArr = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $hari = date('d', $timestamp);
    $bulan = $bulanArr[(int)date('m', $timestamp)];
    $tahun = date('Y', $timestamp);
    
    return "$hari $bulan $tahun";
}

// Helper: Format Waktu Indonesia (misal: 19:00:00 -> 19:00)
function formatWaktuIndonesia($timeStr) {
    if (!$timeStr) return '';
    return date('H:i', strtotime($timeStr));
}
?>