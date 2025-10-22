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

    // Ambil data persetujuan dari SESSION (prioritas utama)
    $persetujuan = isset($_SESSION['persetujuan_vaksinasi'][$no_rkm_medis]) ? $_SESSION['persetujuan_vaksinasi'][$no_rkm_medis] : null;

    // Ambil data permohonan dari SESSION
    $permohonan = isset($_SESSION['permohonan_vaksinasi'][$no_rkm_medis]) ? $_SESSION['permohonan_vaksinasi'][$no_rkm_medis] : null;

    if(!$pasien){
        echo "<script>alert('Data pasien tidak ditemukan!'); window.close();</script>";
        exit;
    }

    // Hitung umur
    $today = new DateTime();
    $birthdate = new DateTime($pasien['tgl_lahir']);
    $umur = $today->diff($birthdate)->y;
    
    $jenis_vaksinasi = ($permohonan)?$permohonan['jenis_vaksinasi']:'';
    $no_paspor_permohonan = ($permohonan)?$permohonan['no_paspor']:'';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Formulir Persetujuan/Izin Tindakan Vaksinasi</title>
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
            margin: 8px 0;
            text-decoration: underline;
        }
        
        .section {
            margin-bottom: 8px;
        }
        
        .section-title {
            font-size: 9pt;
            font-weight: bold;
            margin-bottom: 5px;
            background-color: #f0f0f0;
            padding: 3px;
            border: 1px solid #ccc;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        
        .info-table td {
            padding: 2px;
            border: none;
            vertical-align: top;
            font-size: 7pt;
        }
        
        .info-table td:first-child {
            width: 100px;
            font-weight: bold;
        }
        
        .clause {
            text-align: justify;
            margin: 8px 0;
            padding: 5px;
            border: 1px solid #ccc;
            background-color: #fafafa;
            font-size: 7pt;
        }
        
        .clause p {
            margin: 3px 0;
        }
        
        .clause ol {
            margin: 10px 0;
            padding-left: 20px;
        }
        
        .clause li {
            margin: 5px 0;
        }
        
        .signature-section {
            margin-top: 40px;
        }
        
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .signature-table td {
            border: 1px solid #000;
            height: 100px;
            text-align: center;
            vertical-align: bottom;
            padding: 10px;
            width: 25%;
        }
        
        .choice-box {
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 2px solid #000;
            margin-right: 5px;
            text-align: center;
            vertical-align: middle;
        }
        
        .checked {
            background-color: #000;
        }
        
        .footer {
            margin-top: 20px;
            text-align: right;
            font-size: 10pt;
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
                    <p style="margin: 3px 0;">Jl. Raya Kejayan No. 123, Pasuruan, Jawa Timur</p>
                    <p style="margin: 3px 0;">Telp: (0343) 123456 - Email: info@klinikasysyifa.com</p>
                </td>
                <td style="width: 120px; text-align: right; vertical-align: top; border: none;">
                    <img src="/webapps/pelayanan_vaksinasi/assets/images/logoklinik.png" alt="Logo Klinik" style="width: 100px; height: auto;">
                </td>
            </tr>
        </table>
    </div>

    <div class="title">
        FORMULIR 
        <?php if($persetujuan): ?>
            <?php echo strtoupper($persetujuan['pilihan_tindakan']);?>
        <?php else: ?>
            PERSETUJUAN/IZIN*
        <?php endif; ?>
        TINDAKAN VAKSINASI
    </div>

    <div class="section">
        <div class="section-title">DATA PEMBUAT PERNYATAAN</div>
        <table class="info-table">
            <tr>
                <td>Nama</td>
                <td>: <?php echo ($persetujuan)?strtoupper($persetujuan['nama_pembuat']):'(............................)';?></td>
            </tr>
            <tr>
                <td>Alamat</td>
                <td>: <?php echo ($persetujuan)?$persetujuan['alamat_pembuat']:'(............................)';?></td>
            </tr>
            <tr>
                <td>No. Telepon</td>
                <td>: <?php echo ($persetujuan)?$persetujuan['no_tlp_pembuat']:'(............................)';?></td>
            </tr>
            <tr>
                <td>Hubungan dengan Pasien</td>
                <td>: <?php echo ($persetujuan)?$persetujuan['hubungan']:'(............................)';?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">DATA PASIEN YANG AKAN DIVAKSIN</div>
        <table class="info-table">
            <tr>
                <td>Nama</td>
                <td>: <?php echo strtoupper($pasien['nm_pasien']);?></td>
            </tr>
            <tr>
                <td>Umur</td>
                <td>: <?php echo $umur;?> tahun</td>
            </tr>
            <tr>
                <td>No. Paspor</td>
                <td>: <?php echo $no_paspor_permohonan ? $no_paspor_permohonan : '(............................)';?></td>
            </tr>
            <tr>
                <td>Tanggal Lahir</td>
                <td>: <?php echo date('d-m-Y', strtotime($pasien['tgl_lahir']));?></td>
            </tr>
            <tr>
                <td>Jenis Vaksinasi</td>
                <td>: <?php echo $jenis_vaksinasi;?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <p><strong>Pilihan Tindakan:</strong></p>
        <p>
            <span class="choice-box <?php echo ($persetujuan && $persetujuan['pilihan_tindakan']=='Persetujuan')?'checked':'';?>"></span>
            <strong>PERSETUJUAN</strong> (untuk pasien dewasa)
        </p>
        <p>
            <span class="choice-box <?php echo ($persetujuan && $persetujuan['pilihan_tindakan']=='Izin')?'checked':'';?>"></span>
            <strong>IZIN</strong> (untuk pasien anak/di bawah umur)
        </p>
    </div>

    <div class="clause">
        <p><strong>PERNYATAAN PERSETUJUAN/IZIN:</strong></p>
        <p>Dengan ini saya menyatakan bahwa:</p>
        <ol>
            <li>Saya telah mendapat penjelasan yang cukup dari tenaga kesehatan mengenai <strong>tujuan, sifat, dan risiko</strong> dari tindakan vaksinasi yang akan dilakukan terhadap diri saya/anak/pasien yang berada dalam tanggung jawab saya.</li>
            <li>Saya telah mengetahui dan memahami kemungkinan <strong>risiko dan efek samping</strong> yang dapat terjadi setelah vaksinasi, termasuk <strong>Kejadian Ikutan Pasca Imunisasi (KIPI)</strong>.</li>
            <li>Saya telah diberikan kesempatan untuk bertanya mengenai hal-hal yang belum saya mengerti, dan telah mendapat jawaban yang memuaskan.</li>
            <li>Saya mengetahui bahwa tidak ada jaminan (garansi) atas hasil yang akan dicapai dari tindakan vaksinasi ini.</li>
            <li>Saya memahami bahwa apabila terjadi reaksi atau komplikasi setelah vaksinasi, saya akan segera melaporkan kepada petugas kesehatan dan bersedia mengikuti petunjuk pengobatan selanjutnya.</li>
            <li>Dengan penuh kesadaran dan tanpa paksaan dari pihak manapun, saya <strong>MENYETUJUI/MENGIZINKAN</strong> tindakan vaksinasi dilakukan terhadap diri saya/anak/pasien yang berada dalam tanggung jawab saya.</li>
        </ol>
    </div>

    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td>
                    <strong>Saksi dari Pihak Pasien</strong><br><br><br><br>
                    <strong><?php echo ($persetujuan && !empty($persetujuan['saksi_pasien']))?$persetujuan['saksi_pasien']:'(.........................)';?></strong>
                </td>
                <td>
                    <strong>Dokter/Operator</strong><br><br><br><br>
                    <strong><?php echo ($persetujuan && !empty($persetujuan['dokter_operator']))?$persetujuan['dokter_operator']:'(.........................)';?></strong>
                </td>
                <td>
                    <strong>Yang Membuat Keterangan</strong><br><br><br><br>
                    <strong><?php echo ($persetujuan)?strtoupper($persetujuan['nama_pembuat']):'(.........................)';?></strong>
                </td>
                <td>
                    <strong>Saksi dari Pihak Klinik</strong><br><br><br><br>
                    <strong><?php echo ($persetujuan && !empty($persetujuan['saksi_klinik']))?$persetujuan['saksi_klinik']:'(.........................)';?></strong>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <p>Pasuruan, <?php echo ($persetujuan)?date('d F Y', strtotime($persetujuan['tgl_persetujuan'])):date('d F Y');?></p>
        <p style="margin-top: 10px; font-size: 8pt; font-style: italic;">
            * Coret yang tidak perlu: PERSETUJUAN (untuk dewasa) atau IZIN (untuk anak)
        </p>
    </div>
</body>
</html>