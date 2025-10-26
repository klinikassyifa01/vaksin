<?php
/**
 * Pelayanan Vaksinasi
 * Version: 2.0 102025
 * File: login.php
 * Purpose: Lightweight redirect / compatibility stub that sets a default session and redirects to dashboard.
 */
session_start();

// Set admin session untuk akses (compatibility stub)
$_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";

// Redirect ke index.php
header("Location: index.php");
exit();
?>