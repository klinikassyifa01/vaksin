<?php
    /**
     * Pelayanan Vaksinasi
     * Version: 2.0 102025
     * File: persetujuan.php
     * Purpose: Consent form (persetujuan) UI and handler.
     */
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include_once "conf/command.php";
    include_once "conf/conf.php";
    include_once "db_helper.php";
    
    // Set session untuk akses form
    if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
        $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
    }
    
    $no_rawat = trim(isset($_POST['no_rawat']))?trim($_POST['no_rawat']):NULL;
    $no_rkm_medis = trim(isset($_POST['no_rkm_medis']))?trim($_POST['no_rkm_medis']):NULL;
    $no_paspor = trim(isset($_POST['no_paspor']))?trim($_POST['no_paspor']):NULL;
    $cari = trim(isset($_POST['cari']))?trim($_POST['cari']):NULL;
    $simpan = trim(isset($_POST['simpan']))?trim($_POST['simpan']):NULL;
    $cetak = trim(isset($_POST['cetak']))?trim($_POST['cetak']):NULL;
    $simpan_cetak = trim(isset($_POST['simpan_cetak']))?trim($_POST['simpan_cetak']):NULL;

    // Data pasien
    $nm_pasien = "";
    $jk = "";
    $tgl_lahir = "";
    $tmp_lahir = "";
    $alamat = "";
    $no_tlp = "";
    $nik = "";
    $umur = "";
    $jenis_vaksinasi = "";

    // Data pembuat pernyataan
    $nama_pembuat = trim(isset($_POST['nama_pembuat']))?trim($_POST['nama_pembuat']):"";
    $alamat_pembuat = trim(isset($_POST['alamat_pembuat']))?trim($_POST['alamat_pembuat']):"";
    $no_tlp_pembuat = trim(isset($_POST['no_tlp_pembuat']))?trim($_POST['no_tlp_pembuat']):"";
    $hubungan = trim(isset($_POST['hubungan']))?trim($_POST['hubungan']):"";
    $pilihan_tindakan = isset($_POST['pilihan_tindakan']) ? $_POST['pilihan_tindakan'] : array();
    $dokter_operator = trim(isset($_POST['dokter_operator']))?trim($_POST['dokter_operator']):"";
    $saksi_klinik = trim(isset($_POST['saksi_klinik']))?trim($_POST['saksi_klinik']):"";
    $kd_dokter = trim(isset($_POST['kd_dokter']))?trim($_POST['kd_dokter']):"";

    // Auto-load data pasien dari session jika ada (dari form Permohonan)
    if(isset($_SESSION['current_patient']) && empty($no_rkm_medis)){
        $patient_data = $_SESSION['current_patient'];
        $no_rkm_medis = $patient_data['no_rkm_medis'];
        $nm_pasien = $patient_data['nm_pasien'];
        $jk = $patient_data['jk'];
        $tgl_lahir = $patient_data['tgl_lahir'];
        $tmp_lahir = $patient_data['tmp_lahir'];
        $alamat = $patient_data['alamat'];
        $no_tlp = $patient_data['no_tlp'];
        $nik = $patient_data['nik'] ?? "";
        
        // Hitung umur
        $today = new DateTime();
        $birthdate = new DateTime($tgl_lahir);
        $umur = $today->diff($birthdate)->y;
        
        // Ambil data dari session permohonan jika ada
        if(isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis])){
            $jenis_vaksinasi = $_SESSION['permohonan_vaksinasi'][$no_rkm_medis]['jenis_vaksinasi'];
        }
    }

    // Pencarian pasien dari database Khanza
    if(isset($cari) && !empty($no_rkm_medis)){
        $pasien = getPasien($no_rkm_medis);
        if($pasien){
            $nm_pasien = $pasien["nm_pasien"];
            $jk = $pasien["jk"];
            $tgl_lahir = $pasien["tgl_lahir"];
            $tmp_lahir = $pasien["tmp_lahir"];
            $alamat = $pasien["alamat"];
            $no_tlp = $pasien["no_tlp"];
            $nik = $pasien["nik"] ?? "";
            
            // Hitung umur
            $today = new DateTime();
            $birthdate = new DateTime($tgl_lahir);
            $umur = $today->diff($birthdate)->y;
            
            // Update session
            $_SESSION['current_patient'] = array(
                'no_rkm_medis' => $no_rkm_medis,
                'nm_pasien' => $nm_pasien,
                'jk' => $jk,
                'tgl_lahir' => $tgl_lahir,
                'tmp_lahir' => $tmp_lahir,
                'alamat' => $alamat,
                'no_tlp' => $no_tlp,
                'nik' => $nik
            );
            
            // Ambil data dari session permohonan dan penapisan jika ada
            if(isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis])){
                $jenis_vaksinasi = $_SESSION['permohonan_vaksinasi'][$no_rkm_medis]['jenis_vaksinasi'];
            }
        }
    }
    
    // Query untuk mengambil data dokter dari database Khanza (hanya yang aktif/status = 1)
    $query_dokter = "SELECT kd_dokter, nm_dokter FROM dokter WHERE status = '1' ORDER BY nm_dokter ASC";
    $result_dokter = bukaquery_khanza($query_dokter);

    // Query untuk mengambil data petugas dari database Khanza (hanya yang aktif/status = 1)
    $query_petugas = "SELECT nip, nama FROM petugas WHERE status = '1' ORDER BY nama ASC";
    $result_petugas = bukaquery_khanza($query_petugas);

    // Simpan data persetujuan - Unified handler untuk simpan dan simpan_cetak
    if(isset($simpan) || isset($simpan_cetak)){
        if(!empty($no_rkm_medis) && !empty($nama_pembuat)){
            // Escape input untuk keamanan
            $no_rkm_medis_safe = cleanInput($no_rkm_medis);
            $nama_pembuat_safe = cleanInput($nama_pembuat);
            $alamat_pembuat_safe = cleanInput($alamat_pembuat);
            $no_tlp_pembuat_safe = cleanInput($no_tlp_pembuat);
            $hubungan_safe = cleanInput($hubungan);
            $dokter_operator_safe = cleanInput($dokter_operator);
            $saksi_klinik_safe = cleanInput($saksi_klinik);
            $kd_dokter_safe = cleanInput($kd_dokter);
            
            // Convert pilihan_tindakan array ke JSON
            $pilihan_tindakan_json = json_encode($pilihan_tindakan, JSON_UNESCAPED_UNICODE);
            
            // Cek apakah sudah ada data persetujuan untuk pasien ini
            $check_query = "SELECT id FROM persetujuan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis_safe'";
            $check_result = bukaquery($check_query);
            
            $saved = false;
            
            if($check_result && mysqli_num_rows($check_result) > 0) {
                // Update data yang sudah ada
                $update_query = "UPDATE persetujuan_vaksinasi SET 
                    nama_pembuat = '$nama_pembuat_safe',
                    alamat_pembuat = '$alamat_pembuat_safe',
                    no_tlp_pembuat = '$no_tlp_pembuat_safe',
                    hubungan = '$hubungan_safe',
                    pilihan_tindakan = '$pilihan_tindakan_json',
                    dokter_operator = '$dokter_operator_safe',
                    saksi_klinik = '$saksi_klinik_safe',
                    kd_dokter = '$kd_dokter_safe',
                    tgl_persetujuan = NOW(),
                    status = 'Approved',
                    updated_at = NOW()
                    WHERE no_rkm_medis = '$no_rkm_medis_safe'";
                
                $saved = eksekusiQuery($update_query);
                $action_type = "diperbarui";
            } else {
                // Insert data baru
                $insert_query = "INSERT INTO persetujuan_vaksinasi 
                    (no_rkm_medis, nama_pembuat, alamat_pembuat, no_tlp_pembuat, hubungan, pilihan_tindakan, dokter_operator, saksi_klinik, kd_dokter, tgl_persetujuan, status, created_at) 
                    VALUES 
                    ('$no_rkm_medis_safe', '$nama_pembuat_safe', '$alamat_pembuat_safe', '$no_tlp_pembuat_safe', '$hubungan_safe', '$pilihan_tindakan_json', '$dokter_operator_safe', '$saksi_klinik_safe', '$kd_dokter_safe', NOW(), 'Approved', NOW())";
                
                $saved = eksekusiQuery($insert_query);
                $action_type = "disimpan";
            }
            
            if($saved) {
                // Simpan data persetujuan ke session
                $_SESSION['persetujuan_vaksinasi'][$no_rkm_medis] = array(
                    'nama_pembuat' => $nama_pembuat,
                    'alamat_pembuat' => $alamat_pembuat,
                    'no_tlp_pembuat' => $no_tlp_pembuat,
                    'hubungan' => $hubungan,
                    'pilihan_tindakan' => $pilihan_tindakan,
                    'dokter_operator' => $dokter_operator,
                    'saksi_klinik' => $saksi_klinik,
                    'kd_dokter' => $kd_dokter,
                    'tgl_persetujuan' => date('Y-m-d H:i:s')
                );
                
                // Tampilkan pesan dan action sesuai tombol yang diklik
                if(isset($simpan_cetak)){
                    // Auto-buka window cetak
                    echo "<script>
                        alert('✅ Data persetujuan berhasil $action_type!');
                        window.open('cetak_persetujuan.php?no_rkm_medis=$no_rkm_medis', '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');
                    </script>";
                } else {
                    // Tampilkan pesan sukses dengan link cetak
                    echo "<div style='background:#d4edda;color:#155724;padding:15px;margin:20px;border:1px solid #c3e6cb;border-radius:5px;text-align:center;'>
                        <i class='fas fa-check-circle'></i> <strong>Data persetujuan berhasil $action_type!</strong><br>
                        <a href='cetak_persetujuan.php?no_rkm_medis=$no_rkm_medis' target='_blank' class='btn btn-info btn-sm' style='margin-top:10px;'>
                            <i class='fas fa-print'></i> Cetak Formulir Persetujuan
                        </a>
                    </div>";
                }
            } else {
                echo "<div style='background:#f8d7da;color:#721c24;padding:15px;margin:20px;border:1px solid #f5c6cb;border-radius:5px;'>
                    <i class='fas fa-exclamation-circle'></i> <strong>Gagal menyimpan data!</strong><br>
                    Error: " . mysqli_error($koneksi) . "
                </div>";
            }
        } else {
            echo "<script>alert('❌ No. RM dan Nama Pembuat wajib diisi!');</script>";
        }
        
        // Reload data pasien setelah simpan
        if(!empty($no_rkm_medis)){
            $query = "SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, tmp_lahir, alamat, no_tlp, email, pekerjaan 
                     FROM pasien WHERE no_rkm_medis = '$no_rkm_medis'";
            $result = bukaquery($query);
            if($result && mysqli_num_rows($result) > 0){
                $rsquery = mysqli_fetch_array($result);
                $nm_pasien = $rsquery["nm_pasien"];
                $jk = $rsquery["jk"];
                $tgl_lahir = $rsquery["tgl_lahir"];
                $tmp_lahir = $rsquery["tmp_lahir"];
                $alamat = $rsquery["alamat"];
                $no_tlp = $rsquery["no_tlp"];
                $email = $rsquery["email"];
                $pekerjaan = $rsquery["pekerjaan"];
            }
            
            // Ambil data dari database permohonan
            $query_permohonan = "SELECT jenis_vaksinasi FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY id DESC LIMIT 1";
            $result_permohonan = bukaquery($query_permohonan);
            if($result_permohonan && mysqli_num_rows($result_permohonan) > 0){
                $data_permohonan = mysqli_fetch_array($result_permohonan);
                $jenis_vaksinasi = $data_permohonan['jenis_vaksinasi'];
            }
        }
    }
    
    // Load data dari database jika ada
    if(!empty($no_rkm_medis)){
        $load_query = "SELECT * FROM persetujuan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY id DESC LIMIT 1";
        $load_result = bukaquery($load_query);
        if($load_result && mysqli_num_rows($load_result) > 0){
            $data_db = mysqli_fetch_array($load_result);
            if(empty($nama_pembuat)) $nama_pembuat = $data_db['nama_pembuat'];
            if(empty($alamat_pembuat)) $alamat_pembuat = $data_db['alamat_pembuat'];
            if(empty($no_tlp_pembuat)) $no_tlp_pembuat = $data_db['no_tlp_pembuat'];
            if(empty($hubungan)) $hubungan = $data_db['hubungan'];
            if(empty($saksi_pasien)) $saksi_pasien = $data_db['saksi_pasien'];
            if(empty($dokter_operator)) $dokter_operator = $data_db['dokter_operator'];
            if(empty($saksi_klinik)) $saksi_klinik = $data_db['saksi_klinik'];
            // Decode JSON pilihan_tindakan
            if(empty($pilihan_tindakan) && !empty($data_db['pilihan_tindakan'])) {
                $pilihan_tindakan = json_decode($data_db['pilihan_tindakan'], true);
            }
        }
    }
    
    // Load data dari session jika ada (backward compatibility)
    if(!empty($no_rkm_medis) && isset($_SESSION['persetujuan_vaksinasi'][$no_rkm_medis])){
        $data = $_SESSION['persetujuan_vaksinasi'][$no_rkm_medis];
        if(empty($nama_pembuat)) $nama_pembuat = $data['nama_pembuat'];
        if(empty($alamat_pembuat)) $alamat_pembuat = $data['alamat_pembuat'];
        if(empty($no_tlp_pembuat)) $no_tlp_pembuat = $data['no_tlp_pembuat'];
        if(empty($hubungan)) $hubungan = $data['hubungan'];
        if(empty($pilihan_tindakan)) $pilihan_tindakan = $data['pilihan_tindakan'];
        if(empty($dokter_operator)) $dokter_operator = $data['dokter_operator'];
        if(empty($saksi_klinik)) $saksi_klinik = $data['saksi_klinik'];
    }
    
    // Jika ada no_rkm_medis dari GET parameter, load data pasien dan permohonan
    if(!empty($_GET['no_rkm_medis']) && empty($nm_pasien)){
        $no_rkm_medis_get = trim($_GET['no_rkm_medis']);
        $no_rkm_medis = $no_rkm_medis_get;
        
        // Load data pasien using getPasien function
        $pasien_get = getPasien($no_rkm_medis_get);
        if($pasien_get) {
            $nm_pasien = $pasien_get["nm_pasien"];
            $jk = $pasien_get["jk"];
            $tgl_lahir = $pasien_get["tgl_lahir"];
            $tmp_lahir = $pasien_get["tmp_lahir"];
            $alamat = $pasien_get["alamat"];
            $no_tlp = $pasien_get["no_tlp"];
            $nik = $pasien_get["nik"] ?? "";
            $email = $pasien_get["email"] ?? "";
            $pekerjaan = $pasien_get["pekerjaan"] ?? "";
            
            // Hitung umur
            $today = new DateTime();
            $birthdate = new DateTime($tgl_lahir);
            $umur = $today->diff($birthdate)->y;
        }
        
        // Load jenis vaksinasi dari permohonan
        if(isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis_get])){
            $jenis_vaksinasi = $_SESSION['permohonan_vaksinasi'][$no_rkm_medis_get]['jenis_vaksinasi'];
        }
    }

    // Cetak formulir
    if(isset($cetak) && !empty($no_rkm_medis)){
        echo "<script>window.open('cetak_persetujuan.php?no_rkm_medis=$no_rkm_medis', '_blank');</script>";
    }
?>
<?php $page_title = "Formulir Persetujuan - Klinik Asy-Syifa'"; include_once __DIR__.'/includes/header.php'; ?>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>/* Page-specific small tweaks (footer handled globally) */</style>
    <!-- Top Breadcrumb Navigation -->
    <div class="container" style="padding-top: 0; margin-top: 0;">
        <div class="breadcrumb fade-in" style="margin-top: 0; margin-bottom: 20px;">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
            <span>Formulir Persetujuan</span>
        </div>
    </div>
    
    <div class="container">
        <div class="card fade-in">
            <div class="panel panel-warning">
                <div class="panel-heading">
                    <i class="fas fa-certificate"></i> Formulir Persetujuan/Izin Tindakan Vaksinasi
                    <a href="index.php" class="btn btn-info" style="float: right; margin-top: -5px;">
                        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                    </a>
                </div>
                <div class="panel-body">
                    <?php if(isset($_SESSION['current_patient']) && !isset($cari)): ?>
                    <div class="alert alert-info" style="margin-bottom: 20px;">
                        <i class="fas fa-info-circle"></i> <strong>Data pasien telah dimuat otomatis</strong> dari form Permohonan (No. RM: <?php echo $_SESSION['current_patient']['no_rkm_medis']; ?>)
                    </div>
                    <?php endif; ?>
                    <form method="post" action="">
                        <!-- Pencarian Data -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-info">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Pencarian Data Pasien</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <div class="form-group">
                                                    <label>No. Rekam Medis: <span class="text-danger">*</span></label>
                                                    <input type="text" name="no_rkm_medis" class="form-control" 
                                                           value="<?php echo $no_rkm_medis;?>" placeholder="Masukkan No. Rekam Medis" required>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>&nbsp;</label><br>
                                                    <button type="submit" name="cari" class="btn btn-primary btn-block">
                                                        <i class="fa fa-search"></i> Cari Pasien
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if(!empty($nm_pasien)): ?>
                        <!-- Data Pasien yang akan divaksin -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-success">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Data Pasien yang akan Divaksin</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <table class="table table-condensed">
                                                    <tr>
                                                        <td width="120">Nama</td>
                                                        <td>: <?php echo $nm_pasien;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Umur</td>
                                                        <td>: <?php echo $umur;?> tahun</td>
                                                    </tr>
                                                    <tr>
                                                        <td>Jenis Kelamin</td>
                                                        <td>: <?php echo ($jk=='L')?'Laki-laki':'Perempuan';?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Tanggal Lahir</td>
                                                        <td>: <?php echo date('d-m-Y', strtotime($tgl_lahir));?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-condensed">
                                                    <tr>
                                                        <td width="120">No. RM</td>
                                                        <td>: <?php echo $no_rkm_medis;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>NIK</td>
                                                        <td>: <?php echo $nik ?: '-';?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Jenis Vaksinasi</td>
                                                        <td>: <?php echo $jenis_vaksinasi;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>No. Telepon</td>
                                                        <td>: <?php echo $no_tlp;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Alamat</td>
                                                        <td>: <?php echo $alamat;?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Data Pembuat Pernyataan -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-warning">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Data Pembuat Pernyataan</h4>
                                    </div>
                                    <div class="panel-body">
                                        <!-- Auto-fill notification area -->
                                        <div id="autofill-notification" class="alert alert-success" style="display:none; margin-bottom:15px;">
                                            <i class="fas fa-check-circle"></i> <strong>Data Pembuat Pernyataan telah diisi otomatis dengan data pasien.</strong>
                                        </div>
                                        
                                        <!-- Missing data warning -->
                                        <div id="missing-data-warning" class="alert alert-warning" style="display:none; margin-bottom:15px;">
                                            <i class="fas fa-exclamation-triangle"></i> <strong>Perhatian!</strong> 
                                            <span id="missing-fields-list"></span> belum terisi pada data pasien. Mohon lengkapi data pasien terlebih dahulu atau isi manual.
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Hubungan dengan Pasien: <span class="text-danger">*</span></label>
                                                    <select name="hubungan" class="form-control" required onchange="globalAutoFill()">
                                                        <option value="">-- Pilih Hubungan --</option>
                                                        <option value="Diri sendiri" <?php echo ($hubungan=="Diri sendiri")?"selected":"";?>>Diri sendiri</option>
                                                        <option value="Suami" <?php echo ($hubungan=="Suami")?"selected":"";?>>Suami</option>
                                                        <option value="Istri" <?php echo ($hubungan=="Istri")?"selected":"";?>>Istri</option>
                                                        <option value="Anak" <?php echo ($hubungan=="Anak")?"selected":"";?>>Anak</option>
                                                        <option value="Ayah" <?php echo ($hubungan=="Ayah")?"selected":"";?>>Ayah</option>
                                                        <option value="Ibu" <?php echo ($hubungan=="Ibu")?"selected":"";?>>Ibu</option>
                                                        <option value="Saudara" <?php echo ($hubungan=="Saudara")?"selected":"";?>>Saudara</option>
                                                        <option value="Wali" <?php echo ($hubungan=="Wali")?"selected":"";?>>Wali</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="checkbox" id="consent-checkbox" style="display:none; margin-top:25px;">
                                                        <label>
                                                            <input type="checkbox" id="patient-consent" name="patient_consent" value="1">
                                                            <strong>Saya adalah pasien yang bersangkutan dan setuju data saya digunakan untuk pernyataan ini.</strong>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Regular form fields -->
                                        <div id="pembuat-form-fields">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <div class="form-group">
                                                        <label>Nama Lengkap: <span class="text-danger">*</span></label>
                                                        <input type="text" name="nama_pembuat" class="form-control" 
                                                               value="<?php echo $nama_pembuat;?>" 
                                                               placeholder="Masukkan nama lengkap pembuat pernyataan" required>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Summary view for diri sendiri (initially hidden) -->
                                        <div id="patient-summary" style="display:none;">
                                            <div class="alert alert-info">
                                                <h5><i class="fas fa-user"></i> Data Pembuat Pernyataan (Sama dengan Data Pasien):</h5>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <strong>Nama:</strong> <span id="summary-nama"><?php echo $nm_pasien;?></span><br>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong>No. Telepon:</strong> <span id="summary-telp"><?php echo $no_tlp ?: '-';?></span><br>
                                                        <strong>Alamat:</strong> <span id="summary-alamat"><?php echo $alamat ?: '-';?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>Alamat:</label>
                                                        <textarea name="alamat_pembuat" class="form-control" rows="3" 
                                                                  placeholder="Masukkan alamat lengkap"><?php echo $alamat_pembuat;?></textarea>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>No. Telepon:</label>
                                                        <input type="text" name="no_tlp_pembuat" class="form-control" 
                                                               value="<?php echo $no_tlp_pembuat;?>" 
                                                               placeholder="Masukkan nomor telepon">
                                                    </div>
                                                </div>
                                            </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pilihan Tindakan -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-primary">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Pilihan Tindakan</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label class="checkbox-inline">
                                                        <input type="checkbox" name="pilihan_tindakan[]" value="Persetujuan" 
                                                               <?php echo (is_array($pilihan_tindakan) && in_array("Persetujuan", $pilihan_tindakan))?"checked":"";?>>
                                                        <strong>☑ PERSETUJUAN</strong> (untuk pasien dewasa)
                                                    </label>
                                                </div>
                                                <div class="form-group">
                                                    <label class="checkbox-inline">
                                                        <input type="checkbox" name="pilihan_tindakan[]" value="Izin" 
                                                               <?php echo (is_array($pilihan_tindakan) && in_array("Izin", $pilihan_tindakan))?"checked":"";?>>
                                                        <strong>☑ IZIN</strong> (untuk pasien anak/di bawah umur)
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Data Saksi dan Petugas -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Data Saksi dan Petugas</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Saksi dari Pihak Klinik: <span class="text-danger">*</span></label>
                                                    <select name="saksi_klinik" id="saksi_klinik" class="form-control select2" required>
                                                        <option value="">-- Pilih Petugas --</option>
                                                        <?php 
                                                        if($result_petugas && mysqli_num_rows($result_petugas) > 0){
                                                            mysqli_data_seek($result_petugas, 0);
                                                            while($petugas = mysqli_fetch_array($result_petugas)){
                                                                $selected = ($saksi_klinik == $petugas['nama']) ? "selected" : "";
                                                                echo "<option value='".$petugas['nama']."' $selected>".$petugas['nama']." (NIP: ".$petugas['nip'].")</option>";
                                                            }
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Dokter/Operator: <span class="text-danger">*</span></label>
                                                    <select name="dokter_operator" id="dokter_operator" class="form-control select2" required>
                                                        <option value="">-- Pilih Dokter --</option>
                                                        <?php 
                                                        if($result_dokter && mysqli_num_rows($result_dokter) > 0){
                                                            mysqli_data_seek($result_dokter, 0);
                                                            while($dokter = mysqli_fetch_array($result_dokter)){
                                                                $selected = ($dokter_operator == $dokter['nm_dokter']) ? "selected" : "";
                                                                echo "<option value='".$dokter['nm_dokter']."' $selected>".$dokter['nm_dokter']."</option>";
                                                            }
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <hr>
                                                <div style="text-align: center;">
                                                    <button type="submit" name="simpan" class="btn btn-success" style="margin-right: 10px;">
                                                        <i class="fas fa-save"></i> Simpan
                                                    </button>
                                                    <button type="submit" name="simpan_cetak" class="btn btn-primary" style="margin-right: 10px;">
                                                        <i class="fas fa-save"></i> <i class="fas fa-print"></i> Simpan & Cetak
                                                    </button>
                                                    <?php if(!empty($no_rkm_medis) && isset($_SESSION['persetujuan_vaksinasi'][$no_rkm_medis])): ?>
                                                    <a href="cetak_persetujuan.php?no_rkm_medis=<?php echo $no_rkm_medis;?>" target="_blank" class="btn btn-info" style="margin-right: 10px;">
                                                        <i class="fas fa-print"></i> Cetak Formulir
                                                    </a>
                                                    <a href="index.php?act=Penapisan&no_rkm_medis=<?php echo $no_rkm_medis;?>" class="btn btn-warning">
                                                        <i class="fas fa-arrow-right"></i> Lanjut ke Permohonan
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
 </div>

<script>
// Initialize Select2 untuk dropdown dengan search
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Ketik untuk mencari...",
        allowClear: true,
        width: '100%'
    });
    
    // Trigger auto-fill setelah Select2 initialized (fallback)
    setTimeout(function() {
        const hubunganSelect = document.querySelector('select[name="hubungan"]');
        if (hubunganSelect && hubunganSelect.value === 'Diri sendiri') {
            console.log('Fallback trigger for auto-fill');
            const changeEvent = new Event('change');
            hubunganSelect.dispatchEvent(changeEvent);
        }
    }, 500);
});

// Global auto-fill function accessible from anywhere
function globalAutoFill() {
    const selHub = document.querySelector('select[name="hubungan"]');
    const inpNama = document.querySelector('input[name="nama_pembuat"]');
    const txtAlamat = document.querySelector('textarea[name="alamat_pembuat"]');
    const inpTelp = document.querySelector('input[name="no_tlp_pembuat"]');
    
    if (!selHub) return;
    
    if (selHub.value === 'Diri sendiri') {
        // Patient data from PHP session
        const patientData = {
            nama: '<?php echo addslashes($nm_pasien);?>',
            alamat: '<?php echo addslashes($alamat);?>',
            telp: '<?php echo addslashes($no_tlp);?>'
        };
        
        // Auto-fill fields with patient data
        if (patientData.nama && inpNama) {
            inpNama.value = patientData.nama;
            inpNama.style.backgroundColor = '#e8f5e8';
            inpNama.style.border = '2px solid #28a745';
        }
        if (patientData.alamat && txtAlamat) {
            txtAlamat.value = patientData.alamat;
            txtAlamat.style.backgroundColor = '#e8f5e8';
            txtAlamat.style.border = '2px solid #28a745';
        }
        if (patientData.telp && inpTelp) {
            inpTelp.value = patientData.telp;
            inpTelp.style.backgroundColor = '#e8f5e8';
            inpTelp.style.border = '2px solid #28a745';
        }
        
        // Show consent checkbox
        const consentCheckbox = document.getElementById('consent-checkbox');
        if (consentCheckbox) {
            consentCheckbox.style.display = 'block';
        }
        
    } else {
        // Clear auto-filled fields for other relationships
        [inpNama, txtAlamat, inpTelp].forEach(field => {
            if (field && field.style.backgroundColor === 'rgb(232, 245, 232)') {
                field.value = '';
                field.style.backgroundColor = '';
                field.style.border = '';
            }
        });
        
        // Hide consent checkbox
        const consentCheckbox = document.getElementById('consent-checkbox');
        if (consentCheckbox) {
            consentCheckbox.style.display = 'none';
        }
    }
}

// Initialize auto-fill on page load
document.addEventListener('DOMContentLoaded', function() {
    // Check if "Diri sendiri" is already selected on page load
    const selHub = document.querySelector('select[name="hubungan"]');
    if (selHub && selHub.value === 'Diri sendiri') {
        globalAutoFill();
    }
});

// Enhanced auto-fill system with validation and improved UX
(function(){
  console.log('Auto-fill system initializing...');
  const selHub = document.querySelector('select[name="hubungan"]');
  console.log('Found hubungan select:', selHub);
  const inpNama = document.querySelector('input[name="nama_pembuat"]');
  const txtAlamat = document.querySelector('textarea[name="alamat_pembuat"]');
  const inpTelp = document.querySelector('input[name="no_tlp_pembuat"]');
  const consentCheckbox = document.getElementById('consent-checkbox');
  const patientConsent = document.getElementById('patient-consent');
  const formFields = document.getElementById('pembuat-form-fields');
  const patientSummary = document.getElementById('patient-summary');
  const autofillNotification = document.getElementById('autofill-notification');
  const missingDataWarning = document.getElementById('missing-data-warning');
  const missingFieldsList = document.getElementById('missing-fields-list');
  
  // Patient data from PHP
  const patientData = {
    nama: '<?php echo addslashes($nm_pasien);?>',
    alamat: '<?php echo addslashes($alamat);?>',
    telp: '<?php echo addslashes($no_tlp);?>'
  };
  
  console.log('Patient data loaded:', patientData);
  console.log('Elements found:');
  console.log('- selHub:', selHub);
  console.log('- inpNama:', inpNama);
  console.log('- txtAlamat:', txtAlamat);
  console.log('- inpTelp:', inpTelp);

  function validatePatientData() {
    const missingFields = [];
    if (!patientData.nama.trim()) missingFields.push('Nama');
    if (!patientData.alamat.trim()) missingFields.push('Alamat');
    if (!patientData.telp.trim()) missingFields.push('No. Telepon');
    return missingFields;
  }

  function setFieldReadonly(field, readonly) {
    if (!field) return;
    field.readOnly = readonly;
    if (readonly) {
      field.style.backgroundColor = '#f8f9fa';
      field.style.border = '2px solid #28a745';
      field.style.color = '#155724';
      field.dataset.autofill = '1';
    } else {
      field.style.backgroundColor = '';
      field.style.border = '';
      field.style.color = '';
      field.dataset.autofill = '0';
    }
  }

  function showNotification(element, show) {
    if (element) {
      element.style.display = show ? 'block' : 'none';
    }
  }

  function applyAutoFill(){
    console.log('applyAutoFill called, hubungan:', selHub ? selHub.value : 'selHub not found');
    if(!selHub) {
      console.log('ERROR: selHub is null');
      return;
    }
    
    console.log('Current hubungan value:', selHub.value);
    
    if(selHub.value === 'Diri sendiri'){
      console.log('✓ Diri sendiri detected - starting auto-fill process');
      console.log('Processing Diri sendiri, patient data:', patientData);
      // Check for missing data
      const missingFields = validatePatientData();
      
      if (missingFields.length > 0) {
        // Show warning for missing data
        if (missingFieldsList) {
          missingFieldsList.textContent = missingFields.join(', ');
        }
        showNotification(missingDataWarning, true);
        showNotification(autofillNotification, false);
        
        // Don't auto-fill if critical data is missing, but show consent checkbox
        showNotification(consentCheckbox, true);
        if (formFields) formFields.style.display = 'block';
        showNotification(patientSummary, false);
        
        return;
      }
      
      // All data available - proceed with auto-fill
      showNotification(missingDataWarning, false);
      showNotification(autofillNotification, true);
      showNotification(consentCheckbox, true);
      
      // Auto-fill fields
      if (patientData.nama && inpNama) {
        inpNama.value = patientData.nama;
        setFieldReadonly(inpNama, true);
      }
      if (patientData.alamat && txtAlamat) {
        txtAlamat.value = patientData.alamat;
        setFieldReadonly(txtAlamat, true);
      }
      if (patientData.telp && inpTelp) {
        inpTelp.value = patientData.telp;
        setFieldReadonly(inpTelp, true);
      }
      
      // Show summary view option if consent is checked
      if (patientConsent && patientConsent.checked) {
        showNotification(patientSummary, true);
        if (formFields) formFields.style.display = 'none';
      }
      
    } else {
      // Reset for other relationships
      showNotification(autofillNotification, false);
      showNotification(missingDataWarning, false);
      showNotification(consentCheckbox, false);
      showNotification(patientSummary, false);
      if (formFields) formFields.style.display = 'block';
      
      // Clear auto-filled fields and remove readonly
      [inpNama, txtAlamat, inpTelp].forEach(field => {
        if (field && field.dataset.autofill === '1') {
          field.value = '';
          setFieldReadonly(field, false);
        }
      });
      
      if (patientConsent) patientConsent.checked = false;
    }
  }

  // Consent checkbox handler
  if (patientConsent) {
    patientConsent.addEventListener('change', function() {
      if (selHub.value === 'Diri sendiri') {
        if (this.checked) {
          showNotification(patientSummary, true);
          if (formFields) formFields.style.display = 'none';
        } else {
          showNotification(patientSummary, false);
          if (formFields) formFields.style.display = 'block';
        }
      }
    });
  }

  // Event listeners with debugging
  if(selHub){
    console.log('Adding event listener to hubungan select');
    selHub.addEventListener('change', function(e) {
      console.log('Hubungan changed to:', e.target.value);
      if (e.target.value === 'Diri sendiri') {
        alert('Test: Diri sendiri selected!'); // Temporary test alert
      }
      applyAutoFill();
    });
    
    // Also add click listener as fallback
    selHub.addEventListener('click', function(e) {
      console.log('Hubungan clicked, current value:', e.target.value);
      setTimeout(applyAutoFill, 100); // Small delay to ensure value is updated
    });
  } else {
    console.log('ERROR: hubungan select not found!');
  }
  
  // Initialize when DOM is ready with multiple fallbacks
  function initializeAutoFill() {
    console.log('Initializing auto-fill...');
    applyAutoFill();
  }
  
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeAutoFill);
  } else {
    // DOM already loaded
    initializeAutoFill();
  }
  
  // Additional fallback - wait for window load
  window.addEventListener('load', function() {
    console.log('Window loaded, re-initializing auto-fill...');
    setTimeout(initializeAutoFill, 100);
  });
  
})();// Validasi form sebelum submit
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[method="post"]');
    if(form) {
        form.addEventListener('submit', function(e) {
            const no_rkm_medis = document.querySelector('input[name="no_rkm_medis"]').value;
            const nama_pembuat = document.querySelector('input[name="nama_pembuat"]').value;
            const hubungan = document.querySelector('select[name="hubungan"]').value;
            const pilihan = document.querySelectorAll('input[name="pilihan_tindakan[]"]:checked');
            const patientConsent = document.getElementById('patient-consent');
            
            // Special validation for "Diri sendiri" - require consent if shown
            if(hubungan === 'Diri sendiri' && patientConsent && patientConsent.offsetParent !== null && !patientConsent.checked) {
                e.preventDefault();
                alert('⚠️ Mohon centang persetujuan penggunaan data pasien untuk "Diri sendiri"!');
                return false;
            }
            
            if(!no_rkm_medis || !nama_pembuat || !hubungan) {
                e.preventDefault();
                alert('⚠️ No. RM, Nama Pembuat, dan Hubungan wajib diisi!');
                return false;
            }
            
            if(pilihan.length === 0) {
                e.preventDefault();
                alert('⚠️ Pilih minimal 1 tindakan (Persetujuan/Izin)!');
                return false;
            }
        });
    }
});
</script>
<?php include_once __DIR__.'/includes/footer.php'; ?>