<?php
require_once 'header.php';

$message = '';
$message_type = '';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle Transaction Actions
if ($id) {
    $borrow_id = (int)$id;
    
    // Fetch current borrow log information
    $res = mysqli_query($conn, "SELECT b.*, bk.judul, bk.jumlah_salinan, bk.id AS book_id FROM borrowing b JOIN books bk ON b.book_id = bk.id WHERE b.id = $borrow_id");
    $borrow_data = mysqli_fetch_assoc($res);

    if ($borrow_data) {
        $book_id = $borrow_data['book_id'];
        $current_stock = $borrow_data['jumlah_salinan'];

        if ($action === 'approve') {
            if ($current_stock > 0) {
                // Update borrowing status
                $up_borrow = mysqli_query($conn, "UPDATE borrowing SET status='dipinjam' WHERE id=$borrow_id");
                // Decrement book stock
                $up_stock = mysqli_query($conn, "UPDATE books SET jumlah_salinan = jumlah_salinan - 1 WHERE id=$book_id");

                if ($up_borrow && $up_stock) {
                    $message = "Peminjaman buku '{$borrow_data['judul']}' berhasil disetujui.";
                    $message_type = "success";
                } else {
                    $message = "Gagal memperbarui status: " . mysqli_error($conn);
                    $message_type = "danger";
                }
            } else {
                $message = "Stok buku '{$borrow_data['judul']}' habis! Peminjaman tidak dapat disetujui.";
                $message_type = "danger";
            }
        } elseif ($action === 'reject') {
            $up_borrow = mysqli_query($conn, "UPDATE borrowing SET status='ditolak' WHERE id=$borrow_id");
            if ($up_borrow) {
                $message = "Peminjaman buku '{$borrow_data['judul']}' telah ditolak.";
                $message_type = "success";
            } else {
                $message = "Gagal menolak peminjaman: " . mysqli_error($conn);
                $message_type = "danger";
            }
        } elseif ($action === 'return') {
            $today = date('Y-m-d');
            $tanggal_kembali = $borrow_data['tanggal_kembali'];
            
            // Update borrowing status & return date
            $up_borrow = mysqli_query($conn, "UPDATE borrowing SET status='dikembalikan', tanggal_realisasi_kembali='$today' WHERE id=$borrow_id");
            // Increment book stock
            $up_stock = mysqli_query($conn, "UPDATE books SET jumlah_salinan = jumlah_salinan + 1 WHERE id=$book_id");

            // Calculate Fines
            $fine_added = false;
            $fine_amount = 0;
            if ($today > $tanggal_kembali) {
                $diff = strtotime($today) - strtotime($tanggal_kembali);
                $days_late = floor($diff / (60 * 60 * 24));
                if ($days_late > 0) {
                    $fine_amount = $days_late * 1000; // Rp 1.000 per day
                    
                    // Insert fine entry
                    $insert_fine = mysqli_query($conn, "
                        INSERT INTO fines (borrowing_id, jumlah_denda, status_pembayaran, keterangan) 
                        VALUES ($borrow_id, $fine_amount, 'belum_bayar', 'Terlambat $days_late hari mengembalikan buku.')
                    ");
                    if ($insert_fine) {
                        $fine_added = true;
                    }
                }
            }

            if ($up_borrow && $up_stock) {
                $message = "Buku '{$borrow_data['judul']}' berhasil dikembalikan.";
                if ($fine_added) {
                    $message .= " Denda keterlambatan terhitung: Rp " . number_format($fine_amount, 0, ',', '.') . " (" . $days_late . " hari).";
                    $message_type = "warning";
                } else {
                    $message_type = "success";
                }
            } else {
                $message = "Gagal memproses pengembalian: " . mysqli_error($conn);
                $message_type = "danger";
            }
        }
    }
}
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
</style>

<!-- Page Header -->
<div class="admin-page-header">
    <div class="admin-page-title">
        <i>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 4 23 10 17 10"></polyline>
                <polyline points="1 20 1 14 7 14"></polyline>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
            </svg>
        </i>
        Pelayanan Pinjam
    </div>
    
    <?php if ($action === 'list'): ?>
    <form action="pinjam.php" method="GET" class="search-container">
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
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
            </svg>
            Daftar Transaksi Peminjaman Buku
        </h3>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 50px; text-align: center;">No</th>
                    <th>Nama Peminjam</th>
                    <th>Buku yang Dipinjam</th>
                    <th>Tgl Pinjam</th>
                    <th>Batas Pengembalian</th>
                    <th>Realisasi Kembali</th>
                    <th style="text-align: center;">Status</th>
                    <th>Denda Terkait</th>
                    <th style="text-align: center; width: 180px;">Aksi Pelayanan</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $search = mysqli_real_escape_string($conn, trim($_GET['search'] ?? ''));
                $query_borrow = "
                    SELECT b.*, u.nama_lengkap, u.username, bk.judul, bk.pengarang, bk.cover, f.jumlah_denda, f.status_pembayaran
                    FROM borrowing b
                    JOIN users u ON b.user_id = u.id
                    JOIN books bk ON b.book_id = bk.id
                    LEFT JOIN fines f ON b.id = f.borrowing_id
                ";
                if (!empty($search)) {
                    $query_borrow .= " WHERE u.nama_lengkap LIKE '%$search%' OR u.username LIKE '%$search%' OR bk.judul LIKE '%$search%' OR b.status LIKE '%$search%'";
                }
                $query_borrow .= " ORDER BY b.id DESC";
                $result = mysqli_query($conn, $query_borrow);
                $no = 1;
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $fine_badge = '-';
                        if ($row['jumlah_denda'] > 0) {
                            $f_color = ($row['status_pembayaran'] === 'lunas') ? 'badge-success' : 'badge-danger';
                            $fine_badge = "<span class='badge {$f_color}'>Rp " . number_format($row['jumlah_denda'], 0, ',', '.') . " (" . $row['status_pembayaran'] . ")</span>";
                        }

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
                        
                        echo "<td>" . date('d-m-Y', strtotime($row['tanggal_pinjam'])) . "</td>";
                        echo "<td>" . date('d-m-Y', strtotime($row['tanggal_kembali'])) . "</td>";
                        echo "<td>" . ($row['tanggal_realisasi_kembali'] ? date('d-m-Y', strtotime($row['tanggal_realisasi_kembali'])) : '-') . "</td>";
                        
                        echo "<td style='text-align: center;'>";
                        echo "  <span class='status-badge status-" . htmlspecialchars($row['status']) . "'>";
                        echo "      <span class='status-dot'></span>";
                        echo "      " . htmlspecialchars($row['status']);
                        echo "  </span>";
                        echo "</td>";
                        
                        echo "<td>{$fine_badge}</td>";
                        
                        echo "<td style='text-align: center;'>";
                        echo "  <div class='action-btn-group' style='justify-content: center;'>";
                        
                        if ($row['status'] === 'diajukan') {
                            echo "      <a href='pinjam.php?action=approve&id={$row['id']}' class='btn btn-secondary btn-sm' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;' title='Setujui'>Setuju</a>";
                            echo "      <a href='pinjam.php?action=reject&id={$row['id']}' class='btn btn-danger btn-sm' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;' title='Tolak'>Tolak</a>";
                        } elseif ($row['status'] === 'dipinjam') {
                            echo "      <a href='pinjam.php?action=return&id={$row['id']}' class='btn btn-primary btn-sm' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;' title='Kembalikan Buku'>Kembalikan</a>";
                        } else {
                            echo "      <span class='badge badge-light' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;'>Selesai</span>";
                        }
                        
                        echo "  </div>";
                        echo "</td>";
                        echo "</tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='9' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Tidak ada transaksi peminjaman.</td></tr>";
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
