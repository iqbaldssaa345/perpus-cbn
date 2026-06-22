<?php
require_once 'header.php';

$message = '';
$message_type = '';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle Status Payment Changes
if ($id && $action === 'pay') {
    $fine_id = (int)$id;
    $update = mysqli_query($conn, "UPDATE fines SET status_pembayaran='lunas' WHERE id=$fine_id");
    if ($update) {
        $message = "Status denda berhasil diubah menjadi Lunas.";
        $message_type = "success";
    } else {
        $message = "Gagal memperbarui status denda: " . mysqli_error($conn);
        $message_type = "danger";
    }
}
?>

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

<!-- Page Header -->
<div class="admin-page-header">
    <div class="admin-page-title">
        <i>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </i>
        Pelayanan Denda
    </div>
    
    <?php if ($action === 'list'): ?>
    <form action="denda.php" method="GET" class="search-container">
        <input type="text" name="search" class="search-pill-input" placeholder="Cari nama, buku, status..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        <button type="submit" class="search-circle-btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>
    </form>
    <?php endif; ?>
</div>

<div class="card-panel">
    <?php if ($message): ?>
        <div class="alert alert-<?= $message_type ?>">
            <span><?= $message ?></span>
        </div>
    <?php endif; ?>

    <div class="card-panel-header">
        <h3>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
            </svg>
            Daftar Denda & Pembayaran Anggota
        </h3>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 50px; text-align: center;">No</th>
                    <th>Nama Anggota</th>
                    <th>Buku terkait</th>
                    <th>Jumlah Denda</th>
                    <th style="text-align: center;">Status</th>
                    <th>Keterangan Keterlambatan</th>
                    <th>Tanggal Terbit Denda</th>
                    <th style="text-align: center; width: 180px;">Aksi Pelayanan</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $search = mysqli_real_escape_string($conn, trim($_GET['search'] ?? ''));
                $query_fines = "
                    SELECT f.*, u.nama_lengkap, u.username, bk.judul, bk.pengarang, bk.cover, b.book_id
                    FROM fines f
                    JOIN borrowing b ON f.borrowing_id = b.id
                    JOIN users u ON b.user_id = u.id
                    JOIN books bk ON b.book_id = bk.id
                ";
                if (!empty($search)) {
                    $query_fines .= " WHERE u.nama_lengkap LIKE '%$search%' OR u.username LIKE '%$search%' OR bk.judul LIKE '%$search%' OR f.status_pembayaran LIKE '%$search%'";
                }
                $query_fines .= " ORDER BY f.id DESC";
                $result = mysqli_query($conn, $query_fines);
                $no = 1;
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $status_badge = ($row['status_pembayaran'] === 'lunas') ? 'badge-success' : 'badge-danger';
                        $status_label = ($row['status_pembayaran'] === 'lunas') ? 'Lunas' : 'Belum Bayar';

                        echo "<tr>";
                        echo "<td style='text-align: center; color: var(--text-muted);'>{$no}</td>";
                        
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
                        
                        echo "<td><strong style='color: var(--dark); font-size: 1rem;'>Rp " . number_format($row['jumlah_denda'], 0, ',', '.') . "</strong></td>";
                        echo "<td style='text-align: center;'><span class='badge {$status_badge}'>{$status_label}</span></td>";
                        echo "<td style='font-size: 0.875rem; color: var(--text-main);'>" . htmlspecialchars($row['keterangan']) . "</td>";
                        echo "<td style='font-size: 0.875rem; color: var(--text-muted);'>" . date('d-m-Y H:i', strtotime($row['created_at'])) . "</td>";
                        echo "<td style='text-align: center;'>";
                        
                        if ($row['status_pembayaran'] === 'belum_bayar') {
                            echo "<a href='denda.php?action=pay&id={$row['id']}' class='btn btn-secondary btn-sm' onclick='return confirm(\"Konfirmasi pembayaran denda anggota ini?\")'>Tandai Lunas</a>";
                        } else {
                            echo "<span class='badge badge-success'>Lunas (Selesai)</span>";
                        }
                        
                        echo "</td>";
                        echo "</tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='8' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Tidak ada denda tercatat.</td></tr>";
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
