    <?php
    session_start();
    include_once "conf/command.php";
    include_once "conf/conf.php";
    include_once "db_helper.php";
    include_once "date_helper.php"; // Include helper tanggal
    $no_rkm_medis = trim(isset($_GET['no_rkm_medis']))?trim($_GET['no_rkm_medis']):NULL;

    // Ambil data pasien dari database Khanza
    $pasien = getPasien($no_rkm_medis);

    // Ambil data persetujuan dari SESSION (prioritas utama)
    $persetujuan = isset($_SESSION['persetujuan_vaksinasi'][$no_rkm_medis]) ? $_SESSION['persetujuan_vaksinasi'][$no_rkm_medis] : null;

    // Ambil data permohonan dari SESSION atau DATABASE
    $permohonan = isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis]) ? $_SESSION['permohonan_vaksinasi'][$no_rkm_medis] : null;
    
    // Jika tidak ada di session, ambil dari database
    if(!$permohonan){
        $query_permohonan = "SELECT * FROM permohonan_vaksinasi WHERE no_rkm_medis = '$no_rkm_medis' ORDER BY id DESC LIMIT 1";
        $result_permohonan = bukaquery($query_permohonan);
        if($result_permohonan && mysqli_num_rows($result_permohonan) > 0){
            $permohonan = mysqli_fetch_array($result_permohonan);
        }
    }

    if(!$pasien){
        echo "<script>alert('Data pasien tidak ditemukan!'); window.close();</script>";
        exit;
    }

    // Hitung umur
    $today = new DateTime();
    $birthdate = new DateTime($pasien['tgl_lahir']);
    $umur = $today->diff($birthdate)->y;
    
    $jenis_vaksinasi = ($permohonan && isset($permohonan['jenis_vaksinasi'])) ? $permohonan['jenis_vaksinasi'] : '';
    $no_paspor_permohonan = ($permohonan && isset($permohonan['no_paspor'])) ? $permohonan['no_paspor'] : '';
    
    // Ambil nama dokter dari database Khanza
    $nm_dokter = '';
    $nm_saksi_klinik = '';
    if($persetujuan && isset($persetujuan['kd_dokter']) && !empty($persetujuan['kd_dokter'])){
        $kd_dokter = $persetujuan['kd_dokter'];
        $query_dokter = "SELECT nm_dokter FROM dokter WHERE kd_dokter = '$kd_dokter'";
        $result_dokter = bukaquery_khanza($query_dokter);
        if($result_dokter && mysqli_num_rows($result_dokter) > 0){
            $data_dokter = mysqli_fetch_array($result_dokter);
            $nm_dokter = $data_dokter['nm_dokter'];
        }
    }
    
    // Ambil nama saksi klinik dari field saksi_klinik (sudah berisi nama petugas)
    if($persetujuan && isset($persetujuan['saksi_klinik']) && !empty($persetujuan['saksi_klinik'])){
        $nm_saksi_klinik = $persetujuan['saksi_klinik'];
    }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Formulir Persetujuan/Izin Tindakan Vaksinasi</title>
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 1cm;
            }
            .no-print {
                display: none !important;
            }
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.3;
            margin: 0;
            padding: 15px;
        }
        
        .title {
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .title h3 {
            margin: 3px 0;
            font-size: 11pt;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .info-row td {
            padding: 3px 0;
            border: none;
        }
        
        .info-row td:first-child {
            width: 150px;
        }
        
        .info-row td:nth-child(2) {
            width: 20px;
            text-align: center;
        }
        
        .dotted {
            border-bottom: 1px dotted #000;
            min-height: 18px;
            display: inline-block;
            width: 100%;
        }
        
        .section-title {
            text-align: center;
            font-weight: bold;
            margin: 15px 0 10px 0;
            text-decoration: underline;
        }
        
        .text-content {
            text-align: justify;
            margin: 10px 0;
            line-height: 1.5;
        }
        
        .signature-table {
            margin-top: 30px;
            width: 100%;
        }
        
        .signature-table td {
            text-align: center;
            vertical-align: bottom;
            padding: 10px;
        }
        
        .signature-box {
            min-height: 60px;
            border-bottom: 1px solid #000;
            margin-bottom: 5px;
        }
        
        .note {
            font-size: 8pt;
            margin-top: 20px;
            font-style: italic;
        }
    </style>
</head>
<body onload="window.print();">
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print();" style="padding:5px 15px;">Cetak</button>
        <button onclick="window.close();" style="padding:5px 15px;">Tutup</button>
    </div>

    <div class="title">
        <h3>FORMULIR</h3>
        <h3>PERSETUJUAN / IZIN* TINDAKAN VAKSINASI</h3>
    </div>

    <p style="margin: 10px 0; font-size: 9pt;">Saya yang bertanda tangan di bawah ini :</p>
    
    <table>
        <tr class="info-row">
            <td>Nama</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $persetujuan ? $persetujuan['nama_pembuat'] : ''; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Alamat</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $persetujuan ? $persetujuan['alamat_pembuat'] : ''; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>No. Telp</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $persetujuan ? $persetujuan['no_tlp_pembuat'] : ''; ?></span></td>
        </tr>
        <tr class="info-row">
            <td colspan="3" style="padding-top: 8px;">Dengan ini menyatakan dengan sesungguhnya telah memberikan.</td>
        </tr>
    </table>

    <div class="section-title">PERSETUJUAN / IZIN*</div>

    <p style="margin: 5px 0; font-size: 14px;">
        <strong>Pilihan Tindakan:</strong><br>
        <?php 
        $pilihan_tindakan = isset($persetujuan['pilihan_tindakan']) ? $persetujuan['pilihan_tindakan'] : [];
        $is_persetujuan_checked = is_array($pilihan_tindakan) && in_array('Persetujuan', $pilihan_tindakan);
        $is_izin_checked = is_array($pilihan_tindakan) && in_array('Izin', $pilihan_tindakan);
        ?>
        <span style="<?php echo !$is_persetujuan_checked ? 'text-decoration: line-through double;' : ''; ?>">☐ Persetujuan (dewasa/umur ≥ 18 tahun)</span><br>
        <span style="<?php echo !$is_izin_checked ? 'text-decoration: line-through double;' : ''; ?>">☐ Izin (anak-anak/umur &lt; 18 tahun)</span>
    </p>

    <p style="margin: 5px 0;">Untuk diberikan vaksinasi <span class="dotted" style="width: 400px; display: inline-block;"><strong><?php echo !empty($jenis_vaksinasi) ? $jenis_vaksinasi : ''; ?></strong></span></p>

    <p style="margin: 10px 0;">Terhadap diri saya sendiri / suami / istri / anak / ayah / ibu * saya :</p>

    <table>
        <tr class="info-row">
            <td>Nama</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $pasien['nm_pasien']; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Umur</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $umur . ' tahun'; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>NIK</td>
            <td>:</td>
            <td><span class="dotted"><?php echo isset($pasien['nik']) ? $pasien['nik'] : ''; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Nomor Paspor</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $no_paspor_permohonan; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Tempat Tanggal Lahir</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $pasien['tmp_lahir'] . ', ' . date('d-m-Y', strtotime($pasien['tgl_lahir'])); ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Jenis Kelamin</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $pasien['jk'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Jenis Vaksin</td>
            <td>:</td>
            <td><span class="dotted"><?php echo !empty($jenis_vaksinasi) ? $jenis_vaksinasi : ''; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Alamat</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $pasien['alamat']; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>No Telp</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $pasien['no_tlp']; ?></span></td>
        </tr>
        <tr class="info-row">
            <td>Email</td>
            <td>:</td>
            <td><span class="dotted"><?php echo $pasien['email']; ?></span></td>
        </tr>
    </table>

    <div class="text-content">
        Yang telah saya / kami perjunyai tindakan vaksin tersebut di atas, serta resiko yang dapat di timbulkan (Kejadian Ikutan Pasca Vaksinasi). Demikian pernyataan persetujuan/izin* ini saya buat dengan penuh kesadaran dan tanpa paksaan.
    </div>

    <table class="signature-table">
        <tr>
            <td style="width: 50%;">
                <div>Dokter / Operator</div>
                <div class="signature-box"></div>
                <div>(<?php echo !empty($nm_dokter) ? $nm_dokter : ($persetujuan ? $persetujuan['dokter_operator'] : str_repeat('&nbsp;', 30)); ?>)</div>
            </td>
            <td style="width: 50%;">
                <div>Pasuruan, <?php echo formatTanggalIndonesia(); ?></div>
                <div style="margin-top: 5px;">Pemohon</div>
                <div class="signature-box"></div>
                <div>(<?php 
                    // Gunakan nama dari Data Pembuat Pernyataan
                    if($persetujuan && isset($persetujuan['hubungan']) && $persetujuan['hubungan'] == 'Diri sendiri') {
                        // Jika hubungan adalah "Diri sendiri", tampilkan nama pasien
                        echo $pasien['nm_pasien'];
                    } elseif($persetujuan && isset($persetujuan['nama_pembuat']) && !empty($persetujuan['nama_pembuat'])) {
                        // Jika ada nama pembuat pernyataan, gunakan nama tersebut
                        echo $persetujuan['nama_pembuat'];
                    } else {
                        // Fallback ke nama pasien
                        echo $pasien['nm_pasien'];
                    }
                ?>)</div>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="height: 20px;"></td>
        </tr>
        <tr>
            <td colspan="2" style="text-align: center;">
                <div>Saksi dari Klinik</div>
                <div class="signature-box" style="width: 300px; margin: 0 auto;"></div>
                <div>(<?php echo !empty($nm_saksi_klinik) ? $nm_saksi_klinik : str_repeat('&nbsp;', 30); ?>)</div>
            </td>
        </tr>
    </table>

    <div class="note">
        *) Ket : "Persetujuan" buat orang dewasa, kata "izin" dicoret<br>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"Izin" buat anak-anak/di bawah umur, kata "Persetujuan" Dicoret
    </div>

</body>
</html>
        <p style="margin-top: 10px; font-size: 8pt; font-style: italic;">
            * Coret yang tidak perlu: PERSETUJUAN (untuk dewasa) atau IZIN (untuk anak)
        </p>
    </div>
</body>
</html>