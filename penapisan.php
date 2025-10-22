<?php
    session_start();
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

    // Data penapisan - 11 pertanyaan
    $pertanyaan = array(
        1 => "Apakah hari ini Anda merasa sakit (demam, batuk, pilek, sakit tenggorokan, mual, muntah, diare)?",
        2 => "Apakah Anda pernah mengalami reaksi alergi yang parah terhadap vaksin atau obat-obatan?",
        3 => "Apakah Anda mempunyai riwayat penyakit jantung, paru-paru, asma, ginjal, diabetes, anemia, atau penyakit lain yang memerlukan perawatan dokter?",
        4 => "Apakah Anda sedang mengonsumsi obat-obatan atau mendapat pengobatan yang dapat mempengaruhi sistem kekebalan tubuh?",
        5 => "Apakah Anda pernah mendapat transfusi darah, produk darah, atau imunoglobulin dalam 3 bulan terakhir?",
        6 => "Untuk wanita: Apakah Anda sedang hamil atau menyusui?",
        7 => "Apakah Anda pernah mendapat vaksin dalam 4 minggu terakhir?",
        8 => "Apakah Anda sedang sakit atau demam hari ini?",
        9 => "Apakah Anda memiliki riwayat kejang atau gangguan neurologis?",
        10 => "Apakah Anda pernah mengalami reaksi serius setelah vaksinasi sebelumnya?",
        11 => "Apakah Anda sedang dalam pengobatan steroid atau imunosupresan?"
    );

    $jawaban = array();
    $keterangan = array();
    for($i=1; $i<=11; $i++){
        $jawaban[$i] = trim(isset($_POST['jawaban_'.$i]))?trim($_POST['jawaban_'.$i]):"";
        $keterangan[$i] = trim(isset($_POST['keterangan_'.$i]))?trim($_POST['keterangan_'.$i]):"";
    }

    $diisi_oleh = trim(isset($_POST['diisi_oleh']))?trim($_POST['diisi_oleh']):"";
    $diverifikasi_oleh = trim(isset($_POST['diverifikasi_oleh']))?trim($_POST['diverifikasi_oleh']):"";
    $catatan_tambahan = trim(isset($_POST['catatan_tambahan']))?trim($_POST['catatan_tambahan']):"";

    // Pencarian pasien berdasarkan no rekam medis
    if(isset($cari) && !empty($no_rkm_medis)){
        $query = "SELECT * FROM pasien WHERE no_rkm_medis = '$no_rkm_medis'";
        $result = bukaquery($query);
        if($result && mysqli_num_rows($result) > 0){
            $rsquery = mysqli_fetch_array($result);
            $nm_pasien = $rsquery["nm_pasien"];
            $jk = $rsquery["jk"];
            $tgl_lahir = $rsquery["tgl_lahir"];
            $tmp_lahir = $rsquery["tmp_lahir"];
            $alamat = $rsquery["alamat"];
            $no_tlp = $rsquery["no_tlp"];
            
            // Hitung umur
            $today = new DateTime();
            $birthdate = new DateTime($tgl_lahir);
            $umur = $today->diff($birthdate)->y;
        } else {
            echo "<script>alert('Data pasien dengan No. RM $no_rkm_medis tidak ditemukan!');</script>";
        }
    }

    // Simpan data penapisan ke SESSION
    if(isset($simpan)){
        if(!empty($no_rkm_medis)){
            // Simpan ke session
            $_SESSION['penapisan_vaksinasi'][$no_rkm_medis] = array(
                'jawaban' => $jawaban,
                'keterangan' => $keterangan,
                'diisi_oleh' => $diisi_oleh,
                'diverifikasi_oleh' => $diverifikasi_oleh,
                'catatan_tambahan' => $catatan_tambahan,
                'created_at' => date('Y-m-d H:i:s')
            );
            
            // Tampilkan pesan sukses
            echo "<div style='background:#d4edda;color:#155724;padding:15px;margin:20px 0;border:1px solid #c3e6cb;border-radius:5px;'>
                <i class='fas fa-check-circle'></i> <strong>Data penapisan berhasil disimpan!</strong><br>
                No. Rekam Medis: $no_rkm_medis<br>
                Status: Penapisan Selesai - Proses Vaksinasi Lengkap!
            </div>";
                    'diisi_oleh' => $diisi_oleh,
                    'diverifikasi_oleh' => $diverifikasi_oleh,
                    'catatan_tambahan' => $catatan_tambahan,
                    'tgl_penapisan' => date('Y-m-d H:i:s')
                );
                
                echo "<script>
                    alert('✅ Data penapisan berhasil disimpan!');
                    alert('🎉 Seluruh proses pelayanan vaksinasi telah selesai!');
                </script>";
            } else {
                echo "<script>alert('❌ Gagal menyimpan data: " . mysqli_error($koneksi) . "');</script>";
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
                
                // Load data dari database
                $query_permohonan = "SELECT jenis_vaksinasi FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY id DESC LIMIT 1";
                $result_permohonan = bukaquery($query_permohonan);
                if($result_permohonan && mysqli_num_rows($result_permohonan) > 0){
                    $data_permohonan = mysqli_fetch_array($result_permohonan);
                    $jenis_vaksinasi = $data_permohonan['jenis_vaksinasi'];
                }
                
                $query_persetujuan = "SELECT dokter_operator FROM persetujuan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY id DESC LIMIT 1";
                $result_persetujuan = bukaquery($query_persetujuan);
                if($result_persetujuan && mysqli_num_rows($result_persetujuan) > 0){
                    $data_persetujuan = mysqli_fetch_array($result_persetujuan);
                    $dokter_operator = $data_persetujuan['dokter_operator'];
                }
            }
        }
    }
    
    // Simpan dan cetak - gabungan fitur simpan + cetak
    if(isset($simpan_cetak)){
        if(!empty($no_rkm_medis)){
            $_SESSION['penapisan_vaksinasi'][$no_rkm_medis] = array(
                'jawaban' => $jawaban,
                'keterangan' => $keterangan,
                'diisi_oleh' => $diisi_oleh,
                'diverifikasi_oleh' => $diverifikasi_oleh,
                'catatan_tambahan' => $catatan_tambahan,
                'tgl_penapisan' => date('Y-m-d H:i:s')
            );
            // Buka cetak di window baru tanpa auto-redirect
            echo "<script>
                alert('Data penapisan berhasil disimpan!');
                // Buka cetak di tab/window baru
                window.open('cetak_penapisan.php?no_rkm_medis=$no_rkm_medis', '_blank');
                // Pesan proses selesai
                setTimeout(function() {
                    alert('Seluruh proses pelayanan vaksinasi telah selesai!');
                }, 500);
            </script>";
        }
    }
    
    // Load data dari database jika ada
    if(!empty($no_rkm_medis)){
        $load_query = "SELECT * FROM penapisan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY id DESC LIMIT 1";
        $load_result = bukaquery($load_query);
        if($load_result && mysqli_num_rows($load_result) > 0){
            $data_db = mysqli_fetch_array($load_result);
            // Decode JSON arrays
            if(empty($jawaban[1]) && !empty($data_db['jawaban'])) {
                $jawaban = json_decode($data_db['jawaban'], true);
            }
            if(empty($keterangan[1]) && !empty($data_db['keterangan'])) {
                $keterangan = json_decode($data_db['keterangan'], true);
            }
            if(empty($diisi_oleh)) $diisi_oleh = $data_db['diisi_oleh'];
            if(empty($diverifikasi_oleh)) $diverifikasi_oleh = $data_db['diverifikasi_oleh'];
            if(empty($catatan_tambahan)) $catatan_tambahan = $data_db['catatan_tambahan'];
        }
    }
    
    // Load data dari session jika ada (backward compatibility)
    if(!empty($no_rkm_medis) && isset($_SESSION['penapisan_vaksinasi'][$no_rkm_medis])){
        $data = $_SESSION['penapisan_vaksinasi'][$no_rkm_medis];
        if(empty($jawaban[1])) $jawaban = $data['jawaban'];
        if(empty($keterangan[1])) $keterangan = $data['keterangan'];
        if(empty($diisi_oleh)) $diisi_oleh = $data['diisi_oleh'];
        if(empty($diverifikasi_oleh)) $diverifikasi_oleh = $data['diverifikasi_oleh'];
        if(empty($catatan_tambahan)) $catatan_tambahan = $data['catatan_tambahan'];
    }
    
    // Jika ada no_rkm_medis dari GET parameter, load semua data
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
        
        // Load nama dokter dari persetujuan
        if(isset($_SESSION['persetujuan_vaksinasi'][$no_rkm_medis_get])){
            $dokter_operator = $_SESSION['persetujuan_vaksinasi'][$no_rkm_medis_get]['dokter_operator'];
        }
    }

    // Cetak formulir
    if(isset($cetak) && !empty($no_rkm_medis)){
        echo "<script>window.open('cetak_penapisan.php?no_rkm_medis=$no_rkm_medis', '_blank');</script>";
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Tilik Penapisan - SIMKES Khanza</title>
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
            <span>Daftar Tilik Penapisan</span>
        </div>

        <!-- Progress Steps -->
        <div class="progress-steps fade-in">
            <a href="index.php?act=Permohonan" class="step completed">
                <div class="step-number">1</div>
                <span>Permohonan</span>
            </a>
            <div class="step active">
                <div class="step-number">2</div>
                <span>Penapisan</span>
            </div>
            <a href="index.php?act=Persetujuan" class="step">
                <div class="step-number">3</div>
                <span>Persetujuan</span>
            </a>
        </div>

        <div class="card fade-in">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <i class="fas fa-clipboard-check"></i> Daftar Tilik Penapisan Kontraindikasi untuk Vaksin Dewasa
                    <a href="index.php" class="btn btn-info" style="float: right; margin-top: -5px;">
                        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                    </a>
                </div>
                <div class="panel-body">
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
                        <!-- Data Pasien -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-success">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Data Pasien</h4>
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
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-condensed">
                                                    <tr>
                                                        <td width="120">No. RM</td>
                                                        <td>: <?php echo $no_rkm_medis;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>Tanggal Lahir</td>
                                                        <td>: <?php echo $tgl_lahir;?></td>
                                                    </tr>
                                                    <tr>
                                                        <td>No. Telepon</td>
                                                        <td>: <?php echo $no_tlp;?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Daftar Pertanyaan Penapisan -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-warning">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Daftar Pertanyaan Penapisan</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th width="5%">No</th>
                                                        <th width="50%">Pertanyaan</th>
                                                        <th width="10%">Ya</th>
                                                        <th width="10%">Tidak</th>
                                                        <th width="10%">Tidak Tahu</th>
                                                        <th width="15%">Keterangan</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($pertanyaan as $no => $tanya): ?>
                                                    <tr>
                                                        <td class="text-center"><?php echo $no;?></td>
                                                        <td><?php echo $tanya;?></td>
                                                        <td class="text-center">
                                                            <input type="radio" name="jawaban_<?php echo $no;?>" value="Ya" 
                                                                   <?php echo ($jawaban[$no]=="Ya")?"checked":"";?>>
                                                        </td>
                                                        <td class="text-center">
                                                            <input type="radio" name="jawaban_<?php echo $no;?>" value="Tidak" 
                                                                   <?php echo ($jawaban[$no]=="Tidak")?"checked":"";?>>
                                                        </td>
                                                        <td class="text-center">
                                                            <input type="radio" name="jawaban_<?php echo $no;?>" value="Tidak Tahu" 
                                                                   <?php echo ($jawaban[$no]=="Tidak Tahu")?"checked":"";?>>
                                                        </td>
                                                        <td>
                                                            <input type="text" name="keterangan_<?php echo $no;?>" 
                                                                   class="form-control input-sm" 
                                                                   value="<?php echo $keterangan[$no];?>" 
                                                                   placeholder="Keterangan">
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Administrasi dan Catatan -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h4 class="panel-title">Administrasi dan Catatan</h4>
                                    </div>
                                    <div class="panel-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Diisi oleh (Petugas):</label>
                                                    <input type="text" name="diisi_oleh" class="form-control" 
                                                           value="<?php echo $diisi_oleh;?>" 
                                                           placeholder="Nama Petugas yang mengisi">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Diverifikasi oleh (Dokter):</label>
                                                    <input type="text" name="diverifikasi_oleh" class="form-control" 
                                                           value="<?php echo $diverifikasi_oleh;?>" 
                                                           placeholder="Nama Dokter yang memverifikasi">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    <label>Catatan Tambahan:</label>
                                                    <textarea name="catatan_tambahan" class="form-control" rows="3" 
                                                              placeholder="Catatan tambahan dari petugas/dokter"><?php echo $catatan_tambahan;?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <hr style="margin: 30px 0;">
                                                <div style="text-align: center;">
                                                    <a href="index.php?act=Persetujuan&no_rkm_medis=<?php echo $no_rkm_medis;?>" class="btn btn-info" style="margin-right: 10px;">
                                                        <i class="fas fa-arrow-left"></i> Kembali ke Persetujuan
                                                    </a>
                                                    <button type="submit" name="simpan" class="btn btn-success" style="margin-right: 10px;">
                                                        <i class="fas fa-save"></i> Simpan & Cetak
                                                    </button>
                                                    <?php if(!empty($no_rkm_medis)): ?>
                                                    <button type="button" onclick="cetakPenapisan()" class="btn btn-info" style="margin-right: 10px;">
                                                        <i class="fas fa-print"></i> Cetak Saja
                                                    </button>
                                                    <?php endif; ?>
                                                    <?php if(!empty($no_rkm_medis) && isset($_SESSION['penapisan_vaksinasi'][$no_rkm_medis])): ?>
                                                    <a href="index.php" class="btn btn-primary">
                                                        <i class="fas fa-check"></i> Selesai ke Dashboard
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
</body>
</html>

<script>
// Validasi sebelum simpan
function validasiForm(){
    var kosong = false;
    for(var i=1; i<=11; i++){
        var radio = document.getElementsByName('jawaban_'+i);
        var checked = false;
        for(var j=0; j<radio.length; j++){
            if(radio[j].checked){
                checked = true;
                break;
            }
        }
        if(!checked){
            kosong = true;
            break;
        }
    }
    
    if(kosong){
        alert('Mohon jawab semua pertanyaan penapisan!');
        return false;
    }
    return true;
}

// Fungsi cetak penapisan
function cetakPenapisan() {
    const no_rkm_medis = document.querySelector('input[name="no_rkm_medis"]').value;
    if(!no_rkm_medis) {
        alert('No. Rekam Medis tidak ditemukan!');
        return;
    }
    // Buka popup cetak
    window.open('cetak_penapisan.php?no_rkm_medis=' + no_rkm_medis, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');
}

// Validasi dan loading state untuk tombol simpan
window.onload = function() {
    const formPenapisan = document.getElementById('formPenapisan');
    const btnSimpan = document.querySelector('button[name="simpan"]');
    
    if(btnSimpan && formPenapisan) {
        btnSimpan.onclick = function(e) {
            e.preventDefault(); // Prevent default
            console.log('Button simpan & cetak penapisan diklik');
            
            if(!validasiForm()){
                alert('⚠️ Mohon lengkapi semua pertanyaan penapisan!');
                return false;
            }
            
            // Get no_rkm_medis
            const no_rkm_medis = document.querySelector('input[name="no_rkm_medis"]').value;
            
            // Loading state
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            this.disabled = true;
            
            // Submit via AJAX
            const formData = new FormData(formPenapisan);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                console.log('Penapisan form submitted successfully');
                
                // Reset button
                this.innerHTML = '<i class="fas fa-save"></i> Simpan & Cetak';
                this.disabled = false;
                
                // Check if data saved successfully
                if(data.includes('berhasil disimpan') || data.includes('Data penapisan berhasil') || data.includes('Selesai')) {
                    alert('✅ Data penapisan berhasil disimpan!\n🎉 Proses pelayanan vaksinasi telah selesai!');
                    
                    // Auto-open print window
                    window.open('cetak_penapisan.php?no_rkm_medis=' + no_rkm_medis, '_blank', 
                               'width=900,height=700,scrollbars=yes,resizable=yes');
                    
                    // Redirect to dashboard after successful completion
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 2000);
                } else {
                    alert('❌ Gagal menyimpan data. Silakan coba lagi.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Terjadi kesalahan. Silakan coba lagi.');
                this.innerHTML = '<i class="fas fa-save"></i> Simpan & Cetak';
                this.disabled = false;
            });
        };
    }
};
</script>