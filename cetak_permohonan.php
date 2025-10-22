<?php
    session_start();
    include_once "conf/command.php";
    include_once "conf/conf.php";
    include_once "db_helper.php";
    $no_rkm_medis = trim(isset($_GET['no_rkm_medis']))?trim($_GET['no_rkm_medis']):NULL;

    // Ambil data pasien
    $query_pasien = "SELECT * FROM pasien WHERE no_rkm_medis = '$no_rkm_medis'";
    $result_pasien = bukaquery($query_pasien);
    $pasien = mysqli_fetch_array($result_pasien);

    // Ambil data permohonan vaksinasi dari DATABASE (prioritas utama)
    $permohonan = null;
    $query_permohonan = "SELECT * FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY tgl_permohonan DESC LIMIT 1";
    $result_permohonan = bukaquery($query_permohonan);
    
    // Debug: log query dan hasil
    error_log("Cetak Permohonan - Query: $query_permohonan");
    
    if($result_permohonan) {
        $num_rows = mysqli_num_rows($result_permohonan);
        error_log("Cetak Permohonan - Rows found: $num_rows");
        
        if($num_rows > 0) {
            $permohonan = mysqli_fetch_array($result_permohonan);
            error_log("Cetak Permohonan - Data found: " . json_encode($permohonan));
        }
    } else {
        error_log("Cetak Permohonan - Query failed: " . mysqli_error($koneksi));
    }
    
    // Jika tidak ada di database, coba dari SESSION sebagai fallback
    if(!$permohonan && isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis])) {
        $permohonan = $_SESSION['permohonan_vaksinasi'][$no_rkm_medis];
        error_log("Cetak Permohonan - Using session data");
    }
    
    // Jika masih tidak ada, coba query yang lebih sederhana
    if(!$permohonan) {
        $simple_query = "SELECT * FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis'";
        $simple_result = bukaquery($simple_query);
        if($simple_result && mysqli_num_rows($simple_result) > 0) {
            $permohonan = mysqli_fetch_array($simple_result);
            error_log("Cetak Permohonan - Found with simple query");
        }
    }

    if(!$pasien){
        echo "<script>alert('Data pasien tidak ditemukan! No. RM: $no_rkm_medis'); 
              if(confirm('Apakah ingin kembali ke halaman utama?')) {
                  window.opener.location.href = 'index.php';
              }
              window.close();
              </script>";
        exit;
    }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Formulir Permohonan Vaksinasi</title>
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 0.5cm;
            }
            .no-print {
                display: none !important;
            }
            .header img {
                max-width: 80px !important;
                height: auto !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.2;
            margin: 0;
            padding: 10px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 1px solid #000;
            padding-bottom: 8px;
        }
        
        .header h2 {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
        }
        
        .header p {
            margin: 2px 0;
            font-size: 8pt;
        }
        
        .title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            margin: 10px 0;
            text-decoration: underline;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        
        .data-table td {
            padding: 3px;
            border: 1px solid #000;
            vertical-align: top;
            font-size: 8pt;
        }
        
        .info-table td {
            padding: 2px 5px;
            border: none;
            vertical-align: top;
            font-size: 8pt;
        }
        
        .info-table td:first-child {
            width: 120px;
        }
        
        .signature-section {
            margin-top: 20px;
        }
        
        .signature-box {
            border: 1px solid #000;
            height: 80px;
            text-align: center;
            vertical-align: bottom;
            padding: 10px;
        }
        
        .clause {
            margin: 20px 0;
            text-align: justify;
            font-size: 10pt;
            line-height: 1.4;
        }
        
        .footer {
            margin-top: 30px;
            text-align: right;
        }
    </style>
</head>
<body onload="window.print();">
    <div class="no-print" style="margin-bottom: 20px; padding: 10px; background: #f8f9fa; border: 1px solid #dee2e6;">
        <?php if($permohonan): ?>
            <button onclick="window.print();" style="background: #007bff; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px;">
                📄 Cetak
            </button>
            <button onclick="window.close();" style="background: #6c757d; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;">
                ✖️ Tutup
            </button>
        <?php else: ?>
            <div style="text-align: center; color: #721c24;">
                <strong>⚠️ Data permohonan belum tersedia</strong><br>
                <button onclick="window.location.href='form_cepat_permohonan.php?no_rkm_medis=<?php echo $no_rkm_medis; ?>';" 
                        style="background: #28a745; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; margin: 10px 5px;">
                    ⚡ Form Cepat
                </button>
                <button onclick="window.opener.location.href='index.php?act=Permohonan&no_rkm_medis=<?php echo $no_rkm_medis; ?>'; window.close();" 
                        style="background: #007bff; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; margin: 10px 5px;">
                    📝 Form Lengkap
                </button>
                <button onclick="window.close();" 
                        style="background: #6c757d; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; margin: 10px 5px;">
                    ✖️ Tutup
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="header">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 120px; vertical-align: top; border: none;">
                    <img src="/webapps/pelayanan_vaksinasi/assets/images/logoPT.png" alt="Logo PT" style="width: 100px; height: auto;">
                </td>
                <td style="text-align: center; vertical-align: middle; border: none;">
                    <h2 style="margin: 0;">KLINIK ASY – SYIFA</h2>
                    <p style="margin: 3px 0;">Jl. Raya Kejayan No. 123, Pasuruan, Jawa Timur</p>
                    <p style="margin: 3px 0;">Telp: (0343) 123456 - Email: info@klinikasysyifa.com</p>
                </td>
                <td style="width: 120px; text-align: right; vertical-align: top; border: none;">
                    <img src="/webapps/pelayanan_vaksinasi/assets/images/logoklinik.png" alt="Logo Klinik" style="width: 100px; height: auto;">
                </td>
            </tr>
        </table>
    </div>

    <div class="title">Formulir Permohonan Vaksinasi</div>

    <p style="margin: 15px 0; font-size: 9pt; line-height: 1.3;">
        <strong>Saya yang bertanda tangan di bawah ini:</strong>
    </p>

    <table style="width: 100%; border: none; font-size: 8pt; line-height: 1.4;">
        <tr>
            <td style="width: 150px; padding: 3px 0; border: none;">Nama</td>
            <td style="width: 10px; border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo strtoupper($pasien['nm_pasien']);?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Nomor Paspor</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $permohonan ? $permohonan['no_paspor'] : '........................................................';?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Tempat Tanggal Lahir</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $pasien['tmp_lahir'].", ".date('d-m-Y', strtotime($pasien['tgl_lahir']));?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Jenis Kelamin</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo ($pasien['jk']=='L')?'Laki-laki':'Perempuan';?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Pekerjaan</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $pasien['pekerjaan'];?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Alamat</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $pasien['alamat'];?>
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding: 3px 0; border: none; height: 10px;"></td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">No. Telp</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $pasien['no_tlp'];?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Email</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $pasien['email'];?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Negara Tujuan</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $permohonan ? $permohonan['negara_tujuan'] : '........................................................';?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Tanggal Berangkat</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php 
                if($permohonan && !empty($permohonan['tgl_berangkat']) && $permohonan['tgl_berangkat'] != '0000-00-00') {
                    echo date('d-m-Y', strtotime($permohonan['tgl_berangkat']));
                } else {
                    echo '........................................................';
                }
                ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Jenis Vaksinasi</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php 
                if($permohonan && !empty($permohonan['jenis_vaksinasi'])) {
                    echo '<strong>' . $permohonan['jenis_vaksinasi'] . '</strong>';
                } else {
                    echo '........................................................';
                }
                ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 3px 0; border: none;">Nama Travel/Agen</td>
            <td style="border: none;">:</td>
            <td style="border-bottom: 1px dotted #000; padding: 3px 5px; border-top: none; border-left: none; border-right: none;">
                <?php echo $permohonan ? $permohonan['nama_travel'] : '........................................................';?>
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding: 3px 0; border: none; height: 20px;"></td>
        </tr>
    </table>

    <p style="margin: 10px 0; font-size: 8pt; line-height: 1.3; text-align: justify;">
        Dengan ini saya memohon kepada Klinik Asy-Syifa' agar dapat memberikan vaksinasi yang sesuai dengan negara tujuan kepada saya.
    </p>

    <p style="margin: 8px 0; font-size: 8pt; line-height: 1.3; text-align: justify;">
        Dengan ini saya juga menyatakan bahwa semua informasi yang berhubungan dengan permohonan vaksinasi ini telah saya ketahui, termasuk efek sampingnya atau Kejadian Ikutan Pasca Vaksinasi.
    </p>

    <p style="margin: 8px 0; font-size: 8pt; line-height: 1.3;">
        Demikianlah permohonan ini dibuat agar dapat dipergunakan sebagaimana mestinya.
    </p>

    <!-- Ringkasan data permohonan untuk verifikasi -->
    <?php if($permohonan): ?>
    <table style="width: 100%; border: 1px solid #000; font-size: 8pt; margin: 15px 0;">
        <tr style="background: #f5f5f5;">
            <td colspan="2" style="padding: 8px; border-bottom: 1px solid #000; text-align: center; font-weight: bold;">
                RINGKASAN PERMOHONAN VAKSINASI
            </td>
        </tr>
        <tr>
            <td style="padding: 5px; border-right: 1px solid #000; width: 40%; font-weight: bold;">Negara Tujuan</td>
            <td style="padding: 5px;"><?php echo $permohonan['negara_tujuan'];?></td>
        </tr>
        <tr>
            <td style="padding: 5px; border-right: 1px solid #000; border-top: 1px solid #000; font-weight: bold;">Tanggal Berangkat</td>
            <td style="padding: 5px; border-top: 1px solid #000;">
                <?php echo ($permohonan['tgl_berangkat'] && $permohonan['tgl_berangkat']!='0000-00-00') 
                    ? date('d-m-Y', strtotime($permohonan['tgl_berangkat'])) 
                    : 'Belum ditentukan';?>
            </td>
        </tr>
        <tr>
            <td style="padding: 5px; border-right: 1px solid #000; border-top: 1px solid #000; font-weight: bold;">Jenis Vaksinasi</td>
            <td style="padding: 5px; border-top: 1px solid #000; font-weight: bold; color: #d9534f;">
                <?php echo $permohonan['jenis_vaksinasi'];?>
            </td>
        </tr>
        <tr>
            <td style="padding: 5px; border-right: 1px solid #000; border-top: 1px solid #000; font-weight: bold;">Travel/Agen</td>
            <td style="padding: 5px; border-top: 1px solid #000;"><?php echo $permohonan['nama_travel'];?></td>
        </tr>
        <?php if(!empty($permohonan['alamat_travel'])): ?>
        <tr>
            <td style="padding: 5px; border-right: 1px solid #000; border-top: 1px solid #000; font-weight: bold;">Alamat Travel</td>
            <td style="padding: 5px; border-top: 1px solid #000;"><?php echo $permohonan['alamat_travel'];?></td>
        </tr>
        <?php endif; ?>
    </table>
    <?php else: ?>
    <div style="background: #f8d7da; padding: 20px; margin: 15px 0; border: 2px solid #f5c6cb; border-radius: 8px; text-align: center; font-size: 9pt; color: #721c24;">
        <h3 style="margin: 0 0 15px 0; color: #721c24;">⚠️ DATA PERMOHONAN TIDAK DITEMUKAN</h3>
        
        <table style="width: 100%; max-width: 500px; margin: 15px auto; border: none; text-align: left;">
            <tr>
                <td style="padding: 5px; border: none; font-weight: bold;">No. Rekam Medis:</td>
                <td style="padding: 5px; border: none;"><?php echo $no_rkm_medis; ?></td>
            </tr>
            <tr>
                <td style="padding: 5px; border: none; font-weight: bold;">Nama Pasien:</td>
                <td style="padding: 5px; border: none;"><?php echo isset($pasien) ? $pasien['nm_pasien'] : 'Tidak ditemukan'; ?></td>
            </tr>
        </table>
        
        <div style="background: white; padding: 15px; margin: 15px 0; border-radius: 5px;">
            <p style="margin: 0 0 10px 0; font-weight: bold;">Silakan pilih salah satu opsi:</p>
            <div style="margin: 10px 0;">
                <a href="form_cepat_permohonan.php?no_rkm_medis=<?php echo $no_rkm_medis; ?>" 
                   style="display: inline-block; background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;">
                    ⚡ Form Input Cepat
                </a>
                <a href="index.php?act=Permohonan&no_rkm_medis=<?php echo $no_rkm_medis; ?>" 
                   style="display: inline-block; background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;">
                    📋 Form Lengkap
                </a>
            </div>
        </div>
    </div>
    
    <!-- Debug info (akan dihapus di production) -->
    <div style="background: #e2e3e5; padding: 10px; margin: 10px 0; border: 1px solid #d6d8db; font-size: 8pt;">
        <strong>Debug Info:</strong><br>
        Query: SELECT * FROM permohonan_vaksinasi WHERE no_rkm_medis = '<?php echo $no_rkm_medis; ?>'<br>
        <?php
        $debug_query = "SELECT COUNT(*) as total FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis'";
        $debug_result = bukaquery($debug_query);
        if($debug_result) {
            $debug_row = mysqli_fetch_array($debug_result);
            echo "Jumlah data ditemukan: " . $debug_row['total'] . "<br>";
        }
        
        $debug_all = "SELECT COUNT(*) as total FROM permohonan_vaksinasi";
        $debug_all_result = bukaquery($debug_all);
        if($debug_all_result) {
            $debug_all_row = mysqli_fetch_array($debug_all_result);
            echo "Total semua data permohonan: " . $debug_all_row['total'] . "<br>";
        }
        ?>
    </div>
    <?php endif; ?>

    <table style="width: 100%; margin-top: 30px; border: none;">
        <tr>
            <td style="width: 60%; border: none; vertical-align: top;"></td>
            <td style="width: 40%; border: none; text-align: center; vertical-align: top;">
                <p style="margin: 0 0 5px 0; font-size: 8pt;">Pasuruan, <?php echo date('d-m-Y'); ?></p>
                <p style="margin: 0 0 60px 0; font-size: 8pt;">Pemohon</p>
                <p style="margin: 0; font-size: 8pt; border-top: 1px solid #000; padding-top: 5px;">
                    ( <span style="display: inline-block; width: 120px; text-align: center;"></span> )
                </p>
            </td>
        </tr>
    </table>
</body>
</html>