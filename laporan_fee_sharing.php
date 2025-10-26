<?php
// Contoh halaman laporan sederhana untuk fee sharing
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once "conf/conf.php";
include_once "db_helper.php";

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Fee Sharing - SIMKES Khanza</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/modern.css">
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
                    <!-- Filter -->
                    <form method="GET" class="form-inline" style="margin-bottom: 20px;">
                        <div class="form-group">
                            <label>Bulan:</label>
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
                        <div class="form-group">
                            <label>Tahun:</label>
                            <select name="tahun" class="form-control">
                                <?php
                                for($i = 2023; $i <= 2030; $i++) {
                                    $selected = ($i == $tahun) ? 'selected' : '';
                                    echo "<option value='$i' $selected>$i</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Tampilkan
                        </button>
                    </form>
                    
                    <h4>Periode: <?php echo $bulan_nama[$bulan] . ' ' . $tahun; ?></h4>
                    <hr>
                    
                    <!-- Tabel Laporan -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Travel</th>
                                    <th>Contact Person</th>
                                    <th>Total Transaksi</th>
                                    <th>Fee (Rp.)</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Query untuk ambil data travel dengan jumlah transaksi
                                $query = "SELECT 
                                            t.id,
                                            t.nama_travel,
                                            t.contact_person,
                                            t.no_telp,
                                            t.bank,
                                            t.no_rekening,
                                            t.atas_nama,
                                            COUNT(p.id) as total_transaksi,
                                            AVG(p.persentase_fee) as avg_fee
                                        FROM travel_agen t
                                        LEFT JOIN permohonan_vaksinasi p ON t.id = p.travel_id
                                            AND MONTH(p.tgl_permohonan) = '$bulan'
                                            AND YEAR(p.tgl_permohonan) = '$tahun'
                                        WHERE t.status = 'aktif'
                                        GROUP BY t.id
                                        ORDER BY total_transaksi DESC";
                                
                                $result = bukaquery($query);
                                if($result && mysqli_num_rows($result) > 0) {
                                    $no = 1;
                                    $total_all = 0;
                                    while($row = mysqli_fetch_assoc($result)) {
                                        $total_all += $row['total_transaksi'];
                                        echo "<tr>";
                                        echo "<td class='text-center'>{$no}</td>";
                                        echo "<td><strong>{$row['nama_travel']}</strong></td>";
                                        echo "<td>{$row['contact_person']}<br><small>{$row['no_telp']}</small></td>";
                                        echo "<td class='text-center'><strong>{$row['total_transaksi']}</strong> transaksi</td>";
                                        echo "<td class='text-center'>" . number_format($row['avg_fee'], 2) . "%</td>";
                                        echo "<td><small>";
                                        if($row['bank']) {
                                            echo "Bank: {$row['bank']}<br>";
                                            echo "No. Rek: {$row['no_rekening']}<br>";
                                            echo "A/N: {$row['atas_nama']}";
                                        } else {
                                            echo "-";
                                        }
                                        echo "</small></td>";
                                        echo "</tr>";
                                        $no++;
                                    }
                                    // Total row
                                    echo "<tr class='info'>";
                                    echo "<td colspan='3' class='text-right'><strong>TOTAL</strong></td>";
                                    echo "<td class='text-center'><strong>{$total_all} transaksi</strong></td>";
                                    echo "<td colspan='2'></td>";
                                    echo "</tr>";
                                } else {
                                    echo "<tr><td colspan='6' class='text-center'>Belum ada data transaksi pada periode ini</td></tr>";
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
    
    <style>
    @media print {
        .breadcrumb, .btn, form { display: none !important; }
        .panel-heading { background: #337ab7 !important; color: white !important; }
    }
    </style>
</body>
</html>
