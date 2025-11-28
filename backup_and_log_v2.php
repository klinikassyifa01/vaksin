<?php
/**
 * Database Backup and Log Management v2
 * File: backup_and_log_v2.php
 * Purpose: Create backup tables and log access management
 * Version: 2.0
 * Date: November 28, 2025
 */

/**
 * Get user's real IP address
 */
function getUserIP() {
    // Check for IP from shared internet
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }
    // Check for IP passed from proxy
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    // Check for remote IP address
    else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

// Handle AJAX request for manual backup
if (isset($_POST['action']) && $_POST['action'] == 'manual_backup') {
    include_once "conf/conf.php";
    include_once "db_helper.php";
    
    header('Content-Type: application/json');
    
    $user_ip = getUserIP();
    
    // Backup all permohonan_vaksinasi data
    $backup_query = "INSERT INTO backup_permohonan_vaksinasi 
                     (original_id, no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, 
                      jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee, 
                      tgl_permohonan, status, created_at, updated_at, no_batch, nomor_icv, 
                      expired_date, backup_type, backed_up_by)
                     SELECT id, no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, 
                            jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee, 
                            tgl_permohonan, status, created_at, updated_at, no_batch, nomor_icv, 
                            expired_date, 'manual', '$user_ip'
                     FROM permohonan_vaksinasi";
    
    $vaccination_count = 0;
    $travel_count = 0;
    $success = true;
    
    if (mysqli_query($koneksi, $backup_query)) {
        $vaccination_count = mysqli_affected_rows($koneksi);
    } else {
        $success = false;
    }
    
    // Backup travel_agen data
    $backup_travel_query = "INSERT INTO backup_travel_agen 
                           (original_id, nama_travel, alamat, contact_person, no_telp, email, 
                            bank, no_rekening, atas_nama, fee_rupiah, status, created_at, 
                            updated_at, backup_type, backed_up_by)
                           SELECT id, nama_travel, alamat, contact_person, no_telp, email, 
                                  bank, no_rekening, atas_nama, fee_rupiah, status, created_at, 
                                  updated_at, 'manual', '$user_ip'
                           FROM travel_agen";
    
    if (mysqli_query($koneksi, $backup_travel_query)) {
        $travel_count = mysqli_affected_rows($koneksi);
    } else {
        $success = false;
    }
    
    echo json_encode([
        'success' => $success,
        'vaccination_count' => $vaccination_count,
        'travel_count' => $travel_count,
        'message' => $success ? 'Backup berhasil' : 'Backup gagal'
    ]);
    exit;
}

if(strpos($_SERVER['REQUEST_URI'],"backup_and_log")){
    exit(header("Location:../index.php"));
}

include_once "conf/conf.php";

/**
 * Create backup tables for data security
 */
function createBackupTables() {
    global $koneksi;
    
    // Silent mode - no echo output
    
    // Create access log table
    $log_table = "
    CREATE TABLE IF NOT EXISTS access_log (
        id INT(11) NOT NULL AUTO_INCREMENT,
        user_ip VARCHAR(45) NOT NULL,
        user_agent TEXT,
        action_type VARCHAR(100) NOT NULL,
        action_details TEXT,
        page_accessed VARCHAR(255),
        session_id VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_ip (user_ip),
        INDEX idx_action (action_type),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    
    if (mysqli_query($koneksi, $log_table)) {
        // Success - silent mode
    } else {
        error_log("Error creating access log table: " . mysqli_error($koneksi));
    }
    
    // Create backup table for permohonan_vaksinasi
    $backup_permohonan = "
    CREATE TABLE IF NOT EXISTS backup_permohonan_vaksinasi (
        backup_id INT(11) NOT NULL AUTO_INCREMENT,
        original_id INT(11),
        no_rkm_medis VARCHAR(15),
        no_paspor VARCHAR(50),
        negara_tujuan VARCHAR(100),
        tgl_berangkat DATE,
        jenis_vaksinasi TEXT,
        nama_travel VARCHAR(200),
        alamat_travel TEXT,
        travel_id INT(11),
        persentase_fee DECIMAL(5,2),
        tgl_permohonan DATETIME,
        status ENUM('Draft','Submitted','Approved','Rejected','Completed'),
        created_at DATETIME,
        updated_at DATETIME,
        no_batch VARCHAR(50),
        nomor_icv VARCHAR(50),
        expired_date DATE,
        backup_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        backup_type ENUM('daily','manual','update') DEFAULT 'manual',
        backed_up_by VARCHAR(45),
        PRIMARY KEY (backup_id),
        INDEX idx_original_id (original_id),
        INDEX idx_backup_date (backup_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    
    if (mysqli_query($koneksi, $backup_permohonan)) {
        // Success - silent mode
    } else {
        error_log("Error creating backup table: " . mysqli_error($koneksi));
    }
    
    // Create backup table for travel_agen
    $backup_travel = "
    CREATE TABLE IF NOT EXISTS backup_travel_agen (
        backup_id INT(11) NOT NULL AUTO_INCREMENT,
        original_id INT(11),
        nama_travel VARCHAR(200),
        alamat TEXT,
        contact_person VARCHAR(100),
        no_telp VARCHAR(20),
        email VARCHAR(100),
        bank VARCHAR(50),
        no_rekening VARCHAR(50),
        atas_nama VARCHAR(100),
        fee_rupiah DECIMAL(10,2),
        status ENUM('aktif','tidak aktif'),
        created_at DATETIME,
        updated_at DATETIME,
        backup_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        backup_type ENUM('daily','manual','update') DEFAULT 'manual',
        backed_up_by VARCHAR(45),
        PRIMARY KEY (backup_id),
        INDEX idx_original_id (original_id),
        INDEX idx_backup_date (backup_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    
    if (mysqli_query($koneksi, $backup_travel)) {
        // Success - silent mode
    } else {
        error_log("Error creating backup table for travel: " . mysqli_error($koneksi));
    }
    
    // Setup completed - silent mode
}

/**
 * Log user actions to database
 */
function logUserAction($action_type, $action_details, $page_accessed = '') {
    global $koneksi;
    
    $user_ip = getUserIP();
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Unknown';
    $session_id = session_id();
    $page_accessed = !empty($page_accessed) ? $page_accessed : basename($_SERVER['PHP_SELF']);
    
    // Clean inputs
    $action_type = mysqli_real_escape_string($koneksi, $action_type);
    $action_details = mysqli_real_escape_string($koneksi, $action_details);
    $page_accessed = mysqli_real_escape_string($koneksi, $page_accessed);
    $user_agent = mysqli_real_escape_string($koneksi, substr($user_agent, 0, 500));
    $session_id = mysqli_real_escape_string($koneksi, $session_id);
    
    $log_query = "INSERT INTO access_log 
                  (user_ip, user_agent, action_type, action_details, page_accessed, session_id) 
                  VALUES 
                  ('$user_ip', '$user_agent', '$action_type', '$action_details', '$page_accessed', '$session_id')";
    
    mysqli_query($koneksi, $log_query);
}

/**
 * Create daily backup of vaccination data
 */
function createDailyBackup() {
    global $koneksi;
    
    $user_ip = getUserIP();
    
    // Backup permohonan_vaksinasi data
    $backup_query = "INSERT INTO backup_permohonan_vaksinasi 
                     (original_id, no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, 
                      jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee, 
                      tgl_permohonan, status, created_at, updated_at, no_batch, nomor_icv, 
                      expired_date, backup_type, backed_up_by)
                     SELECT id, no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, 
                            jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee, 
                            tgl_permohonan, status, created_at, updated_at, no_batch, nomor_icv, 
                            expired_date, 'daily', '$user_ip'
                     FROM permohonan_vaksinasi 
                     WHERE DATE(updated_at) = CURDATE() OR DATE(created_at) = CURDATE()";
    
    if (mysqli_query($koneksi, $backup_query)) {
        $rows_backed_up = mysqli_affected_rows($koneksi);
        logUserAction('DAILY_BACKUP', "Daily backup created: $rows_backed_up vaccination records", 'backup_system');
        return $rows_backed_up;
    } else {
        logUserAction('BACKUP_ERROR', 'Failed to create daily backup: ' . mysqli_error($koneksi), 'backup_system');
        return false;
    }
}

/**
 * Create manual backup of all data
 */
function createManualBackup() {
    global $koneksi;
    
    $user_ip = getUserIP();
    
    // Backup all permohonan_vaksinasi data
    $backup_query = "INSERT INTO backup_permohonan_vaksinasi 
                     (original_id, no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, 
                      jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee, 
                      tgl_permohonan, status, created_at, updated_at, no_batch, nomor_icv, 
                      expired_date, backup_type, backed_up_by)
                     SELECT id, no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, 
                            jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee, 
                            tgl_permohonan, status, created_at, updated_at, no_batch, nomor_icv, 
                            expired_date, 'manual', '$user_ip'
                     FROM permohonan_vaksinasi";
    
    $success = true;
    
    if (mysqli_query($koneksi, $backup_query)) {
        $vaccination_rows = mysqli_affected_rows($koneksi);
        logUserAction('MANUAL_BACKUP', "Manual backup created: $vaccination_rows vaccination records", 'backup_system');
    } else {
        logUserAction('BACKUP_ERROR', 'Failed to backup vaccination data: ' . mysqli_error($koneksi), 'backup_system');
        $success = false;
    }
    
    // Backup travel_agen data
    $backup_travel_query = "INSERT INTO backup_travel_agen 
                           (original_id, nama_travel, alamat, contact_person, no_telp, email, 
                            bank, no_rekening, atas_nama, fee_rupiah, status, created_at, 
                            updated_at, backup_type, backed_up_by)
                           SELECT id, nama_travel, alamat, contact_person, no_telp, email, 
                                  bank, no_rekening, atas_nama, fee_rupiah, status, created_at, 
                                  updated_at, 'manual', '$user_ip'
                           FROM travel_agen";
    
    if (mysqli_query($koneksi, $backup_travel_query)) {
        $travel_rows = mysqli_affected_rows($koneksi);
        logUserAction('MANUAL_BACKUP', "Manual backup created: $travel_rows travel agency records", 'backup_system');
    } else {
        logUserAction('BACKUP_ERROR', 'Failed to backup travel data: ' . mysqli_error($koneksi), 'backup_system');
        $success = false;
    }
    
    return $success;
}

/**
 * Get access logs with filtering
 */
function getAccessLogs($limit = 100, $action_type = '', $start_date = '', $end_date = '') {
    global $koneksi;
    
    $where_clauses = array();
    
    if (!empty($action_type)) {
        $action_type = mysqli_real_escape_string($koneksi, $action_type);
        $where_clauses[] = "action_type LIKE '%$action_type%'";
    }
    
    if (!empty($start_date)) {
        $start_date = mysqli_real_escape_string($koneksi, $start_date);
        $where_clauses[] = "DATE(created_at) >= '$start_date'";
    }
    
    if (!empty($end_date)) {
        $end_date = mysqli_real_escape_string($koneksi, $end_date);
        $where_clauses[] = "DATE(created_at) <= '$end_date'";
    }
    
    $where_clause = '';
    if (!empty($where_clauses)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_clauses);
    }
    
    $query = "SELECT * FROM access_log $where_clause ORDER BY created_at DESC LIMIT " . intval($limit);
    
    $result = mysqli_query($koneksi, $query);
    
    $logs = array();
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $logs[] = $row;
        }
    }
    
    return $logs;
}

// Auto-create tables when this file is included
if (!defined('TABLES_CREATED')) {
    createBackupTables();
    define('TABLES_CREATED', true);
}

?>
