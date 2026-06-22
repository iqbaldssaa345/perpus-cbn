<?php
require_once 'header.php';

$user_id = $_SESSION['user_id'];

// Get total unpaid fine amount
$q_unpaid = mysqli_query($conn, "
    SELECT SUM(f.jumlah_denda) AS total_unpaid 
    FROM fines f
    JOIN borrowing b ON f.borrowing_id = b.id
    WHERE b.user_id = $user_id AND f.status_pembayaran = 'belum_bayar'
");
$r_unpaid = mysqli_fetch_assoc($q_unpaid);
$total_unpaid = $r_unpaid['total_unpaid'] ?? 0;
?>

<!-- Page Header -->
<div class="admin-page-header">
    <div class="admin-page-title">
        <i>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </i>
        Denda & Bayar
    </div>
</div>

<div class="metrics-grid">
    <div class="metric-card-premium color-danger">
        <div class="metric-info">
            <span class="metric-title">Total Denda Belum Dibayar</span>
            <span class="metric-value">Rp <?= number_format($total_unpaid, 0, ',', '.') ?></span>
            <span class="metric-subtitle">Harap segera selesaikan administrasi</span>
        </div>
        <div class="metric-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </div>
    </div>
</div>

<style>
/* Page Specific Layout Adjustments */
.book-avatar {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background-color: #e0e7ff;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    flex-shrink: 0;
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
    text-transform: uppercase !important;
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

<div class="card-panel">
    <div class="card-panel-header">
        <h3>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
            </svg>
            Daftar Denda & Status Pembayaran Anda
        </h3>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 50px; text-align: center;">No</th>
                    <th>Buku terkait</th>
                    <th>Jumlah Denda</th>
                    <th>Keterangan Denda</th>
                    <th>Tanggal Terbit Denda</th>
                    <th style="text-align: center;">Status Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query_fines = "
                    SELECT f.*, bk.judul, bk.pengarang, bk.cover, b.book_id
                    FROM fines f
                    JOIN borrowing b ON f.borrowing_id = b.id
                    JOIN books bk ON b.book_id = bk.id
                    WHERE b.user_id = $user_id
                    ORDER BY f.id DESC
                ";
                $result = mysqli_query($conn, $query_fines);
                $no = 1;
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $status_badge = ($row['status_pembayaran'] === 'lunas') ? 'badge-success' : 'badge-danger';
                        $status_label = ($row['status_pembayaran'] === 'lunas') ? 'Lunas' : 'Belum Bayar';

                        echo "<tr>";
                        echo "<td style='text-align: center; color: var(--text-muted);'>{$no}</td>";
                        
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
                        
                        echo "<td><strong style='color: var(--dark); font-size: 1rem;'>Rp " . number_format($row['jumlah_denda'], 0, ',', '.') . "</strong></td>";
                        echo "<td>" . htmlspecialchars($row['keterangan']) . "</td>";
                        echo "<td>" . date('d-m-Y H:i', strtotime($row['created_at'])) . "</td>";
                        echo "<td style='text-align: center;'><span class='badge {$status_badge}'>{$status_label}</span></td>";
                        echo "</tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Anda bersih dari denda keterlambatan! 👍</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h3>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
            Instruksi Pembayaran Denda
        </h3>
    </div>
    <div style="line-height: 1.8;">
        <p>Apabila Anda memiliki tagihan denda keterlambatan di atas, mohon ikuti prosedur penyelesaian berikut:</p>
        <ol style="margin-left: 1.5rem; margin-top: 0.5rem;">
            <li>Kunjungi loket pelayanan / kasir <strong>Perpustakaan Cibinong</strong>.</li>
            <li>Sebutkan <strong>Nama Lengkap / Username</strong> Anda kepada petugas.</li>
            <li>Tunjukkan buku yang terlambat dikembalikan (bila belum dikembalikan).</li>
            <li>Lakukan pembayaran tunai sesuai nominal yang tertera di atas.</li>
            <li>Pastikan petugas telah menandai status denda Anda menjadi <span class="badge badge-success" style="font-size:0.7rem;">Lunas</span> di sistem.</li>
        </ol>
    </div>
</div>

</main>
</div>
</body>
</html>
