<?php
/**
 * Shared Header Template v2
 * Provides opening HTML, <head> with styles, and starts .site-content wrapper.
 * Usage: include_once 'includes/header.php'; then output page content, then include footer.
 * Version: 2.0
 * Date: November 28, 2025
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Allow dynamic title via $page_title variable set before include
if (!isset($page_title)) { $page_title = 'Pelayanan Vaksinasi - Klinik Asy-Syifa\''; }

// Include database connection and helper functions
if (!isset($koneksi)) {
    include_once __DIR__.'/../conf/conf.php';
}
if (file_exists(__DIR__.'/../db_helper.php')) {
    include_once __DIR__.'/../db_helper.php';
}
if (file_exists(__DIR__.'/../backup_and_log.php')) {
    include_once __DIR__.'/../backup_and_log.php';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha512-wtWlH0I1GtIsfRSAxEPPGjBJOCa/MEGLjm+rXhN3kLBXjg5eQof8I4eAbOe+tfLOcOfeUeawuO/7dBDEuDfSUg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
<?php 
// Include Sidebar Navigation
if (file_exists(__DIR__.'/sidebar.php')) {
    include_once __DIR__.'/sidebar.php';
}
?>
<div class="site-content">
<?php // Page content starts after this include ?>
