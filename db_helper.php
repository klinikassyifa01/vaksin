<?php
/**
 * Pelayanan Vaksinasi
 * Version: 2.0 102025
 * File: db_helper.php
 * Purpose: Database helper functions (query wrappers and utilities) for Vaksinasi and Khanza DBs.
 */
if(strpos($_SERVER['REQUEST_URI'],"db_helper")){
    exit(header("Location:index.php"));
}

// ============================================================================
// Database Helper Functions for Pelayanan Vaksinasi
// Support for DUAL DATABASE: SIMKES Khanza + Pelayanan Vaksinasi
// ============================================================================

// Make sure we have database connections
if(!isset($koneksi)) {
    include_once "conf/conf.php";
}

/**
 * Execute a SELECT query on VAKSINASI database (default)
 * @param string $query SQL query to execute
 * @return mysqli_result|false Query result or false on failure
 */
function bukaquery($query) {
    global $koneksi;
    
    if(!$koneksi) {
        include_once "conf/conf.php";
    }
    
    $result = mysqli_query($koneksi, $query);
    
    if(!$result) {
        error_log("Database Query Error (Vaksinasi): " . mysqli_error($koneksi));
        error_log("Query: " . $query);
    }
    
    return $result;
}

/**
 * Execute query on KHANZA database (for pasien data)
 * @param string $query SQL query to execute
 * @return mysqli_result|false Query result or false on failure
 */
function bukaquery_khanza($query) {
    global $koneksi_khanza;
    
    if(!$koneksi_khanza) {
        include_once "conf/conf.php";
    }
    
    $result = mysqli_query($koneksi_khanza, $query);
    
    if(!$result) {
        error_log("Database Query Error (Khanza): " . mysqli_error($koneksi_khanza));
        error_log("Query: " . $query);
    }
    
    return $result;
}

/**
 * Execute an INSERT, UPDATE, or DELETE query on VAKSINASI database
 * @param string $query SQL query to execute
 * @return bool True on success, false on failure
 */
function eksekusiQuery($query) {
    global $koneksi;
    
    if(!$koneksi) {
        include_once "conf/conf.php";
    }
    
    $result = mysqli_query($koneksi, $query);
    
    if(!$result) {
        error_log("Database Execution Error (Vaksinasi): " . mysqli_error($koneksi));
        error_log("Query: " . $query);
        return false;
    }
    
    return true;
}

/**
 * Execute an INSERT, UPDATE, or DELETE query on KHANZA database
 * @param string $query SQL query to execute
 * @return bool True on success, false on failure
 */
function eksekusiQuery_khanza($query) {
    global $koneksi_khanza;
    
    if(!$koneksi_khanza) {
        include_once "conf/conf.php";
    }
    
    $result = mysqli_query($koneksi_khanza, $query);
    
    if(!$result) {
        error_log("Database Execution Error (Khanza): " . mysqli_error($koneksi_khanza));
        error_log("Query: " . $query);
        return false;
    }
    
    return true;
}

/**
 * Get the last inserted ID from VAKSINASI database
 * @return int Last inserted ID
 */
function getLastInsertId() {
    global $koneksi;
    return mysqli_insert_id($koneksi);
}

/**
 * Get the last inserted ID from KHANZA database
 * @return int Last inserted ID
 */
function getLastInsertId_khanza() {
    global $koneksi_khanza;
    return mysqli_insert_id($koneksi_khanza);
}

/**
 * Escape string for safe database insertion (VAKSINASI)
 * @param string $string String to escape
 * @return string Escaped string
 */
function cleanInput($string) {
    global $koneksi;
    if(!$koneksi) {
        include_once "conf/conf.php";
    }
    return mysqli_real_escape_string($koneksi, trim($string));
}

/**
 * Escape string for safe database insertion (KHANZA)
 * @param string $string String to escape
 * @return string Escaped string
 */
function cleanInput_khanza($string) {
    global $koneksi_khanza;
    if(!$koneksi_khanza) {
        include_once "conf/conf.php";
    }
    return mysqli_real_escape_string($koneksi_khanza, trim($string));
}

/**
 * Get patient data from KHANZA database
 * @param string $no_rkm_medis Patient medical record number
 * @return array|false Patient data or false
 */
function getPasien($no_rkm_medis) {
    $no_rkm_medis = cleanInput_khanza($no_rkm_medis);
    $query = "SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, tmp_lahir, alamat, no_tlp, email, pekerjaan, no_ktp as nik 
              FROM pasien WHERE no_rkm_medis = '$no_rkm_medis'";
    $result = bukaquery_khanza($query);
    
    if($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return false;
}

/**
 * Search patients from KHANZA database
 * @param string $keyword Search keyword
 * @return mysqli_result|false Query result
 */
function searchPasien($keyword) {
    $keyword = cleanInput_khanza($keyword);
    $query = "SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, tmp_lahir, alamat, no_tlp 
              FROM pasien 
              WHERE no_rkm_medis LIKE '%$keyword%' 
              OR nm_pasien LIKE '%$keyword%' 
              OR no_tlp LIKE '%$keyword%'
              LIMIT 20";
    return bukaquery_khanza($query);
}

/**
 * Execute a cross-database query (between pelayanan_vaksinasi and SIMKES Khanza)
 * @param string $query SQL query to execute
 * @return mysqli_result|false Query result or false on failure
 */
function bukaqueryJoin($query) {
    global $koneksi;
    
    if(!$koneksi) {
        include_once "conf/conf.php";
    }
    
    $result = mysqli_query($koneksi, $query);
    
    if(!$result) {
        error_log("Database Cross-Query Error: " . mysqli_error($koneksi));
        error_log("Query: " . $query);
    }
    
    return $result;
}

/**
 * Get detailed patient data from KHANZA database with specific fields
 * @param string $no_rkm_medis Patient medical record number
 * @return array|false Patient data or false
 */
function getDetailPasien($no_rkm_medis) {
    $no_rkm_medis = cleanInput_khanza($no_rkm_medis);
    $query = "SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, tmp_lahir, alamat, no_tlp, email, pekerjaan, no_ktp as nik,
              YEAR(CURDATE()) - YEAR(tgl_lahir) - (DATE_FORMAT(CURDATE(), '%m%d') < DATE_FORMAT(tgl_lahir, '%m%d')) AS umur
              FROM pasien WHERE no_rkm_medis = '$no_rkm_medis'";
    $result = bukaquery_khanza($query);
    
    if($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return false;
}

/**
 * Get multiple patients data in bulk (for reports)
 * @param array $no_rkm_medis_array Array of medical record numbers
 * @return array Associative array with no_rkm_medis as key
 */
function getBulkPasien($no_rkm_medis_array) {
    if(empty($no_rkm_medis_array)) return array();
    
    $escaped_array = array();
    foreach($no_rkm_medis_array as $no_rm) {
        $escaped_array[] = "'" . cleanInput_khanza($no_rm) . "'";
    }
    $in_clause = implode(',', $escaped_array);
    
    $query = "SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, tmp_lahir, alamat, no_tlp, email, pekerjaan, no_ktp as nik,
              YEAR(CURDATE()) - YEAR(tgl_lahir) - (DATE_FORMAT(CURDATE(), '%m%d') < DATE_FORMAT(tgl_lahir, '%m%d')) AS umur
              FROM pasien WHERE no_rkm_medis IN ($in_clause)";
    $result = bukaquery_khanza($query);
    
    $patients = array();
    if($result && mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_assoc($result)) {
            $patients[$row['no_rkm_medis']] = $row;
        }
    }
    return $patients;
}

/**
 * Check database connections and log connection info
 */
function checkDatabaseConnection() {
    global $koneksi, $koneksi_khanza;
    
    $status = true;
    
    if ($koneksi) {
        error_log("✓ Connected to Pelayanan Vaksinasi database");
    } else {
        error_log("✗ Failed to connect to Pelayanan Vaksinasi database");
        $status = false;
    }
    
    if ($koneksi_khanza) {
        error_log("✓ Connected to SIMKES Khanza database");
    } else {
        error_log("✗ Failed to connect to SIMKES Khanza database");
        $status = false;
    }
    
    return $status;
}

// Check connections when this file is included
checkDatabaseConnection();

?>