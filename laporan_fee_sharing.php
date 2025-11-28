<?php
// Contoh halaman laporan sederhana untuk fee sharing
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once "conf/conf.php";
include_once "db_helper.php";
include_once "backup_and_log.php";

// Handle filter parameters
$periode_type = isset($_GET['periode_type']) ? $_GET['periode_type'] : 'bulanan';
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$tgl_dari = isset($_GET['tgl_dari']) ? $_GET['tgl_dari'] : '';
$tgl_sampai = isset($_GET['tgl_sampai']) ? $_GET['tgl_sampai'] : '';
$travel_name = isset($_GET['travel_name']) ? trim($_GET['travel_name']) : ''; // Use travel name instead of ID

// Log page access
logUserAction('PAGE_ACCESS', 'Accessed fee sharing report page', 'laporan_fee_sharing.php');

// Build date filter condition
if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
    $date_condition = "DATE(p.tgl_permohonan) BETWEEN ? AND ?";
    $date_params = [$tgl_dari, $tgl_sampai];
    $date_types = "ss";
} else {
    $date_condition = "MONTH(p.tgl_permohonan) = ? AND YEAR(p.tgl_permohonan) = ?";
    $date_params = [$bulan, $tahun];
    $date_types = "ss";
}

// Handle AJAX request untuk detail transaksi
if(isset($_GET['action']) && $_GET['action'] == 'get_detail') {
    header('Content-Type: application/json');
    
    $travel_name = isset($_GET['travel_name']) ? trim($_GET['travel_name']) : '';
    $periode_type = $_GET['periode_type'] ?? 'bulanan';
    $bulan = $_GET['bulan'] ?? date('m');
    $tahun = $_GET['tahun'] ?? date('Y');
    $tgl_dari = $_GET['tgl_dari'] ?? '';
    $tgl_sampai = $_GET['tgl_sampai'] ?? '';
    
    if(empty($travel_name)) {
        echo json_encode(['success' => false, 'message' => 'Nama travel tidak ditemukan']);
        exit();
    }
    
    $travel_name_safe = mysqli_real_escape_string($koneksi, $travel_name);
    
    // Get permohonan data - only completed vaccinations (with batch and ICV)
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        $detail_query = "SELECT 
                            no_rkm_medis,
                            no_paspor,
                            jenis_vaksinasi,
                            negara_tujuan,
                            tgl_permohonan,
                            no_batch,
                            nomor_icv
                         FROM permohonan_vaksinasi
                         WHERE nama_travel = '$travel_name_safe' AND DATE(tgl_permohonan) BETWEEN ? AND ?
                           AND no_batch IS NOT NULL AND no_batch != ''
                           AND nomor_icv IS NOT NULL AND nomor_icv != ''
                         ORDER BY tgl_permohonan DESC";
        $detail_stmt = $koneksi->prepare($detail_query);
        $detail_stmt->bind_param("ss", $tgl_dari, $tgl_sampai);
    } else {
        $detail_query = "SELECT 
                            no_rkm_medis,
                            no_paspor,
                            jenis_vaksinasi,
                            negara_tujuan,
                            tgl_permohonan,
                            no_batch,
                            nomor_icv
                         FROM permohonan_vaksinasi
                         WHERE nama_travel = '$travel_name_safe' AND MONTH(tgl_permohonan) = ? AND YEAR(tgl_permohonan) = ?
                           AND no_batch IS NOT NULL AND no_batch != ''
                           AND nomor_icv IS NOT NULL AND nomor_icv != ''
                         ORDER BY tgl_permohonan DESC";
        $detail_stmt = $koneksi->prepare($detail_query);
        $detail_stmt->bind_param("ss", $bulan, $tahun);
    }
    
    $detail_stmt->execute();
    $detail_result = $detail_stmt->get_result();
    
    $transactions = [];
    $total_pasien = 0;
    $no_rkm_list = [];
    
    // Collect all no_rkm_medis
    while($row = $detail_result->fetch_assoc()) {
        $no_rkm_list[] = $row['no_rkm_medis'];
    }
    
    // Get bulk patient data from server database
    $pasien_data = [];
    if (!empty($no_rkm_list)) {
        $pasien_data = getBulkPasien($no_rkm_list);
    }
    
    // Reset result pointer and process again
    $detail_stmt->execute();
    $detail_result = $detail_stmt->get_result();
    
    while($row = $detail_result->fetch_assoc()) {
        $row['nm_pasien'] = isset($pasien_data[$row['no_rkm_medis']]) ? 
                           $pasien_data[$row['no_rkm_medis']]['nm_pasien'] : 
                           'Pasien tidak ditemukan';
        $transactions[] = $row;
        $total_pasien++;
    }
    
    $fee_per_pasien = 35000; // Standard fee
    $total_fee = $fee_per_pasien * $total_pasien;
    
    echo json_encode([
        'success' => true,
        'data' => $transactions,
        'summary' => [
            'total_pasien' => $total_pasien,
            'fee_per_pasien' => $fee_per_pasien,
            'total_fee' => $total_fee,
            'nama_travel' => $travel_name
        ]
    ]);
    exit();
}

// Handle export to Excel
if(isset($_GET['action']) && $_GET['action'] == 'export_excel') {
    $travel_id = intval($_GET['travel_id']);
    $travel_name = $_GET['travel_name'];
    $periode_type = $_GET['periode_type'] ?? 'bulanan';
    $bulan = $_GET['bulan'] ?? date('m');
    $tahun = $_GET['tahun'] ?? date('Y');
    $tgl_dari = $_GET['tgl_dari'] ?? '';
    $tgl_sampai = $_GET['tgl_sampai'] ?? '';
    
    // Get travel info and fee
    $travel_query = "SELECT nama_travel, fee_rupiah FROM travel_agen WHERE id = ?";
    $travel_stmt = $koneksi->prepare($travel_query);
    $travel_stmt->bind_param("i", $travel_id);
    $travel_stmt->execute();
    $travel_result = $travel_stmt->get_result();
    $travel_info = $travel_result->fetch_assoc();
    
    // Build date condition and filename
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        $detail_query = "SELECT 
                            no_rkm_medis,
                            no_paspor,
                            jenis_vaksinasi,
                            tgl_permohonan,
                            negara_tujuan,
                            no_batch,
                            nomor_icv
                         FROM permohonan_vaksinasi
                         WHERE travel_id = ? 
                           AND DATE(tgl_permohonan) BETWEEN ? AND ?
                           AND no_batch IS NOT NULL AND no_batch != ''
                           AND nomor_icv IS NOT NULL AND nomor_icv != ''
                         ORDER BY tgl_permohonan DESC";
        $periode_info = date('d-m-Y', strtotime($tgl_dari)) . "_sampai_" . date('d-m-Y', strtotime($tgl_sampai));
    } else {
        $detail_query = "SELECT 
                            no_rkm_medis,
                            no_paspor,
                            jenis_vaksinasi,
                            tgl_permohonan,
                            negara_tujuan,
                            no_batch,
                            nomor_icv
                         FROM permohonan_vaksinasi
                         WHERE travel_id = ? 
                           AND MONTH(tgl_permohonan) = ?
                           AND YEAR(tgl_permohonan) = ?
                           AND no_batch IS NOT NULL AND no_batch != ''
                           AND nomor_icv IS NOT NULL AND nomor_icv != ''
                         ORDER BY tgl_permohonan DESC";
        $periode_info = $bulan . "_" . $tahun;
    }
    
    $detail_stmt = $koneksi->prepare($detail_query);
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        $detail_stmt->bind_param("iss", $travel_id, $tgl_dari, $tgl_sampai);
    } else {
        $detail_stmt->bind_param("iii", $travel_id, $bulan, $tahun);
    }
    $detail_stmt->execute();
    $detail_result = $detail_stmt->get_result();
    
    // Collect all no_rkm_medis first
    $no_rkm_list = [];
    $transactions = [];
    while($row = $detail_result->fetch_assoc()) {
        $no_rkm_list[] = $row['no_rkm_medis'];
        $transactions[] = $row;
    }
    
    // Get bulk patient data from server database
    $pasien_data = [];
    if (!empty($no_rkm_list)) {
        $pasien_data = getBulkPasien($no_rkm_list);
    }
    
    // Set headers for Excel download
    $filename = "Detail_Fee_Sharing_" . str_replace(' ', '_', $travel_name) . "_" . $periode_info . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Create CSV output
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // CSV Header
    fputcsv($output, [
        'LAPORAN DETAIL FEE SHARING'
    ]);
    fputcsv($output, [
        'Travel/Agen: ' . $travel_info['nama_travel']
    ]);
    
    // Dynamic periode display
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        fputcsv($output, [
            'Periode: ' . date('d/m/Y', strtotime($tgl_dari)) . ' - ' . date('d/m/Y', strtotime($tgl_sampai))
        ]);
    } else {
        fputcsv($output, [
            'Periode: ' . date('F Y', mktime(0, 0, 0, $bulan, 1, $tahun))
        ]);
    }
    
    fputcsv($output, [
        'Fee per Pasien: Rp ' . number_format($travel_info['fee_rupiah'], 0, ',', '.')
    ]);
    fputcsv($output, [
        'Tanggal Export: ' . date('d/m/Y H:i:s')
    ]);
    fputcsv($output, []); // Empty row
    
    // Table header
    fputcsv($output, [
        'No',
        'No. RM', 
        'Nama Pasien',
        'No. Paspor',
        'Jenis Vaksinasi',
        'No. Batch',
        'No. ICV',
        'Negara Tujuan',
        'Tanggal Vaksinasi',
        'Fee (Rp)'
    ]);
    
    // Data rows
    $no = 1;
    $total_fee = 0;
    foreach($transactions as $row) {
        $nama_pasien = isset($pasien_data[$row['no_rkm_medis']]) ? 
                      $pasien_data[$row['no_rkm_medis']]['nm_pasien'] : 
                      'Pasien tidak ditemukan';
                      
        fputcsv($output, [
            $no,
            $row['no_rkm_medis'],
            $nama_pasien,
            $row['no_paspor'],
            $row['jenis_vaksinasi'],
            $row['no_batch'],
            $row['nomor_icv'],
            $row['negara_tujuan'],
            date('d/m/Y H:i', strtotime($row['tgl_permohonan'])),
            number_format($travel_info['fee_rupiah'], 0, ',', '.')
        ]);
        $total_fee += $travel_info['fee_rupiah'];
        $no++;
    }
    
    // Summary row
    fputcsv($output, []); // Empty row
    fputcsv($output, [
        'TOTAL',
        '',
        '',
        '',
        '',
        '',
        ($no-1) . ' pasien',
        'Rp ' . number_format($total_fee, 0, ',', '.')
    ]);
    
    fclose($output);
    exit();
}

// Handle export to PDF
if(isset($_GET['action']) && $_GET['action'] == 'export_pdf') {
    $travel_id = intval($_GET['travel_id']);
    $travel_name = $_GET['travel_name'];
    $periode_type = $_GET['periode_type'] ?? 'bulanan';
    $bulan = $_GET['bulan'] ?? date('m');
    $tahun = $_GET['tahun'] ?? date('Y');
    $tgl_dari = $_GET['tgl_dari'] ?? '';
    $tgl_sampai = $_GET['tgl_sampai'] ?? '';
    
    // Get travel info and fee
    $travel_query = "SELECT nama_travel, fee_rupiah FROM travel_agen WHERE id = ?";
    $travel_stmt = $koneksi->prepare($travel_query);
    $travel_stmt->bind_param("i", $travel_id);
    $travel_stmt->execute();
    $travel_result = $travel_stmt->get_result();
    $travel_info = $travel_result->fetch_assoc();
    
    // Build date condition and filename
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        $detail_query = "SELECT 
                            no_rkm_medis,
                            no_paspor,
                            jenis_vaksinasi,
                            tgl_permohonan,
                            negara_tujuan
                         FROM permohonan_vaksinasi
                         WHERE travel_id = ? 
                           AND DATE(tgl_permohonan) BETWEEN ? AND ?
                         ORDER BY tgl_permohonan DESC";
        $periode_info = date('d/m/Y', strtotime($tgl_dari)) . " - " . date('d/m/Y', strtotime($tgl_sampai));
    } else {
        $detail_query = "SELECT 
                            no_rkm_medis,
                            no_paspor,
                            jenis_vaksinasi,
                            tgl_permohonan,
                            negara_tujuan
                         FROM permohonan_vaksinasi
                         WHERE travel_id = ? 
                           AND MONTH(tgl_permohonan) = ?
                           AND YEAR(tgl_permohonan) = ?
                         ORDER BY tgl_permohonan DESC";
        $periode_info = date('F Y', mktime(0, 0, 0, $bulan, 1, $tahun));
    }
    
    $detail_stmt = $koneksi->prepare($detail_query);
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        $detail_stmt->bind_param("iss", $travel_id, $tgl_dari, $tgl_sampai);
    } else {
        $detail_stmt->bind_param("iii", $travel_id, $bulan, $tahun);
    }
    $detail_stmt->execute();
    $detail_result = $detail_stmt->get_result();
    
    // Collect all no_rkm_medis first
    $no_rkm_list = [];
    $transactions = [];
    while($row = $detail_result->fetch_assoc()) {
        $no_rkm_list[] = $row['no_rkm_medis'];
        $transactions[] = $row;
    }
    
    // Get bulk patient data from server database
    $pasien_data = [];
    if (!empty($no_rkm_list)) {
        $pasien_data = getBulkPasien($no_rkm_list);
    }
    
    // Helper function to mask sensitive data
    function maskStringPDF($str) {
        if (!$str) return '';
        if (strlen($str) <= 2) return str_repeat('*', strlen($str));
        
        $start = substr($str, 0, 2);
        $end = strlen($str) > 4 ? substr($str, -2) : '';
        $middle = str_repeat('*', max(0, strlen($str) - strlen($start) - strlen($end)));
        
        return $start . $middle . $end;
    }
    
    // Generate PDF content
    $filename = "Detail_Fee_Sharing_" . str_replace(' ', '_', $travel_name) . "_" . date('dmY') . ".pdf";
    
    // Create HTML content
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Detail Fee Sharing - <?php echo htmlspecialchars($travel_info['nama_travel']); ?></title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                font-size: 11px; 
                margin: 15px;
                color: #333;
            }
            .header { 
                text-align: center; 
                margin-bottom: 20px; 
                border-bottom: 2px solid #2c5282;
                padding-bottom: 10px;
            }
            .header h1 { 
                color: #2c5282; 
                margin: 0; 
                font-size: 18px; 
            }
            .header h2 { 
                color: #4a5568; 
                margin: 5px 0; 
                font-size: 14px; 
            }
            .info-box { 
                background-color: #f7fafc; 
                padding: 10px; 
                border-radius: 5px;
                margin-bottom: 15px;
                border-left: 4px solid #2c5282;
            }
            .info-row { 
                display: flex; 
                justify-content: space-between; 
                margin-bottom: 5px; 
            }
            table { 
                width: 100%; 
                border-collapse: collapse; 
                margin-bottom: 15px; 
            }
            th { 
                background-color: #2c5282; 
                color: white; 
                padding: 8px 4px; 
                text-align: left; 
                font-size: 10px;
                border: 1px solid #ddd;
            }
            td { 
                padding: 6px 4px; 
                border: 1px solid #ddd; 
                font-size: 9px;
            }
            tr:nth-child(even) { 
                background-color: #f8fafc; 
            }
            .summary-box { 
                background-color: #e6f3ff; 
                padding: 10px; 
                border-radius: 5px;
                margin-top: 15px;
                border: 1px solid #2c5282;
            }
            .footer { 
                margin-top: 20px; 
                font-size: 9px; 
                color: #666; 
                text-align: center;
                border-top: 1px solid #ddd;
                padding-top: 10px;
            }
            .masked { 
                color: #666; 
                font-style: italic; 
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>LAPORAN DETAIL FEE SHARING</h1>
            <h2>KLINIK ASY-SYIFA' PASURUAN</h2>
        </div>
        
        <div class="info-box">
            <div class="info-row">
                <strong>Travel/Agen:</strong> <?php echo htmlspecialchars($travel_info['nama_travel']); ?>
            </div>
            <div class="info-row">
                <strong>Periode:</strong> <?php echo $periode_info; ?>
            </div>
            <div class="info-row">
                <strong>Fee per Pasien:</strong> Rp <?php echo number_format($travel_info['fee_rupiah'], 0, ',', '.'); ?>
            </div>
            <div class="info-row">
                <strong>Tanggal Export:</strong> <?php echo date('d/m/Y H:i:s'); ?>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="10%">No. RM</th>
                    <th width="20%">Nama Pasien</th>
                    <th width="12%">No. Paspor</th>
                    <th width="15%">Jenis Vaksinasi</th>
                    <th width="10%">No. Batch</th>
                    <th width="10%">No. ICV</th>
                    <th width="11%">Tgl Vaksinasi</th>
                    <th width="8%">Fee</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                $total_fee = 0;
                foreach($transactions as $row): 
                    $nama_pasien = isset($pasien_data[$row['no_rkm_medis']]) ? 
                                  $pasien_data[$row['no_rkm_medis']]['nm_pasien'] : 
                                  'Tidak ditemukan';
                    $total_fee += $travel_info['fee_rupiah'];
                ?>
                <tr>
                    <td style="text-align:center;"><?php echo $no; ?></td>
                    <td class="masked"><?php echo maskStringPDF($row['no_rkm_medis']); ?></td>
                    <td class="masked"><?php echo maskStringPDF($nama_pasien); ?></td>
                    <td class="masked"><?php echo maskStringPDF($row['no_paspor']); ?></td>
                    <td><?php echo htmlspecialchars($row['jenis_vaksinasi']); ?></td>
                    <td><?php echo htmlspecialchars($row['no_batch']); ?></td>
                    <td><?php echo htmlspecialchars($row['nomor_icv']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($row['tgl_permohonan'])); ?></td>
                    <td style="text-align:right;">Rp <?php echo number_format($travel_info['fee_rupiah'], 0, ',', '.'); ?></td>
                </tr>
                <?php 
                $no++; 
                endforeach; 
                ?>
            </tbody>
        </table>
        
        <div class="summary-box">
            <div class="info-row">
                <strong>Total Pasien:</strong> <?php echo ($no-1); ?> orang
            </div>
            <div class="info-row">
                <strong>Total Fee:</strong> <span style="font-size: 14px; color: #2c5282;">Rp <?php echo number_format($total_fee, 0, ',', '.'); ?></span>
            </div>
        </div>
        
        <div class="footer">
            <p><em>* Data No. RM, Nama Pasien, dan No. Paspor telah disamarkan untuk keamanan</em></p>
            <p>Digenerate pada: <?php echo date('d F Y, H:i:s'); ?> | Klinik Asy-Syifa' Pasuruan</p>
        </div>
    </body>
    </html>
    <?php
    $html_content = ob_get_contents();
    ob_end_clean();
    
    // If we have a PDF library (like TCPDF or DomPDF), use it
    // For now, we'll serve as HTML that can be printed as PDF
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="' . $filename . '"');
    
    echo $html_content;
    exit();
}

// Handle export laporan utama ke CSV
if(isset($_GET['export']) && $_GET['export'] == 'csv') {
    // Log export action
    $filter_info = !empty($travel_name) ? "for travel: $travel_name" : "all travels";
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        $periode_info = date('d/m/Y', strtotime($tgl_dari)) . " - " . date('d/m/Y', strtotime($tgl_sampai));
    } else {
        $periode_info = date('F Y', mktime(0, 0, 0, $bulan, 1, $tahun));
    }
    logUserAction('EXPORT_CSV', "Exported fee sharing report $filter_info for period: $periode_info", 'laporan_fee_sharing.php');
    
    // Build query dengan filter yang sesuai - only count completed vaccinations
    $travel_filter = "";
    if(!empty($travel_name)) {
        $travel_name_safe = mysqli_real_escape_string($koneksi, $travel_name);
        $travel_filter = " AND p.nama_travel = '$travel_name_safe'";
    }
    
    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
        $query = "SELECT 
                    t.id,
                    t.nama_travel,
                    t.contact_person,
                    t.no_telp,
                    t.bank,
                    t.no_rekening,
                    t.atas_nama,
                    t.fee_rupiah,
                    COUNT(p.id) as total_transaksi,
                    (t.fee_rupiah * COUNT(p.id)) as total_fee_rupiah
                FROM travel_agen t
                LEFT JOIN permohonan_vaksinasi p ON t.id = p.travel_id
                    AND DATE(p.tgl_permohonan) BETWEEN '$tgl_dari' AND '$tgl_sampai'
                    AND p.no_batch IS NOT NULL AND p.no_batch != ''
                    AND p.nomor_icv IS NOT NULL AND p.nomor_icv != ''
                WHERE t.status = 'aktif' $travel_filter
                GROUP BY t.id
                ORDER BY t.nama_travel";
        $periode_str = date('d/m/Y', strtotime($tgl_dari)) . " - " . date('d/m/Y', strtotime($tgl_sampai));
        $filename = "Laporan_Fee_Sharing_" . str_replace('/', '-', $periode_str) . ".csv";
    } else {
        $query = "SELECT 
                    t.id,
                    t.nama_travel,
                    t.contact_person,
                    t.no_telp,
                    t.bank,
                    t.no_rekening,
                    t.atas_nama,
                    t.fee_rupiah,
                    COUNT(p.id) as total_transaksi,
                    (t.fee_rupiah * COUNT(p.id)) as total_fee_rupiah
                FROM travel_agen t
                LEFT JOIN permohonan_vaksinasi p ON t.id = p.travel_id
                    AND MONTH(p.tgl_permohonan) = '$bulan'
                    AND YEAR(p.tgl_permohonan) = '$tahun'
                    AND p.no_batch IS NOT NULL AND p.no_batch != ''
                    AND p.nomor_icv IS NOT NULL AND p.nomor_icv != ''
                WHERE t.status = 'aktif' $travel_filter
                GROUP BY t.id
                ORDER BY t.nama_travel";
        $bulan_nama = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
                       '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
                       '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
        $periode_str = $bulan_nama[$bulan] . '_' . $tahun;
        $filename = "Laporan_Fee_Sharing_" . $periode_str . ".csv";
    }
    
    $result = mysqli_query($koneksi, $query);
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Create CSV output
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // CSV Header
    fputcsv($output, [
        'LAPORAN FEE SHARING TRAVEL/AGEN'
    ]);
    fputcsv($output, [
        'Periode: ' . (($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) ? 
                      date('d/m/Y', strtotime($tgl_dari)) . " - " . date('d/m/Y', strtotime($tgl_sampai)) :
                      $bulan_nama[$bulan] . ' ' . $tahun)
    ]);
    fputcsv($output, [
        'Tanggal Export: ' . date('d/m/Y H:i:s')
    ]);
    fputcsv($output, []); // Empty row
    
    // Table header
    fputcsv($output, [
        'No',
        'Nama Travel/Agen',
        'Contact Person',
        'No. Telp',
        'Total Pasien',
        'Fee per Pasien (Rp)',
        'Total Fee (Rp)',
        'Bank',
        'No. Rekening',
        'Atas Nama'
    ]);
    
    // Data rows
    $no = 1;
    $grand_total_pasien = 0;
    $grand_total_fee = 0;
    
    while($row = mysqli_fetch_assoc($result)) {
        fputcsv($output, [
            $no,
            $row['nama_travel'],
            $row['contact_person'],
            $row['no_telp'],
            $row['total_transaksi'],
            number_format($row['fee_rupiah'], 0, ',', '.'),
            number_format($row['total_fee_rupiah'], 0, ',', '.'),
            $row['bank'],
            $row['no_rekening'],
            $row['atas_nama']
        ]);
        $grand_total_pasien += $row['total_transaksi'];
        $grand_total_fee += $row['total_fee_rupiah'];
        $no++;
    }
    
    // Summary row
    fputcsv($output, []); // Empty row
    fputcsv($output, [
        'TOTAL',
        '',
        '',
        '',
        $grand_total_pasien . ' pasien',
        '',
        'Rp ' . number_format($grand_total_fee, 0, ',', '.'),
        '',
        '',
        ''
    ]);
    
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Fee Sharing - SIMKES Khanza</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <style>
        /* Clean & Large Font for Reports */
        body {
            font-size: 16px !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            background: #f8f9fa !important;
            line-height: 1.6 !important;
        }
        
        .container {
            max-width: 95% !important;
            padding: 20px !important;
        }
        
        .panel-heading {
            font-size: 1.4rem !important;
            font-weight: 600 !important;
            padding: 16px 20px !important;
        }
        
        .panel-body {
            font-size: 1rem !important;
            padding: 25px !important;
        }
        
        .breadcrumb {
            font-size: 1.1rem !important;
            padding: 12px 16px !important;
            margin-bottom: 25px !important;
        }
        
        .form-control {
            font-size: 1rem !important;
            padding: 10px 14px !important;
            height: 42px !important;
        }
        
        .btn {
            font-size: 1rem !important;
            padding: 10px 20px !important;
            font-weight: 600 !important;
        }
        
        .table {
            font-size: 1rem !important;
        }
        
        .table th {
            font-size: 1.1rem !important;
            font-weight: 600 !important;
            padding: 12px !important;
            background: #f8f9fa !important;
        }
        
        .table td {
            padding: 12px !important;
            vertical-align: middle !important;
        }
        
        h4 {
            font-size: 1.3rem !important;
            font-weight: 600 !important;
            margin: 25px 0 15px 0 !important;
        }
        
        h5 {
            font-size: 1.2rem !important;
            font-weight: 600 !important;
            margin: 20px 0 10px 0 !important;
        }
        
        .form-inline .form-group {
            margin-right: 15px !important;
            margin-bottom: 10px !important;
        }
        
        .form-inline label {
            font-size: 1rem !important;
            font-weight: 600 !important;
            margin-right: 8px !important;
        }
        
        /* Clean card styling */
        .card {
            border: none !important;
            border-radius: 8px !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
        }
        
        /* Remove fade effects for speed */
        .fade-in {
            animation: none !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="breadcrumb fade-in">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
            <span>Laporan Fee Sharing</span>
        </div>
        
        <div class="card fade-in">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <i class="fas fa-chart-line"></i> Laporan Fee Sharing Travel/Agen
                    <a href="index.php" class="btn btn-info btn-sm" style="float: right;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
                <div class="panel-body">
                    <!-- Enhanced Filter -->
                    <div class="panel panel-info" style="margin-bottom: 20px;">
                        <div class="panel-heading">
                            <i class="fas fa-filter"></i> Filter Laporan Fee Sharing
                        </div>
                        <div class="panel-body">
                            <form method="GET">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="control-label">Travel/Agen:</label>
                                            <select name="travel_name" class="form-control">
                                                <option value="">-- Semua Travel --</option>
                                                <?php
                                                // Get list of travel names from permohonan_vaksinasi table
                                                $travel_list_query = "SELECT DISTINCT nama_travel FROM permohonan_vaksinasi 
                                                                     WHERE nama_travel IS NOT NULL AND nama_travel != '' 
                                                                     ORDER BY nama_travel";
                                                $travel_list_result = bukaquery($travel_list_query);
                                                if($travel_list_result && mysqli_num_rows($travel_list_result) > 0) {
                                                    while($travel = mysqli_fetch_assoc($travel_list_result)) {
                                                        $selected = (isset($_GET['travel_name']) && $_GET['travel_name'] == $travel['nama_travel']) ? 'selected' : '';
                                                        echo "<option value='{$travel['nama_travel']}' $selected>{$travel['nama_travel']}</option>";
                                                    }
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label class="control-label">Periode:</label>
                                            <select name="periode_type" id="periode_type" class="form-control" onchange="togglePeriodeOptions()">
                                                <option value="bulanan" <?php echo (!isset($_GET['periode_type']) || $_GET['periode_type'] == 'bulanan') ? 'selected' : ''; ?>>Bulanan</option>
                                                <option value="custom" <?php echo (isset($_GET['periode_type']) && $_GET['periode_type'] == 'custom') ? 'selected' : ''; ?>>Custom Range</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <!-- Bulanan Filter -->
                                    <div id="bulanan_filter" class="col-md-4">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="control-label">Bulan:</label>
                                                    <select name="bulan" class="form-control">
                                                        <?php
                                                        $bulan_nama = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
                                                                       '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
                                                                       '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
                                                        foreach($bulan_nama as $key => $val) {
                                                            $selected = ($key == $bulan) ? 'selected' : '';
                                                            echo "<option value='$key' $selected>$val</option>";
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="control-label">Tahun:</label>
                                                    <select name="tahun" class="form-control">
                                                        <?php
                                                        for($i = 2023; $i <= 2030; $i++) {
                                                            $selected = ($i == $tahun) ? 'selected' : '';
                                                            echo "<option value='$i' $selected>$i</option>";
                                                        }
                                                        ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Custom Range Filter -->
                                    <div id="custom_filter" class="col-md-4" style="display: none;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="control-label">Dari Tanggal:</label>
                                                    <input type="date" name="tgl_dari" class="form-control" 
                                                           value="<?php echo isset($_GET['tgl_dari']) ? $_GET['tgl_dari'] : ''; ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="control-label">Sampai Tanggal:</label>
                                                    <input type="date" name="tgl_sampai" class="form-control" 
                                                           value="<?php echo isset($_GET['tgl_sampai']) ? $_GET['tgl_sampai'] : ''; ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="control-label">&nbsp;</label>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <button type="submit" class="btn btn-primary btn-block">
                                                        <i class="fas fa-search"></i> Filter
                                                    </button>
                                                </div>
                                                <div class="col-md-6">
                                                    <button type="button" class="btn btn-success btn-block" onclick="exportToCSV()">
                                                        <i class="fas fa-download"></i> CSV
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <script>
                    function togglePeriodeOptions() {
                        var periodeType = document.getElementById('periode_type').value;
                        var bulananFilter = document.getElementById('bulanan_filter');
                        var customFilter = document.getElementById('custom_filter');
                        
                        if (periodeType === 'custom') {
                            bulananFilter.style.display = 'none';
                            customFilter.style.display = 'block';
                        } else {
                            bulananFilter.style.display = 'block';
                            customFilter.style.display = 'none';
                        }
                    }
                    
                    // Initialize on page load
                    document.addEventListener('DOMContentLoaded', function() {
                        togglePeriodeOptions();
                    });
                    
                    function exportToCSV() {
                        var currentUrl = new URL(window.location.href);
                        currentUrl.searchParams.set('export', 'csv');
                        window.location.href = currentUrl.toString();
                    }
                    </script>
                            <i class="fas fa-search"></i> Tampilkan
                        </button>
                    </form>
                    
                    <?php
                    // Display periode information
                    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
                        echo "<h4>Periode: " . date('d/m/Y', strtotime($tgl_dari)) . " - " . date('d/m/Y', strtotime($tgl_sampai)) . "</h4>";
                    } else {
                        $bulan_nama = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April',
                                       '05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus',
                                       '09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
                        echo "<h4>Periode: " . $bulan_nama[$bulan] . ' ' . $tahun . "</h4>";
                    }
                    
                    // Display selected travel if filtered
                    if(!empty($travel_name)) {
                        echo "<h5><i class='fas fa-filter'></i> Filter: <strong class='text-info'>" . htmlspecialchars($travel_name) . "</strong></h5>";
                    } else {
                        echo "<h5><i class='fas fa-list'></i> Menampilkan: <strong class='text-success'>Semua Travel/Agen</strong></h5>";
                    }
                    ?>
                    <hr>
                    
                    <!-- Tabel Laporan -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="25%">Nama Travel</th>
                                    <th width="15%">Contact Person</th>
                                    <th width="12%">Vaksinasi Selesai</th>
                                    <th width="15%">Fee per Pasien</th>
                                    <th width="15%">Total Fee</th>
                                    <th width="8%">Detail</th>
                                    <th width="5%">Bank Info</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Build query based on travel names from permohonan_vaksinasi table - only count completed vaccinations
                                $travel_filter = "";
                                if(!empty($travel_name)) {
                                    $travel_name_safe = mysqli_real_escape_string($koneksi, $travel_name);
                                    $travel_filter = " AND p.nama_travel = '$travel_name_safe'";
                                }
                                
                                if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
                                    $query = "SELECT 
                                                p.nama_travel,
                                                COUNT(p.id) as total_transaksi,
                                                35000 as fee_rupiah,
                                                (35000 * COUNT(p.id)) as total_fee_rupiah,
                                                MIN(p.tgl_permohonan) as first_transaction,
                                                MAX(p.tgl_permohonan) as last_transaction
                                            FROM permohonan_vaksinasi p
                                            WHERE DATE(p.tgl_permohonan) BETWEEN '$tgl_dari' AND '$tgl_sampai'
                                                AND p.no_batch IS NOT NULL AND p.no_batch != ''
                                                AND p.nomor_icv IS NOT NULL AND p.nomor_icv != ''
                                                AND p.nama_travel IS NOT NULL AND p.nama_travel != ''
                                                $travel_filter
                                            GROUP BY p.nama_travel
                                            ORDER BY total_fee_rupiah DESC";
                                } else {
                                    $query = "SELECT 
                                                p.nama_travel,
                                                COUNT(p.id) as total_transaksi,
                                                35000 as fee_rupiah,
                                                (35000 * COUNT(p.id)) as total_fee_rupiah,
                                                MIN(p.tgl_permohonan) as first_transaction,
                                                MAX(p.tgl_permohonan) as last_transaction
                                            FROM permohonan_vaksinasi p
                                            WHERE MONTH(p.tgl_permohonan) = '$bulan'
                                                AND YEAR(p.tgl_permohonan) = '$tahun'
                                                AND p.no_batch IS NOT NULL AND p.no_batch != ''
                                                AND p.nomor_icv IS NOT NULL AND p.nomor_icv != ''
                                                AND p.nama_travel IS NOT NULL AND p.nama_travel != ''
                                                $travel_filter
                                            GROUP BY p.nama_travel
                                            ORDER BY total_fee_rupiah DESC";
                                }
                                
                                $result = bukaquery($query);
                                if($result && mysqli_num_rows($result) > 0) {
                                    $no = 1;
                                    $total_pasien = 0;
                                    $grand_total_fee = 0;
                                    while($row = mysqli_fetch_assoc($result)) {
                                        $total_pasien += $row['total_transaksi'];
                                        $grand_total_fee += $row['total_fee_rupiah'];
                                        
                                        // Format Rupiah
                                        $fee_per_pasien = number_format($row['fee_rupiah'], 0, ',', '.');
                                        $total_fee = number_format($row['total_fee_rupiah'], 0, ',', '.');
                                        
                                        echo "<tr>";
                                        echo "<td class='text-center'>{$no}</td>";
                                        echo "<td><strong>{$row['nama_travel']}</strong></td>";
                                        echo "<td>-<br><small class='text-muted'>-</small></td>";
                                        echo "<td class='text-center'><span class='label label-info'>{$row['total_transaksi']} pasien</span></td>";
                                        echo "<td class='text-right'><strong>Rp {$fee_per_pasien}</strong></td>";
                                        echo "<td class='text-right'><strong class='text-success'>Rp {$total_fee}</strong></td>";
                                        echo "<td class='text-center'>";
                                        if($row['total_transaksi'] > 0) {
                                            echo "<button class='btn btn-xs btn-primary' onclick='showDetailTransaksi(\"{$row['nama_travel']}\")' title='Lihat Detail Transaksi'>";
                                            echo "<i class='fas fa-search'></i>";
                                            echo "</button>";
                                        } else {
                                            echo "<span class='text-muted'>-</span>";
                                        }
                                        echo "</td>";
                                        echo "<td class='text-center'>";
                                        echo "<span class='text-muted'>-</span>";
                                        echo "</td>";
                                        echo "</tr>";
                                        $no++;
                                    }
                                    // Total row
                                    $grand_total_formatted = number_format($grand_total_fee, 0, ',', '.');
                                    echo "<tr class='success' style='font-weight: bold; background-color: #d4edda;'>";
                                    echo "<td colspan='3' class='text-right'><strong><i class='fas fa-calculator'></i> TOTAL KESELURUHAN</strong></td>";
                                    echo "<td class='text-center'><strong>{$total_pasien} pasien</strong></td>";
                                    echo "<td colspan='1'></td>";
                                    echo "<td class='text-right'><strong class='text-success' style='font-size: 16px;'>Rp {$grand_total_formatted}</strong></td>";
                                    echo "<td colspan='2'></td>";
                                    echo "</tr>";
                                } else {
                                    echo "<tr><td colspan='8' class='text-center text-muted'>";
                                    if ($periode_type == 'custom' && !empty($tgl_dari) && !empty($tgl_sampai)) {
                                        echo "<i class='fas fa-info-circle'></i> Belum ada data transaksi pada periode " . date('d/m/Y', strtotime($tgl_dari)) . " - " . date('d/m/Y', strtotime($tgl_sampai));
                                    } else {
                                        echo "<i class='fas fa-info-circle'></i> Belum ada data transaksi pada periode " . date('F Y', mktime(0, 0, 0, $bulan, 1, $tahun));
                                    }
                                    echo "</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Detail Transaksi per Travel -->
                    <h4 style="margin-top: 30px;">Detail Transaksi</h4>
                    <hr>
                    
                    <?php
                    // Query detail per travel
                    $query2 = "SELECT 
                                t.nama_travel,
                                p.no_rkm_medis,
                                pas.nm_pasien,
                                p.no_paspor,
                                p.jenis_vaksinasi,
                                p.tgl_permohonan,
                                p.persentase_fee
                            FROM permohonan_vaksinasi p
                            JOIN travel_agen t ON p.travel_id = t.id
                            JOIN pasien pas ON p.no_rkm_medis = pas.no_rkm_medis
                            WHERE MONTH(p.tgl_permohonan) = '$bulan'
                            AND YEAR(p.tgl_permohonan) = '$tahun'
                            ORDER BY t.nama_travel, p.tgl_permohonan DESC";
                    
                    $result2 = bukaquery($query2);
                    if($result2 && mysqli_num_rows($result2) > 0) {
                        $current_travel = '';
                        $no_detail = 1;
                        
                        echo "<div class='table-responsive'>";
                        while($row = mysqli_fetch_assoc($result2)) {
                            // Header per travel
                            if($current_travel != $row['nama_travel']) {
                                if($current_travel != '') {
                                    echo "</tbody></table><br>";
                                }
                                $current_travel = $row['nama_travel'];
                                echo "<h5><i class='fas fa-building'></i> {$current_travel}</h5>";
                                echo "<table class='table table-bordered table-sm'>";
                                echo "<thead><tr>
                                        <th width='5%'>No</th>
                                        <th width='10%'>No. RM</th>
                                        <th width='20%'>Nama Pasien</th>
                                        <th width='15%'>No. Paspor</th>
                                        <th width='25%'>Jenis Vaksinasi</th>
                                        <th width='15%'>Tgl Permohonan</th>
                                        <th width='10%'>Fee (%)</th>
                                      </tr></thead><tbody>";
                                $no_detail = 1;
                            }
                            
                            echo "<tr>";
                            echo "<td class='text-center'>{$no_detail}</td>";
                            echo "<td>{$row['no_rkm_medis']}</td>";
                            echo "<td>{$row['nm_pasien']}</td>";
                            echo "<td>{$row['no_paspor']}</td>";
                            echo "<td><small>{$row['jenis_vaksinasi']}</small></td>";
                            echo "<td>" . date('d/m/Y H:i', strtotime($row['tgl_permohonan'])) . "</td>";
                            echo "<td class='text-center'>{$row['persentase_fee']}%</td>";
                            echo "</tr>";
                            $no_detail++;
                        }
                        echo "</tbody></table>";
                        echo "</div>";
                    } else {
                        echo "<p class='text-muted'>Tidak ada detail transaksi</p>";
                    }
                    ?>
                    
                    <div style="margin-top: 30px; text-align: center;">
                        <button onclick="window.print()" class="btn btn-success">
                            <i class="fas fa-print"></i> Cetak Laporan
                        </button>
                        <a href="kelola_travel.php" class="btn btn-primary">
                            <i class="fas fa-cog"></i> Kelola Travel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Detail Transaksi -->
    <div class="modal fade" id="detailTransaksiModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fas fa-list-alt"></i> Detail Transaksi - <span id="namaTravel"></span></h4>
                </div>
                <div class="modal-body">
                    <div id="detailTransaksiContent">
                        <div class="text-center">
                            <i class="fas fa-spinner fa-spin"></i> Memuat detail transaksi...
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" onclick="exportDetailToExcel()">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-danger" onclick="exportDetailToPDF()">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Info Bank -->
    <div class="modal fade" id="bankInfoModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fas fa-university"></i> Informasi Bank</h4>
                </div>
                <div class="modal-body">
                    <div id="bankInfoContent"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
    
    <script>
    // Global variables
    let currentTravelName = null;

    // Function to show detail transaksi
    function showDetailTransaksi(namaTravel) {
        currentTravelName = namaTravel;
        
        document.getElementById('namaTravel').textContent = namaTravel;
        document.getElementById('detailTransaksiContent').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat detail transaksi...</div>';
        
        $('#detailTransaksiModal').modal('show');
        
        // Get current filter parameters
        const periodeType = '<?php echo $periode_type; ?>';
        const bulan = '<?php echo $bulan; ?>';
        const tahun = '<?php echo $tahun; ?>';
        const tglDari = '<?php echo $tgl_dari; ?>';
        const tglSampai = '<?php echo $tgl_sampai; ?>';
        
        // Build URL with appropriate parameters
        let url = `?action=get_detail&travel_name=${encodeURIComponent(namaTravel)}&periode_type=${periodeType}`;
        if (periodeType === 'custom' && tglDari && tglSampai) {
            url += `&tgl_dari=${tglDari}&tgl_sampai=${tglSampai}`;
        } else {
            url += `&bulan=${bulan}&tahun=${tahun}`;
        }
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayDetailTransaksi(data.data, data.summary);
                } else {
                    document.getElementById('detailTransaksiContent').innerHTML = 
                        '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> ' + data.message + '</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('detailTransaksiContent').innerHTML = 
                    '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Terjadi kesalahan saat memuat data.</div>';
            });
    }

    // Function to display detail transaksi
    function displayDetailTransaksi(data, summary) {
        let html = '';
        
        // Summary info
        html += '<div class="row" style="margin-bottom: 20px;">';
        html += '<div class="col-md-4"><div class="panel panel-info"><div class="panel-body text-center">';
        html += '<h4 class="text-info">' + summary.total_pasien + '</h4><small>Total Pasien</small></div></div></div>';
        html += '<div class="col-md-4"><div class="panel panel-success"><div class="panel-body text-center">';
        html += '<h4 class="text-success">Rp ' + number_format(summary.fee_per_pasien) + '</h4><small>Fee per Pasien</small></div></div></div>';
        html += '<div class="col-md-4"><div class="panel panel-primary"><div class="panel-body text-center">';
        html += '<h4 class="text-primary">Rp ' + number_format(summary.total_fee) + '</h4><small>Total Fee</small></div></div></div>';
        html += '</div>';
        
        if (data.length > 0) {
            html += '<div class="table-responsive">';
            html += '<table class="table table-bordered table-striped table-hover">';
            html += '<thead><tr>';
            html += '<th width="5%">No</th>';
            html += '<th width="12%">No. RM</th>';
            html += '<th width="25%">Nama Pasien</th>';
            html += '<th width="15%">No. Paspor</th>';
            html += '<th width="25%">Jenis Vaksinasi</th>';
            html += '<th width="13%">Tgl Permohonan</th>';
            html += '<th width="5%">Fee</th>';
            html += '</tr></thead><tbody>';
            
            data.forEach((row, index) => {
                // Masking data sensitif
                let maskedRM = maskString(row.no_rkm_medis);
                let maskedNama = maskString(row.nm_pasien);
                let maskedPaspor = maskString(row.no_paspor);
                
                html += '<tr>';
                html += '<td class="text-center">' + (index + 1) + '</td>';
                html += '<td><strong>' + maskedRM + '</strong></td>';
                html += '<td>' + maskedNama + '</td>';
                html += '<td>' + maskedPaspor + '</td>';
                html += '<td><small>' + row.jenis_vaksinasi + '</small></td>';
                html += '<td>' + formatDate(row.tgl_permohonan) + '</td>';
                html += '<td class="text-right"><span class="label label-success">Rp ' + number_format(summary.fee_per_pasien) + '</span></td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
        } else {
            html += '<div class="alert alert-info"><i class="fas fa-info-circle"></i> Tidak ada transaksi pada periode ini.</div>';
        }
        
        document.getElementById('detailTransaksiContent').innerHTML = html;
    }

    // Function to show bank info
    function showBankInfo(bank, noRekening, atasNama) {
        let html = '<div class="panel panel-info">';
        html += '<div class="panel-heading"><strong><i class="fas fa-university"></i> Detail Rekening Bank</strong></div>';
        html += '<div class="panel-body">';
        html += '<table class="table table-borderless">';
        html += '<tr><td width="30%"><strong>Bank:</strong></td><td>' + bank + '</td></tr>';
        html += '<tr><td><strong>No. Rekening:</strong></td><td>' + noRekening + '</td></tr>';
        html += '<tr><td><strong>Atas Nama:</strong></td><td>' + atasNama + '</td></tr>';
        html += '</table>';
        html += '<div class="alert alert-warning"><small><i class="fas fa-info-circle"></i> Pastikan transfer ke rekening yang tepat untuk fee sharing.</small></div>';
        html += '</div></div>';
        
        document.getElementById('bankInfoContent').innerHTML = html;
        $('#bankInfoModal').modal('show');
    }

    // Helper functions
    function number_format(number) {
        return parseInt(number).toLocaleString('id-ID');
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit', 
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    // Function to mask sensitive data
    function maskString(str) {
        if (!str) return '';
        if (str.length <= 2) return '*'.repeat(str.length);
        
        const start = str.substring(0, 2);
        const end = str.length > 4 ? str.substring(str.length - 2) : '';
        const middle = '*'.repeat(Math.max(0, str.length - start.length - end.length));
        
        return start + middle + end;
    }

    // Export to PDF function
    function exportDetailToPDF() {
        if (currentTravelId && currentTravelName) {
            const periodeType = '<?php echo $periode_type; ?>';
            const bulan = '<?php echo $bulan; ?>';
            const tahun = '<?php echo $tahun; ?>';
            const tglDari = '<?php echo $tgl_dari; ?>';
            const tglSampai = '<?php echo $tgl_sampai; ?>';
            
            // Build URL with appropriate parameters
            let url = `?action=export_pdf&travel_id=${currentTravelId}&travel_name=${encodeURIComponent(currentTravelName)}&periode_type=${periodeType}`;
            if (periodeType === 'custom' && tglDari && tglSampai) {
                url += `&tgl_dari=${tglDari}&tgl_sampai=${tglSampai}`;
            } else {
                url += `&bulan=${bulan}&tahun=${tahun}`;
            }
            
            window.open(url, '_blank');
        }
    }

    // Export to Excel function
    function exportDetailToExcel() {
        if (currentTravelName) {
            const periodeType = '<?php echo $periode_type; ?>';
            const bulan = '<?php echo $bulan; ?>';
            const tahun = '<?php echo $tahun; ?>';
            const tglDari = '<?php echo $tgl_dari; ?>';
            const tglSampai = '<?php echo $tgl_sampai; ?>';
            
            // Build URL with appropriate parameters
            let url = `?action=export_excel&travel_name=${encodeURIComponent(currentTravelName)}&periode_type=${periodeType}`;
            if (periodeType === 'custom' && tglDari && tglSampai) {
                url += `&tgl_dari=${tglDari}&tgl_sampai=${tglSampai}`;
            } else {
                url += `&bulan=${bulan}&tahun=${tahun}`;
            }
            
            window.open(url, '_blank');
        }
    }
    </script>

    <style>
    @media print {
        .breadcrumb, .btn, form { display: none !important; }
        .panel-heading { background: #337ab7 !important; color: white !important; }
    }
    </style>
</body>
</html>
