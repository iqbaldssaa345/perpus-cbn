<?php
require_once 'header.php';

$message = '';
$message_type = '';

$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['id'] ?? null;

// Handle CRUD Operations via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_fine'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id'] ?? '');
    $borrowing_id = (int)$_POST['borrowing_id'];
    $jumlah_denda = (int)$_POST['jumlah_denda'];
    $status_pembayaran = mysqli_real_escape_string($conn, $_POST['status_pembayaran']);
    $keterangan = mysqli_real_escape_string($conn, trim($_POST['keterangan']));

    if ($id) {
        // Edit mode
        $query = "UPDATE fines SET 
                    borrowing_id = $borrowing_id, 
                    jumlah_denda = $jumlah_denda, 
                    status_pembayaran = '$status_pembayaran', 
                    keterangan = '$keterangan' 
                  WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $message = "Catatan denda berhasil diperbarui.";
            $message_type = "success";
            $action = 'list';
        } else {
            $message = "Gagal memperbarui denda: " . mysqli_error($conn);
            $message_type = "danger";
            $action = 'edit';
            $edit_id = $id;
        }
    } else {
        // Add mode
        $query = "INSERT INTO fines (borrowing_id, jumlah_denda, status_pembayaran, keterangan) 
                  VALUES ($borrowing_id, $jumlah_denda, '$status_pembayaran', '$keterangan')";
        if (mysqli_query($conn, $query)) {
            $message = "Denda baru berhasil ditambahkan.";
            $message_type = "success";
            $action = 'list';
        } else {
            $message = "Gagal menambahkan denda: " . mysqli_error($conn);
            $message_type = "danger";
            $action = 'add';
        }
    }
}

// Handle Status Payment Changes via GET
if ($edit_id && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $fine_id = (int)$edit_id;

    if ($action === 'pay') {
        $update = mysqli_query($conn, "UPDATE fines SET status_pembayaran='lunas' WHERE id=$fine_id");
        if ($update) {
            $message = "Status denda berhasil diubah menjadi Lunas.";
            $message_type = "success";
        } else {
            $message = "Gagal memperbarui status denda: " . mysqli_error($conn);
            $message_type = "danger";
        }
        $action = 'list';
    } elseif ($action === 'delete') {
        $delete = mysqli_query($conn, "DELETE FROM fines WHERE id=$fine_id");
        if ($delete) {
            $message = "Catatan denda berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus catatan denda: " . mysqli_error($conn);
            $message_type = "danger";
        }
        $action = 'list';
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
    min-width: 1200px !important;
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
                <line x1="12" y1="1" x2="12" y2="23"></line>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
            </svg>
        </i>
        Laporan Denda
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

    <?php if ($action === 'add' || $action === 'edit'): ?>
        <?php
        $data = ['id' => '', 'borrowing_id' => '', 'jumlah_denda' => '', 'status_pembayaran' => 'belum_bayar', 'keterangan' => ''];
        if ($action === 'edit' && $edit_id) {
            $fetch_id = (int)$edit_id;
            $res = mysqli_query($conn, "SELECT * FROM fines WHERE id=$fetch_id");
            if (mysqli_num_rows($res) > 0) {
                $data = mysqli_fetch_assoc($res);
            }
        }
        // Preserve user inputs if there was a post failure
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_fine'])) {
            $data['id'] = $_POST['id'] ?? '';
            $data['borrowing_id'] = $_POST['borrowing_id'] ?? '';
            $data['jumlah_denda'] = $_POST['jumlah_denda'] ?? '';
            $data['status_pembayaran'] = $_POST['status_pembayaran'] ?? 'belum_bayar';
            $data['keterangan'] = $_POST['keterangan'] ?? '';
        }
        ?>
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                </svg>
                <?= $action === 'add' ? 'Tambah Catatan Denda Baru' : 'Edit Catatan Denda' ?>
            </h3>
            <a href="denda.php" class="btn btn-light btn-sm">Batal / Kembali</a>
        </div>

        <form action="denda.php" method="POST" style="max-width: 600px; margin-top: 1rem;">
            <input type="hidden" name="id" value="<?= htmlspecialchars($data['id']) ?>">
            
            <div class="form-group">
                <label class="form-label" for="borrowing_id">Transaksi Peminjaman Terkait *</label>
                <select id="borrowing_id" name="borrowing_id" class="form-control" required>
                    <option value="">-- Pilih Transaksi Peminjaman --</option>
                    <?php
                    $q_borrows = mysqli_query($conn, "
                        SELECT b.id, u.nama_lengkap, u.username, bk.judul 
                        FROM borrowing b 
                        JOIN users u ON b.user_id = u.id 
                        JOIN books bk ON b.book_id = bk.id 
                        ORDER BY b.id DESC
                    ");
                    while ($borrow = mysqli_fetch_assoc($q_borrows)) {
                        $selected = ($borrow['id'] == $data['borrowing_id']) ? 'selected' : '';
                        echo "<option value='{$borrow['id']}' {$selected}>ID: {$borrow['id']} - " . htmlspecialchars($borrow['nama_lengkap']) . " (@" . htmlspecialchars($borrow['username']) . ") | Buku: " . htmlspecialchars($borrow['judul']) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="jumlah_denda">Jumlah Denda (Rp) *</label>
                <input type="number" id="jumlah_denda" name="jumlah_denda" class="form-control" value="<?= htmlspecialchars($data['jumlah_denda']) ?>" min="0" placeholder="Masukkan jumlah denda" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="status_pembayaran">Status Pembayaran *</label>
                <select id="status_pembayaran" name="status_pembayaran" class="form-control" required>
                    <option value="belum_bayar" <?= ($data['status_pembayaran'] === 'belum_bayar') ? 'selected' : '' ?>>BELUM BAYAR</option>
                    <option value="lunas" <?= ($data['status_pembayaran'] === 'lunas') ? 'selected' : '' ?>>LUNAS</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="keterangan">Keterangan / Alasan Denda *</label>
                <textarea id="keterangan" name="keterangan" class="form-control" placeholder="Tulis alasan denda (misal: Terlambat 3 hari)" required><?= htmlspecialchars($data['keterangan']) ?></textarea>
            </div>

            <button type="submit" name="save_fine" class="btn btn-gold" style="margin-top: 0.5rem;">Simpan Denda</button>
        </form>

    <?php else: ?>
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                Daftar Denda & Pembayaran Anggota
            </h3>
            <a href="denda.php?action=add" class="btn btn-gold">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Tambah Denda
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-wide table-nowrap">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th>Nama Anggota</th>
                        <th>Buku terkait</th>
                        <th>Jumlah Denda</th>
                        <th style="text-align: center;">Status</th>
                        <th>Keterangan Keterlambatan</th>
                        <th>Tanggal Denda</th>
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
                            echo "  <div class='action-btn-group' style='justify-content: center; align-items: center;'>";
                            
                            if ($row['status_pembayaran'] === 'belum_bayar') {
                                echo "      <a href='denda.php?action=pay&id={$row['id']}' class='btn btn-secondary btn-sm' style='padding: 0.35rem 0.75rem; border-radius: 6px;' onclick='return confirm(\"Konfirmasi pembayaran denda anggota ini?\")'>Bayar Lunas</a>";
                            } else {
                                echo "      <span class='badge badge-success' style='padding: 0.35rem 0.75rem;'>Lunas</span>";
                            }
                            
                            echo "      <a href='denda.php?action=edit&id={$row['id']}' class='action-btn action-btn-edit' style='margin-left: 10px;' title='Edit'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><path d='M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'></path><path d='M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z'></path></svg>";
                            echo "      </a>";
                            
                            echo "      <a href='denda.php?action=delete&id={$row['id']}' class='action-btn action-btn-delete' style='margin-left: 10px;' title='Hapus Catatan' onclick='return confirm(\"Apakah Anda yakin ingin menghapus catatan denda ini?\")'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='3 6 5 6 21 6'></polyline><path d='M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2'></path><line x1='10' y1='11' x2='10' y2='17'></line><line x1='14' y1='11' x2='14' y2='17'></line></svg>";
                            echo "      </a>";
                            
                            echo "  </div>";
                            echo "</td>";
                            echo "</tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='8' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Tidak ada catatan denda.</td></tr>";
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
