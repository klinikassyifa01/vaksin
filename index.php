<?php
/**
 * Pelayanan Vaksinasi
 * Version: 2.0 102025
 * File: index.php
 * Purpose: Front controller / dashboard. Routes to Permohonan, Penapisan, Persetujuan.
 */
    session_start();
    
    // Periksa session login - gunakan session utama Khanza
    if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
        // Set session jika belum ada (untuk testing)
        $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
    }
    
    $action = isset($_GET['act']) ? $_GET['act'] : NULL;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelayanan Vaksinasi - KLINIK ASY_SYIFA'</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/modern.css">
    <style>
        /* Clean, Simple & Large Font Override */
        body {
            font-size: 18px !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            line-height: 1.6 !important;
            background: #f8f9fa !important;
        }
        
        .container {
            max-width: 95% !important;
            padding: 15px !important;
        }
        
        /* Form Elements - Larger & Cleaner */
        .form-group {
            margin-bottom: 20px !important;
        }
        
        .form-group label {
            font-size: 1.2rem !important;
            font-weight: 600 !important;
            margin-bottom: 8px !important;
            color: #333 !important;
        }
        
        .form-control {
            font-size: 1.1rem !important;
            padding: 12px 16px !important;
            height: 48px !important;
            border: 2px solid #e9ecef !important;
            border-radius: 6px !important;
        }
        
        .form-control:focus {
            border-color: #007bff !important;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25) !important;
        }
        
        textarea.form-control {
            height: auto !important;
            min-height: 80px !important;
            resize: vertical !important;
        }
        
        /* Buttons - Larger & More Prominent */
        .btn {
            font-size: 1.1rem !important;
            padding: 12px 24px !important;
            font-weight: 600 !important;
            border-radius: 6px !important;
            border: none !important;
        }
        
        .btn-lg {
            font-size: 1.3rem !important;
            padding: 16px 32px !important;
        }
        
        /* Panels & Cards - Cleaner */
        .panel-heading {
            font-size: 1.3rem !important;
            font-weight: 600 !important;
            padding: 16px 20px !important;
        }
        
        .panel-body {
            font-size: 1.1rem !important;
            padding: 20px !important;
        }
        
        .card {
            padding: 20px !important;
            margin-bottom: 20px !important;
            border: none !important;
            border-radius: 8px !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
        }
        
        /* Headers - Larger & Cleaner */
        .page-header {
            padding: 20px 0 !important;
            margin-bottom: 30px !important;
            border-bottom: 2px solid #e9ecef !important;
        }
        
        .page-header h1 {
            font-size: 2.5rem !important;
            margin-bottom: 8px !important;
            font-weight: 700 !important;
        }
        
        .page-header p {
            font-size: 1.2rem !important;
            color: #6c757d !important;
        }
        
        /* Progress Steps - Cleaner */
        .progress-steps {
            margin: 20px 0 !important;
            padding: 0 !important;
        }
        
        .step-number {
            width: 50px !important;
            height: 50px !important;
            font-size: 1.3rem !important;
            font-weight: 700 !important;
        }
        
        .step span {
            font-size: 1.1rem !important;
            font-weight: 600 !important;
        }
        
        /* Tables - Larger & Cleaner */
        .table {
            font-size: 1rem !important;
        }
        
        .table th {
            font-size: 1.1rem !important;
            font-weight: 600 !important;
            padding: 12px !important;
        }
        
        .table td {
            padding: 12px !important;
            vertical-align: middle !important;
        }
        
        /* Modals - Larger */
        .modal-title {
            font-size: 1.4rem !important;
            font-weight: 600 !important;
        }
        
        .modal-body {
            font-size: 1.1rem !important;
        }
        
        /* Checkboxes & Radio - Larger */
        .checkbox label,
        .radio label {
            font-size: 1.1rem !important;
        }
        
        .checkbox input[type="checkbox"],
        .radio input[type="radio"] {
            transform: scale(1.3);
            margin-right: 8px !important;
        }
        
        /* Clean spacing */
        .mt-5 {
            margin-top: 40px !important;
        }
        
        /* Remove unnecessary animations for speed */
        .fade-in, .slide-up {
            animation: none !important;
        }
        
        /* Responsive - Keep large fonts on mobile */
        @media (max-width: 768px) {
            body {
                font-size: 16px !important;
            }
            .form-control {
                font-size: 16px !important;
            }
            .page-header h1 {
                font-size: 2rem !important;
            }
            
        }
    </style>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</head>
<body>
    <?php
    switch($action){
        case "Permohonan":
            include_once "permohonan.php";
            break;
        case "Penapisan":
            include_once "penapisan.php";
            break;
        case "Persetujuan":
            include_once "persetujuan.php";
            break;
        default:
            echo "<div class='container'>
                    <div class='page-header'>
                        <h1><i class='fas fa-syringe'></i> Pelayanan Vaksinasi</h1>
                        <p>Sistem Informasi Pelayanan Vaksinasi</p>
                    </div>
                    <div class='row'>
                        <div class='col-md-4'>
                            <div class='card'>
                                <div class='text-center'>
                                    <i class='fas fa-file-medical' style='font-size: 3rem; color: #667eea; margin-bottom: 20px;'></i>
                                    <h3 style='margin-bottom: 15px; color: #4a5568;'>Formulir Permohonan</h3>
                                    <p style='color: #718096; margin-bottom: 25px;'>Isi data permohonan vaksinasi dg lengkap & benar</p>
                                    <a href='?act=Permohonan' class='btn btn-primary btn-block'>
                                        <i class='fas fa-arrow-right'></i> Mulai Permohonan
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class='col-md-4'>
                            <div class='card'>
                                <div class='text-center'>
                                    <i class='fas fa-certificate' style='font-size: 3rem; color: #ed8936; margin-bottom: 20px;'></i>
                                    <h3 style='margin-bottom: 15px; color: #4a5568;'>Formulir Persetujuan</h3>
                                    <p style='color: #718096; margin-bottom: 25px;'>Persetujuan tindakan vaksinasi & informed consent</p>
                                    <a href='?act=Persetujuan' class='btn btn-warning btn-block'>
                                        <i class='fas fa-pen'></i> Buat Persetujuan
                                    </a>
                                </div>
                            </div>
                        </div>
                            <div class='col-md-4'>
                            <div class='card'>
                                <div class='text-center'>
                                    <i class='fas fa-clipboard-check' style='font-size: 3rem; color: #48bb78; margin-bottom: 20px;'></i>
                                    <h3 style='margin-bottom: 15px; color: #4a5568;'>Daftar Tilik Penapisan</h3>
                                    <p style='color: #718096; margin-bottom: 25px;'>Screening kesehatan sebelum vaksinasi dilakukan</p>
                                    <a href='?act=Penapisan' class='btn btn-success btn-block'>
                                        <i class='fas fa-check'></i> Mulai Penapisan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class='row mt-5'>
                        <div class='col-md-6'>
                            <div class='card'>
                                <div class='panel panel-primary'>
                                    <div class='panel-heading'>
                                        <i class='fas fa-building'></i> Kelola Travel/Agen
                                    </div>
                                    <div class='panel-body text-center'>
                                        <p style='color: #718096; margin-bottom: 20px;'>Manajemen data travel untuk fee sharing</p>
                                        <a href='kelola_travel.php' class='btn btn-primary btn-block'>
                                            <i class='fas fa-cog'></i> Kelola Travel
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class='col-md-6'>
                            <div class='card'>
                                <div class='panel panel-success'>
                                    <div class='panel-heading'>
                                        <i class='fas fa-chart-line'></i> Laporan Fee Sharing
                                    </div>
                                    <div class='panel-body text-center'>
                                        <p style='color: #718096; margin-bottom: 20px;'>Laporan fee sharing travel/agen per bulan</p>
                                        <a href='laporan_fee_sharing.php' class='btn btn-success btn-block'>
                                            <i class='fas fa-file-invoice-dollar'></i> Lihat Laporan
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>";
            break;
    }
    ?>
</body>
</html>
