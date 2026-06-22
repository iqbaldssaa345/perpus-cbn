<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Authorization Guard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Perpustakaan Cibinong</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
    <style>
    /* Premium Header / Navigation SVGs and Pill Elements */
    .sidebar-menu-item a {
        display: flex;
        align-items: center;
        gap: 0.85rem;
    }
    .nav-icon {
        flex-shrink: 0;
        transition: transform 0.3s ease;
    }
    .sidebar-menu-item a:hover .nav-icon,
    .sidebar-menu-item.active a .nav-icon {
        transform: scale(1.1);
    }
    .admin-profile-pill {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        background-color: var(--light);
        padding: 0.4rem 1.1rem 0.4rem 0.4rem;
        border-radius: 9999px;
        border: 1px solid var(--border);
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
    }
    .admin-profile-pill:hover {
        background-color: #f1f5f9;
        border-color: var(--border-dark);
        transform: translateY(-1px);
        box-shadow: var(--shadow);
    }
    .admin-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background-color: var(--dark);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .admin-name {
        font-weight: 600;
        font-size: 0.85rem;
        color: var(--text-main);
    }
    .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }
    .sidebar-brand svg {
        color: var(--gold);
        flex-shrink: 0;
    }
    </style>
</head>
<body>
    <!-- Mobile Overlay -->
    <div id="sidebar-overlay" class="sidebar-overlay"></div>

    <div class="app-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
                <span class="brand-text">Perpus<span>Cibinong</span></span>
            </div>
            <ul class="sidebar-menu">
                <!-- Dashboard -->
                <li class="sidebar-menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                    <a href="dashboard.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="9"></rect>
                            <rect x="14" y="3" width="7" height="5"></rect>
                            <rect x="14" y="12" width="7" height="9"></rect>
                            <rect x="3" y="16" width="7" height="5"></rect>
                        </svg>
                        <span class="menu-text">Dashboard</span>
                    </a>
                </li>
                <!-- Data User -->
                <li class="sidebar-menu-item <?= ($current_page == 'user.php') ? 'active' : '' ?>">
                    <a href="user.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span class="menu-text">Data User</span>
                    </a>
                </li>
                <!-- Data Buku -->
                <li class="sidebar-menu-item <?= ($current_page == 'buku.php') ? 'active' : '' ?>">
                    <a href="buku.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                        <span class="menu-text">Data Buku</span>
                    </a>
                </li>
                <!-- Peminjaman -->
                <li class="sidebar-menu-item <?= ($current_page == 'pinjam.php') ? 'active' : '' ?>">
                    <a href="pinjam.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="23 4 23 10 17 10"></polyline>
                            <polyline points="1 20 1 14 7 14"></polyline>
                            <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                        </svg>
                        <span class="menu-text">Peminjaman</span>
                    </a>
                </li>
                <!-- Laporan Denda -->
                <li class="sidebar-menu-item <?= ($current_page == 'denda.php') ? 'active' : '' ?>">
                    <a href="denda.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                        <span class="menu-text">Laporan Denda</span>
                    </a>
                </li>
                <!-- Buku Tamu -->
                <li class="sidebar-menu-item <?= ($current_page == 'hadir.php') ? 'active' : '' ?>">
                    <a href="hadir.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                        </svg>
                        <span class="menu-text">Buku Tamu</span>
                    </a>
                </li>
                <!-- Logout -->
                <li class="sidebar-menu-item menu-logout">
                    <a href="../logout.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span class="menu-text">Logout</span>
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <header class="top-bar">
                <button id="sidebar-toggle" class="sidebar-toggle-btn" aria-label="Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <div class="top-bar-title">
                    <h1>Sistem Informasi Perpustakaan Cibinong</h1>
                </div>
                <div class="top-bar-user">
                    <span class="badge badge-primary" style="background-color: rgba(220, 161, 36, 0.1); color: #dca124; border: 1px solid rgba(220, 161, 36, 0.2); font-weight: 700;">Admin Mode</span>
                    <div class="admin-profile-pill">
                        <div class="admin-avatar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <span class="admin-name"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin') ?></span>
                    </div>
                </div>
            </header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    
    if (toggleBtn && sidebar && overlay) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }
});
</script>
