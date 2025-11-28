<?php
    session_start();
    include_once "conf/command.php";
    include_once "conf/conf.php";
    include_once "db_helper.php";
    include_once "date_helper.php"; // Include helper tanggal
    $no_rkm_medis = trim(isset($_GET['no_rkm_medis']))?trim($_GET['no_rkm_medis']):NULL;

    // Ambil data pasien dari database Khanza
    $pasien = getPasien($no_rkm_medis);

    // Ambil data penapisan dari SESSION (prioritas utama)
    $penapisan = isset($_SESSION['penapisan_vaksinasi'][$no_rkm_medis]) ? $_SESSION['penapisan_vaksinasi'][$no_rkm_medis] : null;

    if(!$pasien){
        echo "<script>alert('Data pasien tidak ditemukan di database SIMKES Khanza!'); window.close();</script>";
        exit;
    }

    // Daftar pertanyaan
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
    
    if($penapisan){
        $jawaban = $penapisan['jawaban'];
        $keterangan = $penapisan['keterangan'];
    }

    // Hitung umur
    $today = new DateTime();
    $birthdate = new DateTime($pasien['tgl_lahir']);
    $umur = $today->diff($birthdate)->y;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Daftar Tilik Penapisan Vaksinasi</title>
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
            font-size: 8pt;
            line-height: 1.2;
            margin: 0;
            padding: 10px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 10px;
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
            font-size: 7pt;
        }
        
        .title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            margin: 15px 0;
            text-decoration: underline;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        
        .info-table td {
            padding: 1px 3px;
            border: none;
            vertical-align: top;
            font-size: 7pt;
        }
        
        .info-table td:first-child {
            width: 100px;
        }
        
        .question-table {
            margin-top: 8px;
        }
        
        .question-table th,
        .question-table td {
            border: 1px solid #000;
            padding: 2px;
            text-align: center;
            font-size: 7pt;
        }
        
        .question-table th {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        
        .question-table td.question {
            text-align: left;
            padding: 4px 6px;
        }
        
        .signature-section {
            margin-top: 30px;
        }
        
        .signature-table {
            width: 100%;
        }
        
        .signature-table td {
            border: 1px solid #000;
            height: 80px;
            text-align: center;
            vertical-align: bottom;
            padding: 5px;
            width: 33.33%;
        }
        
        .footer-note {
            margin-top: 15px;
            font-size: 8pt;
            font-style: italic;
        }
    </style>
</head>
<body onload="window.print();">
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print();" class="btn btn-primary">Cetak</button>
        <button onclick="window.close();" class="btn btn-secondary">Tutup</button>
    </div>

    <div class="header">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 120px; vertical-align: top; border: none;">
                    <img src="/webapps/pelayanan_vaksinasi/assets/images/logoPT.png" alt="Logo PT" style="width: 100px; height: auto;">
                </td>
                <td style="text-align: center; vertical-align: middle; border: none;">
                    <h2 style="margin: 0;">KLINIK ASY – SYIFA</h2>
                    <p style="margin: 3px 0;">Jl. Raya Parasrejo KM1, Kec. Pohjentrek, Kab. Pasuruan</p>
                    <p style="margin: 3px 0;">Telp: (0343) 411002 - HP:081377211110</p>
                    <p style="margin: 3px 0;">Email: klinikassyifa01@gmail.com</p>
                </td>
                <td style="width: 120px; text-align: right; vertical-align: top; border: none;">
                    <img src="/webapps/pelayanan_vaksinasi/assets/images/logoklinik.png" alt="Logo Klinik" style="width: 100px; height: auto;">
                </td>
            </tr>
        </table>
    </div>

    <div class="title">FORMULIR DAFTAR TILIK PENAPISAN KONTRAINDIKASI UNTUK VAKSIN DEWASA</div>

    <table class="info-table">
        <tr>
            <td><strong>Nama Pasien</strong></td>
            <td>: <?php echo strtoupper($pasien['nm_pasien']);?></td>
            <td><strong>No. RM</strong></td>
            <td>: <?php echo $pasien['no_rkm_medis'];?></td>
        </tr>
        <tr>
            <td><strong>Umur</strong></td>
            <td>: <?php echo $umur;?> tahun</td>
            <td><strong>Jenis Kelamin</strong></td>
            <td>: <?php echo ($pasien['jk']=='L')?'Laki-laki':'Perempuan';?></td>
        </tr>
        <tr>
            <td><strong>Tanggal Lahir</strong></td>
            <td>: <?php echo date('d-m-Y', strtotime($pasien['tgl_lahir']));?></td>
            <td><strong>Tanggal Penapisan</strong></td>
            <td>: <?php echo $penapisan ? formatTanggalIndonesia($penapisan['tgl_penapisan']) : formatTanggalIndonesia(); ?></td>
        </tr>
    </table>

    <table class="question-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="65%">Pertanyaan</th>
                <th width="7%">Ya</th>
                <th width="7%">Tidak</th>
                <th width="8%">Tidak<br>Tahu</th>
                <th width="8%">Ket</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($pertanyaan as $no => $tanya): ?>
            <tr>
                <td><?php echo $no;?></td>
                <td class="question"><?php echo $tanya;?></td>
                <td><?php echo (isset($jawaban[$no]) && $jawaban[$no]=="Ya")?"✓":"";?></td>
                <td><?php echo (isset($jawaban[$no]) && $jawaban[$no]=="Tidak")?"✓":"";?></td>
                <td><?php echo (isset($jawaban[$no]) && $jawaban[$no]=="Tidak Tahu")?"✓":"";?></td>
                <td><?php echo isset($keterangan[$no])?$keterangan[$no]:"";?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if($penapisan && !empty($penapisan['catatan_tambahan'])): ?>
    <div style="margin-top: 15px;">
        <strong>Catatan Tambahan:</strong><br>
        <?php echo nl2br($penapisan['catatan_tambahan']);?>
    </div>
    <?php endif; ?>

    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td>
                    <strong>Petugas yang Mengisi</strong><br><br><br><br>
                    <strong><?php echo ($penapisan)?$penapisan['diisi_oleh']:'(.........................)';?></strong>
                </td>
                <td>
                    <strong>Dokter yang Memverifikasi</strong><br><br><br><br>
                    <strong><?php echo ($penapisan)?$penapisan['diverifikasi_oleh']:'(.........................)';?></strong>
                </td>
                <td>
                    <strong>Pasien/Wali</strong><br><br><br><br>
                    <strong><?php echo strtoupper($pasien['nm_pasien']);?></strong>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer-note">
        <p><strong>Keterangan:</strong></p>
        <ul style="margin: 5px 0; padding-left: 20px;">
            <li>Jika ada jawaban "Ya" pada pertanyaan nomor 1-11, konsultasikan dengan dokter sebelum vaksinasi</li>
            <li>Formulir ini harus diisi lengkap dan ditandatangani sebelum vaksinasi dilakukan</li>
            <li>Simpan formulir ini sebagai dokumentasi medis</li>
        </ul>
    </div>
</body>
</html>