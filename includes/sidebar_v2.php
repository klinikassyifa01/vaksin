<?php
/**
 * Sidebar Navigation Component v2
 * File: includes/sidebar_v2.php
 * Purpose: Collapsible sidebar menu for navigation
 * Version: 2.0
 * Date: November 28, 2025
 */

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar Toggle Button (Fixed Position) -->
<div id="sidebar-toggle" class="sidebar-toggle">
    <i id="sidebar-toggle-icon" class="fas fa-bars"></i>
</div>

<!-- Sidebar Overlay -->
<div id="sidebar-overlay" class="sidebar-overlay"></div>

<!-- Sidebar Menu -->
<nav id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-clinic-medical text-primary"></i>
            <span>Klinik Vaksinasi</span>
        </div>
        <div class="sidebar-header-controls">
            <!-- Toggle Button inside sidebar -->
            <button id="sidebar-toggle-inside" class="sidebar-toggle-inside" title="Collapse Sidebar">
                <i class="fas fa-chevron-left"></i>
            </button>
            <!-- Close Button -->
            <button id="sidebar-close" class="sidebar-close" title="Close Sidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <div class="sidebar-content">
        <ul class="sidebar-menu">
            <!-- Dashboard -->
            <li class="sidebar-item <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <a href="index.php" class="sidebar-link" data-tooltip="Dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <!-- Separator -->
            <li class="sidebar-separator"></li>

            <!-- Laporan Section -->
            <li class="sidebar-section">
                <span class="sidebar-section-title">
                    <i class="fas fa-chart-line"></i> LAPORAN
                </span>
            </li>

            <li class="sidebar-item <?php echo ($current_page == 'laporan_vaksinasi.php') ? 'active' : ''; ?>">
                <a href="laporan_vaksinasi.php" class="sidebar-link" data-tooltip="Laporan Vaksinasi">
                    <i class="fas fa-syringe"></i>
                    <span>Laporan Vaksinasi</span>
                    <div class="sidebar-badge">
                        <?php
                        // Count current month vaccinations
                        if (isset($koneksi)) {
                            $current_month = date('n');
                            $current_year = date('Y');
                            $count_query = "SELECT COUNT(*) as count FROM permohonan_vaksinasi 
                                          WHERE MONTH(tgl_permohonan) = $current_month 
                                          AND YEAR(tgl_permohonan) = $current_year";
                            $count_result = bukaquery($count_query);
                            if ($count_result) {
                                $count_data = mysqli_fetch_assoc($count_result);
                                echo $count_data['count'];
                            } else {
                                echo '0';
                            }
                        } else {
                            echo '0';
                        }
                        ?>
                    </div>
                </a>
            </li>

            <li class="sidebar-item <?php echo ($current_page == 'laporan_fee_sharing.php') ? 'active' : ''; ?>">
                <a href="laporan_fee_sharing.php" class="sidebar-link" data-tooltip="Laporan Fee Sharing">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Laporan Fee Sharing</span>
                </a>
            </li>

            <!-- Separator -->
            <li class="sidebar-separator"></li>

            <!-- Management Section -->
            <li class="sidebar-section">
                <span class="sidebar-section-title">
                    <i class="fas fa-cogs"></i> MANAJEMEN
                </span>
            </li>

            <li class="sidebar-item <?php echo ($current_page == 'kelola_travel.php') ? 'active' : ''; ?>">
                <a href="kelola_travel.php" class="sidebar-link" data-tooltip="Kelola Travel/Agen">
                    <i class="fas fa-building"></i>
                    <span>Kelola Travel/Agen</span>
                    <div class="sidebar-badge badge-warning">
                        <?php
                        // Count active travel agencies
                        if (isset($koneksi)) {
                            $travel_query = "SELECT COUNT(*) as count FROM travel_agen WHERE status = 'aktif'";
                            $travel_result = bukaquery($travel_query);
                            if ($travel_result) {
                                $travel_data = mysqli_fetch_assoc($travel_result);
                                echo $travel_data['count'];
                            } else {
                                echo '0';
                            }
                        } else {
                            echo '0';
                        }
                        ?>
                    </div>
                </a>
            </li>

            <!-- Separator -->
            <li class="sidebar-separator"></li>

            <!-- System Section -->
            <li class="sidebar-section">
                <span class="sidebar-section-title">
                    <i class="fas fa-shield-alt"></i> SISTEM
                </span>
            </li>

            <li class="sidebar-item <?php echo ($current_page == 'view_logs.php') ? 'active' : ''; ?>">
                <a href="view_logs.php" class="sidebar-link" data-tooltip="Log Aktivitas">
                    <i class="fas fa-history"></i>
                    <span>Log Aktivitas</span>
                    <div class="sidebar-badge badge-info">
                        <?php
                        // Count today's logs
                        if (isset($koneksi)) {
                            $log_query = "SELECT COUNT(*) as count FROM access_log WHERE DATE(created_at) = CURDATE()";
                            $log_result = bukaquery($log_query);
                            if ($log_result) {
                                $log_data = mysqli_fetch_assoc($log_result);
                                echo $log_data['count'];
                            } else {
                                echo '0';
                            }
                        } else {
                            echo '0';
                        }
                        ?>
                    </div>
                </a>
            </li>

            <!-- Additional Menu Items -->
            <li class="sidebar-item">
                <a href="#" class="sidebar-link" data-tooltip="Backup Database" onclick="createManualBackup()">
                    <i class="fas fa-database"></i>
                    <span>Backup Database</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-info">
                <i class="fas fa-user-circle"></i>
                <span>Admin</span>
            </div>
            <div class="sidebar-user-ip">
                <small><i class="fas fa-globe"></i> <?php echo $_SERVER['REMOTE_ADDR'] ?? 'localhost'; ?></small>
            </div>
        </div>
    </div>
</nav>

<!-- Sidebar Styles -->
<style>
/* Sidebar Toggle Button */
.sidebar-toggle {
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1060; /* Higher than sidebar */
    width: 45px;
    height: 45px;
    background: rgba(51, 122, 183, 0.15); /* Lebih transparan default */
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255, 255, 255, 0.4); /* Text lebih transparan */
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    transition: all 0.4s ease;
    font-size: 18px;
    border: 1px solid rgba(51, 122, 183, 0.1);
    backdrop-filter: blur(2px); /* Glass effect */
}

/* Position adjustment when sidebar is active */
.sidebar-toggle.moved {
    left: 320px; /* 300px sidebar width + 20px margin */
    transition: left 0.3s ease, all 0.4s ease; /* Smooth position transition */
}

/* Ensure smooth transition back to original position */
.sidebar-toggle:not(.moved) {
    transition: left 0.3s ease, all 0.4s ease;
}

/* Responsive: Keep toggle button on left for mobile */
@media (max-width: 1199px) {
    .sidebar-toggle.moved {
        left: 20px !important; /* Stay on left for mobile */
    }
}

.sidebar-toggle:hover {
    background: rgba(51, 122, 183, 0.8);
    color: rgba(255, 255, 255, 1);
    transform: scale(1.08);
    box-shadow: 0 4px 20px rgba(51, 122, 183, 0.3);
    border-color: rgba(51, 122, 183, 0.6);
    backdrop-filter: blur(4px);
}

/* Active state when sidebar is open */
.sidebar-toggle.active {
    background: #337ab7 !important; /* Solid background saat aktif */
    color: white !important; /* Text putih solid */
    transform: scale(1.1);
    box-shadow: 0 6px 25px rgba(51, 122, 183, 0.5);
    border-color: #337ab7;
    backdrop-filter: none;
}

.sidebar-toggle.active:hover {
    background: #286090 !important;
    transform: scale(1.15);
    box-shadow: 0 8px 30px rgba(40, 96, 144, 0.6);
}

/* Toggle Icon Animation */
#sidebar-toggle-icon {
    transition: all 0.3s ease;
}

.sidebar-toggle.active #sidebar-toggle-icon {
    transform: rotate(90deg);
}

/* Pulse animation untuk menarik perhatian saat transparan */
.sidebar-toggle:not(.active) {
    animation: gentle-pulse 4s ease-in-out infinite;
}

@keyframes gentle-pulse {
    0%, 100% { 
        opacity: 0.15; 
        transform: scale(1);
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    33% { 
        opacity: 0.4; 
        transform: scale(1.02);
        box-shadow: 0 4px 12px rgba(51, 122, 183, 0.15);
    }
    66% { 
        opacity: 0.25; 
        transform: scale(1.01);
        box-shadow: 0 3px 10px rgba(51, 122, 183, 0.1);
    }
}

/* Stop animation saat hover atau active */
.sidebar-toggle:hover,
.sidebar-toggle.active {
    animation: none !important;
}

/* Sidebar Overlay */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1040;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.sidebar-overlay.active {
    opacity: 1;
    visibility: visible;
}

/* Main Sidebar */
.sidebar {
    position: fixed;
    top: 0;
    left: -300px;
    width: 300px;
    height: 100vh;
    background: #2c3e50;
    z-index: 1045;
    transition: left 0.3s ease, width 0.3s ease;
    display: flex;
    flex-direction: column;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.sidebar.active {
    left: 0;
}

/* Collapsed sidebar state */
.sidebar.collapsed {
    left: 0;
    width: 60px;
}

.sidebar.collapsed .sidebar-logo span,
.sidebar.collapsed .sidebar-link span,
.sidebar.collapsed .sidebar-section-title,
.sidebar.collapsed .sidebar-badge {
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.2s ease, visibility 0.2s ease;
}

.sidebar.collapsed .sidebar-logo {
    justify-content: center;
    padding: 20px 10px;
}

.sidebar.collapsed .sidebar-link {
    justify-content: center;
    padding: 12px 8px;
    position: relative;
}

.sidebar.collapsed .sidebar-header-controls {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
}

.sidebar.collapsed .sidebar-close {
    display: none; /* Hide close button in collapsed state */
}

/* Tooltip for collapsed menu items */
.sidebar.collapsed .sidebar-link::after {
    content: attr(data-tooltip);
    position: absolute;
    left: 70px;
    top: 50%;
    transform: translateY(-50%);
    background: #34495e;
    color: white;
    padding: 8px 12px;
    border-radius: 4px;
    font-size: 14px;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    pointer-events: none;
    z-index: 1000;
}

.sidebar.collapsed .sidebar-link::before {
    content: '';
    position: absolute;
    left: 62px;
    top: 50%;
    transform: translateY(-50%);
    border-style: solid;
    border-width: 6px 8px 6px 0;
    border-color: transparent #34495e transparent transparent;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 1000;
}

.sidebar.collapsed .sidebar-link:hover::after,
.sidebar.collapsed .sidebar-link:hover::before {
    opacity: 1;
    visibility: visible;
}

/* Sidebar Header */
.sidebar-header {
    padding: 20px;
    background: #34495e;
    border-bottom: 1px solid #3d566e;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    color: white;
    font-size: 16px;
    font-weight: bold;
}

.sidebar-logo i {
    font-size: 24px;
}

.sidebar-header-controls {
    display: flex;
    align-items: center;
    gap: 5px;
}

.sidebar-toggle-inside {
    background: none;
    border: none;
    color: #bdc3c7;
    font-size: 16px;
    cursor: pointer;
    padding: 8px;
    border-radius: 6px;
    transition: all 0.3s ease;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sidebar-toggle-inside:hover {
    color: white;
    background: rgba(255, 255, 255, 0.1);
}

.sidebar-toggle-inside i {
    transition: transform 0.3s ease;
}

/* Rotate icon when sidebar is collapsed */
.sidebar:not(.active) .sidebar-toggle-inside i {
    transform: rotate(180deg);
}

.sidebar-close {
    background: none;
    border: none;
    color: #bdc3c7;
    font-size: 16px;
    cursor: pointer;
    padding: 8px;
    border-radius: 6px;
    transition: all 0.3s ease;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sidebar-close:hover {
    color: white;
    background: rgba(231, 76, 60, 0.2);
}

/* Sidebar Content */
.sidebar-content {
    flex: 1;
    overflow-y: auto;
    padding: 10px 0;
}

.sidebar-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

/* Sidebar Items */
.sidebar-item {
    margin: 2px 10px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    color: #bdc3c7;
    text-decoration: none;
    border-radius: 6px;
    transition: all 0.3s ease;
    position: relative;
}

.sidebar-link:hover {
    background: #34495e;
    color: white;
    text-decoration: none;
}

.sidebar-item.active .sidebar-link {
    background: #3498db;
    color: white;
}

.sidebar-link i {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.sidebar-link span {
    flex: 1;
    font-size: 14px;
}

/* Sidebar Badges */
.sidebar-badge {
    background: #e74c3c;
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 10px;
    font-weight: bold;
    min-width: 18px;
    text-align: center;
}

.sidebar-badge.badge-warning {
    background: #f39c12;
}

.sidebar-badge.badge-info {
    background: #3498db;
}

/* Sidebar Sections */
.sidebar-section {
    margin: 15px 0 5px 0;
}

.sidebar-section-title {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 25px;
    color: #7f8c8d;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.sidebar-section-title i {
    font-size: 12px;
}

/* Sidebar Separators */
.sidebar-separator {
    height: 1px;
    background: #3d566e;
    margin: 10px 20px;
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 15px 20px;
    border-top: 1px solid #3d566e;
    background: #34495e;
}

.sidebar-user {
    color: #bdc3c7;
}

.sidebar-user-info {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    margin-bottom: 5px;
}

.sidebar-user-info i {
    font-size: 18px;
    color: #3498db;
}

.sidebar-user-ip {
    font-size: 11px;
    color: #7f8c8d;
}

.sidebar-user-ip i {
    margin-right: 5px;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        width: 280px;
    }
}

/* Body margin when sidebar is open */
body.sidebar-open {
    overflow: hidden;
}

/* Content push for larger screens */
@media (min-width: 1200px) {
    .sidebar-static .sidebar {
        left: 0;
        position: relative;
        box-shadow: none;
    }
    
    .sidebar-static .sidebar-toggle {
        display: none;
    }
    
    .sidebar-static .main-content {
        margin-left: 300px;
    }
}
</style>

<!-- Sidebar JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarToggleInside = document.getElementById('sidebar-toggle-inside');
    const sidebarClose = document.getElementById('sidebar-close');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const toggleIcon = document.getElementById('sidebar-toggle-icon');

    // Toggle sidebar (main toggle button)
    function toggleSidebar() {
        const isActive = sidebar.classList.contains('active');
        const isCollapsed = sidebar.classList.contains('collapsed');
        const isDesktop = window.innerWidth >= 1200;
        
        // If collapsed, expand to full
        if (isCollapsed) {
            sidebar.classList.remove('collapsed');
            sidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
            document.body.classList.add('sidebar-open');
            sidebarToggle.classList.add('active');
            
            if (isDesktop) {
                sidebarToggle.classList.add('moved');
            }
            
            setTimeout(() => {
                toggleIcon.classList.remove('fa-bars');
                toggleIcon.classList.add('fa-times');
            }, 150);
        }
        // If active, close completely
        else if (isActive) {
            closeSidebar();
        }
        // If closed, open
        else {
            sidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
            document.body.classList.add('sidebar-open');
            sidebarToggle.classList.add('active');
            
            if (isDesktop) {
                sidebarToggle.classList.add('moved');
            }
            
            setTimeout(() => {
                toggleIcon.classList.remove('fa-bars');
                toggleIcon.classList.add('fa-times');
            }, 150);
        }
    }

    // Collapse sidebar (from inside toggle button)
    function collapseSidebar() {
        sidebar.classList.remove('active');
        sidebar.classList.add('collapsed');
        sidebarOverlay.classList.remove('active');
        document.body.classList.remove('sidebar-open');
        sidebarToggle.classList.remove('active');
        sidebarToggle.classList.remove('moved');
        
        setTimeout(() => {
            toggleIcon.classList.remove('fa-times');
            toggleIcon.classList.add('fa-bars');
        }, 150);
    }

    // Close sidebar
    function closeSidebar() {
        sidebar.classList.remove('active');
        sidebar.classList.remove('collapsed');
        sidebarOverlay.classList.remove('active');
        document.body.classList.remove('sidebar-open');
        sidebarToggle.classList.remove('active');
        sidebarToggle.classList.remove('moved');
        
        // Reset icon ke bars
        setTimeout(() => {
            toggleIcon.classList.remove('fa-times');
            toggleIcon.classList.add('fa-bars');
        }, 150);
    }

    // Event listeners
    sidebarToggle.addEventListener('click', toggleSidebar);
    sidebarToggleInside.addEventListener('click', collapseSidebar); // Collapse from inside
    sidebarClose.addEventListener('click', closeSidebar);
    sidebarOverlay.addEventListener('click', closeSidebar);

    // Close on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeSidebar();
        }
    });

    // Auto-hide sidebar on smaller screens when clicking menu items
    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 1199) {
                setTimeout(closeSidebar, 200);
            }
        });
    });

    // Handle window resize untuk menyesuaikan posisi toggle button
    window.addEventListener('resize', function() {
        const isActive = sidebar.classList.contains('active');
        const isCollapsed = sidebar.classList.contains('collapsed');
        
        if (window.innerWidth < 1200) {
            // Mobile: remove moved class and close collapsed state
            sidebarToggle.classList.remove('moved');
            if (isCollapsed) {
                sidebar.classList.remove('collapsed');
            }
        } else if (window.innerWidth >= 1200 && (isActive || isCollapsed) && !sidebarToggle.classList.contains('moved')) {
            // Desktop: add moved class if sidebar is open
            if (!isCollapsed) {
                sidebarToggle.classList.add('moved');
            }
        }
    });
});

// Manual backup function
function createManualBackup() {
    if (confirm('Apakah Anda yakin ingin membuat backup manual database?')) {
        // Show loading
        const originalText = event.target.innerHTML;
        event.target.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Backup Database</span>';
        
        fetch('backup_and_log.php?action=manual_backup', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=manual_backup'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✅ Backup berhasil dibuat!\n\nVaksinasi: ' + data.vaccination_count + ' records\nTravel: ' + data.travel_count + ' records');
            } else {
                alert('❌ Backup gagal: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Terjadi kesalahan saat backup');
        })
        .finally(() => {
            event.target.innerHTML = originalText;
        });
    }
}
</script>
