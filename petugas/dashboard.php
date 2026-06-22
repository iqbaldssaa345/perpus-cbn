<?php
require_once 'header.php';

// Fetch metrics
// 1. Total Buku
$q_books = mysqli_query($conn, "SELECT COUNT(*) AS total FROM books");
$r_books = mysqli_fetch_assoc($q_books);
$total_books = $r_books['total'];

// 2. Antrean Pengajuan Peminjaman
$q_pending = mysqli_query($conn, "SELECT COUNT(*) AS total FROM borrowing WHERE status = 'diajukan'");
$r_pending = mysqli_fetch_assoc($q_pending);
$total_pending = $r_pending['total'];

// 3. Buku Sedang Dipinjam
$q_borrowed = mysqli_query($conn, "SELECT COUNT(*) AS total FROM borrowing WHERE status = 'dipinjam'");
$r_borrowed = mysqli_fetch_assoc($q_borrowed);
$total_borrowed = $r_borrowed['total'];

// 4. Jumlah Denda Belum Lunas
$q_fines = mysqli_query($conn, "SELECT COUNT(*) AS total FROM fines WHERE status_pembayaran = 'belum_bayar'");
$r_fines = mysqli_fetch_assoc($q_fines);
$total_fines = $r_fines['total'];
?>

<style>
/* Dashboard Specific Premium Styling */
.dashboard-welcome-banner {
    background: linear-gradient(135deg, #0b091e 0%, #1a163a 100%);
    border: 1px solid rgba(16, 185, 129, 0.2);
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
    background: radial-gradient(circle, rgba(16, 185, 129, 0.15) 0%, transparent 70%);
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
    color: var(--secondary);
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    z-index: 2;
    transition: var(--transition);
}

.welcome-date:hover {
    transform: translateY(-2px);
    border-color: rgba(16, 185, 129, 0.3);
    box-shadow: 0 6px 15px rgba(16, 185, 129, 0.15);
}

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
.row-item-main {
    font-weight: 600;
    color: var(--dark);
}
.row-item-sub {
    font-size: 0.775rem;
    color: var(--text-muted);
}
</style>

<!-- Welcome Hero Banner -->
<div class="dashboard-welcome-banner">
    <div class="welcome-text">
        <h2>Selamat Datang Kembali, <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Petugas') ?>! 👋</h2>
        <p>Sistem Pelayanan Perpustakaan Cibinong siap melayani Anda hari ini.</p>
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
            <span class="metric-title">Total Katalog Buku</span>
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
    
    <!-- Antrean Pengajuan -->
    <div class="metric-card-premium color-warning">
        <div class="metric-info">
            <span class="metric-title">Antrean Pengajuan</span>
            <span class="metric-value"><?= number_format($total_pending) ?></span>
            <span class="metric-subtitle">Menunggu persetujuan</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </div>
    </div>
    
    <!-- Buku Sedang Dipinjam -->
    <div class="metric-card-premium color-success">
        <div class="metric-info">
            <span class="metric-title">Buku Sedang Dipinjam</span>
            <span class="metric-value"><?= number_format($total_borrowed) ?></span>
            <span class="metric-subtitle">Sirkulasi aktif</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 4 23 10 17 10"></polyline>
                <polyline points="1 20 1 14 7 14"></polyline>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
            </svg>
        </div>
    </div>
    
    <!-- Denda Belum Lunas -->
    <div class="metric-card-premium color-danger">
        <div class="metric-info">
            <span class="metric-title">Denda Belum Lunas</span>
            <span class="metric-value"><?= number_format($total_fines) ?></span>
            <span class="metric-subtitle">Kasus aktif</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </div>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h3>Daftar Pengajuan Peminjaman Buku Terbaru</h3>
        <a href="pinjam.php" class="btn btn-primary btn-sm">Buka Pelayanan Pinjam</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama Peminjam</th>
                    <th>Buku yang Dipinjam</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Batas Pengembalian</th>
                    <th style="text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $q_recent_req = mysqli_query($conn, "
                    SELECT b.*, u.nama_lengkap, u.username, bk.judul, bk.pengarang, bk.cover
                    FROM borrowing b
                    JOIN users u ON b.user_id = u.id
                    JOIN books bk ON b.book_id = bk.id
                    WHERE b.status = 'diajukan'
                    ORDER BY b.id DESC LIMIT 5
                ");
                if (mysqli_num_rows($q_recent_req) > 0) {
                    while ($row = mysqli_fetch_assoc($q_recent_req)) {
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
                    echo "<tr><td colspan='5' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Tidak ada antrean pengajuan peminjaman saat ini.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</div>
</body>
</html>
