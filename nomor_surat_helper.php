<?php
/**
 * Helper untuk generate nomor surat
 */

/**
 * Generate nomor surat permohonan
 * Format: 001/PERMOHONAN/KLN-ASY/MM/YYYY
 */
function generateNomorSuratPermohonan($tgl_surat = null) {
    if(!$tgl_surat) {
        $tgl_surat = date('Y-m-d');
    }
    
    $tahun = date('Y', strtotime($tgl_surat));
    $bulan = date('m', strtotime($tgl_surat));
    
    // Ambil nomor urut berdasarkan bulan dan tahun
    $query = "SELECT COUNT(*) as total FROM permohonan_vaksinasi 
              WHERE MONTH(COALESCE(tgl_surat, tgl_permohonan)) = '$bulan' 
              AND YEAR(COALESCE(tgl_surat, tgl_permohonan)) = '$tahun'";
    $result = bukaquery($query);
    
    $nomor_urut = 1;
    if($result && mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_array($result);
        $nomor_urut = $data['total'] + 1;
    }
    
    return sprintf("%03d/PERMOHONAN/KLN-ASY/%s/%s", $nomor_urut, $bulan, $tahun);
}

/**
 * Generate nomor surat penapisan
 * Format: 001/PENAPISAN/KLN-ASY/MM/YYYY
 */
function generateNomorSuratPenapisan($tgl_surat = null) {
    if(!$tgl_surat) {
        $tgl_surat = date('Y-m-d');
    }
    
    $tahun = date('Y', strtotime($tgl_surat));
    $bulan = date('m', strtotime($tgl_surat));
    
    // Ambil nomor urut berdasarkan bulan dan tahun
    $query = "SELECT COUNT(*) as total FROM penapisan_vaksinasi 
              WHERE MONTH(COALESCE(tgl_surat, tgl_penapisan)) = '$bulan' 
              AND YEAR(COALESCE(tgl_surat, tgl_penapisan)) = '$tahun'";
    $result = bukaquery($query);
    
    $nomor_urut = 1;
    if($result && mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_array($result);
        $nomor_urut = $data['total'] + 1;
    }
    
    return sprintf("%03d/PENAPISAN/KLN-ASY/%s/%s", $nomor_urut, $bulan, $tahun);
}

/**
 * Generate nomor surat persetujuan
 * Format: 001/PERSETUJUAN/KLN-ASY/MM/YYYY
 */
function generateNomorSuratPersetujuan($tgl_surat = null) {
    if(!$tgl_surat) {
        $tgl_surat = date('Y-m-d');
    }
    
    $tahun = date('Y', strtotime($tgl_surat));
    $bulan = date('m', strtotime($tgl_surat));
    
    // Ambil nomor urut berdasarkan bulan dan tahun
    $query = "SELECT COUNT(*) as total FROM persetujuan_vaksinasi 
              WHERE MONTH(COALESCE(tgl_surat, tgl_persetujuan)) = '$bulan' 
              AND YEAR(COALESCE(tgl_surat, tgl_persetujuan)) = '$tahun'";
    $result = bukaquery($query);
    
    $nomor_urut = 1;
    if($result && mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_array($result);
        $nomor_urut = $data['total'] + 1;
    }
    
    return sprintf("%03d/PERSETUJUAN/KLN-ASY/%s/%s", $nomor_urut, $bulan, $tahun);
}

/**
 * Format tanggal Indonesia dengan tanggal surat
 */
function formatTanggalSurat($tgl_surat = null) {
    if(!$tgl_surat) {
        $tgl_surat = date('Y-m-d');
    }
    
    $bulan = array(
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    );
    
    $timestamp = strtotime($tgl_surat);
    $hari = date('j', $timestamp);
    $bulan_nama = $bulan[date('n', $timestamp)];
    $tahun = date('Y', $timestamp);
    
    return "$hari $bulan_nama $tahun";
}
?>