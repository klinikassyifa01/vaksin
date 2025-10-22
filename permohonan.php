<?php
    session_start();
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    include_once "conf/command.php";
    include_once "conf/conf.php";
    include_once "db_helper.php";
    
    // Set session untuk akses form
    if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
        $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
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

    // Data pasien
    $nm_pasien = "";
    $jk = "";
    $tgl_lahir = "";
    $tmp_lahir = "";
    $alamat = "";
    $no_tlp = "";
    $email = "";
    $pekerjaan = "";

    // Pencarian pasien berdasarkan no rekam medis
    if(isset($cari) && !empty($no_rkm_medis)){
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
        } else {
            echo "<script>alert('Data pasien dengan No. RM $no_rkm_medis tidak ditemukan!');</script>";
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
                    tgl_permohonan = NOW(),
                    status = 'Submitted'
                    WHERE no_rkm_medis = '$no_rkm_medis_safe'";
                
                $saved = eksekusiQuery($update_query);
                $action_type = "diperbarui";
            } else {
                // Insert data baru
                $insert_query = "INSERT INTO permohonan_vaksinasi 
                    (no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, jenis_vaksinasi, nama_travel, alamat_travel, tgl_permohonan, status) 
                    VALUES 
                    ('$no_rkm_medis_safe', '$no_paspor_safe', '$negara_tujuan_safe', " . 
                    ($tgl_berangkat_safe ? "'$tgl_berangkat_safe'" : "NULL") . 
                    ", '$jenis_vaksinasi_safe', '$nama_travel_safe', '$alamat_travel_safe', NOW(), 'Submitted')";
                
                $saved = eksekusiQuery($insert_query);
                $action_type = "disimpan";
            }
            
            if($saved) {
                // Jika berhasil simpan, tampilkan pesan dan buka cetak jika tombol simpan_cetak
                if(isset($simpan_cetak)) {
                    echo "<script>
                        window.open('cetak_permohonan.php?no_rkm_medis=$no_rkm_medis', '_blank');
                        alert('✅ Data berhasil $action_type dan formulir cetak telah dibuka!');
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
            
            // Reload data pasien setelah simpan untuk refresh form
            if($saved && !empty($no_rkm_medis)){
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

    // Jika ada no_rkm_medis dari GET parameter, load data pasien
    if(!empty($_GET['no_rkm_medis']) && empty($nm_pasien)){
        $no_rkm_medis_get = trim($_GET['no_rkm_medis']);
        $query = "SELECT no_rkm_medis, nm_pasien, jk, tgl_lahir, tmp_lahir, alamat, no_tlp, email, pekerjaan 
                 FROM pasien WHERE no_rkm_medis = '$no_rkm_medis_get'";
        $result = bukaquery($query);
        if($result && mysqli_num_rows($result) > 0){
            $rsquery = mysqli_fetch_array($result);
            $no_rkm_medis = $rsquery["no_rkm_medis"];
            $nm_pasien = $rsquery["nm_pasien"];
            $jk = $rsquery["jk"];
            $tgl_lahir = $rsquery["tgl_lahir"];
            $tmp_lahir = $rsquery["tmp_lahir"];
            $alamat = $rsquery["alamat"];
            $no_tlp = $rsquery["no_tlp"];
            $email = $rsquery["email"];
            $pekerjaan = $rsquery["pekerjaan"];
        }
    }


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Permohonan Vaksinasi - SIMKES Khanza</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/modern.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
    <div class="container">
        <!-- Navigation Breadcrumb -->
        <div class="breadcrumb fade-in">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
            <span>Formulir Permohonan Vaksinasi</span>
        </div>

        <!-- Progress Steps -->
        <div class="progress-steps fade-in">
            <div class="step active">
                <div class="step-number">1</div>
                <span>Permohonan</span>
            </div>
            <a href="index.php?act=Penapisan" class="step">
                <div class="step-number">2</div>
                <span>Penapisan</span>
            </a>
            <a href="index.php?act=Persetujuan" class="step">
                <div class="step-number">3</div>
                <span>Persetujuan</span>
            </a>
        </div>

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
                                                    <label>Nama Travel/Agen:</label>
                                                    <input type="text" name="nama_travel" class="form-control" 
                                                           value="<?php echo $nama_travel;?>" 
                                                           placeholder="Masukkan Nama Travel/Agen">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Alamat Travel/Agen:</label>
                                                    <textarea name="alamat_travel" class="form-control" rows="3" 
                                                              placeholder="Masukkan Alamat Travel/Agen"><?php echo $alamat_travel;?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <hr style="margin: 30px 0;">
                                                <div style="text-align: center;">
                                                    <button type="submit" name="simpan" class="btn btn-success" style="margin-right: 10px;">
                                                        <i class="fas fa-save"></i> Simpan & Cetak
                                                    </button>
                                                    <?php if(!empty($no_rkm_medis)): ?>
                                                    <button type="button" onclick="cetakPermohonan()" class="btn btn-info" style="margin-right: 10px;">
                                                        <i class="fas fa-print"></i> Cetak Saja
                                                    </button>
                                                    <?php endif; ?>
                                                    <?php if(!empty($no_rkm_medis) && isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis])): ?>
                                                    <a href="index.php?act=Persetujuan&no_rkm_medis=<?php echo $no_rkm_medis;?>" class="btn btn-primary">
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
        });
    }
});
</script>
</body>
</html>