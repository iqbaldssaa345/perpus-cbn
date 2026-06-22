<?php
require_once 'header.php';

// Fetch metrics
// 1. Total Buku
$q_books = mysqli_query($conn, "SELECT COUNT(*) AS total FROM books");
$r_books = mysqli_fetch_assoc($q_books);
$total_books = $r_books['total'];

// 2. Total Petugas
$q_officers = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'petugas'");
$r_officers = mysqli_fetch_assoc($q_officers);
$total_officers = $r_officers['total'];

// 3. Total Anggota (Pengunjung Terdaftar)
$q_members = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'pengunjung'");
$r_members = mysqli_fetch_assoc($q_members);
$total_members = $r_members['total'];

// 4. Total Hadir (Attendance Guestbook)
$q_attendance = mysqli_query($conn, "SELECT COUNT(*) AS total FROM attendance");
$r_attendance = mysqli_fetch_assoc($q_attendance);
$total_attendance = $r_attendance['total'];

// 5. Total Denda
$q_fines = mysqli_query($conn, "SELECT SUM(jumlah_denda) AS total FROM fines");
$r_fines = mysqli_fetch_assoc($q_fines);
$total_fines = $r_fines['total'] ?? 0;
?>

<style>
/* Dashboard Specific Premium Styling */
.dashboard-welcome-banner {
    background: linear-gradient(135deg, #0b091e 0%, #1a163a 100%);
    border: 1px solid rgba(220, 161, 36, 0.2);
    border-radius: 16px;
    padding: 1.75rem 2rem;
    color: #ffffff;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.75rem;
    box-shadow: 0 10px 30px rgba(11, 9, 30, 0.25);
    flex-wrap: wrap;
    gap: 1.5rem;
    position: relative;
    overflow: hidden;
}

.dashboard-welcome-banner::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 250px;
    height: 250px;
    background: radial-gradient(circle, rgba(220, 161, 36, 0.15) 0%, transparent 70%);
    z-index: 1;
    pointer-events: none;
}

.welcome-text {
    z-index: 2;
}

.welcome-text h2 {
    color: #ffffff;
    font-size: 1.6rem;
    margin-bottom: 0.35rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    text-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.welcome-text p {
    color: #94a3b8;
    font-size: 0.95rem;
}

.welcome-date {
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    padding: 0.6rem 1.25rem;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.875rem;
    color: var(--gold);
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    z-index: 2;
    transition: var(--transition);
}

.welcome-date:hover {
    transform: translateY(-2px);
    border-color: rgba(220, 161, 36, 0.3);
    box-shadow: 0 6px 15px rgba(220, 161, 36, 0.15);
}

/* Status Pill Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.3rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.725rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
}

.status-dipinjam {
    background-color: #e0e7ff;
    color: #4f46e5;
}
.status-dipinjam .status-dot {
    background-color: #4f46e5;
}

.status-dikembalikan {
    background-color: #d1fae5;
    color: #10b981;
}
.status-dikembalikan .status-dot {
    background-color: #10b981;
}

.status-diajukan {
    background-color: #fef3c7;
    color: #d97706;
}
.status-diajukan .status-dot {
    background-color: #d97706;
}

.status-ditolak {
    background-color: #fee2e2;
    color: #ef4444;
}
.status-ditolak .status-dot {
    background-color: #ef4444;
}

/* User & Book table cells styling */
.row-item-main {
    font-weight: 600;
    color: var(--dark);
}

.row-item-sub {
    font-size: 0.775rem;
    color: var(--text-muted);
}

.book-cell {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.book-avatar-rect {
    width: 38px !important;
    height: 52px !important;
    border-radius: 6px !important;
    overflow: hidden !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0 !important;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1) !important;
    border: 1px solid var(--border-dark) !important;
    background-color: var(--bg-main) !important;
}
.book-avatar-rect img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    display: block !important;
}
.book-avatar-placeholder {
    width: 100% !important;
    height: 100% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    color: #ffffff !important;
    font-size: 0.85rem !important;
    font-weight: bold !important;
}
</style>

<!-- Welcome Hero Banner -->
<div class="dashboard-welcome-banner">
    <div class="welcome-text">
        <h2>Selamat Datang Kembali, <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin') ?>! 👋</h2>
        <p>Sistem Informasi Perpustakaan Cibinong siap melayani Anda hari ini.</p>
    </div>
    <div class="welcome-date">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <?php echo date('d M Y'); ?>
    </div>
</div>

<!-- Metrics Grid -->
<div class="metrics-grid">
    <!-- Total Buku -->
    <div class="metric-card-premium color-primary">
        <div class="metric-info">
            <span class="metric-title">Total Buku</span>
            <span class="metric-value"><?= number_format($total_books) ?></span>
            <span class="metric-subtitle">Koleksi terdaftar</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
        </div>
    </div>
    
    <!-- Jumlah Petugas -->
    <div class="metric-card-premium color-success">
        <div class="metric-info">
            <span class="metric-title">Jumlah Petugas</span>
            <span class="metric-value"><?= number_format($total_officers) ?></span>
            <span class="metric-subtitle">Petugas aktif</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
        </div>
    </div>
    
    <!-- Jumlah Anggota -->
    <div class="metric-card-premium color-warning">
        <div class="metric-info">
            <span class="metric-title">Jumlah Anggota</span>
            <span class="metric-value"><?= number_format($total_members) ?></span>
            <span class="metric-subtitle">Anggota terdaftar</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
        </div>
    </div>
    
    <!-- Total Hadir -->
    <div class="metric-card-premium color-info">
        <div class="metric-info">
            <span class="metric-title">Total Hadir</span>
            <span class="metric-value"><?= number_format($total_attendance) ?></span>
            <span class="metric-subtitle">Kunjungan buku tamu</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
        </div>
    </div>
    
    <!-- Total Denda -->
    <div class="metric-card-premium color-danger">
        <div class="metric-info">
            <span class="metric-title">Total Denda</span>
            <span class="metric-value">Rp <?= number_format($total_fines, 0, ',', '.') ?></span>
            <span class="metric-subtitle">Akumulasi denda</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <!-- Column 1: Latest Activity Peminjaman -->
    <div class="card-panel" style="margin-bottom: 0;">
        <div class="card-panel-header">
            <h3>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <polyline points="17 11 19 13 23 9"></polyline>
                </svg>
                Peminjaman Buku Terakhir
            </h3>
            <a href="pinjam.php" class="btn btn-light btn-sm">Lihat Semua →</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th>Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th style="text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q_recent_borrow = mysqli_query($conn, "
                        SELECT b.tanggal_pinjam, b.tanggal_kembali, b.status, b.book_id, u.nama_lengkap, u.username, bk.judul, bk.pengarang, bk.cover
                        FROM borrowing b
                        JOIN users u ON b.user_id = u.id
                        JOIN books bk ON b.book_id = bk.id
                        ORDER BY b.id DESC LIMIT 5
                    ");
                    if (mysqli_num_rows($q_recent_borrow) > 0) {
                        while ($row = mysqli_fetch_assoc($q_recent_borrow)) {
                            echo "<tr>";
                            echo "<td>";
                            echo "  <div class='row-item-main'>" . htmlspecialchars($row['nama_lengkap']) . "</div>";
                            echo "  <div class='row-item-sub'>@" . htmlspecialchars($row['username']) . "</div>";
                            echo "</td>";
                            
                            echo "<td>";
                            echo "  <div class='book-cell'>";
                            if (!empty($row['cover'])) {
                                echo "      <div class='book-avatar-rect'>";
                                echo "          <img src='../assets/images/covers/" . htmlspecialchars($row['cover']) . "' alt='Cover'>";
                                echo "      </div>";
                            } else {
                                echo "      <div class='book-avatar-rect'>";
                                echo "          <div class='book-avatar-placeholder bg-gradient-" . (($row['book_id'] % 6) + 1) . "'>📖</div>";
                                echo "      </div>";
                            }
                            echo "      <div>";
                            echo "          <div class='row-item-main'>" . htmlspecialchars($row['judul']) . "</div>";
                            echo "          <div class='row-item-sub'>Oleh: " . htmlspecialchars($row['pengarang']) . "</div>";
                            echo "      </div>";
                            echo "  </div>";
                            echo "</td>";
                            
                            echo "<td>" . date('d-m-Y', strtotime($row['tanggal_pinjam'])) . "</td>";
                            echo "<td>" . date('d-m-Y', strtotime($row['tanggal_kembali'])) . "</td>";
                            
                            echo "<td style='text-align: center;'>";
                            echo "  <span class='status-badge status-" . htmlspecialchars($row['status']) . "'>";
                            echo "      <span class='status-dot'></span>";
                            echo "      " . htmlspecialchars($row['status']);
                            echo "  </span>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center; color: var(--text-muted); padding: 2rem 1rem;'>Belum ada riwayat peminjaman.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Column 2: Latest Guest Logs -->
    <div class="card-panel" style="margin-bottom: 0;">
        <div class="card-panel-header">
            <h3>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--secondary);">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Buku Tamu Terakhir
            </h3>
            <a href="hadir.php" class="btn btn-light btn-sm">Lihat Semua →</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Nama Pengunjung</th>
                        <th>Kategori</th>
                        <th>Keperluan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q_recent_guest = mysqli_query($conn, "
                        SELECT * FROM attendance ORDER BY id DESC LIMIT 5
                    ");
                    if (mysqli_num_rows($q_recent_guest) > 0) {
                        while ($row = mysqli_fetch_assoc($q_recent_guest)) {
                            $cat_badge = ($row['role'] === 'pengunjung') ? 'badge-primary' : 'badge-light';
                            $cat_label = ($row['role'] === 'pengunjung') ? 'Anggota' : 'Umum';
                            
                            echo "<tr>";
                            echo "<td>";
                            echo "  <div class='row-item-main'>" . date('d-m-Y', strtotime($row['waktu_hadir'])) . "</div>";
                            echo "  <div class='row-item-sub'>" . date('H:i', strtotime($row['waktu_hadir'])) . " WIB</div>";
                            echo "</td>";
                            
                            echo "<td>";
                            echo "  <div class='row-item-main'>" . htmlspecialchars($row['nama']) . "</div>";
                            echo "</td>";
                            
                            echo "<td><span class='badge {$cat_badge}'>" . $cat_label . "</span></td>";
                            echo "<td>" . htmlspecialchars($row['keperluan']) . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center; color: var(--text-muted); padding: 2rem 1rem;'>Belum ada tamu yang berkunjung.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main>
</div>
</body>
</html>
