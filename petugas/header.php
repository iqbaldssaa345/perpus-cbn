<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Authorization Guard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'petugas') {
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
    <title>Petugas Panel - Perpustakaan Cibinong</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= time() ?>">
    <style>
    /* Custom style overrides for Petugas Sidebar and Header */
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
    .petugas-profile-pill {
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
    .petugas-profile-pill:hover {
        background-color: #f1f5f9;
        border-color: var(--border-dark);
        transform: translateY(-1px);
        box-shadow: var(--shadow);
    }
    .petugas-avatar {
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
    .petugas-name {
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
    <!-- Mobile Sidebar Overlay -->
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
                <!-- Kelola Buku -->
                <li class="sidebar-menu-item <?= ($current_page == 'buku.php') ? 'active' : '' ?>">
                    <a href="buku.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                        <span class="menu-text">Kelola Buku</span>
                    </a>
                </li>
                <!-- Pelayanan Pinjam -->
                <li class="sidebar-menu-item <?= ($current_page == 'pinjam.php') ? 'active' : '' ?>">
                    <a href="pinjam.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="23 4 23 10 17 10"></polyline>
                            <polyline points="1 20 1 14 7 14"></polyline>
                            <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                        </svg>
                        <span class="menu-text">Pelayanan Pinjam</span>
                    </a>
                </li>
                <!-- Pelayanan Denda -->
                <li class="sidebar-menu-item <?= ($current_page == 'denda.php') ? 'active' : '' ?>">
                    <a href="denda.php">
                        <svg class="nav-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                        <span class="menu-text">Pelayanan Denda</span>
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
                    <h1>Sistem Pelayanan Perpustakaan Cibinong</h1>
                </div>
                <div class="top-bar-user">
                    <span class="badge badge-success" style="background-color: rgba(16, 185, 129, 0.08); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); font-weight: 700;">Petugas Mode</span>
                    <div class="petugas-profile-pill">
                        <div class="petugas-avatar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <span class="petugas-name"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Petugas') ?></span>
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
