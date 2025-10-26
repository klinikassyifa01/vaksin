<?php
/**
 * Pelayanan Vaksinasi
 * Version: 2.0 102025
 * File: conf/conf.php
 * Purpose: Database configuration and dual-DB connection (Khanza + Vaksinasi).
 */
if(strpos($_SERVER['REQUEST_URI'],"conf")){
    exit(header("Location:../index.php"));
}

// ============================================================================
// DUAL DATABASE CONFIGURATION
// ============================================================================
// Database 1: SIMKES Khanza (untuk data pasien)
// Database 2: Pelayanan Vaksinasi (untuk data vaksinasi)
// ============================================================================

$host = "192.168.12.254";
$username = "kliniksyifa";
$password = "klinik123";

// Database SIMKES Khanza (untuk akses tabel pasien)
$database_khanza = "28112023";

// Database Pelayanan Vaksinasi (untuk tabel vaksinasi)
$database_vaksinasi = "pelayanan_vaksinasi";

// ============================================================================
// CONNECTION 1: SIMKES Khanza Database
// ============================================================================
$koneksi_khanza = mysqli_connect($host, $username, $password, $database_khanza);

if (!$koneksi_khanza) {
    die("Connection to SIMKES Khanza failed: " . mysqli_connect_error());
}
mysqli_set_charset($koneksi_khanza, "utf8");

// ============================================================================
// CONNECTION 2: Pelayanan Vaksinasi Database (Default)
// ============================================================================
$koneksi = mysqli_connect($host, $username, $password, $database_vaksinasi);

if (!$koneksi) {
    die("Connection to Pelayanan Vaksinasi failed: " . mysqli_connect_error());
}
mysqli_set_charset($koneksi, "utf8");

// ============================================================================
// COMPATIBILITY
// ============================================================================
// Untuk kompatibilitas dengan kode lama
$conn = $koneksi;

// ============================================================================
// FUNGSI HELPER UNTUK QUERY CROSS-DATABASE
// ============================================================================

/**
 * Query ke database SIMKES Khanza (untuk data pasien)
 */
function queryKhanza($sql) {
    global $koneksi_khanza;
    return mysqli_query($koneksi_khanza, $sql);
}

/**
 * Query ke database Pelayanan Vaksinasi (default)
 */
function queryVaksinasi($sql) {
    global $koneksi;
    return mysqli_query($koneksi, $sql);
}

/**
 * Get data pasien dari SIMKES Khanza dengan JOIN ke tabel vaksinasi
 */
function getPasienWithVaksinasi($no_rkm_medis) {
    global $koneksi_khanza;
    $no_rkm_medis = mysqli_real_escape_string($koneksi_khanza, $no_rkm_medis);
    $query = "SELECT * FROM pasien WHERE no_rkm_medis = '$no_rkm_medis'";
    return mysqli_query($koneksi_khanza, $query);
}

// Info: Database connection successful
error_log("Connected to SIMKES Khanza DB: $database_khanza");
error_log("Connected to Pelayanan Vaksinasi DB: $database_vaksinasi");

?>