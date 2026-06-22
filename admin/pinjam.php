<?php
require_once 'header.php';

$message = '';
$message_type = '';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle CRUD Operations via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_borrow'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id'] ?? '');
    $user_id = (int)$_POST['user_id'];
    $book_id = (int)$_POST['book_id'];
    $tanggal_pinjam = mysqli_real_escape_string($conn, $_POST['tanggal_pinjam']);
    $tanggal_kembali = mysqli_real_escape_string($conn, $_POST['tanggal_kembali']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    if ($id) {
        // EDIT MODE
        // 1. Fetch old data to check stock transitions
        $old_res = mysqli_query($conn, "SELECT * FROM borrowing WHERE id = $id");
        $old_data = mysqli_fetch_assoc($old_res);
        $old_status = $old_data['status'];
        $old_book_id = $old_data['book_id'];

        $tanggal_realisasi_kembali = !empty($_POST['tanggal_realisasi_kembali']) ? "'" . mysqli_real_escape_string($conn, $_POST['tanggal_realisasi_kembali']) . "'" : "NULL";

        // Revert old book stock if it was 'dipinjam'
        if ($old_status === 'dipinjam') {
            mysqli_query($conn, "UPDATE books SET jumlah_salinan = jumlah_salinan + 1 WHERE id = $old_book_id");
        }
        // Apply new stock change if the new status is 'dipinjam'
        if ($status === 'dipinjam') {
            mysqli_query($conn, "UPDATE books SET jumlah_salinan = jumlah_salinan - 1 WHERE id = $book_id");
        }

        // Update transaction
        $query = "UPDATE borrowing SET 
                    user_id = $user_id, 
                    book_id = $book_id, 
                    tanggal_pinjam = '$tanggal_pinjam', 
                    tanggal_kembali = '$tanggal_kembali', 
                    tanggal_realisasi_kembali = $tanggal_realisasi_kembali,
                    status = '$status'
                  WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            // Recalculate fines if status is dikembalikan and return date is past limit
            if ($status === 'dikembalikan' && !empty($_POST['tanggal_realisasi_kembali'])) {
                $real_date = $_POST['tanggal_realisasi_kembali'];
                // Delete existing fines for this borrowing first to recalculate cleanly
                mysqli_query($conn, "DELETE FROM fines WHERE borrowing_id = $id");
                
                if ($real_date > $tanggal_kembali) {
                    $diff = strtotime($real_date) - strtotime($tanggal_kembali);
                    $days_late = floor($diff / (60 * 60 * 24));
                    if ($days_late > 0) {
                        $fine_amount = $days_late * 1000;
                        mysqli_query($conn, "INSERT INTO fines (borrowing_id, jumlah_denda, status_pembayaran, keterangan) VALUES ($id, $fine_amount, 'belum_bayar', 'Terlambat $days_late hari mengembalikan buku.')");
                    }
                }
            } else {
                // If status is no longer dikembalikan, remove related denda
                mysqli_query($conn, "DELETE FROM fines WHERE borrowing_id = $id");
            }
            
            $message = "Transaksi peminjaman berhasil diperbarui.";
            $message_type = "success";
            $action = 'list';
        } else {
            $message = "Gagal memperbarui transaksi: " . mysqli_error($conn);
            $message_type = "danger";
            $action = 'edit';
        }
    } else {
        // ADD MODE
        // Check stock
        $book_res = mysqli_query($conn, "SELECT jumlah_salinan FROM books WHERE id = $book_id");
        $book_data = mysqli_fetch_assoc($book_res);
        
        if ($status === 'dipinjam' && $book_data['jumlah_salinan'] <= 0) {
            $message = "Gagal: Stok buku terpilih habis! Tidak dapat meminjam.";
            $message_type = "danger";
            $action = 'add';
        } else {
            // Insert
            $query = "INSERT INTO borrowing (user_id, book_id, tanggal_pinjam, tanggal_kembali, status) 
                      VALUES ($user_id, $book_id, '$tanggal_pinjam', '$tanggal_kembali', '$status')";
            if (mysqli_query($conn, $query)) {
                $new_id = mysqli_insert_id($conn);
                if ($status === 'dipinjam') {
                    mysqli_query($conn, "UPDATE books SET jumlah_salinan = jumlah_salinan - 1 WHERE id = $book_id");
                }
                $message = "Transaksi peminjaman baru berhasil dicatat.";
                $message_type = "success";
                $action = 'list';
            } else {
                $message = "Gagal menyimpan transaksi: " . mysqli_error($conn);
                $message_type = "danger";
                $action = 'add';
            }
        }
    }
}

// Handle Transaction Actions via GET (Approve, Reject, Return, Delete)
if ($id && $_SERVER['REQUEST_METHOD'] === 'GET') {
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
            $action = 'list';
        } elseif ($action === 'reject') {
            $up_borrow = mysqli_query($conn, "UPDATE borrowing SET status='ditolak' WHERE id=$borrow_id");
            if ($up_borrow) {
                $message = "Peminjaman buku '{$borrow_data['judul']}' telah ditolak.";
                $message_type = "success";
            } else {
                $message = "Gagal menolak peminjaman: " . mysqli_error($conn);
                $message_type = "danger";
            }
            $action = 'list';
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
                    
                    // Insert fine entry (delete existing first to avoid duplicate)
                    mysqli_query($conn, "DELETE FROM fines WHERE borrowing_id = $borrow_id");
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
            $action = 'list';
        } elseif ($action === 'delete') {
            // Restore stock if deleted while borrowed
            if ($borrow_data['status'] === 'dipinjam') {
                mysqli_query($conn, "UPDATE books SET jumlah_salinan = jumlah_salinan + 1 WHERE id=$book_id");
            }
            // Delete borrowing log
            if (mysqli_query($conn, "DELETE FROM borrowing WHERE id=$borrow_id")) {
                $message = "Log peminjaman berhasil dihapus.";
                $message_type = "success";
            } else {
                $message = "Gagal menghapus log peminjaman: " . mysqli_error($conn);
                $message_type = "danger";
            }
            $action = 'list';
        }
    }
}
?>

<style>
/* Zoom and Layout Optimization Overrides */
.main-content {
    width: calc(100% - 240px) !important;
    max-width: calc(100% - 240px) !important;
    min-width: 0 !important;
    overflow-x: hidden !important;
}
@media (max-width: 991px) and (min-width: 600px) {
    .main-content {
        width: calc(100% - 72px) !important;
        max-width: calc(100% - 72px) !important;
    }
}
@media (max-width: 599px) {
    .main-content {
        width: 100% !important;
        max-width: 100% !important;
    }
}
.card-panel {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box !important;
}
.table-responsive {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch !important;
}
/* Scrollbar styling for horizontal table navigation */
.table-responsive::-webkit-scrollbar {
    height: 8px !important;
}
.table-responsive::-webkit-scrollbar-track {
    background: #f1f5f9 !important;
    border-radius: 4px !important;
}
.table-responsive::-webkit-scrollbar-thumb {
    background: #cbd5e1 !important;
    border-radius: 4px !important;
}
.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #94a3b8 !important;
}

.table-wide {
    min-width: 1250px !important;
}
.table th, .table td {
    padding: 0.85rem 1rem !important;
    font-size: 0.875rem !important;
}
.table th {
    font-size: 0.8rem !important;
}
.table-nowrap th,
.table-nowrap td {
    white-space: nowrap !important;
}
.row-item-main,
.row-item-sub {
    white-space: nowrap !important;
}
.book-cell {
    white-space: nowrap !important;
}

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
        Peminjaman Buku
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

    <?php if ($action === 'add' || $action === 'edit'): ?>
        <?php
        $data = ['id' => '', 'user_id' => '', 'book_id' => '', 'tanggal_pinjam' => date('Y-m-d'), 'tanggal_kembali' => date('Y-m-d', strtotime('+7 days')), 'tanggal_realisasi_kembali' => '', 'status' => 'diajukan'];
        if ($action === 'edit' && $id) {
            $fetch_id = (int)$id;
            $res = mysqli_query($conn, "SELECT * FROM borrowing WHERE id=$fetch_id");
            if (mysqli_num_rows($res) > 0) {
                $data = mysqli_fetch_assoc($res);
            }
        }
        ?>
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                </svg>
                <?= $action === 'add' ? 'Tambah Transaksi Peminjaman' : 'Edit Transaksi Peminjaman' ?>
            </h3>
            <a href="pinjam.php" class="btn btn-light btn-sm">Batal / Kembali</a>
        </div>

        <form action="pinjam.php" method="POST" style="max-width: 600px; margin-top: 1rem;">
            <input type="hidden" name="id" value="<?= htmlspecialchars($data['id']) ?>">
            
            <div class="form-group">
                <label class="form-label" for="user_id">Nama Anggota / Peminjam *</label>
                <select id="user_id" name="user_id" class="form-control" required>
                    <option value="">-- Pilih Anggota --</option>
                    <?php
                    $q_users = mysqli_query($conn, "SELECT id, nama_lengkap, username FROM users ORDER BY nama_lengkap ASC");
                    while ($user = mysqli_fetch_assoc($q_users)) {
                        $selected = ($user['id'] == $data['user_id']) ? 'selected' : '';
                        echo "<option value='{$user['id']}' {$selected}>" . htmlspecialchars($user['nama_lengkap']) . " (@" . htmlspecialchars($user['username']) . ")</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="book_id">Buku yang Dipinjam *</label>
                <select id="book_id" name="book_id" class="form-control" required>
                    <option value="">-- Pilih Buku --</option>
                    <?php
                    $q_books = mysqli_query($conn, "SELECT id, judul, pengarang, jumlah_salinan FROM books ORDER BY judul ASC");
                    while ($book = mysqli_fetch_assoc($q_books)) {
                        $selected = ($book['id'] == $data['book_id']) ? 'selected' : '';
                        $stock_info = " (Stok: {$book['jumlah_salinan']})";
                        echo "<option value='{$book['id']}' {$selected}>" . htmlspecialchars($book['judul']) . " - " . htmlspecialchars($book['pengarang']) . $stock_info . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="tanggal_pinjam">Tanggal Pinjam *</label>
                <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" class="form-control" value="<?= htmlspecialchars($data['tanggal_pinjam']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="tanggal_kembali">Batas Pengembalian *</label>
                <input type="date" id="tanggal_kembali" name="tanggal_kembali" class="form-control" value="<?= htmlspecialchars($data['tanggal_kembali']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="status">Status Peminjaman *</label>
                <select id="status" name="status" class="form-control" required>
                    <option value="diajukan" <?= ($data['status'] === 'diajukan') ? 'selected' : '' ?>>DIAJUKAN (PENDING)</option>
                    <option value="dipinjam" <?= ($data['status'] === 'dipinjam') ? 'selected' : '' ?>>DIPINJAM</option>
                    <option value="dikembalikan" <?= ($data['status'] === 'dikembalikan') ? 'selected' : '' ?>>DIKEMBALIKAN</option>
                    <option value="ditolak" <?= ($data['status'] === 'ditolak') ? 'selected' : '' ?>>DITOLAK</option>
                </select>
            </div>

            <div class="form-group" id="realisasi_container" style="<?= ($data['status'] === 'dikembalikan') ? '' : 'display:none;' ?>">
                <label class="form-label" for="tanggal_realisasi_kembali">Tanggal Realisasi Kembali</label>
                <input type="date" id="tanggal_realisasi_kembali" name="tanggal_realisasi_kembali" class="form-control" value="<?= htmlspecialchars($data['tanggal_realisasi_kembali']) ?>">
            </div>

            <button type="submit" name="save_borrow" class="btn btn-gold" style="margin-top: 0.5rem;">Simpan Transaksi</button>
        </form>

        <script>
        // Toggle realisasi date input based on status
        document.getElementById('status').addEventListener('change', function() {
            var container = document.getElementById('realisasi_container');
            var realDateInput = document.getElementById('tanggal_realisasi_kembali');
            if (this.value === 'dikembalikan') {
                container.style.display = '';
                if (!realDateInput.value) {
                    // Set to today's date
                    var today = new Date().toISOString().split('T')[0];
                    realDateInput.value = today;
                }
            } else {
                container.style.display = 'none';
            }
        });
        </script>

    <?php else: ?>
        <!-- List Mode -->
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                Daftar Transaksi Peminjaman Buku
            </h3>
            <a href="pinjam.php?action=add" class="btn btn-gold">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Tambah Transaksi
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-wide table-nowrap">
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
                        <th style="text-align: center; width: 220px;">Aksi & Pelayanan</th>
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
                            echo "  <div class='action-btn-group' style='justify-content: center; gap: 0.35rem; align-items: center;'>";
                            
                            if ($row['status'] === 'diajukan') {
                                echo "      <a href='pinjam.php?action=approve&id={$row['id']}' class='btn btn-secondary btn-sm' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;' title='Setujui'>Setuju</a>";
                                echo "      <a href='pinjam.php?action=reject&id={$row['id']}' class='btn btn-danger btn-sm' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;' title='Tolak'>Tolak</a>";
                            } elseif ($row['status'] === 'dipinjam') {
                                echo "      <a href='pinjam.php?action=return&id={$row['id']}' class='btn btn-primary btn-sm' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;' title='Kembalikan Buku'>Kembalikan</a>";
                            } else {
                                echo "      <span class='badge badge-light' style='padding: 0.25rem 0.5rem; font-size: 0.8rem;'>Selesai</span>";
                            }
                            
                            echo "      <a href='pinjam.php?action=edit&id={$row['id']}' class='action-btn action-btn-edit' title='Edit Detail'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><path d='M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'></path><path d='M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z'></path></svg>";
                            echo "      </a>";
                            echo "      <a href='pinjam.php?action=delete&id={$row['id']}' class='action-btn action-btn-delete' title='Hapus Transaksi' onclick='return confirm(\"Apakah Anda yakin ingin menghapus data peminjaman ini?\")'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='3 6 5 6 21 6'></polyline><path d='M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2'></path><line x1='10' y1='11' x2='10' y2='17'></line><line x1='14' y1='11' x2='14' y2='17'></line></svg>";
                            echo "      </a>";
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
    <?php endif; ?>
</div>

</main>
</div>
</body>
</html>
