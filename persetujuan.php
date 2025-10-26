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
    $umur = "";
    $jenis_vaksinasi = "";

    // Data pembuat pernyataan
    $nama_pembuat = trim(isset($_POST['nama_pembuat']))?trim($_POST['nama_pembuat']):"";
    $alamat_pembuat = trim(isset($_POST['alamat_pembuat']))?trim($_POST['alamat_pembuat']):"";
    $no_tlp_pembuat = trim(isset($_POST['no_tlp_pembuat']))?trim($_POST['no_tlp_pembuat']):"";
    $hubungan = trim(isset($_POST['hubungan']))?trim($_POST['hubungan']):"";
    $pilihan_tindakan = isset($_POST['pilihan_tindakan']) ? $_POST['pilihan_tindakan'] : array();
    $saksi_pasien = trim(isset($_POST['saksi_pasien']))?trim($_POST['saksi_pasien']):"";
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
                'no_tlp' => $no_tlp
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
            // Simpan ke session
            $_SESSION['persetujuan_vaksinasi'][$no_rkm_medis] = array(
                'nama_pembuat' => $nama_pembuat,
                'alamat_pembuat' => $alamat_pembuat,
                'no_tlp_pembuat' => $no_tlp_pembuat,
                'hubungan' => $hubungan,
                'pilihan_tindakan' => $pilihan_tindakan,
                'saksi_pasien' => $saksi_pasien,
                'dokter_operator' => $dokter_operator,
                'saksi_klinik' => $saksi_klinik,
                'kd_dokter' => $kd_dokter,
                'tgl_persetujuan' => date('Y-m-d H:i:s')
            );
            
            // Tampilkan pesan dan action sesuai tombol yang diklik
            if(isset($simpan_cetak)){
                // Auto-buka window cetak
                echo "<script>
                    alert('✅ Data persetujuan berhasil disimpan!');
                    window.open('cetak_persetujuan.php?no_rkm_medis=$no_rkm_medis', '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');
                </script>";
            } else {
                // Tampilkan pesan sukses dengan link cetak
                echo "<div style='background:#d4edda;color:#155724;padding:15px;margin:20px;border:1px solid #c3e6cb;border-radius:5px;text-align:center;'>
                    <i class='fas fa-check-circle'></i> <strong>Data persetujuan berhasil disimpan!</strong><br>
                    <a href='cetak_persetujuan.php?no_rkm_medis=$no_rkm_medis' target='_blank' class='btn btn-info btn-sm' style='margin-top:10px;'>
                        <i class='fas fa-print'></i> Cetak Formulir Persetujuan
                    </a>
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
        if(empty($saksi_pasien)) $saksi_pasien = $data['saksi_pasien'];
        if(empty($dokter_operator)) $dokter_operator = $data['dokter_operator'];
        if(empty($saksi_klinik)) $saksi_klinik = $data['saksi_klinik'];
    }
    
    // Jika ada no_rkm_medis dari GET parameter, load data pasien dan permohonan
    if(!empty($_GET['no_rkm_medis']) && empty($nm_pasien)){
        $no_rkm_medis_get = trim($_GET['no_rkm_medis']);
        $no_rkm_medis = $no_rkm_medis_get;
        
        // Load data pasien
        $query = "SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, tmp_lahir, alamat, no_tlp, email, pekerjaan 
                 FROM pasien WHERE no_rkm_medis = '$no_rkm_medis_get'";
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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Persetujuan - SIMKES Khanza</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/modern.css">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
.footer-mini {
  position: fixed;
  left: 0;
  bottom: 0;
  width: 100%;
  z-index: 999;
  background: rgba(255, 255, 255, 1);
  box-shadow: 0 -2px 8px rgba(255, 255, 255, 1);
  padding: 6px 0;
  border-top: 1px solid #e0e7ff;
}
body { padding-bottom: 54px !important; }
</style>
</head>
<body>
    <div class="container">
        <!-- Navigation Breadcrumb -->
        <div class="breadcrumb fade-in">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
            <span>Formulir Persetujuan</span>
        </div>

        <!-- Progress Steps -->
        <div class="progress-steps fade-in">
            <a href="index.php?act=Permohonan" class="step completed">
                <div class="step-number">1</div>
                <span>Permohonan</span>
            </a>
                 <div class="step active">
                <div class="step-number">2</div>
                <span>Persetujuan</span>
            </div>
            <a href="index.php?act=Penapisan" class="step completed">
                <div class="step-number">3</div>
                <span>Penapisan</span>
            </a>

        </div>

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
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Nama Lengkap: <span class="text-danger">*</span></label>
                                                    <input type="text" name="nama_pembuat" class="form-control" 
                                                           value="<?php echo $nama_pembuat;?>" 
                                                           placeholder="Masukkan nama lengkap pembuat pernyataan" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Hubungan dengan Pasien: <span class="text-danger">*</span></label>
                                                    <select name="hubungan" class="form-control" required>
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
                                                    <label>Saksi dari Pihak Pasien:</label>
                                                    <input type="text" name="saksi_pasien" class="form-control" 
                                                           value="<?php echo $saksi_pasien;?>" 
                                                           placeholder="Nama saksi dari pihak pasien">
                                                </div>
                                            </div>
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
                                        </div>
                                        <div class="row">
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

<div style="width:100%;text-align:center;margin-top:18px;">
    <div class="footer-mini" style="display:inline-block;padding:6px 18px;border-radius:12px;background:#ffffff;color:#fff;font-size:13px;box-shadow:0 2px 8px rgba(255, 255, 255, 1);">
    <span style="float:left;text-align:left;min-width:120px;color:#667eea;font-weight:500;">
      <i class="fas fa-map-marker-alt"></i> Klinik Asy_Syifa'
    </span>
    <span style="margin:0 16px;color:#888;">|</span>
    <span id="miniFooterTime" style="color:#764ba2;font-weight:500;"></span>
    <span style="margin:0 16px;color:#888;">|</span>
    <span style="float:right;text-align:right;min-width:180px;color:#4a90e2;font-weight:500;">
      Made with <i class="fas fa-heart" style="color:#ff6b6b;font-size:12px;"></i> by ajibwd. Powered by wyrbCode @2025
    </span>
    <div style="clear:both;"></div>
  </div>
</div>
<script>
function updateMiniFooterTime() {
    var now = new Date();
    var options = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
    var str = now.toLocaleDateString('id-ID', options) + ' WIB';
    var el = document.getElementById('miniFooterTime');
    if(el) el.textContent = str;
}
document.addEventListener('DOMContentLoaded', function(){updateMiniFooterTime();setInterval(updateMiniFooterTime,1000);});
</script>

<script>
// Initialize Select2 untuk dropdown dengan search
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Ketik untuk mencari...",
        allowClear: true,
        width: '100%'
    });
});

// Auto fill nama pembuat pernyataan jika hubungan "Diri sendiri"
document.querySelector('select[name="hubungan"]').addEventListener('change', function(){
    if(this.value == 'Diri sendiri'){
        var namaPasien = '<?php echo $nm_pasien;?>';
        var alamatPasien = '<?php echo $alamat;?>';
        var noTlpPasien = '<?php echo $no_tlp;?>';
        
        if(namaPasien){
            document.querySelector('input[name="nama_pembuat"]').value = namaPasien;
            document.querySelector('textarea[name="alamat_pembuat"]').value = alamatPasien;
            document.querySelector('input[name="no_tlp_pembuat"]').value = noTlpPasien;
        }
    }
});

// Validasi form sebelum submit
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[method="post"]');
    if(form) {
        form.addEventListener('submit', function(e) {
            const no_rkm_medis = document.querySelector('input[name="no_rkm_medis"]').value;
            const nama_pembuat = document.querySelector('input[name="nama_pembuat"]').value;
            const hubungan = document.querySelector('select[name="hubungan"]').value;
            const pilihan = document.querySelectorAll('input[name="pilihan_tindakan[]"]:checked');
            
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
</body>
</html>