<?php
/**
 * Database Setup Checker untuk Pelayanan Vaksinasi
 * Version: 1.0 112025
 * File: check_database.php
 * Purpose: Memeriksa dan membuat tabel yang diperlukan untuk sistem vaksinasi
 */

// Include database connection
require_once 'conf/conf.php';
require_once 'db_helper.php';

// Function untuk mengecek apakah tabel ada
function tableExists($tableName) {
    global $koneksi;
    $query = "SHOW TABLES LIKE '$tableName'";
    $result = mysqli_query($koneksi, $query);
    return mysqli_num_rows($result) > 0;
}

// Function untuk mengecek struktur kolom tabel
function checkTableStructure($tableName, $expectedColumns) {
    global $koneksi;
    $query = "DESCRIBE $tableName";
    $result = mysqli_query($koneksi, $query);
    
    $actualColumns = array();
    if($result) {
        while($row = mysqli_fetch_assoc($result)) {
            $actualColumns[] = $row['Field'];
        }
    }
    
    $missingColumns = array_diff($expectedColumns, $actualColumns);
    return array(
        'exists' => !empty($actualColumns),
        'actual_columns' => $actualColumns,
        'missing_columns' => $missingColumns,
        'has_all_columns' => empty($missingColumns)
    );
}

// Function untuk membuat tabel jika belum ada
function createMissingTables() {
    global $koneksi;
    
    $tables = array();
    
    // 1. Tabel permohonan_vaksinasi
    $tables['permohonan_vaksinasi'] = "
        CREATE TABLE IF NOT EXISTS `permohonan_vaksinasi` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `no_rkm_medis` varchar(15) NOT NULL COMMENT 'No. Rekam Medis Pasien',
          `no_paspor` varchar(50) NOT NULL COMMENT 'Nomor Paspor',
          `negara_tujuan` varchar(100) DEFAULT NULL COMMENT 'Negara Tujuan',
          `tgl_berangkat` date DEFAULT NULL COMMENT 'Tanggal Keberangkatan',
          `jenis_vaksinasi` text NOT NULL COMMENT 'Jenis Vaksinasi (bisa multiple, dipisah koma)',
          `nama_travel` varchar(200) NOT NULL COMMENT 'Nama Travel/Agen',
          `alamat_travel` text DEFAULT NULL COMMENT 'Alamat Travel/Agen',
          `travel_id` int(11) DEFAULT NULL COMMENT 'ID Travel dari tabel travel_agen',
          `persentase_fee` decimal(5,2) DEFAULT 0.00 COMMENT 'Persentase Fee Sharing',
          `tgl_permohonan` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Tanggal Permohonan',
          `status` enum('Draft','Submitted','Approved','Rejected','Completed') DEFAULT 'Draft' COMMENT 'Status Permohonan',
          `created_at` datetime DEFAULT current_timestamp(),
          `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`),
          UNIQUE KEY `idx_no_rkm_medis` (`no_rkm_medis`),
          KEY `idx_tgl_permohonan` (`tgl_permohonan`),
          KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel Permohonan Vaksinasi'
    ";
    
    // 2. Tabel persetujuan_vaksinasi
    $tables['persetujuan_vaksinasi'] = "
        CREATE TABLE IF NOT EXISTS `persetujuan_vaksinasi` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `no_rkm_medis` varchar(15) NOT NULL COMMENT 'No. Rekam Medis Pasien',
          `nama_pembuat` varchar(200) NOT NULL COMMENT 'Nama Pembuat Pernyataan',
          `nik_pembuat` varchar(20) DEFAULT NULL COMMENT 'NIK Pembuat Pernyataan',
          `alamat_pembuat` text DEFAULT NULL COMMENT 'Alamat Pembuat Pernyataan',
          `no_tlp_pembuat` varchar(20) DEFAULT NULL COMMENT 'No. Telepon Pembuat Pernyataan',
          `hubungan` varchar(50) NOT NULL COMMENT 'Hubungan dengan Pasien',
          `pilihan_tindakan` json DEFAULT NULL COMMENT 'Pilihan Tindakan (JSON Array: Persetujuan/Izin)',
          `saksi_pasien` varchar(200) DEFAULT NULL COMMENT 'Saksi dari Pihak Pasien',
          `dokter_operator` varchar(200) NOT NULL COMMENT 'Nama Dokter/Operator',
          `saksi_klinik` varchar(200) NOT NULL COMMENT 'Saksi dari Pihak Klinik',
          `kd_dokter` varchar(20) DEFAULT NULL COMMENT 'Kode Dokter dari tabel dokter Khanza',
          `tgl_persetujuan` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Tanggal Persetujuan',
          `status` enum('Draft','Approved','Rejected') DEFAULT 'Draft' COMMENT 'Status Persetujuan',
          `created_at` datetime DEFAULT current_timestamp(),
          `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`),
          UNIQUE KEY `idx_no_rkm_medis` (`no_rkm_medis`),
          KEY `idx_tgl_persetujuan` (`tgl_persetujuan`),
          KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel Persetujuan/Izin Vaksinasi'
    ";
    
    // 3. Tabel penapisan_vaksinasi
    $tables['penapisan_vaksinasi'] = "
        CREATE TABLE IF NOT EXISTS `penapisan_vaksinasi` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `no_rkm_medis` varchar(15) NOT NULL COMMENT 'No. Rekam Medis Pasien',
          `jawaban` json NOT NULL COMMENT 'Jawaban Penapisan (JSON Object)',
          `keterangan` json DEFAULT NULL COMMENT 'Keterangan per Pertanyaan (JSON Object)',
          `diisi_oleh` varchar(200) NOT NULL COMMENT 'Nama Petugas yang Mengisi',
          `diverifikasi_oleh` varchar(200) NOT NULL COMMENT 'Nama Dokter yang Memverifikasi',
          `catatan_tambahan` text DEFAULT NULL COMMENT 'Catatan Tambahan',
          `tgl_penapisan` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Tanggal Penapisan',
          `status` enum('Draft','Completed','Reviewed') DEFAULT 'Draft' COMMENT 'Status Penapisan',
          `created_at` datetime DEFAULT current_timestamp(),
          `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`),
          UNIQUE KEY `idx_no_rkm_medis` (`no_rkm_medis`),
          KEY `idx_tgl_penapisan` (`tgl_penapisan`),
          KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel Penapisan Kontraindikasi Vaksinasi'
    ";
    
    $results = array();
    foreach($tables as $tableName => $createSQL) {
        $result = mysqli_query($koneksi, $createSQL);
        $results[$tableName] = $result;
    }
    
    return $results;
}

// Daftar tabel yang harus ada dan kolom-kolomnya
$requiredTables = array(
    'permohonan_vaksinasi' => array(
        'id', 'no_rkm_medis', 'no_paspor', 'negara_tujuan', 'tgl_berangkat', 
        'jenis_vaksinasi', 'nama_travel', 'alamat_travel', 'travel_id', 
        'persentase_fee', 'tgl_permohonan', 'status', 'created_at', 'updated_at'
    ),
    'persetujuan_vaksinasi' => array(
        'id', 'no_rkm_medis', 'nama_pembuat', 'nik_pembuat', 'alamat_pembuat', 
        'no_tlp_pembuat', 'hubungan', 'pilihan_tindakan', 'saksi_pasien', 
        'dokter_operator', 'saksi_klinik', 'kd_dokter', 'tgl_persetujuan', 
        'status', 'created_at', 'updated_at'
    ),
    'penapisan_vaksinasi' => array(
        'id', 'no_rkm_medis', 'jawaban', 'keterangan', 'diisi_oleh', 
        'diverifikasi_oleh', 'catatan_tambahan', 'tgl_penapisan', 
        'status', 'created_at', 'updated_at'
    ),
    'travel_agen' => array(
        'id', 'nama_travel', 'alamat', 'contact_person', 'no_telp', 
        'email', 'fee_rupiah', 'status', 'created_at', 'updated_at'
    )
);

// Jika diakses via browser, tampilkan hasil checking
if(isset($_GET['action']) && $_GET['action'] == 'check') {
    header('Content-Type: application/json');
    
    $checkResults = array();
    $allTablesOK = true;
    
    foreach($requiredTables as $tableName => $expectedColumns) {
        $tableInfo = checkTableStructure($tableName, $expectedColumns);
        $checkResults[$tableName] = $tableInfo;
        
        if(!$tableInfo['exists'] || !$tableInfo['has_all_columns']) {
            $allTablesOK = false;
        }
    }
    
    echo json_encode(array(
        'success' => true,
        'all_tables_ok' => $allTablesOK,
        'tables' => $checkResults,
        'database' => $database_vaksinasi
    ));
    exit;
}

// Jika diakses via browser untuk create tables
if(isset($_GET['action']) && $_GET['action'] == 'create') {
    header('Content-Type: application/json');
    
    $createResults = createMissingTables();
    $success = true;
    
    foreach($createResults as $tableName => $result) {
        if(!$result) {
            $success = false;
            break;
        }
    }
    
    echo json_encode(array(
        'success' => $success,
        'results' => $createResults,
        'message' => $success ? 'Semua tabel berhasil dibuat/diverifikasi' : 'Ada error dalam membuat tabel'
    ));
    exit;
}

// Jika diakses langsung, tampilkan interface
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup Checker - Pelayanan Vaksinasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .status-ok { color: #28a745; }
        .status-error { color: #dc3545; }
        .status-warning { color: #ffc107; }
        .table-responsive { max-height: 400px; overflow-y: auto; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-database"></i> Database Setup Checker - Pelayanan Vaksinasi
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Informasi:</strong> Tool ini akan memeriksa dan membuat tabel yang diperlukan untuk sistem pelayanan vaksinasi.
                        </div>
                        
                        <div class="mb-3">
                            <button id="btnCheck" class="btn btn-primary me-2">
                                <i class="fas fa-search"></i> Periksa Database
                            </button>
                            <button id="btnCreate" class="btn btn-success" disabled>
                                <i class="fas fa-plus"></i> Buat Tabel yang Hilang
                            </button>
                        </div>
                        
                        <div id="results"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Tabel yang Diperlukan</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Nama Tabel</th>
                                        <th>Deskripsi</th>
                                        <th>Kolom Utama</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><code>permohonan_vaksinasi</code></td>
                                        <td>Menyimpan data formulir permohonan vaksinasi</td>
                                        <td>no_rkm_medis, no_paspor, jenis_vaksinasi, nama_travel</td>
                                    </tr>
                                    <tr>
                                        <td><code>persetujuan_vaksinasi</code></td>
                                        <td>Menyimpan data formulir persetujuan/izin vaksinasi</td>
                                        <td>no_rkm_medis, nama_pembuat, hubungan, dokter_operator</td>
                                    </tr>
                                    <tr>
                                        <td><code>penapisan_vaksinasi</code></td>
                                        <td>Menyimpan data daftar tilik penapisan vaksinasi</td>
                                        <td>no_rkm_medis, jawaban, diisi_oleh, diverifikasi_oleh</td>
                                    </tr>
                                    <tr>
                                        <td><code>travel_agen</code></td>
                                        <td>Menyimpan data travel/agen (jika belum ada)</td>
                                        <td>nama_travel, alamat, fee_rupiah, status</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnCheck = document.getElementById('btnCheck');
            const btnCreate = document.getElementById('btnCreate');
            const results = document.getElementById('results');
            
            btnCheck.addEventListener('click', function() {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memeriksa...';
                this.disabled = true;
                
                fetch('?action=check')
                    .then(response => response.json())
                    .then(data => {
                        displayResults(data);
                        btnCreate.disabled = data.all_tables_ok;
                    })
                    .catch(error => {
                        results.innerHTML = '<div class="alert alert-danger">Error: ' + error.message + '</div>';
                    })
                    .finally(() => {
                        btnCheck.innerHTML = '<i class="fas fa-search"></i> Periksa Database';
                        btnCheck.disabled = false;
                    });
            });
            
            btnCreate.addEventListener('click', function() {
                if(!confirm('Yakin ingin membuat tabel yang hilang?')) return;
                
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuat Tabel...';
                this.disabled = true;
                
                fetch('?action=create')
                    .then(response => response.json())
                    .then(data => {
                        if(data.success) {
                            results.innerHTML = '<div class="alert alert-success"><i class="fas fa-check"></i> ' + data.message + '</div>';
                            // Re-check after creation
                            setTimeout(() => btnCheck.click(), 1000);
                        } else {
                            results.innerHTML = '<div class="alert alert-danger">Gagal membuat tabel. Periksa console untuk detail.</div>';
                            console.error('Create table error:', data);
                        }
                    })
                    .catch(error => {
                        results.innerHTML = '<div class="alert alert-danger">Error: ' + error.message + '</div>';
                    })
                    .finally(() => {
                        btnCreate.innerHTML = '<i class="fas fa-plus"></i> Buat Tabel yang Hilang';
                    });
            });
            
            function displayResults(data) {
                let html = '<div class="alert alert-' + (data.all_tables_ok ? 'success' : 'warning') + '">';
                html += '<h5><i class="fas fa-' + (data.all_tables_ok ? 'check' : 'exclamation-triangle') + '"></i> ';
                html += data.all_tables_ok ? 'Semua Tabel OK' : 'Ada Tabel yang Perlu Diperbaiki';
                html += '</h5>';
                html += '<small>Database: ' + data.database + '</small></div>';
                
                html += '<div class="table-responsive">';
                html += '<table class="table table-bordered table-sm">';
                html += '<thead><tr><th>Tabel</th><th>Status</th><th>Kolom</th><th>Missing</th></tr></thead>';
                html += '<tbody>';
                
                for(const [tableName, info] of Object.entries(data.tables)) {
                    const statusClass = info.exists && info.has_all_columns ? 'status-ok' : 'status-error';
                    const statusIcon = info.exists && info.has_all_columns ? 'check' : 'times';
                    const statusText = info.exists && info.has_all_columns ? 'OK' : (info.exists ? 'Kolom Kurang' : 'Tidak Ada');
                    
                    html += '<tr>';
                    html += '<td><code>' + tableName + '</code></td>';
                    html += '<td class="' + statusClass + '"><i class="fas fa-' + statusIcon + '"></i> ' + statusText + '</td>';
                    html += '<td><small>' + info.actual_columns.length + ' kolom</small></td>';
                    html += '<td>' + (info.missing_columns.length > 0 ? '<small class="text-danger">' + info.missing_columns.join(', ') + '</small>' : '-') + '</td>';
                    html += '</tr>';
                }
                
                html += '</tbody></table></div>';
                results.innerHTML = html;
            }
            
            // Auto-check on load
            btnCheck.click();
        });
    </script>
</body>
</html>