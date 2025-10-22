<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Input Cepat - Permohonan Vaksinasi</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        input, select, textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        .required {
            color: red;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .info-box {
            background: #e7f3ff;
            padding: 15px;
            border-left: 4px solid #007bff;
            margin-bottom: 20px;
        }
        .success-box {
            background: #d4edda;
            padding: 15px;
            border-left: 4px solid #28a745;
            margin-bottom: 20px;
            display: none;
        }
        .error-box {
            background: #f8d7da;
            padding: 15px;
            border-left: 4px solid #dc3545;
            margin-bottom: 20px;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>📝 Form Input Cepat - Permohonan Vaksinasi</h2>
        
        <?php
        session_start();
        include_once "conf/command.php";
        include_once "conf/conf.php";
        include_once "db_helper.php";
        
        $no_rkm_medis = isset($_GET['no_rkm_medis']) ? trim($_GET['no_rkm_medis']) : '';
        
        // Cek data pasien
        if(!empty($no_rkm_medis)) {
            $query_pasien = "SELECT * FROM pasien WHERE no_rkm_medis = '$no_rkm_medis'";
            $result_pasien = bukaquery($query_pasien);
            $pasien = mysqli_fetch_array($result_pasien);
        }
        
        // Proses form submit
        if(isset($_POST['simpan'])) {
            $no_rkm_medis = cleanInput($_POST['no_rkm_medis']);
            $no_paspor = cleanInput($_POST['no_paspor']);
            $negara_tujuan = cleanInput($_POST['negara_tujuan']);
            $tgl_berangkat = !empty($_POST['tgl_berangkat']) ? cleanInput($_POST['tgl_berangkat']) : NULL;
            // Handle multiple jenis vaksinasi
            $jenis_vaksinasi = "";
            if(isset($_POST['jenis_vaksinasi']) && is_array($_POST['jenis_vaksinasi'])){
                $jenis_vaksinasi = implode(', ', $_POST['jenis_vaksinasi']);
            }
            $nama_travel = cleanInput($_POST['nama_travel']);
            $alamat_travel = cleanInput($_POST['alamat_travel']);
            
            $insert_query = "INSERT INTO permohonan_vaksinasi 
                (no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, jenis_vaksinasi, nama_travel, alamat_travel, tgl_permohonan, status) 
                VALUES 
                ('$no_rkm_medis', '$no_paspor', '$negara_tujuan', " . 
                ($tgl_berangkat ? "'$tgl_berangkat'" : "NULL") . 
                ", '$jenis_vaksinasi', '$nama_travel', '$alamat_travel', NOW(), 'Submitted')";
            
            $result = eksekusiQuery($insert_query);
            
            if($result) {
                echo "<div class='success-box' style='display:block;'>";
                echo "<strong>✅ Sukses!</strong> Data permohonan vaksinasi berhasil disimpan!<br>";
                echo "<a href='cetak_permohonan.php?no_rkm_medis=$no_rkm_medis' target='_blank'>📄 Cetak Formulir</a> | ";
                echo "<a href='?no_rkm_medis=$no_rkm_medis'>➕ Input Lagi</a> | ";
                echo "<a href='index.php?act=Permohonan&no_rkm_medis=$no_rkm_medis'>🏠 Ke Form Utama</a>";
                echo "</div>";
            } else {
                echo "<div class='error-box' style='display:block;'>";
                echo "<strong>❌ Error!</strong> Gagal menyimpan data: " . mysqli_error($koneksi);
                echo "</div>";
            }
        }
        ?>
        
        <?php if(isset($pasien) && $pasien): ?>
        <div class="info-box">
            <strong>Data Pasien:</strong><br>
            <strong>No. RM:</strong> <?php echo $pasien['no_rkm_medis']; ?><br>
            <strong>Nama:</strong> <?php echo $pasien['nm_pasien']; ?><br>
            <strong>Jenis Kelamin:</strong> <?php echo $pasien['jk'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?><br>
            <strong>Alamat:</strong> <?php echo $pasien['alamat']; ?>
        </div>
        
        <form method="POST" action="">
            <input type="hidden" name="no_rkm_medis" value="<?php echo $pasien['no_rkm_medis']; ?>">
            
            <div class="form-group">
                <label>No. Paspor <span class="required">*</span></label>
                <input type="text" name="no_paspor" required placeholder="Contoh: P123456789">
            </div>
            
            <div class="form-group">
                <label>Negara Tujuan</label>
                <input type="text" name="negara_tujuan" placeholder="Contoh: Arab Saudi">
            </div>
            
            <div class="form-group">
                <label>Tanggal Berangkat</label>
                <input type="date" name="tgl_berangkat">
            </div>
            
            <div class="form-group">
                <label>Jenis Vaksinasi <span class="required">*</span> <small>(Bisa pilih lebih dari 1)</small></label>
                <div style="border: 1px solid #ddd; padding: 10px; border-radius: 4px; background: #f9f9f9;">
                    <label style="font-weight: normal; display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="Meningitis"> Meningitis
                    </label>
                    <label style="font-weight: normal; display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="Polio"> Polio
                    </label>
                    <label style="font-weight: normal; display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="Yellow Fever"> Yellow Fever
                    </label>
                    <label style="font-weight: normal; display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="Hepatitis A"> Hepatitis A
                    </label>
                    <label style="font-weight: normal; display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="Hepatitis B"> Hepatitis B
                    </label>
                    <label style="font-weight: normal; display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="Typhoid"> Typhoid
                    </label>
                    <label style="font-weight: normal; display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="Influenza"> Influenza
                    </label>
                    <label style="font-weight: normal; display: block; margin-bottom: 0;">
                        <input type="checkbox" name="jenis_vaksinasi[]" value="COVID-19"> COVID-19
                    </label>
                </div>
            </div>
            
            <div class="form-group">
                <label>Nama Travel/Agen</label>
                <input type="text" name="nama_travel" placeholder="Contoh: Travel Haji Makmur">
            </div>
            
            <div class="form-group">
                <label>Alamat Travel/Agen</label>
                <textarea name="alamat_travel" placeholder="Alamat lengkap travel/agen"></textarea>
            </div>
            
            <div class="form-group">
                <button type="submit" name="simpan" class="btn btn-success">💾 Simpan Data</button>
                <button type="button" onclick="window.location.href='index.php?act=Permohonan&no_rkm_medis=<?php echo $pasien['no_rkm_medis']; ?>'" class="btn btn-primary">📋 Ke Form Lengkap</button>
                <button type="button" onclick="window.location.href='index.php'" class="btn btn-secondary">🏠 Dashboard</button>
            </div>
        </form>
        
        <?php else: ?>
        <div class="error-box" style="display:block;">
            <strong>⚠️ Data pasien tidak ditemukan!</strong><br>
            Silakan masukkan No. Rekam Medis yang valid.
        </div>
        
        <form method="GET" action="">
            <div class="form-group">
                <label>No. Rekam Medis <span class="required">*</span></label>
                <input type="text" name="no_rkm_medis" value="<?php echo $no_rkm_medis; ?>" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">🔍 Cari Pasien</button>
            </div>
        </form>
        <?php endif; ?>
        
    </div>
</body>
</html>