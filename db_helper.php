<?php
if(strpos($_SERVER['REQUEST_URI'],"db_helper")){
    exit(header("Location:index.php"));
}

// Database Helper Functions for Pelayanan Vaksinasi
// Make sure we have database connection
if(!isset($koneksi)) {
    include_once "conf/conf.php";
}

/**
 * Execute a SELECT query and return result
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
        error_log("Database Query Error: " . mysqli_error($koneksi));
        error_log("Query: " . $query);
    }
    
    return $result;
}

/**
 * Execute an INSERT, UPDATE, or DELETE query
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
        error_log("Database Execution Error: " . mysqli_error($koneksi));
        error_log("Query: " . $query);
        return false;
    }
    
    return true;
}

/**
 * Get the last inserted ID
 * @return int Last inserted ID
 */
function getLastInsertId() {
    global $koneksi;
    return mysqli_insert_id($koneksi);
}

/**
 * Escape string for safe database insertion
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
 * Check database connection and log connection info
 */
function checkDatabaseConnection() {
    global $koneksi;
    
    if ($koneksi) {
        error_log("Connected to SIMKES Khanza database successfully");
        return true;
    } else {
        error_log("Failed to connect to SIMKES Khanza database");
        return false;
    }
}

// Check connection when this file is included
checkDatabaseConnection();

?>