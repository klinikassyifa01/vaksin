<?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include_once "conf/command.php";
    include_once "conf/conf.php";
    include_once "db_helper.php";
    
    // Set session untuk akses form
    if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
        $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
    }
    
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    $id = isset($_GET['id']) ? cleanInput($_GET['id']) : '';
    
    // Handle form submission
    if($_SERVER['REQUEST_METHOD'] == 'POST') {
        $nama_travel = cleanInput($_POST['nama_travel']);
        $alamat = cleanInput($_POST['alamat']);
        $no_telp = cleanInput($_POST['no_telp']);
        $email = cleanInput($_POST['email']);
        $contact_person = cleanInput($_POST['contact_person']);
        $fee_rupiah = cleanInput($_POST['fee_rupiah']);
        $no_rekening = cleanInput($_POST['no_rekening']);
        $bank = cleanInput($_POST['bank']);
        $atas_nama = cleanInput($_POST['atas_nama']);
        $status = cleanInput($_POST['status']);
        $keterangan = cleanInput($_POST['keterangan']);
        
        if(isset($_POST['id']) && !empty($_POST['id'])) {
            // Update
            $id = cleanInput($_POST['id']);
            $query = "UPDATE travel_agen SET 
                      nama_travel='$nama_travel', 
                      alamat='$alamat', 
                      no_telp='$no_telp', 
                      email='$email',
                      contact_person='$contact_person',
                      fee_rupiah='$fee_rupiah',
                      no_rekening='$no_rekening',
                      bank='$bank',
                      atas_nama='$atas_nama',
                      status='$status',
                      keterangan='$keterangan'
                      WHERE id='$id'";
            if(eksekusiQuery($query)) {
                $message = "<div class='alert alert-success'>✓ Data travel berhasil diupdate!</div>";
            } else {
                $message = "<div class='alert alert-danger'>✗ Gagal update data!</div>";
            }
        } else {
            // Insert
            $query = "INSERT INTO travel_agen 
                      (nama_travel, alamat, no_telp, email, contact_person, fee_rupiah, no_rekening, bank, atas_nama, status, keterangan) 
                      VALUES 
                      ('$nama_travel', '$alamat', '$no_telp', '$email', '$contact_person', '$fee_rupiah', '$no_rekening', '$bank', '$atas_nama', '$status', '$keterangan')";
            if(eksekusiQuery($query)) {
                $message = "<div class='alert alert-success'>✓ Data travel berhasil disimpan!</div>";
            } else {
                $message = "<div class='alert alert-danger'>✗ Gagal menyimpan data!</div>";
            }
        }
        $action = 'list';
    }
    
    // Handle delete
    if($action == 'delete' && !empty($id)) {
        $query = "UPDATE travel_agen SET status='nonaktif' WHERE id='$id'";
        if(eksekusiQuery($query)) {
            $message = "<div class='alert alert-success'>✓ Travel berhasil dinonaktifkan!</div>";
        } else {
            $message = "<div class='alert alert-danger'>✗ Gagal menonaktifkan travel!</div>";
        }
        $action = 'list';
    }
    
    // Handle permanent delete
    if($action == 'hapus' && !empty($id)) {
        // Cek apakah travel masih digunakan dalam permohonan vaksinasi
        $check_query = "SELECT COUNT(*) as jumlah FROM permohonan_vaksinasi WHERE travel_id='$id'";
        $check_result = bukaquery($check_query);
        $check_data = mysqli_fetch_assoc($check_result);
        
        if($check_data['jumlah'] > 0) {
            $message = "<div class='alert alert-warning'>⚠ Travel tidak dapat dihapus karena masih terdapat {$check_data['jumlah']} permohonan vaksinasi yang menggunakan travel ini!</div>";
        } else {
            $query = "DELETE FROM travel_agen WHERE id='$id'";
            if(eksekusiQuery($query)) {
                $message = "<div class='alert alert-success'>✓ Travel berhasil dihapus permanen!</div>";
            } else {
                $message = "<div class='alert alert-danger'>✗ Gagal menghapus travel!</div>";
            }
        }
        $action = 'list';
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Travel/Agen - SIMKES Khanza</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
    <div class="container">
        <div class="breadcrumb fade-in">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
            <span>Kelola Travel/Agen</span>
        </div>
        
        <div class="card fade-in">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <i class="fas fa-building"></i> Manajemen Travel/Agen untuk Fee Sharing
                    <a href="index.php" class="btn btn-info btn-sm" style="float: right;">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
                <div class="panel-body">
                    <?php if(isset($message)) echo $message; ?>
                    
                    <?php if($action == 'list'): ?>
                    <!-- List View -->
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-success" onclick="window.location='?action=add'">
                                <i class="fas fa-plus"></i> Tambah Travel Baru
                            </button>
                            <hr>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th width="5%">No</th>
                                            <th width="20%">Nama Travel</th>
                                            <th width="25%">Alamat</th>
                                            <th width="15%">Contact Person</th>
                                            <th width="10%">Fee (Rp)</th>
                                            <th width="10%">Status</th>
                                            <th width="18%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "SELECT * FROM travel_agen ORDER BY nama_travel ASC";
                                        $result = bukaquery($query);
                                        if($result && mysqli_num_rows($result) > 0) {
                                            $no = 1;
                                            while($row = mysqli_fetch_assoc($result)) {
                                                $status_class = $row['status'] == 'aktif' ? 'success' : 'danger';
                                                echo "<tr>";
                                                echo "<td class='text-center'>{$no}</td>";
                                                echo "<td><strong>{$row['nama_travel']}</strong><br><small>{$row['no_telp']}</small></td>";
                                                echo "<td><small>{$row['alamat']}</small></td>";
                                                echo "<td>{$row['contact_person']}</td>";
                                                echo "<td class='text-center'><strong>Rp " . number_format($row['fee_rupiah'], 0, ',', '.') . "</strong></td>";
                                                echo "<td class='text-center'><span class='label label-{$status_class}'>{$row['status']}</span></td>";
                                                echo "<td class='text-center'>
                                                        <a href='?action=edit&id={$row['id']}' class='btn btn-warning btn-xs' title='Edit Travel'>
                                                            <i class='fas fa-edit'></i> Edit
                                                        </a>";
                                                if($row['status'] == 'aktif') {
                                                    echo "<a href='?action=delete&id={$row['id']}' class='btn btn-info btn-xs' onclick='return confirm(\"Yakin ingin menonaktifkan travel ini?\")' title='Nonaktifkan Travel'>
                                                            <i class='fas fa-ban'></i> Nonaktif
                                                        </a>";
                                                }
                                                echo "<a href='?action=hapus&id={$row['id']}' class='btn btn-danger btn-xs' onclick='return confirm(\"PERHATIAN: Data akan dihapus permanen!\\n\\nYakin ingin menghapus travel {$row['nama_travel']}?\")' title='Hapus Permanen'>
                                                            <i class='fas fa-trash'></i> Hapus
                                                        </a>
                                                      </td>";
                                                echo "</tr>";
                                                $no++;
                                            }
                                        } else {
                                            echo "<tr><td colspan='7' class='text-center'>Belum ada data travel</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <?php elseif($action == 'add' || $action == 'edit'): ?>
                    <!-- Form View -->
                    <?php
                    $data = array(
                        'id' => '',
                        'nama_travel' => '',
                        'alamat' => '',
                        'no_telp' => '',
                        'email' => '',
                        'contact_person' => '',
                        'fee_rupiah' => '0',
                        'no_rekening' => '',
                        'bank' => '',
                        'atas_nama' => '',
                        'status' => 'aktif',
                        'keterangan' => ''
                    );
                    
                    if($action == 'edit' && !empty($id)) {
                        $query = "SELECT * FROM travel_agen WHERE id='$id'";
                        $result = bukaquery($query);
                        if($result && mysqli_num_rows($result) > 0) {
                            $data = mysqli_fetch_assoc($result);
                        }
                    }
                    ?>
                    <h4><?php echo $action == 'edit' ? 'Edit' : 'Tambah'; ?> Travel/Agen</h4>
                    <hr>
                    <form method="POST" action="">
                        <input type="hidden" name="id" value="<?php echo $data['id']; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nama Travel/Agen: <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_travel" class="form-control" value="<?php echo $data['nama_travel']; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Contact Person:</label>
                                    <input type="text" name="contact_person" class="form-control" value="<?php echo $data['contact_person']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Alamat: <span class="text-danger">*</span></label>
                                    <textarea name="alamat" class="form-control" rows="3" required><?php echo $data['alamat']; ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>No. Telepon:</label>
                                    <input type="text" name="no_telp" class="form-control" value="<?php echo $data['no_telp']; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Email:</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo $data['email']; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Fee Sharing (Rp): <span class="text-danger">*</span></label>
                                    <input type="number" step="1" name="fee_rupiah" class="form-control" value="<?php echo $data['fee_rupiah']; ?>" required placeholder="Contoh: 50000">
                                    <small class="text-muted">Masukkan nominal dalam rupiah</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="panel panel-info">
                            <div class="panel-heading">Informasi Rekening untuk Transfer Fee</div>
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Bank:</label>
                                            <input type="text" name="bank" class="form-control" value="<?php echo $data['bank']; ?>" placeholder="Contoh: BCA, Mandiri, BNI">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>No. Rekening:</label>
                                            <input type="text" name="no_rekening" class="form-control" value="<?php echo $data['no_rekening']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Atas Nama:</label>
                                            <input type="text" name="atas_nama" class="form-control" value="<?php echo $data['atas_nama']; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status:</label>
                                    <select name="status" class="form-control">
                                        <option value="aktif" <?php echo $data['status']=='aktif'?'selected':''; ?>>Aktif</option>
                                        <option value="nonaktif" <?php echo $data['status']=='nonaktif'?'selected':''; ?>>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Keterangan:</label>
                                    <textarea name="keterangan" class="form-control" rows="3"><?php echo $data['keterangan']; ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan
                            </button>
                            <a href="?" class="btn btn-default">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
