<?php
require_once 'header.php';

$message = '';
$message_type = '';

$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['id'] ?? null;

// Handle CRUD Operations via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id'] ?? '');
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $keperluan = mysqli_real_escape_string($conn, trim($_POST['keperluan']));
    $waktu_hadir = mysqli_real_escape_string($conn, $_POST['waktu_hadir']);

    if ($id) {
        // Edit mode
        $query = "UPDATE attendance SET 
                    nama = '$nama', 
                    role = '$role', 
                    keperluan = '$keperluan', 
                    waktu_hadir = '$waktu_hadir' 
                  WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $message = "Catatan kehadiran berhasil diperbarui.";
            $message_type = "success";
            $action = 'list';
        } else {
            $message = "Gagal memperbarui catatan kehadiran: " . mysqli_error($conn);
            $message_type = "danger";
            $action = 'edit';
            $edit_id = $id;
        }
    } else {
        // Add mode
        $query = "INSERT INTO attendance (nama, role, keperluan, waktu_hadir) 
                  VALUES ('$nama', '$role', '$keperluan', '$waktu_hadir')";
        if (mysqli_query($conn, $query)) {
            $message = "Catatan kehadiran baru berhasil ditambahkan.";
            $message_type = "success";
            $action = 'list';
        } else {
            $message = "Gagal menambahkan catatan kehadiran: " . mysqli_error($conn);
            $message_type = "danger";
            $action = 'add';
        }
    }
}

// Handle Delete via GET
if ($action === 'delete' && $edit_id) {
    $attendance_id = (int)$edit_id;
    if (mysqli_query($conn, "DELETE FROM attendance WHERE id=$attendance_id")) {
        $message = "Catatan kehadiran berhasil dihapus.";
        $message_type = "success";
    } else {
        $message = "Gagal menghapus catatan kehadiran: " . mysqli_error($conn);
        $message_type = "danger";
    }
    $action = 'list';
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

.table-medium {
    min-width: 900px !important;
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
</style>

<!-- Page Header -->
<div class="admin-page-header">
    <div class="admin-page-title">
        <i>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 20h9"></path>
                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
            </svg>
        </i>
        Buku Tamu
    </div>
    
    <?php if ($action === 'list'): ?>
    <form action="hadir.php" method="GET" class="search-container">
        <input type="text" name="search" class="search-pill-input" placeholder="Cari nama, kategori, keperluan..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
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
        $data = ['id' => '', 'nama' => '', 'role' => 'umum', 'keperluan' => '', 'waktu_hadir' => date('Y-m-d\TH:i:s')];
        if ($action === 'edit' && $edit_id) {
            $fetch_id = (int)$edit_id;
            $res = mysqli_query($conn, "SELECT * FROM attendance WHERE id=$fetch_id");
            if (mysqli_num_rows($res) > 0) {
                $row = mysqli_fetch_assoc($res);
                $data['id'] = $row['id'];
                $data['nama'] = $row['nama'];
                $data['role'] = $row['role'];
                $data['keperluan'] = $row['keperluan'];
                $data['waktu_hadir'] = date('Y-m-d\TH:i:s', strtotime($row['waktu_hadir']));
            }
        }
        // Preserve user inputs if there was a post failure
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
            $data['id'] = $_POST['id'] ?? '';
            $data['nama'] = $_POST['nama'] ?? '';
            $data['role'] = $_POST['role'] ?? 'umum';
            $data['keperluan'] = $_POST['keperluan'] ?? '';
            $data['waktu_hadir'] = $_POST['waktu_hadir'] ?? date('Y-m-d\TH:i:s');
        }
        ?>
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                </svg>
                <?= $action === 'add' ? 'Tambah Catatan Kehadiran' : 'Edit Catatan Kehadiran' ?>
            </h3>
            <a href="hadir.php" class="btn btn-light btn-sm">Batal / Kembali</a>
        </div>

        <form action="hadir.php" method="POST" style="max-width: 600px; margin-top: 1rem;">
            <input type="hidden" name="id" value="<?= htmlspecialchars($data['id']) ?>">
            
            <div class="form-group">
                <label class="form-label" for="nama">Nama Pengunjung *</label>
                <input type="text" id="nama" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama']) ?>" placeholder="Masukkan nama pengunjung" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="role">Kategori *</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="umum" <?= ($data['role'] === 'umum') ? 'selected' : '' ?>>Umum</option>
                    <option value="pengunjung" <?= ($data['role'] === 'pengunjung') ? 'selected' : '' ?>>Anggota</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="keperluan">Keperluan / Tujuan Kunjungan *</label>
                <textarea id="keperluan" name="keperluan" class="form-control" placeholder="Tulis keperluan kunjungan..." required><?= htmlspecialchars($data['keperluan']) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="waktu_hadir">Waktu Hadir *</label>
                <input type="datetime-local" id="waktu_hadir" name="waktu_hadir" class="form-control" value="<?= htmlspecialchars($data['waktu_hadir']) ?>" required>
            </div>

            <button type="submit" name="save_attendance" class="btn btn-gold" style="margin-top: 0.5rem;">Simpan Kehadiran</button>
        </form>

    <?php else: ?>
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Daftar Kehadiran Pengunjung / Buku Tamu
            </h3>
            <a href="hadir.php?action=add" class="btn btn-gold">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Tambah Kehadiran
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-medium table-nowrap">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th>Waktu Hadir</th>
                        <th>Nama Pengunjung</th>
                        <th>Kategori</th>
                        <th>Keperluan / Tujuan Kunjungan</th>
                        <th style="text-align: center; width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $search = mysqli_real_escape_string($conn, trim($_GET['search'] ?? ''));
                    $query_str = "SELECT * FROM attendance";
                    if (!empty($search)) {
                        $query_str .= " WHERE nama LIKE '%$search%' OR role LIKE '%$search%' OR keperluan LIKE '%$search%'";
                    }
                    $query_str .= " ORDER BY id DESC";
                    $result = mysqli_query($conn, $query_str);
                    $no = 1;
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            $role_badge = ($row['role'] === 'pengunjung') ? 'badge-primary' : 'badge-light';
                            $role_label = ($row['role'] === 'pengunjung') ? 'Anggota' : 'Umum';

                            echo "<tr>";
                            echo "<td style='text-align: center; color: var(--text-muted);'>{$no}</td>";
                            
                            echo "<td>";
                            echo "  <div class='row-item-main'>" . date('d-m-Y', strtotime($row['waktu_hadir'])) . "</div>";
                            echo "  <div class='row-item-sub'>" . date('H:i:s', strtotime($row['waktu_hadir'])) . " WIB</div>";
                            echo "</td>";
                            
                            echo "<td><strong>" . htmlspecialchars($row['nama']) . "</strong></td>";
                            echo "<td><span class='badge {$role_badge}'>{$role_label}</span></td>";
                            echo "<td>" . htmlspecialchars($row['keperluan']) . "</td>";
                            
                            echo "<td style='text-align: center;'>";
                            echo "  <div class='action-btn-group' style='justify-content: center;'>";
                            echo "      <a href='hadir.php?action=edit&id={$row['id']}' class='action-btn action-btn-edit' title='Edit Catatan'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><path d='M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'></path><path d='M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z'></path></svg>";
                            echo "      </a>";
                            echo "      <a href='hadir.php?action=delete&id={$row['id']}' class='action-btn action-btn-delete' style='margin-left: 10px;' title='Hapus Catatan' onclick='return confirm(\"Apakah Anda yakin ingin menghapus catatan kehadiran ini?\")'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='3 6 5 6 21 6'></polyline><path d='M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2'></path><line x1='10' y1='11' x2='10' y2='17'></line><line x1='14' y1='11' x2='14' y2='17'></line></svg>";
                            echo "      </a>";
                            echo "  </div>";
                            echo "</td>";
                            echo "</tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Belum ada data kehadiran hari ini.</td></tr>";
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
