<?php
if(strpos($_SERVER['REQUEST_URI'],"conf")){
    exit(header("Location:../index.php"));
}

// Database Configuration for SIMKES Khanza Integration
$host = "localhost";
$username = "root";
$password = "";
$database = "28112023"; // Database SIMKES Khanza

// Create database connection
$koneksi = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$koneksi) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to handle Indonesian characters properly
mysqli_set_charset($koneksi, "utf8");

// Database connection for SIMKES Khanza compatibility
$conn = $koneksi;

?>