<?php
/**
 * Laporan Data Vaksinasi dari Permohonan
 * Version: 2.0 082025
 * File: laporan_vaksinasi.php
 * Purpose: Laporan vaksinasi dengan data dari permohonan + input manual batch & ICV
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once "conf/command.php";
include_once "conf/conf.php";
include_once "db_helper.php";
include_once "date_helper.php";
include_once "backup_and_log.php";

// Set session untuk akses form
if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
    $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
}

// Log page access
logUserAction('PAGE_ACCESS', 'Accessed laporan vaksinasi page', 'laporan_vaksinasi.php');

// Handle update batch dan ICV
if (isset($_POST['update_batch_icv'])) {
    $id = intval($_POST['id']);
    $no_batch = cleanInput($_POST['no_batch']);
    $nomor_icv = cleanInput($_POST['nomor_icv']);
    $expired_date = !empty($_POST['expired_date']) ? cleanInput($_POST['expired_date']) : NULL;
    
    // Get current parameters to maintain filter
    $bulan = isset($_POST['bulan']) ? $_POST['bulan'] : (isset($_GET['bulan']) ? $_GET['bulan'] : date('n'));
    $tahun = isset($_POST['tahun']) ? $_POST['tahun'] : (isset($_GET['tahun']) ? $_GET['tahun'] : date('Y'));
    
    $update_query = "UPDATE permohonan_vaksinasi SET 
        no_batch = '$no_batch',
        nomor_icv = '$nomor_icv',
        expired_date = " . ($expired_date ? "'$expired_date'" : "NULL") . "
        WHERE id = $id";
    
    if (eksekusiQuery($update_query)) {
        // Log the action
        logUserAction('UPDATE_BATCH_ICV', "Updated batch '$no_batch' and ICV '$nomor_icv' for vaccination ID: $id", 'laporan_vaksinasi.php');
        
        // Redirect to maintain current filter
        $redirect_url = "laporan_vaksinasi.php?bulan=" . $bulan . "&tahun=" . $tahun . "&update=success";
        header("Location: " . $redirect_url);
        exit();
    } else {
        // Log the error
        logUserAction('UPDATE_BATCH_ICV_ERROR', "Failed to update batch/ICV for vaccination ID: $id", 'laporan_vaksinasi.php');
        
        $redirect_url = "laporan_vaksinasi.php?bulan=" . $bulan . "&tahun=" . $tahun . "&error=update_failed";
        header("Location: " . $redirect_url);
        exit();
    }
}

// Parameters for filtering
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('n');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Months array for display
$months = array(
    1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
    5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
    9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'
);

// Build query dari permohonan vaksinasi
$where_clause = "WHERE YEAR(pv.tgl_permohonan) = '$tahun' AND MONTH(pv.tgl_permohonan) = '$bulan'";

// Step 1: Get permohonan data
$query = "
    SELECT 
        pv.id,
        pv.no_rkm_medis,
        pv.no_paspor as no_ktp_passport,
        pv.tgl_permohonan as tgl_vaksinasi,
        pv.negara_tujuan,
        pv.jenis_vaksinasi,
        pv.no_batch,
        pv.nomor_icv,
        pv.expired_date,
        pv.nama_travel,
        pv.status,
        pv.created_at,
        pv.updated_at
    FROM permohonan_vaksinasi pv
    $where_clause
    ORDER BY pv.tgl_permohonan ASC, pv.id ASC
";

$result_permohonan = bukaquery($query);

// Step 2: Get patients data and combine
$data_combined = array();
if ($result_permohonan && mysqli_num_rows($result_permohonan) > 0) {
    $no_rm_array = array();
    $permohonan_data = array();
    
    // Collect all no_rkm_medis
    while($row = mysqli_fetch_array($result_permohonan)) {
        $no_rm_array[] = $row['no_rkm_medis'];
        $permohonan_data[] = $row;
    }
    
    // Get bulk patient data
    $patients_data = getBulkPasien($no_rm_array);
    
    // Combine data
    foreach($permohonan_data as $permohonan) {
        $no_rm = $permohonan['no_rkm_medis'];
        $patient = isset($patients_data[$no_rm]) ? $patients_data[$no_rm] : null;
        
        $combined_row = array(
            'id' => $permohonan['id'],
            'no_rkm_medis' => $permohonan['no_rkm_medis'],
            'no_ktp_passport' => $permohonan['no_ktp_passport'],
            'tgl_vaksinasi' => $permohonan['tgl_vaksinasi'],
            'nama' => $patient ? $patient['nm_pasien'] : 'Data tidak ditemukan',
            'no_telp_hp' => $patient ? $patient['no_tlp'] : '',
            'tempat_lahir' => $patient ? $patient['tmp_lahir'] : '',
            'tgl_lahir' => $patient ? $patient['tgl_lahir'] : '',
            'umur' => $patient ? $patient['umur'] : 0,
            'jenis_kelamin' => $patient ? ($patient['jk'] == 'L' ? 'Laki-laki' : 'Perempuan') : '-',
            'pekerjaan' => $patient ? $patient['pekerjaan'] : '',
            'alamat_rumah' => $patient ? $patient['alamat'] : '',
            'alamat_kota_kab' => '',
            'negara_tujuan' => $permohonan['negara_tujuan'],
            'jenis_vaksinasi' => $permohonan['jenis_vaksinasi'],
            'no_batch' => $permohonan['no_batch'],
            'nomor_icv' => $permohonan['nomor_icv'],
            'expired_date' => $permohonan['expired_date'],
            'vaksin_polio' => '',
            'keterangan' => '',
            'nama_travel' => $permohonan['nama_travel'],
            'no_telp_travel' => '',
            'status' => $permohonan['status'],
            'created_at' => $permohonan['created_at'],
            'updated_at' => $permohonan['updated_at']
        );
        
        $data_combined[] = $combined_row;
    }
}

// Convert to result-like array for compatibility with existing code
$result = $data_combined;

// Export to Excel if requested
if ($export == 'excel') {
    // Log export action
    logUserAction('EXPORT_EXCEL', "Exported vaccination report for {$months[$bulan]} $tahun - " . count($data_combined) . " records", 'laporan_vaksinasi.php');
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Laporan_Vaksinasi_' . $months[$bulan] . '_' . $tahun . '.xls"');
    
    echo '<table border="1">';
    echo '<tr>';
    echo '<th colspan="20" style="text-align:center;font-weight:bold;">DATA VAKSINASI DAN PENERBITAN ICV<br>KLINIK ASY-SYIFA\'<br>BULAN ' . $months[$bulan] . ' ' . $tahun . '</th>';
    echo '</tr>';
    echo '<tr>';
    echo '<th>NO</th><th>NO KTP/PASSPORT</th><th>TANGGAL VAKSINASI</th><th>NAMA</th><th>NO TELP/HP</th>';
    echo '<th>TEMPAT, TGL LAHIR</th><th>UMUR</th><th>JENIS KELAMIN</th><th>PEKERJAAN</th>';
    echo '<th>ALAMAT RUMAH</th><th>ALAMAT KOTA/KAB</th><th>NEGARA TUJUAN</th>';
    echo '<th>VAKSIN YANG DIBERIKAN</th><th>NO BATCH</th><th>NOMOR PENERBITAN ICV</th>';
    echo '<th>EXPIRED DATE</th><th>VAKSIN POLIO</th><th>KETERANGAN</th><th>NAMA TRAVEL</th><th>NO TELP TRAVEL</th>';
    echo '</tr>';
    
    $no = 1;
    if (!empty($data_combined)) {
        foreach($data_combined as $row) {
            echo '<tr>';
            echo '<td>' . $no++ . '</td>';
            echo '<td>' . $row['no_ktp_passport'] . '</td>';
            echo '<td>' . formatTanggalIndonesia($row['tgl_vaksinasi']) . '</td>';
            echo '<td>' . $row['nama'] . '</td>';
            echo '<td>' . $row['no_telp_hp'] . '</td>';
            echo '<td>' . $row['tempat_lahir'] . ', ' . formatTanggalIndonesia($row['tgl_lahir']) . '</td>';
            echo '<td>' . $row['umur'] . ' tahun</td>';
            echo '<td>' . $row['jenis_kelamin'] . '</td>';
            echo '<td>' . $row['pekerjaan'] . '</td>';
            echo '<td>' . $row['alamat_rumah'] . '</td>';
            echo '<td>' . $row['alamat_kota_kab'] . '</td>';
            echo '<td>' . $row['negara_tujuan'] . '</td>';
            echo '<td>' . $row['jenis_vaksinasi'] . '</td>';
            echo '<td>' . $row['no_batch'] . '</td>';
            echo '<td>' . $row['nomor_icv'] . '</td>';
            echo '<td>' . ($row['expired_date'] ? formatTanggalIndonesia($row['expired_date']) : '') . '</td>';
            echo '<td>' . $row['vaksin_polio'] . '</td>';
            echo '<td>' . $row['keterangan'] . '</td>';
            echo '<td>' . $row['nama_travel'] . '</td>';
            echo '<td>' . $row['no_telp_travel'] . '</td>';
            echo '</tr>';
        }
    }
    echo '</table>';
    
    // Tambahkan tanda tangan di Excel
    echo '<br><br>';
    echo '<table>';
    echo '<tr><td colspan="10">&nbsp;</td><td colspan="10" style="text-align:center;">';
    echo 'Pasuruan, ' . formatTanggalIndonesia(date('Y-m-d')) . '<br>';
    echo 'Direktur Klinik Asy-Syifa\'<br><br><br>';
    echo '<strong><u>Mukhammad Saeri</u></strong>';
    echo '</td></tr>';
    echo '</table>';
    
    exit;
}

$page_title = "Laporan Vaksinasi - Klinik Asy-Syifa'";
include_once __DIR__.'/includes/header.php';
?>

<style>
@media print {
    body * { visibility: hidden; }
    #printableArea, #printableArea * { visibility: visible; }
    #printableArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
    table { 
        font-size: 9px !important; 
        width: 100% !important;
    }
    th { 
        padding: 4px 2px !important; 
        font-size: 8px !important;
        font-weight: bold !important;
        text-align: center !important;
        background-color: #f5f5f5 !important;
        border: 1px solid #000 !important;
        word-wrap: break-word !important;
    }
    td { 
        padding: 3px 2px !important; 
        font-size: 8px !important;
        border: 1px solid #000 !important;
        word-wrap: break-word !important;
    }
    .signature-section {
        margin-top: 30px !important;
        page-break-inside: avoid !important;
        display: block !important;
    }
}

.modal-dialog-wide {
    width: 500px;
}

.input-group-sm .form-control {
    height: 30px;
    padding: 5px 10px;
    font-size: 12px;
}

.btn-edit-icv {
    padding: 2px 8px;
    font-size: 11px;
}

/* Header tabel yang lebih mudah dibaca */
.table thead th {
    background-color: #337ab7 !important;
    color: white !important;
    text-align: center !important;
    vertical-align: middle !important;
    font-weight: bold !important;
    font-size: 11px !important;
    padding: 8px 4px !important;
    border: 1px solid #2e6da4 !important;
    word-wrap: break-word !important;
    min-width: 60px;
}

.table tbody td {
    font-size: 11px !important;
    padding: 6px 4px !important;
    vertical-align: middle !important;
    border: 1px solid #ddd !important;
    word-wrap: break-word !important;
}

/* Kolom dengan lebar khusus */
.col-no { width: 40px; }
.col-ktp { width: 100px; }
.col-tgl { width: 80px; }
.col-nama { width: 120px; }
.col-telp { width: 90px; }
.col-ttl { width: 120px; }
.col-umur { width: 50px; }
.col-jk { width: 60px; }
.col-alamat { width: 150px; }
.col-vaksin { width: 80px; }
.col-batch { width: 80px; }
.col-icv { width: 90px; }
.col-expired { width: 80px; }
.col-travel { width: 100px; }
.col-aksi { width: 70px; }
</style>

<div class="container">
    <!-- Breadcrumb -->
    <div class="breadcrumb fade-in no-print" style="margin-bottom: 20px;">
        <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
        <span>Laporan Vaksinasi</span>
    </div>

    <!-- Filter Form -->
    <div class="card fade-in no-print" style="margin-bottom: 20px;">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <i class="fas fa-filter"></i> Filter Laporan
            </div>
            <div class="panel-body">
                <?php
                // Show success/error messages
                if (isset($_GET['update']) && $_GET['update'] == 'success') {
                    echo '<div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <i class="fas fa-check-circle"></i> Data berhasil diperbarui!
                          </div>';
                }
                if (isset($_GET['error']) && $_GET['error'] == 'update_failed') {
                    echo '<div class="alert alert-danger alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <i class="fas fa-exclamation-circle"></i> Gagal memperbarui data!
                          </div>';
                }
                ?>
                <form method="get" action="" class="form-inline">
                    <div class="form-group" style="margin-right: 15px;">
                        <label style="margin-right: 5px;">Bulan:</label>
                        <select name="bulan" class="form-control">
                            <?php for($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo ($bulan == $i) ? 'selected' : ''; ?>>
                                    <?php echo $months[$i]; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-right: 15px;">
                        <label style="margin-right: 5px;">Tahun:</label>
                        <select name="tahun" class="form-control">
                            <?php for($y = 2023; $y <= 2030; $y++): ?>
                                <option value="<?php echo $y; ?>" <?php echo ($tahun == $y) ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tampilkan
                    </button>
                    
                    <a href="?bulan=<?php echo $bulan; ?>&tahun=<?php echo $tahun; ?>&export=excel" class="btn btn-success" style="margin-left: 10px;">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                    
                    <button type="button" class="btn btn-info" onclick="printReport()" style="margin-left: 10px;">
                        <i class="fas fa-print"></i> Cetak
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Report Content -->
    <div id="printableArea">
        <!-- Header Laporan -->
        <div class="text-center" style="margin-bottom: 30px;">
            <h2 style="margin-bottom: 10px; font-weight: bold;">DATA VAKSINASI DAN PENERBITAN ICV</h2>
            <h3 style="margin-bottom: 5px;">KLINIK ASY-SYIFA'</h3>
            <h4 style="margin-bottom: 20px;">BULAN <?php echo $months[$bulan] . ' ' . $tahun; ?></h4>
        </div>

        <!-- Statistics -->
        <div class="row no-print" style="margin-bottom: 20px;">
            <div class="col-md-3">
                <div class="panel panel-primary">
                    <div class="panel-body text-center">
                        <h4><?php echo count($data_combined); ?></h4>
                        <p>Total Data Vaksinasi</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-success">
                    <div class="panel-body text-center">
                        <?php
                        $with_icv = 0;
                        foreach($data_combined as $row) {
                            if (!empty($row['nomor_icv'])) $with_icv++;
                        }
                        ?>
                        <h4><?php echo $with_icv; ?></h4>
                        <p>Sudah Ada ICV</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-warning">
                    <div class="panel-body text-center">
                        <?php
                        $with_batch = 0;
                        foreach($data_combined as $row) {
                            if (!empty($row['no_batch'])) $with_batch++;
                        }
                        ?>
                        <h4><?php echo $with_batch; ?></h4>
                        <p>Sudah Ada Batch</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-info">
                    <div class="panel-body text-center">
                        <h4><?php echo $months[$bulan]; ?></h4>
                        <p>Periode Laporan</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tabelLaporan">
                <thead>
                    <tr style="background-color: #337ab7; color: white;">
                        <th class="col-no">NO</th>
                        <th class="col-ktp">NO KTP/<br>PASSPORT</th>
                        <th class="col-tgl">TGL<br>VAKSINASI</th>
                        <th class="col-nama">NAMA<br>LENGKAP</th>
                        <th class="col-telp">NO TELP/<br>HP</th>
                        <th class="col-ttl">TEMPAT,<br>TGL LAHIR</th>
                        <th class="col-umur">UMUR<br>(TH)</th>
                        <th class="col-jk">JENIS<br>KELAMIN</th>
                        <th class="col-alamat">ALAMAT<br>RUMAH</th>
                        <th class="col-vaksin">JENIS<br>VAKSIN</th>
                        <th class="col-batch">NO<br>BATCH</th>
                        <th class="col-icv">NOMOR<br>ICV</th>
                        <th class="col-expired">EXPIRED<br>DATE</th>
                        <th class="col-travel">NAMA<br>TRAVEL</th>
                        <th class="col-aksi no-print">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (!empty($data_combined)):
                        foreach($data_combined as $row):
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['no_ktp_passport']; ?></td>
                        <td><?php echo formatTanggalIndonesia($row['tgl_vaksinasi']); ?></td>
                        <td><strong><?php echo $row['nama']; ?></strong></td>
                        <td><?php echo $row['no_telp_hp']; ?></td>
                        <td><?php echo $row['tempat_lahir'] . ', ' . formatTanggalIndonesia($row['tgl_lahir']); ?></td>
                        <td><?php echo $row['umur']; ?> th</td>
                        <td><?php echo $row['jenis_kelamin']; ?></td>
                        <td><?php echo $row['alamat_rumah']; ?></td>
                        <td><?php echo $row['jenis_vaksinasi']; ?></td>
                        <td>
                            <span class="batch-display-<?php echo $row['id']; ?>">
                                <?php echo !empty($row['no_batch']) ? $row['no_batch'] : '<em class="text-muted">Belum ada</em>'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="icv-display-<?php echo $row['id']; ?>">
                                <?php echo !empty($row['nomor_icv']) ? $row['nomor_icv'] : '<em class="text-muted">Belum ada</em>'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="expired-display-<?php echo $row['id']; ?>">
                                <?php echo !empty($row['expired_date']) ? formatTanggalIndonesia($row['expired_date']) : '<em class="text-muted">-</em>'; ?>
                            </span>
                        </td>
                        <td><?php echo $row['nama_travel']; ?></td>
                        <td class="no-print">
                            <button type="button" class="btn btn-warning btn-xs btn-edit-icv" 
                                    onclick="openEditModal(<?php echo $row['id']; ?>, '<?php echo addslashes($row['no_batch']); ?>', '<?php echo addslashes($row['nomor_icv']); ?>', '<?php echo $row['expired_date']; ?>')">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="15" class="text-center">
                            <em>Tidak ada data vaksinasi untuk bulan <?php echo $months[$bulan] . ' ' . $tahun; ?></em>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Bagian Tanda Tangan untuk Cetak -->
        <div class="signature-section" style="margin-top: 40px; display: none;" id="signature-print">
            <div class="row">
                <div class="col-md-6">
                    <!-- Kosong untuk seimbang layout -->
                </div>
                <div class="col-md-6">
                    <div style="text-align: center;">
                        <p style="margin-bottom: 5px;">
                            Pasuruan, <?php echo formatTanggalIndonesia(date('Y-m-d')); ?>
                        </p>
                        <p style="margin-bottom: 5px; font-weight: bold;">
                            Direktur Klinik Asy-Syifa'
                        </p>
                        <br><br><br>
                        <p style="margin-bottom: 0; font-weight: bold; text-decoration: underline;">
                            Mukhammad Saeri
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <div class="text-center no-print" style="margin-top: 30px;">
        <a href="index.php" class="btn btn-default">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<!-- Modal Edit Batch & ICV -->
<div class="modal fade" id="modalEditBatchICV" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-wide" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">
                    <i class="fas fa-edit"></i> Edit No. Batch & Nomor ICV
                </h4>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit_id">
                    <input type="hidden" name="bulan" value="<?php echo $bulan; ?>">
                    <input type="hidden" name="tahun" value="<?php echo $tahun; ?>">
                    
                    <div class="form-group">
                        <label>No. Batch:</label>
                        <input type="text" name="no_batch" id="edit_batch" class="form-control" placeholder="Masukkan No. Batch Vaksin">
                    </div>
                    
                    <div class="form-group">
                        <label>Nomor ICV:</label>
                        <input type="text" name="nomor_icv" id="edit_icv" class="form-control" placeholder="Masukkan Nomor ICV">
                    </div>
                    
                    <div class="form-group">
                        <label>Expired Date:</label>
                        <input type="date" name="expired_date" id="edit_expired" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                    <button type="submit" name="update_batch_icv" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(id, batch, icv, expired) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_batch').value = batch || '';
    document.getElementById('edit_icv').value = icv || '';
    document.getElementById('edit_expired').value = expired || '';
    $('#modalEditBatchICV').modal('show');
}

// Custom print function dengan tanda tangan
window.printReport = function() {
    // Tampilkan tanda tangan
    document.getElementById('signature-print').style.display = 'block';
    
    // Print
    window.print();
    
    // Sembunyikan kembali tanda tangan setelah print (dengan delay)
    setTimeout(function() {
        document.getElementById('signature-print').style.display = 'none';
    }, 1000);
}

// DataTable for search and sort
$(document).ready(function() {
    if (typeof $.fn.DataTable !== 'undefined') {
        $('#tabelLaporan').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
            },
            "pageLength": 25,
            "order": [[ 2, "desc" ]],
            "columnDefs": [
                { "orderable": false, "targets": -1 }
            ],
            "scrollX": true,
            "autoWidth": false
        });
    }
});
</script>

<?php include_once __DIR__.'/includes/footer.php'; ?>