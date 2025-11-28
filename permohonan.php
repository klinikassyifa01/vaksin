<?php
    /**
     * Pelayanan Vaksinasi
     * Version: 2.0 102025
     * File: permohonan.php
     * Purpose: Form handler and UI for Permohonan Vaksinasi (create/update, search pasien).
     */
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    include_once "conf/command.php";
    include_once "conf/conf.php";
    include_once "db_helper.php";
    
    // Set session untuk akses form
    if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
        $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
    }
    
    // Handle AJAX request untuk get travel data
    if(isset($_GET['action']) && $_GET['action'] == 'get_travel') {
        header('Content-Type: application/json');
        
        $query = "SELECT id, nama_travel, alamat, no_telp, email, contact_person, fee_rupiah 
                  FROM travel_agen 
                  WHERE status = 'aktif' 
                  ORDER BY nama_travel ASC";
        $result = bukaquery($query);
        
        $travels = array();
        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $travels[] = $row;
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => $travels
        ]);
        exit();
    }
    
    // Handle AJAX request untuk tambah travel baru
    if(isset($_POST['action']) && $_POST['action'] == 'add_travel') {
        header('Content-Type: application/json');
        
        $nama_travel = trim($_POST['nama_travel']);
        $alamat_travel = trim($_POST['alamat_travel']);
        $contact_person = trim($_POST['contact_person']);
        $no_telp = trim($_POST['no_telp']);
        $email = trim($_POST['email']);
        $fee_rupiah = intval($_POST['fee_rupiah']);
        $status = trim($_POST['status']);
        
        // Validasi input wajib
        if(empty($nama_travel)) {
            echo json_encode([
                'success' => false,
                'message' => 'Nama travel/agen wajib diisi!'
            ]);
            exit();
        }
        
        if($fee_rupiah <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Fee sharing harus lebih dari 0!'
            ]);
            exit();
        }
        
        // Cek duplikasi nama travel
        $check_query = "SELECT id FROM travel_agen WHERE LOWER(nama_travel) = LOWER(?)";
        $check_stmt = $koneksi->prepare($check_query);
        $check_stmt->bind_param("s", $nama_travel);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if($check_result->num_rows > 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Nama travel/agen "' . $nama_travel . '" sudah terdaftar!'
            ]);
            exit();
        }
        
        // Insert data travel baru
        $insert_query = "INSERT INTO travel_agen (nama_travel, alamat, contact_person, no_telp, email, fee_rupiah, status, created_at) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        $insert_stmt = $koneksi->prepare($insert_query);
        $insert_stmt->bind_param("sssssis", $nama_travel, $alamat_travel, $contact_person, $no_telp, $email, $fee_rupiah, $status);
        
        if($insert_stmt->execute()) {
            $new_id = $koneksi->insert_id;
            
            echo json_encode([
                'success' => true,
                'message' => 'Travel/Agen "' . $nama_travel . '" berhasil ditambahkan!',
                'travel' => [
                    'id' => $new_id,
                    'nama_travel' => $nama_travel,
                    'alamat_travel' => $alamat_travel,
                    'fee_rupiah' => $fee_rupiah
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Gagal menyimpan data travel/agen: ' . $koneksi->error
            ]);
        }
        exit();
    }
    
    $no_rawat = trim(isset($_POST['no_rawat']))?trim($_POST['no_rawat']):NULL;
    $no_rkm_medis = trim(isset($_POST['no_rkm_medis']))?trim($_POST['no_rkm_medis']):NULL;
    $cari = trim(isset($_POST['cari']))?trim($_POST['cari']):NULL;
    $simpan = trim(isset($_POST['simpan']))?trim($_POST['simpan']):NULL;
    $cetak = trim(isset($_POST['cetak']))?trim($_POST['cetak']):NULL;
    $simpan_cetak = trim(isset($_POST['simpan_cetak']))?trim($_POST['simpan_cetak']):NULL;

    // Data form permohonan
    $no_paspor = trim(isset($_POST['no_paspor']))?trim($_POST['no_paspor']):"";
    $negara_tujuan = trim(isset($_POST['negara_tujuan']))?trim($_POST['negara_tujuan']):"";
    $tgl_berangkat = trim(isset($_POST['tgl_berangkat']))?trim($_POST['tgl_berangkat']):"";
    // Jenis vaksinasi sekarang bisa multiple (array)
    $jenis_vaksinasi = "";
    if(isset($_POST['jenis_vaksinasi']) && is_array($_POST['jenis_vaksinasi'])){
        $jenis_vaksinasi = implode(', ', $_POST['jenis_vaksinasi']);
    }
    $nama_travel = trim(isset($_POST['nama_travel']))?trim($_POST['nama_travel']):"";
    $alamat_travel = trim(isset($_POST['alamat_travel']))?trim($_POST['alamat_travel']):"";
    $travel_id = trim(isset($_POST['travel_id']))?trim($_POST['travel_id']):"";
    $persentase_fee = trim(isset($_POST['persentase_fee']))?trim($_POST['persentase_fee']):"0";
    // Data pasien
    $nm_pasien = "";
    $jk = "";
    $tgl_lahir = "";
    $tmp_lahir = "";
    $alamat = "";
    $no_tlp = "";
    $email = "";
    $pekerjaan = "";

    // Pencarian pasien berdasarkan no rekam medis dari database SIMKES Khanza
    if(isset($cari) && !empty($no_rkm_medis)){
        // Gunakan getPasien() untuk query ke database Khanza (28112023)
        $pasien = getPasien($no_rkm_medis);
        
        if($pasien) {
            $nm_pasien = $pasien["nm_pasien"];
            $jk = $pasien["jk"];
            $tgl_lahir = $pasien["tgl_lahir"];
            $tmp_lahir = $pasien["tmp_lahir"];
            $alamat = $pasien["alamat"];
            $no_tlp = $pasien["no_tlp"];
            $email = $pasien["email"] ?? "";
            $pekerjaan = $pasien["pekerjaan"] ?? "";
            
            // Simpan data pasien ke session untuk digunakan di form lain
            $_SESSION['current_patient'] = array(
                'no_rkm_medis' => $no_rkm_medis,
                'nm_pasien' => $nm_pasien,
                'jk' => $jk,
                'tgl_lahir' => $tgl_lahir,
                'tmp_lahir' => $tmp_lahir,
                'alamat' => $alamat,
                'no_tlp' => $no_tlp,
                'email' => $email,
                'pekerjaan' => $pekerjaan
            );
        } else {
            echo "<script>
                alert('Data pasien dengan No. RM $no_rkm_medis tidak ditemukan di database SIMKES Khanza!\\n\\nSilakan:\\n1. Periksa kembali No. RM\\n2. Pastikan pasien sudah terdaftar di SIMKES Khanza\\n3. Atau gunakan menu Cari Pasien untuk melihat daftar pasien');
                window.location.href = 'cari_pasien.php?no_rm=$no_rkm_medis';
            </script>";
        }
    }

    // Simpan data permohonan ke DATABASE - Fungsi Unified yang lebih efisien
    if(isset($simpan) || isset($simpan_cetak)){
        if(!empty($no_rkm_medis) && !empty($no_paspor) && !empty($jenis_vaksinasi)){
            // Escape input untuk keamanan
            $no_rkm_medis_safe = cleanInput($no_rkm_medis);
            $no_paspor_safe = cleanInput($no_paspor);
            $negara_tujuan_safe = cleanInput($negara_tujuan);
            $tgl_berangkat_safe = !empty($tgl_berangkat) ? cleanInput($tgl_berangkat) : NULL;
            $jenis_vaksinasi_safe = cleanInput($jenis_vaksinasi);
            $nama_travel_safe = cleanInput($nama_travel);
            $alamat_travel_safe = cleanInput($alamat_travel);
            $travel_id_safe = !empty($travel_id) ? cleanInput($travel_id) : NULL;
            $persentase_fee_safe = !empty($persentase_fee) ? cleanInput($persentase_fee) : '0';
            
            // Cek apakah sudah ada data permohonan untuk pasien ini
            $check_query = "SELECT id FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis_safe'";
            $check_result = bukaquery($check_query);
            
            $saved = false;
            
            if($check_result && mysqli_num_rows($check_result) > 0) {
                // Update data yang sudah ada
                $update_query = "UPDATE permohonan_vaksinasi SET 
                    no_paspor = '$no_paspor_safe',
                    negara_tujuan = '$negara_tujuan_safe',
                    tgl_berangkat = " . ($tgl_berangkat_safe ? "'$tgl_berangkat_safe'" : "NULL") . ",
                    jenis_vaksinasi = '$jenis_vaksinasi_safe',
                    nama_travel = '$nama_travel_safe',
                    alamat_travel = '$alamat_travel_safe',
                    travel_id = " . ($travel_id_safe ? "'$travel_id_safe'" : "NULL") . ",
                    persentase_fee = '$persentase_fee_safe',
                    tgl_permohonan = NOW(),
                    status = 'Submitted',
                    updated_at = NOW()
                    WHERE no_rkm_medis = '$no_rkm_medis_safe'";
                
                $saved = eksekusiQuery($update_query);
                $action_type = "diperbarui";
            } else {
                // Insert data baru
                $insert_query = "INSERT INTO permohonan_vaksinasi 
                    (no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee, tgl_permohonan, status, created_at) 
                    VALUES 
                    ('$no_rkm_medis_safe', '$no_paspor_safe', '$negara_tujuan_safe', " . 
                    ($tgl_berangkat_safe ? "'$tgl_berangkat_safe'" : "NULL") . 
                    ", '$jenis_vaksinasi_safe', '$nama_travel_safe', '$alamat_travel_safe', " . 
                    ($travel_id_safe ? "'$travel_id_safe'" : "NULL") . ", '$persentase_fee_safe', NOW(), 'Submitted', NOW())";
                
                $saved = eksekusiQuery($insert_query);
                $action_type = "disimpan";
            }
            
            if($saved) {
                // Simpan data permohonan ke session untuk digunakan di form Persetujuan
                $_SESSION['permohonan_vaksinasi'][$no_rkm_medis] = array(
                    'jenis_vaksinasi' => $jenis_vaksinasi,
                    'negara_tujuan' => $negara_tujuan,
                    'tgl_berangkat' => $tgl_berangkat,
                    'nama_travel' => $nama_travel,
                    'alamat_travel' => $alamat_travel
                );
                
                // Jika berhasil simpan, tampilkan pesan dan buka cetak jika tombol simpan_cetak
                if(isset($simpan_cetak)) {
                    // Langsung buka popup print tanpa alert tambahan
                    echo "<script>
                        window.open('cetak_permohonan.php?no_rkm_medis=$no_rkm_medis', '_blank');
                    </script>";
                } else {
                    echo "<div style='background:#d4edda;color:#155724;padding:15px;margin:20px 0;border:1px solid #c3e6cb;border-radius:5px;'>
                        <i class='fas fa-check-circle'></i> <strong>Data berhasil $action_type!</strong><br>
                        No. Rekam Medis: $no_rkm_medis<br>
                        <a href='cetak_permohonan.php?no_rkm_medis=$no_rkm_medis' target='_blank' style='color:#155724;text-decoration:underline;'>📄 Klik di sini untuk mencetak formulir</a>
                    </div>";
                }
            } else {
                echo "<div style='background:#f8d7da;color:#721c24;padding:15px;margin:20px 0;border:1px solid #f5c6cb;border-radius:5px;'>
                    <i class='fas fa-exclamation-circle'></i> <strong>Gagal menyimpan data!</strong><br>
                    Error: " . mysqli_error($koneksi) . "
                </div>";
            }
            
            // Reload data pasien setelah simpan untuk refresh form dari database Khanza
            if($saved && !empty($no_rkm_medis)){
                $pasien_reload = getPasien($no_rkm_medis);
                if($pasien_reload) {
                    $nm_pasien = $pasien_reload["nm_pasien"];
                    $jk = $pasien_reload["jk"];
                    $tgl_lahir = $pasien_reload["tgl_lahir"];
                    $tmp_lahir = $pasien_reload["tmp_lahir"];
                    $alamat = $pasien_reload["alamat"];
                    $no_tlp = $pasien_reload["no_tlp"];
                    $email = $pasien_reload["email"] ?? "";
                    $pekerjaan = $pasien_reload["pekerjaan"] ?? "";
                }
            }
        } else {
            echo "<script>alert('⚠️ Data wajib belum lengkap!\\nPastikan No. RM, No. Paspor, dan Jenis Vaksinasi sudah diisi.');</script>";
        }
    }

    // Load data dari database jika ada (prioritas utama)
    if(!empty($no_rkm_medis)){
        $load_query = "SELECT * FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY tgl_permohonan DESC LIMIT 1";
        $load_result = bukaquery($load_query);
        if($load_result && mysqli_num_rows($load_result) > 0){
            $data_db = mysqli_fetch_array($load_result);
            if(empty($no_paspor)) $no_paspor = $data_db['no_paspor'];
            if(empty($negara_tujuan)) $negara_tujuan = $data_db['negara_tujuan'];
            if(empty($tgl_berangkat)) $tgl_berangkat = $data_db['tgl_berangkat'];
            if(empty($jenis_vaksinasi)) $jenis_vaksinasi = $data_db['jenis_vaksinasi'];
            if(empty($nama_travel)) $nama_travel = $data_db['nama_travel'];
            if(empty($alamat_travel)) $alamat_travel = $data_db['alamat_travel'];
        }
    }

    // Jika ada no_rkm_medis dari GET parameter, load data pasien dari Khanza
    if(!empty($_GET['no_rkm_medis']) && empty($nm_pasien)){
        $no_rkm_medis_get = trim($_GET['no_rkm_medis']);
        $pasien_get = getPasien($no_rkm_medis_get);
        
        if($pasien_get) {
            $no_rkm_medis = $pasien_get["no_rkm_medis"];
            $nm_pasien = $pasien_get["nm_pasien"];
            $jk = $pasien_get["jk"];
            $tgl_lahir = $pasien_get["tgl_lahir"];
            $tmp_lahir = $pasien_get["tmp_lahir"];
            $alamat = $pasien_get["alamat"];
            $no_tlp = $pasien_get["no_tlp"];
            $email = $pasien_get["email"] ?? "";
            $pekerjaan = $pasien_get["pekerjaan"] ?? "";
        }
    }

?>

<?php
// Cek apakah file ini di-include dari index.php atau diakses langsung
$included_from_index = (basename($_SERVER['SCRIPT_NAME']) === 'index.php');

if (!$included_from_index) {
    $page_title = "Formulir Permohonan Vaksinasi - Klinik Asy-Syifa'";
    include_once __DIR__.'/includes/header.php';
    echo "<style>
        /* Override Bootstrap styles for larger text */
        body {
            font-size: 16px !important;
            line-height: 1.6 !important;
        }
        
        .form-group label {
            font-size: 1.05rem !important;
            font-weight: 600 !important;
            margin-bottom: 6px !important;
        }
        
        .form-control {
            font-size: 1.05rem !important;
            padding: 12px 16px !important;
            height: 46px !important;
        }
        
        textarea.form-control {
            height: auto !important;
            min-height: 100px !important;
        }
        
        .btn {
            font-size: 1.05rem !important;
            padding: 12px 24px !important;
        }
        
        .btn-sm {
            font-size: 1rem !important;
            padding: 10px 18px !important;
        }
        
        .panel-heading {
            font-size: 1.15rem !important;
            padding: 14px 18px !important;
        }
        
        .panel-body {
            font-size: 1.05rem !important;
            padding: 18px !important;
        }
        
        .checkbox label,
        .radio label {
            font-size: 1.05rem !important;
        }
        
    .checkbox input[type='checkbox'],
    .radio input[type='radio'] {
            width: 20px !important;
            height: 20px !important;
            margin-right: 10px !important;
        }
        
        h3.panel-title {
            font-size: 1.4rem !important;
        }
        
        .alert {
            font-size: 1.05rem !important;
            padding: 16px 22px !important;
        }
        
        .breadcrumb {
            font-size: 1.05rem !important;
            padding: 12px 18px !important;
        }
        
        .text-muted {
            font-size: 0.95rem !important;
        }
        
        .help-block {
            font-size: 0.95rem !important;
        }

/* Footer handled globally via custom.css */
    </style>";
}
// Jika di-include dari index.php, hanya tampilkan konten tanpa <html>, <head>, <body>
?>
    <!-- Top Breadcrumb Navigation -->
    <div class="container" style="padding-top: 0; margin-top: 0;">
        <div class="breadcrumb fade-in" style="margin-top: 0; margin-bottom: 20px;">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
            <span>Formulir Permohonan Vaksinasi</span>
        </div>
    </div>
    
    <div class="container">
        <div class="card fade-in">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <i class="fas fa-file-medical"></i> Formulir Permohonan Vaksinasi
                    <a href="index.php" class="btn btn-info" style="float: right; margin-top: -5px;">
                        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                    </a>
                </div>
                <div class="panel-body">
                    <form method="post" action="">
                        <!-- Pencarian Pasien -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-info">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">
                                            <i class="fas fa-search"></i> Pencarian Data Pasien
                                            <small class="pull-right" style="font-size:14px;">
                                            </small>
                                        </h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>No. Rekam Medis: <span class="text-danger">*</span></label>
                                                    <input type="text" name="no_rkm_medis" class="form-control" 
                                                           value="<?php echo $no_rkm_medis;?>" placeholder="Masukkan No. Rekam Medis" required>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>&nbsp;</label><br>
                                                    <button type="submit" name="cari" class="btn btn-primary btn-block">
                                                        <i class="fa fa-search"></i> Cari Pasien
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>&nbsp;</label><br>
                                                    <a href="cari_pasien.php" class="btn btn-info btn-block" target="_blank">
                                                        <i class="fas fa-list"></i> Lihat Daftar Pasien
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if(!empty($nm_pasien)): ?>
                        <!-- Data Identitas Pasien -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-success">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Data Identitas Pasien</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <table class="table table-condensed">
                                                    <tr>
                                                        <td width="150">No. RM</td>
                                                        <td>: <?php echo $no_rkm_medis;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Nama Pasien</td>
                                                        <td>: <?php echo $nm_pasien;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Jenis Kelamin</td>
                                                        <td>: <?php echo $jk;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Tempat Lahir</td>
                                                        <td>: <?php echo $tmp_lahir;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Tanggal Lahir</td>
                                                        <td>: <?php echo $tgl_lahir;?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-condensed">
                                                    <tr>
                                                        <td width="100">Alamat</td>
                                                        <td>: <?php echo $alamat;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>No. Telepon</td>
                                                        <td>: <?php echo $no_tlp;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Email</td>
                                                        <td>: <?php echo $email;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Pekerjaan</td>
                                                        <td>: <?php echo $pekerjaan;?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Data Permohonan -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-warning">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Data Permohonan Vaksinasi</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>No. Paspor: <span class="text-danger">*</span></label>
                                                    <input type="text" name="no_paspor" class="form-control" 
                                                           value="<?php echo $no_paspor;?>" 
                                                           placeholder="Masukkan No. Paspor" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Negara Tujuan:</label>
                                                    <input type="text" name="negara_tujuan" class="form-control" 
                                                           value="<?php echo $negara_tujuan;?>" 
                                                           placeholder="Masukkan Negara Tujuan">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Tanggal Berangkat:</label>
                                                    <input type="date" name="tgl_berangkat" class="form-control" 
                                                           value="<?php echo $tgl_berangkat;?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Jenis Vaksinasi: <small class="text-muted">(Bisa pilih lebih dari 1)</small></label>
                                                    <?php 
                                                    // Convert stored value to array for multiple selection
                                                    $jenis_vaksinasi_array = !empty($jenis_vaksinasi) ? explode(', ', $jenis_vaksinasi) : array();
                                                    $vaksinasi_list = array(
                                                        'Meningitis' => 'Meningitis',
                                                        'Polio' => 'Polio',
                                                        'Yellow Fever' => 'Yellow Fever',
                                                        'Hepatitis A' => 'Hepatitis A',
                                                        'Hepatitis B' => 'Hepatitis B',
                                                        'Typhoid' => 'Typhoid',
                                                        'Influenza' => 'Influenza',
                                                        'COVID-19' => 'COVID-19'
                                                    );
                                                    ?>
                                                    <div style="border: 1px solid #ddd; padding: 10px; border-radius: 4px; background: #f9f9f9;">
                                                        <?php foreach($vaksinasi_list as $key => $value): ?>
                                                        <div class="checkbox">
                                                            <label style="font-weight: normal; margin-bottom: 5px; display: block;">
                                                                <input type="checkbox" name="jenis_vaksinasi[]" value="<?php echo $key;?>" 
                                                                       <?php echo in_array($key, $jenis_vaksinasi_array) ? 'checked' : '';?>>
                                                                <?php echo $value;?>
                                                            </label>
                                                        </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Nama Travel/Agen: <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <input type="text" name="nama_travel" id="nama_travel" class="form-control" 
                                                               value="<?php echo $nama_travel;?>" 
                                                               placeholder="Masukkan Nama Travel/Agen" required>
                                                        <span class="input-group-btn">
                                                            <button type="button" class="btn btn-info" onclick="showTravelModal()" title="Pilih dari daftar travel">
                                                                <i class="fas fa-list"></i> Pilih Travel
                                                            </button>
                                                        </span>
                                                    </div>
                                                    <small class="text-muted">
                                                        <strong class="text-danger">Wajib diisi:</strong> Pilih dari daftar travel yang sudah terdaftar atau ketik manual.
                                                        <br>Jika pasien tidak melalui travel, isi dengan "Mandiri" atau "Pribadi".
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Alamat Travel/Agen: <span class="text-danger">*</span></label>
                                                    <textarea name="alamat_travel" id="alamat_travel" class="form-control" rows="3" 
                                                              placeholder="Masukkan Alamat Travel/Agen" required><?php echo $alamat_travel;?></textarea>
                                                    <input type="hidden" id="travel_id" name="travel_id" value="">
                                                    <input type="hidden" id="persentase_fee" name="persentase_fee" value="">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>&nbsp;</label><br>
                                                    <button type="submit" name="simpan" class="btn btn-success" style="margin-right: 10px;">
                                                        <i class="fas fa-save"></i> Simpan
                                                    </button>
                                                    <button type="submit" name="simpan_cetak" class="btn btn-primary" style="margin-right: 10px;">
                                                        <i class="fas fa-save"></i> <i class="fas fa-print"></i> Simpan & Cetak
                                                    </button>
                                                    <?php if(!empty($no_rkm_medis)): ?>
                                                    <button type="button" onclick="cetakPermohonan()" class="btn btn-info" style="margin-right: 10px;">
                                                        <i class="fas fa-print"></i> Cetak Saja
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>&nbsp;</label><br>
                                                    <?php if(!empty($no_rkm_medis) && isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis])): ?>
                                                    <a href="index.php?act=Persetujuan&no_rkm_medis=<?php echo $no_rkm_medis;?>" class="btn btn-warning btn-block">
                                                        <i class="fas fa-arrow-right"></i> Lanjut ke Persetujuan
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

<!-- Modal Pilih Travel -->
<div class="modal fade" id="travelModal" tabindex="-1" role="dialog" aria-labelledby="travelModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="travelModalLabel">
                    <i class="fas fa-building"></i> Pilih Travel/Agen
                </h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input type="text" id="searchTravel" class="form-control" placeholder="🔍 Cari travel...">
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th width="50%">Nama Travel</th>
                                <th width="35%">Alamat</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="travelList">
                            <tr>
                                <td colspan="3" class="text-center">
                                    <i class="fas fa-spinner fa-spin"></i> Memuat data...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" onclick="showAddTravelModal()" title="Tambah Travel/Agen Baru">
                    <i class="fas fa-plus"></i> Tambah Agen Baru
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal untuk Tambah Travel/Agen Baru -->
<div class="modal fade" id="addTravelModal" tabindex="-1" role="dialog" aria-labelledby="addTravelModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="addTravelModalLabel">
                    <i class="fas fa-plus-circle"></i> Tambah Travel/Agen Baru
                </h4>
            </div>
            <form id="addTravelForm">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Tambah Agen Baru:</strong> Data yang disimpan akan langsung tersedia untuk dipilih dalam form permohonan.
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="new_nama_travel">Nama Travel/Agen <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="new_nama_travel" name="new_nama_travel" 
                                       placeholder="Masukkan nama travel/agen" required>
                                <small class="text-muted">Nama wajib unik, tidak boleh duplikat</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="new_contact_person">Contact Person</label>
                                <input type="text" class="form-control" id="new_contact_person" name="new_contact_person" 
                                       placeholder="Nama contact person">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="new_alamat_travel">Alamat Travel/Agen</label>
                                <textarea class="form-control" id="new_alamat_travel" name="new_alamat_travel" 
                                          rows="3" placeholder="Masukkan alamat lengkap travel/agen"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="new_no_telp">No. Telepon</label>
                                <input type="text" class="form-control" id="new_no_telp" name="new_no_telp" 
                                       placeholder="Contoh: 081234567890">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="new_email">Email</label>
                                <input type="email" class="form-control" id="new_email" name="new_email" 
                                       placeholder="Contoh: travel@email.com">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="new_fee_rupiah">Fee Sharing (Rupiah) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-addon">Rp</span>
                                    <input type="number" class="form-control" id="new_fee_rupiah" name="new_fee_rupiah" 
                                           placeholder="0" min="0" step="1000" required>
                                </div>
                                <small class="text-muted">Fee sharing per pasien dalam Rupiah</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="new_status">Status</label>
                                <select class="form-control" id="new_status" name="new_status">
                                    <option value="Aktif">Aktif</option>
                                    <option value="Tidak Aktif">Tidak Aktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div id="addTravelAlert" style="display: none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-success" id="btnSaveTravel">
                        <i class="fas fa-save"></i> Simpan Agen
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JS dimuat via footer include saat standalone -->

<script>
// Fungsi cetak permohonan
function cetakPermohonan() {
    const no_rkm_medis = document.querySelector('input[name="no_rkm_medis"]').value;
    if(!no_rkm_medis) {
        alert('No. Rekam Medis tidak ditemukan!');
        return;
    }
    window.open('cetak_permohonan.php?no_rkm_medis=' + no_rkm_medis, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');
}

// Global variable untuk menyimpan data travel
let travelData = [];

// Fungsi untuk load data travel
function loadTravelData() {
    // Load data travel dengan AJAX
    // Deteksi apakah diakses melalui index.php atau langsung
    const currentUrl = window.location.href;
    const isFromIndex = currentUrl.includes('index.php?act=Permohonan');
    const fetchUrl = isFromIndex ? 'permohonan.php?action=get_travel' : '?action=get_travel';
    
    fetch(fetchUrl)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                travelData = data.data;
                displayTravelList(travelData);
            } else {
                document.getElementById('travelList').innerHTML = 
                    '<tr><td colspan="4" class="text-center text-danger">Gagal memuat data travel</td></tr>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('travelList').innerHTML = 
                '<tr><td colspan="4" class="text-center text-danger">Terjadi kesalahan saat memuat data</td></tr>';
        });
}

// Fungsi untuk menampilkan daftar travel
function displayTravelList(travels) {
    const tbody = document.getElementById('travelList');
    
    if(travels.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center">Tidak ada data travel</td></tr>';
        return;
    }
    
    let html = '';
    travels.forEach(travel => {
        html += `
            <tr>
                <td><strong>${travel.nama_travel}</strong><br>
                    <small class="text-muted">CP: ${travel.contact_person || '-'}</small></td>
                <td><small>${travel.alamat}</small></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-success" onclick="selectTravel(${travel.id})">
                        <i class="fas fa-check"></i> Pilih
                    </button>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
}

// Fungsi untuk show modal
function showTravelModal() {
    $('#travelModal').modal('show');
    if(travelData.length === 0) {
        loadTravelData();
    }
}

// Fungsi untuk select travel
function selectTravel(id) {
    const travel = travelData.find(t => t.id == id);
    if(travel) {
        document.getElementById('nama_travel').value = travel.nama_travel;
        document.getElementById('alamat_travel').value = travel.alamat;
        document.getElementById('travel_id').value = travel.id;
        
        $('#travelModal').modal('hide');
        
        // Show notification
        const feeFormatted = parseInt(travel.fee_rupiah || 0).toLocaleString('id-ID');
        alert('✅ Travel "' + travel.nama_travel + '" berhasil dipilih!');
    }
}

// Search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchTravel');
    if(searchInput) {
        searchInput.addEventListener('keyup', function() {
            const keyword = this.value.toLowerCase();
            const filtered = travelData.filter(travel => 
                travel.nama_travel.toLowerCase().includes(keyword) ||
                travel.alamat.toLowerCase().includes(keyword) ||
                (travel.contact_person && travel.contact_person.toLowerCase().includes(keyword))
            );
            displayTravelList(filtered);
        });
    }
});

// Validasi form sebelum submit
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[method="post"]');
    if(form) {
        form.addEventListener('submit', function(e) {
            const no_rkm_medis = document.querySelector('input[name="no_rkm_medis"]').value;
            const no_paspor = document.querySelector('input[name="no_paspor"]').value;
            const jenis_vaksinasi = document.querySelectorAll('input[name="jenis_vaksinasi[]"]:checked');
            
            if(!no_rkm_medis || !no_paspor) {
                e.preventDefault();
                alert('⚠️ No. Rekam Medis dan No. Paspor wajib diisi!');
                return false;
            }
            
            if(jenis_vaksinasi.length === 0) {
                e.preventDefault();
                alert('⚠️ Pilih minimal 1 Jenis Vaksinasi!');
                return false;
            }
            
            // Validasi Travel/Agen - Wajib diisi untuk pasien jalur agensi
            const nama_travel = document.querySelector('input[name="nama_travel"]').value.trim();
            const alamat_travel = document.querySelector('textarea[name="alamat_travel"]').value.trim();
            
            if(!nama_travel) {
                e.preventDefault();
                alert('⚠️ Nama Travel/Agen wajib diisi!\n\nGunakan tombol "Pilih Travel" untuk memilih dari daftar atau ketik manual.\nJika pasien tidak melalui travel, isi dengan "Mandiri" atau "Pribadi".');
                document.querySelector('input[name="nama_travel"]').focus();
                return false;
            }
            
            if(!alamat_travel) {
                e.preventDefault();
                alert('⚠️ Alamat Travel/Agen wajib diisi!\n\nJika tidak ada alamat spesifik, isi dengan "-" atau "Tidak ada".');
                document.querySelector('textarea[name="alamat_travel"]').focus();
                return false;
            }
        });
    }
});

// ==================== TAMBAH TRAVEL/AGEN BARU ====================

// Fungsi untuk show modal tambah travel
function showAddTravelModal() {
    $('#travelModal').modal('hide'); // Tutup modal pilih travel
    $('#addTravelModal').modal('show');
}

// Format input fee sebagai Rupiah
function formatRupiahInput(input) {
    let value = input.value.replace(/\D/g, '');
    if (value) {
        value = parseInt(value).toLocaleString('id-ID');
        input.value = value;
    }
}

// Handle form submit tambah travel
document.addEventListener('DOMContentLoaded', function() {
    const addTravelForm = document.getElementById('addTravelForm');
    if (addTravelForm) {
        addTravelForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const btnSave = document.getElementById('btnSaveTravel');
            const alertDiv = document.getElementById('addTravelAlert');
            
            // Disable button dan show loading
            btnSave.disabled = true;
            btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            
            // Collect form data
            const formData = new FormData();
            formData.append('action', 'add_travel');
            formData.append('nama_travel', document.getElementById('new_nama_travel').value);
            formData.append('alamat_travel', document.getElementById('new_alamat_travel').value);
            formData.append('contact_person', document.getElementById('new_contact_person').value);
            formData.append('no_telp', document.getElementById('new_no_telp').value);
            formData.append('email', document.getElementById('new_email').value);
            formData.append('fee_rupiah', document.getElementById('new_fee_rupiah').value);
            formData.append('status', document.getElementById('new_status').value);
            
            // Deteksi URL yang benar
            const currentUrl = window.location.href;
            const isFromIndex = currentUrl.includes('index.php?act=Permohonan');
            const fetchUrl = isFromIndex ? 'permohonan.php' : window.location.pathname;
            
            // Send data
            fetch(fetchUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    alertDiv.className = 'alert alert-success';
                    alertDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                    alertDiv.style.display = 'block';
                    
                    // Clear form
                    addTravelForm.reset();
                    
                    // Auto select travel yang baru ditambahkan
                    setTimeout(() => {
                        document.getElementById('nama_travel').value = data.travel.nama_travel;
                        document.getElementById('alamat_travel').value = data.travel.alamat_travel || '';
                        document.getElementById('travel_id').value = data.travel.id;
                        
                        // Close modal and show success
                        $('#addTravelModal').modal('hide');
                        alert('✅ Travel "' + data.travel.nama_travel + '" berhasil ditambahkan dan dipilih!');
                        
                        // Reload travel data untuk modal pilih travel
                        loadTravelData();
                    }, 1500);
                    
                } else {
                    // Show error message
                    alertDiv.className = 'alert alert-danger';
                    alertDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + data.message;
                    alertDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alertDiv.className = 'alert alert-danger';
                alertDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Terjadi kesalahan saat menyimpan data.';
                alertDiv.style.display = 'block';
            })
            .finally(() => {
                // Re-enable button
                btnSave.disabled = false;
                btnSave.innerHTML = '<i class="fas fa-save"></i> Simpan Agen';
            });
        });
    }
    
    // Format fee input as Rupiah
    const feeInput = document.getElementById('new_fee_rupiah');
    if (feeInput) {
        feeInput.addEventListener('input', function() {
            // Remove non-digit characters for processing
            let value = this.value.replace(/\D/g, '');
            this.value = value;
        });
    }
    
    // Hide alert when modal is hidden
    $('#addTravelModal').on('hidden.bs.modal', function() {
        document.getElementById('addTravelAlert').style.display = 'none';
        document.getElementById('addTravelForm').reset();
    });
});
</script>

<!-- Duplicate updateMiniFooterTime removed (kept single definition earlier). -->
<?php if (!$included_from_index) { include_once __DIR__.'/includes/footer.php'; } ?>