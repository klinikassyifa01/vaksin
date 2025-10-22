<?php
// Simple redirect file - login.php has been removed
// Automatically redirect to main pelayanan_vaksinasi index

session_start();

// Set admin session untuk akses
$_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";

// Redirect ke index.php
header("Location: index.php");
exit();
?>