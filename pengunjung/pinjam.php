<?php
require_once 'header.php';

$user_id = $_SESSION['user_id'];
?>

<style>
/* Page Specific Layout Adjustments */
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

<!-- Page Header -->
<div class="admin-page-header">
    <div class="admin-page-title">
        <i>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </i>
        Riwayat Pinjam
    </div>
</div>

<div class="card-panel">
    <div class="card-panel-header">
        <h3>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
            </svg>
            Riwayat Peminjaman Buku Anda
        </h3>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 50px; text-align: center;">No</th>
                    <th>Buku yang Dipinjam</th>
                    <th>Tgl Pinjam</th>
                    <th>Batas Kembali</th>
                    <th>Realisasi Pengembalian</th>
                    <th style="text-align: center;">Status Peminjaman</th>
                    <th>Denda Terkait</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = "
                    SELECT b.*, bk.judul, bk.pengarang, bk.cover, f.jumlah_denda, f.status_pembayaran
                    FROM borrowing b
                    JOIN books bk ON b.book_id = bk.id
                    LEFT JOIN fines f ON b.id = f.borrowing_id
                    WHERE b.user_id = $user_id
                    ORDER BY b.id DESC
                ";
                $result = mysqli_query($conn, $query);
                $no = 1;
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $fine_info = '-';
                        if ($row['jumlah_denda'] > 0) {
                            $f_color = ($row['status_pembayaran'] === 'lunas') ? 'badge-success' : 'badge-danger';
                            $fine_info = "<span class='badge {$f_color}'>Rp " . number_format($row['jumlah_denda'], 0, ',', '.') . " (" . ($row['status_pembayaran'] === 'lunas' ? 'Lunas' : 'Belum Bayar') . ")</span>";
                        }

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
                        
                        echo "<td>" . date('d-m-Y', strtotime($row['tanggal_pinjam'])) . "</td>";
                        echo "<td>" . date('d-m-Y', strtotime($row['tanggal_kembali'])) . "</td>";
                        echo "<td>" . ($row['tanggal_realisasi_kembali'] ? date('d-m-Y', strtotime($row['tanggal_realisasi_kembali'])) : '-') . "</td>";
                        
                        echo "<td style='text-align: center;'>";
                        echo "  <span class='status-badge status-" . htmlspecialchars($row['status']) . "'>";
                        echo "      <span class='status-dot'></span>";
                        echo "      " . htmlspecialchars($row['status']);
                        echo "  </span>";
                        echo "</td>";
                        
                        echo "<td>{$fine_info}</td>";
                        echo "</tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='7' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Anda belum pernah melakukan peminjaman buku.</td></tr>";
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
