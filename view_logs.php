<?php
/**
 * Access Log Viewer
 * File: view_logs.php
 * Purpose: View and filter access logs
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once "conf/conf.php";
include_once "backup_and_log.php";

// Set session untuk akses form
if (!isset($_SESSION['ses_admin_pelayanan_vaksinasi'])) {
    $_SESSION['ses_admin_pelayanan_vaksinasi'] = "admin";
}

// Log page access
logUserAction('PAGE_ACCESS', 'Accessed log viewer page', 'view_logs.php');

// Handle filters
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
$action_type = isset($_GET['action_type']) ? trim($_GET['action_type']) : '';
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

// Get logs with filters
$logs = getAccessLogs($limit, $action_type, $start_date, $end_date);

// Get unique action types for filter
$action_types_query = "SELECT DISTINCT action_type FROM access_log ORDER BY action_type";
$action_types_result = mysqli_query($koneksi, $action_types_query);
$action_types = [];
if ($action_types_result) {
    while ($row = mysqli_fetch_assoc($action_types_result)) {
        $action_types[] = $row['action_type'];
    }
}

$page_title = "Log Akses Sistem - Klinik Asy-Syifa'";
include_once __DIR__.'/includes/header.php';
?>

<style>
.log-table {
    font-size: 12px;
}

.log-table th {
    background-color: #337ab7 !important;
    color: white !important;
    text-align: center !important;
    font-weight: bold !important;
}

.log-table td {
    vertical-align: middle !important;
    padding: 6px 8px !important;
}

.action-badge {
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: bold;
    text-transform: uppercase;
}

.action-PAGE_ACCESS { background-color: #5bc0de; color: white; }
.action-UPDATE_BATCH_ICV { background-color: #5cb85c; color: white; }
.action-EXPORT_EXCEL { background-color: #f0ad4e; color: white; }
.action-EXPORT_CSV { background-color: #f0ad4e; color: white; }
.action-MANUAL_BACKUP { background-color: #d9534f; color: white; }
.action-DAILY_BACKUP { background-color: #337ab7; color: white; }
.action-ERROR { background-color: #d9534f; color: white; }

.ip-highlight {
    font-family: monospace;
    font-weight: bold;
    color: #337ab7;
}

.details-cell {
    max-width: 300px;
    word-wrap: break-word;
    font-size: 11px;
}
</style>

<div class="container">
    <!-- Breadcrumb -->
    <div class="breadcrumb fade-in" style="margin-bottom: 20px;">
        <a href="index.php"><i class="fas fa-home"></i> Dashboard</a> / 
        <span>Log Akses Sistem</span>
    </div>

    <!-- Filter Form -->
    <div class="card fade-in" style="margin-bottom: 20px;">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <i class="fas fa-filter"></i> Filter Log Akses
                <a href="index.php" class="btn btn-info btn-sm" style="float: right; margin-top: -5px;">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
            <div class="panel-body">
                <form method="get" action="" class="form-inline">
                    <div class="form-group" style="margin-right: 15px;">
                        <label style="margin-right: 5px;">Limit:</label>
                        <select name="limit" class="form-control">
                            <option value="50" <?php echo ($limit == 50) ? 'selected' : ''; ?>>50 records</option>
                            <option value="100" <?php echo ($limit == 100) ? 'selected' : ''; ?>>100 records</option>
                            <option value="200" <?php echo ($limit == 200) ? 'selected' : ''; ?>>200 records</option>
                            <option value="500" <?php echo ($limit == 500) ? 'selected' : ''; ?>>500 records</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-right: 15px;">
                        <label style="margin-right: 5px;">Action Type:</label>
                        <select name="action_type" class="form-control">
                            <option value="">-- Semua Action --</option>
                            <?php foreach ($action_types as $type): ?>
                            <option value="<?php echo $type; ?>" <?php echo ($action_type == $type) ? 'selected' : ''; ?>>
                                <?php echo $type; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-right: 15px;">
                        <label style="margin-right: 5px;">Start Date:</label>
                        <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                    </div>
                    
                    <div class="form-group" style="margin-right: 15px;">
                        <label style="margin-right: 5px;">End Date:</label>
                        <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    
                    <a href="view_logs.php" class="btn btn-default" style="margin-left: 10px;">
                        <i class="fas fa-refresh"></i> Reset
                    </a>
                </form>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row" style="margin-bottom: 20px;">
        <?php
        // Get statistics
        $total_logs = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as count FROM access_log"));
        $today_logs = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as count FROM access_log WHERE DATE(created_at) = CURDATE()"));
        $unique_ips = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(DISTINCT user_ip) as count FROM access_log"));
        $recent_backups = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as count FROM access_log WHERE action_type LIKE '%BACKUP%' AND DATE(created_at) = CURDATE()"));
        ?>
        <div class="col-md-3">
            <div class="panel panel-primary">
                <div class="panel-body text-center">
                    <h4><?php echo $total_logs['count']; ?></h4>
                    <p>Total Log Entries</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-info">
                <div class="panel-body text-center">
                    <h4><?php echo $today_logs['count']; ?></h4>
                    <p>Today's Activities</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-warning">
                <div class="panel-body text-center">
                    <h4><?php echo $unique_ips['count']; ?></h4>
                    <p>Unique IP Addresses</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-success">
                <div class="panel-body text-center">
                    <h4><?php echo $recent_backups['count']; ?></h4>
                    <p>Today's Backups</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="panel panel-default">
            <div class="panel-heading">
                <i class="fas fa-list"></i> Log Akses 
                <span class="badge"><?php echo count($logs); ?> records</span>
                <?php if (!empty($action_type) || !empty($start_date) || !empty($end_date)): ?>
                <small class="text-muted">(Filtered)</small>
                <?php endif; ?>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped log-table">
                        <thead>
                            <tr>
                                <th width="15%">Tanggal & Waktu</th>
                                <th width="12%">IP Address</th>
                                <th width="15%">Action Type</th>
                                <th width="40%">Action Details</th>
                                <th width="13%">Page</th>
                                <th width="5%">Session</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($logs)): ?>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                    <td class="ip-highlight"><?php echo $log['user_ip']; ?></td>
                                    <td>
                                        <span class="action-badge action-<?php echo $log['action_type']; ?>">
                                            <?php echo $log['action_type']; ?>
                                        </span>
                                    </td>
                                    <td class="details-cell">
                                        <?php echo htmlspecialchars($log['action_details']); ?>
                                    </td>
                                    <td>
                                        <small><code><?php echo $log['page_accessed']; ?></code></small>
                                    </td>
                                    <td>
                                        <small><?php echo substr($log['session_id'], 0, 8); ?>...</small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <em>Tidak ada log ditemukan</em>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="text-center" style="margin-top: 20px;">
        <a href="setup_database.php" class="btn btn-warning">
            <i class="fas fa-database"></i> Database Setup
        </a>
        <a href="laporan_vaksinasi.php" class="btn btn-success">
            <i class="fas fa-chart-line"></i> Laporan Vaksinasi
        </a>
        <a href="laporan_fee_sharing.php" class="btn btn-info">
            <i class="fas fa-money-bill"></i> Fee Sharing
        </a>
    </div>
</div>

<script>
$(document).ready(function() {
    // Auto refresh every 30 seconds
    setTimeout(function() {
        location.reload();
    }, 30000);
});
</script>

<?php include_once __DIR__.'/includes/footer.php'; ?>