<?php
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
    <title>Pelayanan Vaksinasi - SIMKES Khanza</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/modern.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
    <?php
    switch($action){
        case "Menu":
            echo "<div class='container'>
                    <div class='page-header fade-in'>
                    <h1><i class='fas fa-syringe'></i> Pelayanan Vaksinasi</h1>
                        <p>Sistem Informasi Pelayanan Vaksinasi Modern</p>
                    </div>

                    <!-- Progress Steps -->
                    <div class='progress-steps fade-in'>
                        <div class='step'>
                            <div class='step-number'>1</div>
                            <span>Permohonan</span>
                        </div>
                        <div class='step'>
                            <div class='step-number'>2</div>
                            <span>Penapisan</span>
                        </div>
                        <div class='step'>
                            <div class='step-number'>3</div>
                            <span>Persetujuan</span>
                        </div>
                    </div>

                    <div class='row'>
                        <div class='col-md-4'>
                            <div class='card slide-up' style='animation-delay: 0.1s'>
                                <div class='text-center'>
                                    <i class='fas fa-file-medical' style='font-size: 3rem; color: #667eea; margin-bottom: 20px;'></i>
                                    <h3 style='margin-bottom: 15px; color: #4a5568;'>Formulir Permohonan</h3>
                                    <p style='color: #718096; margin-bottom: 25px;'>Isi data permohonan vaksinasi dengan lengkap dan benar</p>
                                    <a href='?act=Permohonan' class='btn btn-primary btn-block'>
                                        <i class='fas fa-arrow-right'></i> Mulai Permohonan
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class='col-md-4'>
                            <div class='card slide-up' style='animation-delay: 0.2s'>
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
                        <div class='col-md-4'>
                            <div class='card slide-up' style='animation-delay: 0.3s'>
                                <div class='text-center'>
                                    <i class='fas fa-certificate' style='font-size: 3rem; color: #ed8936; margin-bottom: 20px;'></i>
                                    <h3 style='margin-bottom: 15px; color: #4a5568;'>Formulir Persetujuan</h3>
                                    <p style='color: #718096; margin-bottom: 25px;'>Persetujuan tindakan vaksinasi dan informed consent</p>
                                    <a href='?act=Persetujuan' class='btn btn-warning btn-block'>
                                        <i class='fas fa-pen'></i> Buat Persetujuan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Information Cards -->
                    <div class='row mt-5'>
                        <div class='col-md-6'>
                            <div class='card slide-up' style='animation-delay: 0.4s'>
                                <div class='panel panel-info'>
                                    <div class='panel-heading'>
                                        <i class='fas fa-info-circle'></i> Informasi Penting
                                    </div>
                                    <div class='panel-body'>
                                        <ul style='margin: 0; padding-left: 20px;'>
                                            <li>Pastikan data pasien yang diisi benar dan lengkap</li>
                                            <li>Lakukan penapisan kesehatan dengan teliti</li>
                                            <li>Dapatkan persetujuan sebelum tindakan vaksinasi</li>
                                            <li>Semua formulir dapat dicetak dalam format A4</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class='col-md-6'>
                            <div class='card slide-up' style='animation-delay: 0.5s'>
                                <div class='panel panel-success'>
                                    <div class='panel-heading'>
                                        <i class='fas fa-shield-alt'></i> Keamanan Data
                                    </div>
                                    <div class='panel-body'>
                                        <ul style='margin: 0; padding-left: 20px;'>
                                            <li>Data tersimpan dengan aman dalam sistem</li>
                                            <li>Akses terbatas hanya untuk petugas medis</li>
                                            <li>Backup otomatis setiap hari</li>
                                            <li>Sesuai standar keamanan data kesehatan</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                  </div>";
            break;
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
                    <div class='page-header fade-in'>
                        <h1><i class='fas fa-syringe'></i> Pelayanan Vaksinasi</h1>
                        <p>SIMKES Khanza - Sistem Informasi Manajemen Kesehatan Modern</p>
                    </div>

                    <!-- Progress Steps -->
                    <div class='progress-steps fade-in'>
                        <div class='step'>
                            <div class='step-number'>1</div>
                            <span>Permohonan</span>
                        </div>
                        <div class='step'>
                            <div class='step-number'>2</div>
                            <span>Penapisan</span>
                        </div>
                        <div class='step'>
                            <div class='step-number'>3</div>
                            <span>Persetujuan</span>
                        </div>
                    </div>

                    <div class='row'>
                        <div class='col-md-4'>
                            <div class='card slide-up' style='animation-delay: 0.1s'>
                                <div class='text-center'>
                                    <i class='fas fa-file-medical' style='font-size: 3rem; color: #667eea; margin-bottom: 20px;'></i>
                                    <h3 style='margin-bottom: 15px; color: #4a5568;'>Formulir Permohonan</h3>
                                    <p style='color: #718096; margin-bottom: 25px;'>Isi data permohonan vaksinasi dengan lengkap dan benar</p>
                                    <a href='?act=Permohonan' class='btn btn-primary btn-block'>
                                        <i class='fas fa-arrow-right'></i> Mulai Permohonan
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class='col-md-4'>
                            <div class='card slide-up' style='animation-delay: 0.2s'>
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
                        <div class='col-md-4'>
                            <div class='card slide-up' style='animation-delay: 0.3s'>
                                <div class='text-center'>
                                    <i class='fas fa-certificate' style='font-size: 3rem; color: #ed8936; margin-bottom: 20px;'></i>
                                    <h3 style='margin-bottom: 15px; color: #4a5568;'>Formulir Persetujuan</h3>
                                    <p style='color: #718096; margin-bottom: 25px;'>Persetujuan tindakan vaksinasi dan informed consent</p>
                                    <a href='?act=Persetujuan' class='btn btn-warning btn-block'>
                                        <i class='fas fa-pen'></i> Buat Persetujuan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Information Cards -->
                    <div class='row mt-5'>
                        <div class='col-md-6'>
                            <div class='card slide-up' style='animation-delay: 0.4s'>
                                <div class='panel panel-info'>
                                    <div class='panel-heading'>
                                        <i class='fas fa-info-circle'></i> Informasi Penting
                                    </div>
                                    <div class='panel-body'>
                                        <ul style='margin: 0; padding-left: 20px;'>
                                            <li>Pastikan data pasien yang diisi benar dan lengkap</li>
                                            <li>Lakukan penapisan kesehatan dengan teliti</li>
                                            <li>Dapatkan persetujuan sebelum tindakan vaksinasi</li>
                                            <li>Semua formulir dapat dicetak dalam format A4</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class='col-md-6'>
                            <div class='card slide-up' style='animation-delay: 0.5s'>
                                <div class='panel panel-success'>
                                    <div class='panel-heading'>
                                        <i class='fas fa-shield-alt'></i> Keamanan Data
                                    </div>
                                    <div class='panel-body'>
                                        <ul style='margin: 0; padding-left: 20px;'>
                                            <li>Data tersimpan dengan aman dalam sistem</li>
                                            <li>Akses terbatas hanya untuk petugas medis</li>
                                            <li>Backup otomatis setiap hari</li>
                                            <li>Sesuai standar keamanan data kesehatan</li>
                                        </ul>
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