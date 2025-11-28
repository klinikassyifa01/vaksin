<?php
/**
 * Date Helper Functions untuk Pelayanan Vaksinasi
 * Version: 1.0 112025
 * File: date_helper.php
 * Purpose: Fungsi helper untuk format tanggal Indonesia
 */

if(strpos($_SERVER['REQUEST_URI'],"date_helper")){
    exit(header("Location:index.php"));
}

/**
 * Format tanggal ke format Indonesia: 08 November 2025
 * @param string $date Tanggal dalam format Y-m-d atau timestamp
 * @return string Tanggal dalam format Indonesia
 */
function formatTanggalIndonesia($date = null) {
    $months = array(
        '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    if($date === null) {
        // Gunakan tanggal hari ini
        $timestamp = time();
    } elseif(is_numeric($date)) {
        // Input adalah timestamp
        $timestamp = $date;
    } else {
        // Input adalah string tanggal
        $timestamp = strtotime($date);
    }
    
    $day = date('j', $timestamp);
    $month = date('n', $timestamp);
    $year = date('Y', $timestamp);
    
    return sprintf('%02d', $day) . ' ' . $months[$month] . ' ' . $year;
}

/**
 * Format tanggal ke format Indonesia pendek: 08 Nov 2025
 * @param string $date Tanggal dalam format Y-m-d atau timestamp
 * @return string Tanggal dalam format Indonesia pendek
 */
function formatTanggalIndonesiaPendek($date = null) {
    $months = array(
        '', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 
        'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'
    );
    
    if($date === null) {
        $timestamp = time();
    } elseif(is_numeric($date)) {
        $timestamp = $date;
    } else {
        $timestamp = strtotime($date);
    }
    
    $day = date('j', $timestamp);
    $month = date('n', $timestamp);
    $year = date('Y', $timestamp);
    
    return sprintf('%02d', $day) . ' ' . $months[$month] . ' ' . $year;
}

/**
 * Format tanggal lahir ke format Indonesia dengan hari
 * @param string $date Tanggal dalam format Y-m-d
 * @return string Format: Senin, 08 November 2025
 */
function formatTanggalLahir($date) {
    $days = array(
        'Sunday' => 'Minggu',
        'Monday' => 'Senin', 
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    );
    
    $timestamp = strtotime($date);
    $dayName = $days[date('l', $timestamp)];
    
    return $dayName . ', ' . formatTanggalIndonesia($date);
}

/**
 * Format range tanggal Indonesia
 * @param string $startDate Tanggal mulai
 * @param string $endDate Tanggal selesai
 * @return string Format: 01-15 November 2025 atau 30 Oktober - 05 November 2025
 */
function formatRangeTanggal($startDate, $endDate) {
    $start = strtotime($startDate);
    $end = strtotime($endDate);
    
    $months = array(
        '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $startDay = date('j', $start);
    $startMonth = date('n', $start);
    $startYear = date('Y', $start);
    
    $endDay = date('j', $end);
    $endMonth = date('n', $end);
    $endYear = date('Y', $end);
    
    // Jika tahun dan bulan sama
    if($startYear == $endYear && $startMonth == $endMonth) {
        return sprintf('%02d', $startDay) . '-' . sprintf('%02d', $endDay) . ' ' . $months[$startMonth] . ' ' . $startYear;
    }
    // Jika tahun sama tapi bulan beda
    elseif($startYear == $endYear) {
        return sprintf('%02d', $startDay) . ' ' . $months[$startMonth] . ' - ' . sprintf('%02d', $endDay) . ' ' . $months[$endMonth] . ' ' . $startYear;
    }
    // Jika tahun berbeda
    else {
        return sprintf('%02d', $startDay) . ' ' . $months[$startMonth] . ' ' . $startYear . ' - ' . sprintf('%02d', $endDay) . ' ' . $months[$endMonth] . ' ' . $endYear;
    }
}

/**
 * Hitung umur dalam format Indonesia
 * @param string $birthDate Tanggal lahir dalam format Y-m-d
 * @return string Format: 25 tahun 6 bulan
 */
function hitungUmur($birthDate) {
    $birth = new DateTime($birthDate);
    $today = new DateTime();
    $diff = $today->diff($birth);
    
    $result = '';
    if($diff->y > 0) {
        $result .= $diff->y . ' tahun';
    }
    if($diff->m > 0) {
        $result .= ($result ? ' ' : '') . $diff->m . ' bulan';
    }
    if($diff->d > 0 && $diff->y == 0) {
        $result .= ($result ? ' ' : '') . $diff->d . ' hari';
    }
    
    return $result ?: '0 hari';
}

/**
 * Format waktu dalam bahasa Indonesia
 * @param string $datetime Datetime string
 * @return string Format: 08 November 2025, 14:30 WIB
 */
function formatWaktuIndonesia($datetime) {
    $timestamp = strtotime($datetime);
    $tanggal = formatTanggalIndonesia($datetime);
    $jam = date('H:i', $timestamp);
    
    return $tanggal . ', ' . $jam . ' WIB';
}

/**
 * Konversi tanggal dari format Indonesia ke Y-m-d
 * @param string $indonesianDate Format: 08 November 2025
 * @return string Format: 2025-11-08
 */
function parseTanggalIndonesia($indonesianDate) {
    $months = array(
        'januari' => '01', 'februari' => '02', 'maret' => '03', 'april' => '04',
        'mei' => '05', 'juni' => '06', 'juli' => '07', 'agustus' => '08',
        'september' => '09', 'oktober' => '10', 'november' => '11', 'desember' => '12'
    );
    
    $parts = explode(' ', strtolower($indonesianDate));
    if(count($parts) >= 3) {
        $day = sprintf('%02d', intval($parts[0]));
        $month = isset($months[$parts[1]]) ? $months[$parts[1]] : '01';
        $year = $parts[2];
        
        return $year . '-' . $month . '-' . $day;
    }
    
    return date('Y-m-d'); // fallback ke hari ini
}

// Test function (hanya untuk development)
function testDateFormats() {
    echo "Test Format Tanggal Indonesia:\n";
    echo "Hari ini: " . formatTanggalIndonesia() . "\n";
    echo "Tanggal lahir: " . formatTanggalLahir('1990-05-15') . "\n";
    echo "Format pendek: " . formatTanggalIndonesiaPendek() . "\n";
    echo "Range tanggal: " . formatRangeTanggal('2025-11-01', '2025-11-15') . "\n";
    echo "Umur: " . hitungUmur('1990-05-15') . "\n";
    echo "Waktu lengkap: " . formatWaktuIndonesia('2025-11-08 14:30:00') . "\n";
}

?>