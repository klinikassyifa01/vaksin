<?php
/**
 * Laporan Data Vaksinasi dan Penerbitan ICV
 * Version: 1.0 082025
 * File: laporan_vaksinasi.php
 * Purpose: Laporan komprehensif data vaksinasi dan ICV
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once "conf/command.php";
include_once "conf/conf.php";
include_once "db_helper.php";
include_once "date_helper.php";

// Set session untuk akses form
if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
    $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
}

// Parameters for filtering
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('n');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$jenis_vaksin = isset($_GET['jenis_vaksin']) ? $_GET['jenis_vaksin'] : '';
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Months array for display
$months = array(
    1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
    5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
    9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'
);

// Build query for vaksinasi data with joins
$where_clause = "WHERE YEAR(dv.tgl_vaksinasi) = '$tahun' AND MONTH(dv.tgl_vaksinasi) = '$bulan'";
if (!empty($jenis_vaksin)) {
    $where_clause .= " AND dv.jenis_vaksinasi LIKE '%$jenis_vaksin%'";
}

$query = "
    SELECT 
        dv.id,
        dv.no_rkm_medis,
        dv.no_ktp_passport,
        dv.tgl_vaksinasi,
        dv.nama,
        dv.no_telp_hp,
        dv.tempat_lahir,
        dv.tgl_lahir,
        dv.umur,
        dv.jenis_kelamin,
        dv.pekerjaan,
        dv.alamat_rumah,
        dv.alamat_kota_kab,
        dv.negara_tujuan,
        dv.jenis_vaksinasi,
        dv.no_batch,
        dv.nomor_icv,
        dv.expired_date,
        dv.vaksin_polio,
        dv.keterangan,
        dv.nama_travel,
        dv.no_telp_travel,
        p.nama_travel as travel_permohonan,
        ps.dokter_operator,
        pn.diverifikasi_oleh
    FROM data_vaksinasi dv
    LEFT JOIN permohonan_vaksinasi p ON dv.no_rkm_medis = p.no_rkm_medis
    LEFT JOIN persetujuan_vaksinasi ps ON dv.no_rkm_medis = ps.no_rkm_medis
    LEFT JOIN penapisan_vaksinasi pn ON dv.no_rkm_medis = pn.no_rkm_medis
    $where_clause
    ORDER BY dv.tgl_vaksinasi ASC, dv.id ASC
";

$result = bukaquery($query);

// Export to Excel if requested
if ($export == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Laporan_Vaksinasi_' . $months[$bulan] . '_' . $tahun . '.xls"');
    
    echo '<table border="1">';
    echo '<tr>';
    echo '<th colspan="22" style="text-align:center;font-weight:bold;">DATA VAKSINASI DAN PENERBITAN ICV<br>KLINIK ASY-SYIFA\'<br>BULAN ' . $months[$bulan] . ' ' . $tahun . '</th>';
    echo '</tr>';
    echo '<tr>';
    echo '<th>NO</th><th>NO KTP/PASSPORT</th><th>TANGGAL VAKSINASI</th><th>NAMA</th><th>NO TELP/HP</th>';
    echo '<th>TEMPAT, TGL LAHIR</th><th>UMUR</th><th>JENIS KELAMIN</th><th>PEKERJAAN</th>';
    echo '<th>ALAMAT RUMAH</th><th>ALAMAT KOTA/KAB</th><th>NEGARA TUJUAN</th>';
    echo '<th>VAKSIN YANG DIBERIKAN</th><th>NO BATCH</th><th>NOMOR PENERBITAN ICV</th>';
    echo '<th>EXPIRED DATE</th><th>VAKSIN POLIO</th><th>KETERANGAN</th><th>NAMA TRAVEL</th><th>NO TELP TRAVEL</th>';
    echo '</tr>';
    
    $no = 1;
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            echo '<tr>';
            echo '<td>' . $no++ . '</td>';
            echo '<td>' . $row['no_ktp_passport'] . '</td>';
            echo '<td>' . formatTanggalIndonesia($row['tgl_vaksinasi']) . '</td>';
            echo '<td>' . $row['nama'] . '</td>';
            echo '<td>' . $row['no_telp_hp'] . '</td>';
            echo '<td>' . $row['tempat_lahir'] . ', ' . formatTanggalIndonesia($row['tgl_lahir']) . '</td>';
            echo '<td>' . $row['umur'] . '</td>';
            echo '<td>' . $row['jenis_kelamin'] . '</td>';
            echo '<td>' . $row['pekerjaan'] . '</td>';
            echo '<td>' . $row['alamat_rumah'] . '</td>';
            echo '<td>' . $row['alamat_kota_kab'] . '</td>';
            echo '<td>' . $row['negara_tujuan'] . '</td>';
            echo '<td>' . $row['jenis_vaksinasi'] . '</td>';
            echo '<td>' . $row['no_batch'] . '</td>';
            echo '<td>' . $row['nomor_icv'] . '</td>';
            echo '<td>' . formatTanggalIndonesia($row['expired_date']) . '</td>';
            echo '<td>' . $row['vaksin_polio'] . '</td>';
            echo '<td>' . $row['keterangan'] . '</td>';
            echo '<td>' . ($row['nama_travel'] ?: $row['travel_permohonan']) . '</td>';
            echo '<td>' . $row['no_telp_travel'] . '</td>';
            echo '</tr>';
        }
    }
    echo '</table>';
    exit();
}

$page_title = "Laporan Data Vaksinasi - Klinik Asy-Syifa'";
include_once __DIR__.'/includes/header.php';
?>

<style>
.report-table {
    font-size: 11px;
    width: 100%;
}
.report-table th,
.report-table td {
    padding: 4px 6px;
    border: 1px solid #ddd;
    vertical-align: top;
    text-align: left;
}
.report-table th {
    background-color: #f8f9fa;
    font-weight: bold;
    text-align: center;
    position: sticky;
    top: 0;
    z-index: 10;
}
.table-responsive {
    max-height: 70vh;
    overflow: auto;
}
.report-header {
    text-align: center;
    margin-bottom: 20px;
}
.report-title {
    font-weight: bold;
    font-size: 16px;
    margin: 5px 0;
}
.filter-section {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}
</style>

<div class="container-fluid">
    <!-- Breadcrumb -->
    <div class="breadcrumb fade-in" style="margin-bottom: 20px;">
        <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
        <span>Laporan Data Vaksinasi</span>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" action="">
            <div class="row">
                <div class="col-md-2">
                    <label>Bulan:</label>
                    <select name="bulan" class="form-control">
                        <?php foreach($months as $key => $month): ?>
                        <option value="<?php echo $key; ?>" <?php echo ($bulan == $key) ? 'selected' : ''; ?>>
                            <?php echo $month; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Tahun:</label>
                    <select name="tahun" class="form-control">
                        <?php for($y = 2024; $y <= date('Y') + 1; $y++): ?>
                        <option value="<?php echo $y; ?>" <?php echo ($tahun == $y) ? 'selected' : ''; ?>>
                            <?php echo $y; ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Jenis Vaksin:</label>
                    <select name="jenis_vaksin" class="form-control">
                        <option value="">Semua Vaksin</option>
                        <option value="Meningitis" <?php echo ($jenis_vaksin == 'Meningitis') ? 'selected' : ''; ?>>Meningitis</option>
                        <option value="Polio" <?php echo ($jenis_vaksin == 'Polio') ? 'selected' : ''; ?>>Polio</option>
                        <option value="Yellow Fever" <?php echo ($jenis_vaksin == 'Yellow Fever') ? 'selected' : ''; ?>>Yellow Fever</option>
                        <option value="Hepatitis A" <?php echo ($jenis_vaksin == 'Hepatitis A') ? 'selected' : ''; ?>>Hepatitis A</option>
                        <option value="Hepatitis B" <?php echo ($jenis_vaksin == 'Hepatitis B') ? 'selected' : ''; ?>>Hepatitis B</option>
                        <option value="Typhoid" <?php echo ($jenis_vaksin == 'Typhoid') ? 'selected' : ''; ?>>Typhoid</option>
                        <option value="Influenza" <?php echo ($jenis_vaksin == 'Influenza') ? 'selected' : ''; ?>>Influenza</option>
                        <option value="COVID-19" <?php echo ($jenis_vaksin == 'COVID-19') ? 'selected' : ''; ?>>COVID-19</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>&nbsp;</label><br>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                    <a href="data_vaksinasi.php" class="btn btn-info">
                        <i class="fas fa-plus"></i> Tambah Data
                    </a>
                </div>
                <div class="col-md-3 text-right">
                    <label>&nbsp;</label><br>
                    <button type="button" onclick="window.print();" class="btn btn-secondary">
                        <i class="fas fa-print"></i> Cetak
                    </button>
                    <a href="index.php" class="btn btn-default">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Report Header -->
    <div class="report-header">
        <div class="report-title">DATA VAKSINASI DAN PENERBITAN ICV</div>
        <div class="report-title">KLINIK ASY-SYIFA'</div>
        <div class="report-title">BULAN <?php echo $months[$bulan] . ' ' . $tahun; ?></div>
    </div>

    <!-- Report Table -->
    <div class="table-responsive">
        <table class="table report-table">
            <thead>
                <tr>
                    <th style="width: 30px;">NO</th>
                    <th style="width: 120px;">NO KTP/<br>PASSPORT</th>
                    <th style="width: 100px;">TANGGAL<br>VAKSINASI</th>
                    <th style="width: 150px;">NAMA</th>
                    <th style="width: 100px;">NO TELP/<br>HP</th>
                    <th style="width: 150px;">TEMPAT, TGL LAHIR</th>
                    <th style="width: 50px;">UMUR<br>(THN)</th>
                    <th style="width: 80px;">JENIS<br>KELAMIN</th>
                    <th style="width: 120px;">PEKERJAAN</th>
                    <th style="width: 200px;">ALAMAT<br>RUMAH</th>
                    <th style="width: 120px;">ALAMAT<br>KOTA/KAB</th>
                    <th style="width: 100px;">NEGARA<br>TUJUAN</th>
                    <th style="width: 120px;">VAKSIN YANG<br>DIBERIKAN<br>(MM/YT)</th>
                    <th style="width: 80px;">NO BATCH</th>
                    <th style="width: 100px;">NOMOR<br>PENERBITAN ICV</th>
                    <th style="width: 100px;">EXPIRED DATE</th>
                    <th style="width: 80px;">VAKSIN<br>POLIO</th>
                    <th style="width: 100px;">KETERANGAN</th>
                    <th style="width: 120px;">NAMA TRAVEL</th>
                    <th style="width: 100px;">NO TELP<br>TRAVEL</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $total_records = 0;
                
                if ($result && mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $total_records++;
                        ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><?php echo $row['no_ktp_passport']; ?></td>
                            <td><?php echo formatTanggalIndonesia($row['tgl_vaksinasi']); ?></td>
                            <td><?php echo $row['nama']; ?></td>
                            <td><?php echo $row['no_telp_hp']; ?></td>
                            <td><?php echo $row['tempat_lahir'] . ', ' . formatTanggalIndonesia($row['tgl_lahir']); ?></td>
                            <td class="text-center"><?php echo $row['umur']; ?></td>
                            <td class="text-center"><?php echo $row['jenis_kelamin']; ?></td>
                            <td><?php echo $row['pekerjaan']; ?></td>
                            <td><?php echo $row['alamat_rumah']; ?></td>
                            <td><?php echo $row['alamat_kota_kab']; ?></td>
                            <td><?php echo $row['negara_tujuan']; ?></td>
                            <td><?php echo $row['jenis_vaksinasi']; ?></td>
                            <td><?php echo $row['no_batch']; ?></td>
                            <td><?php echo $row['nomor_icv']; ?></td>
                            <td><?php echo $row['expired_date'] ? formatTanggalIndonesia($row['expired_date']) : '-'; ?></td>
                            <td class="text-center"><?php echo $row['vaksin_polio']; ?></td>
                            <td><?php echo $row['keterangan']; ?></td>
                            <td><?php echo $row['nama_travel'] ?: $row['travel_permohonan']; ?></td>
                            <td><?php echo $row['no_telp_travel']; ?></td>
                        </tr>
                        <?php
                    }
                } else {
                    ?>
                    <tr>
                        <td colspan="20" class="text-center" style="padding: 30px;">
                            <i class="fas fa-info-circle"></i> Tidak ada data vaksinasi untuk periode yang dipilih
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>

    <!-- Summary -->
    <div class="alert alert-info" style="margin-top: 20px;">
        <strong>Total Data:</strong> <?php echo $total_records; ?> record vaksinasi
        <span class="pull-right">
            <strong>Periode:</strong> <?php echo $months[$bulan] . ' ' . $tahun; ?>
        </span>
    </div>
</div>

<style>
@media print {
    .filter-section,
    .breadcrumb,
    .btn,
    .alert {
        display: none !important;
    }
    
    .report-table {
        font-size: 9px;
    }
    
    .report-table th,
    .report-table td {
        padding: 2px 4px;
        border: 1px solid #000;
    }
    
    .table-responsive {
        max-height: none;
        overflow: visible;
    }
    
    @page {
        size: A3 landscape;
        margin: 1cm;
    }
}
</style>

<?php include_once __DIR__.'/includes/footer.php'; ?>