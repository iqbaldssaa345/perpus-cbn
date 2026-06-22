<?php
require_once 'header.php';

$message = '';
$message_type = '';

$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['id'] ?? null;

/**
 * Compress and resize an uploaded book cover to exactly 400x600px (2:3 aspect ratio).
 * Centered cropping is applied to maintain layout consistency.
 */
function compressAndResizeImage($source, $destination, $target_width = 400, $target_height = 600) {
    if (!extension_loaded('gd')) {
        return move_uploaded_file($source, $destination);
    }
    
    $info = getimagesize($source);
    if ($info === false) {
        return false;
    }
    
    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = @imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = @imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = @imagecreatefromgif($source);
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $image = @imagecreatefromwebp($source);
            } else {
                return move_uploaded_file($source, $destination);
            }
            break;
        default:
            return move_uploaded_file($source, $destination);
    }
    
    if (!$image) {
        return false;
    }
    
    $orig_width = imagesx($image);
    $orig_height = imagesy($image);
    
    // Crop calculation to cover standard 2:3 aspect ratio
    $ratio_orig = $orig_width / $orig_height;
    $ratio_target = $target_width / $target_height;
    
    $src_x = 0;
    $src_y = 0;
    $src_w = $orig_width;
    $src_h = $orig_height;
    
    if ($ratio_orig > $ratio_target) {
        $src_w = (int)($orig_height * $ratio_target);
        $src_x = (int)(($orig_width - $src_w) / 2);
    } else {
        $src_h = (int)($orig_width / $ratio_target);
        $src_y = (int)(($orig_height - $src_h) / 2);
    }
    
    $canvas = imagecreatetruecolor($target_width, $target_height);
    
    // Handle transparency for PNG and WEBP
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    
    imagecopyresampled($canvas, $image, 0, 0, $src_x, $src_y, $target_width, $target_height, $src_w, $src_h);
    
    $ext = strtolower(pathinfo($destination, PATHINFO_EXTENSION));
    $result = false;
    if ($ext === 'png') {
        $result = imagepng($canvas, $destination, 8); // compression scale 0-9
    } elseif ($ext === 'webp' && function_exists('imagewebp')) {
        $result = imagewebp($canvas, $destination, 80); // quality scale 0-100
    } else {
        $result = imagejpeg($canvas, $destination, 85); // quality scale 0-100
    }
    
    imagedestroy($image);
    imagedestroy($canvas);
    
    return $result;
}

// Handle CRUD Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_book'])) {
        $id = mysqli_real_escape_string($conn, $_POST['id'] ?? '');
        $judul = mysqli_real_escape_string($conn, trim($_POST['judul']));
        $pengarang = mysqli_real_escape_string($conn, trim($_POST['pengarang']));
        $penerbit = mysqli_real_escape_string($conn, trim($_POST['penerbit']));
        $tahun_terbit = (int)$_POST['tahun_terbit'];
        $isbn = mysqli_real_escape_string($conn, trim($_POST['isbn']));
        $jumlah_salinan = (int)$_POST['jumlah_salinan'];
        $deskripsi = mysqli_real_escape_string($conn, trim($_POST['deskripsi']));

        // Handle cover upload
        $cover_name = null;
        $upload_error = false;
        
        if (isset($_FILES['cover']) && $_FILES['cover']['name'] !== '') {
            if ($_FILES['cover']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['cover']['tmp_name'];
                $file_name = $_FILES['cover']['name'];
                $file_size = $_FILES['cover']['size'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                
                if (!in_array($file_ext, $allowed_exts)) {
                    $message = "Gagal: Format file tidak didukung! Gunakan format JPG, JPEG, PNG, WEBP, atau GIF.";
                    $message_type = "danger";
                    $action = $id ? 'edit' : 'add';
                    $edit_id = $id ?: null;
                    $upload_error = true;
                } elseif ($file_size > 5 * 1024 * 1024) { // 5MB limit
                    $message = "Gagal: Ukuran file terlalu besar! Maksimal ukuran file adalah 5MB.";
                    $message_type = "danger";
                    $action = $id ? 'edit' : 'add';
                    $edit_id = $id ?: null;
                    $upload_error = true;
                } else {
                    $new_name = 'cover_' . uniqid() . '_' . time() . '.' . $file_ext;
                    $upload_dir = '../assets/images/covers/';
                    
                    if (compressAndResizeImage($file_tmp, $upload_dir . $new_name, 400, 600)) {
                        $cover_name = $new_name;
                        
                        // If edit mode and old cover exists, delete it
                        if ($id) {
                            $old_res = mysqli_query($conn, "SELECT cover FROM books WHERE id = " . (int)$id);
                            if ($old_res && $old_row = mysqli_fetch_assoc($old_res)) {
                                if (!empty($old_row['cover']) && file_exists($upload_dir . $old_row['cover'])) {
                                    @unlink($upload_dir . $old_row['cover']);
                                }
                            }
                        }
                    } else {
                        $message = "Gagal: Terjadi kesalahan saat memproses file gambar.";
                        $message_type = "danger";
                        $action = $id ? 'edit' : 'add';
                        $edit_id = $id ?: null;
                        $upload_error = true;
                    }
                }
            } else {
                $err_code = $_FILES['cover']['error'];
                if ($err_code === UPLOAD_ERR_INI_SIZE || $err_code === UPLOAD_ERR_FORM_SIZE) {
                    $message = "Gagal: Ukuran file melebihi batas yang diizinkan server!";
                } else {
                    $message = "Gagal mengupload cover. Kode error: " . $err_code;
                }
                $message_type = "danger";
                $action = $id ? 'edit' : 'add';
                $edit_id = $id ?: null;
                $upload_error = true;
            }
        }

        if (!$upload_error) {
            if ($id) {
                // Edit mode
                $cover_query_part = "";
                if ($cover_name) {
                    $cover_query_part = ", cover='$cover_name'";
                }
                
                $query = "UPDATE books SET 
                            judul='$judul', 
                            pengarang='$pengarang', 
                            penerbit='$penerbit', 
                            tahun_terbit=$tahun_terbit, 
                            isbn='$isbn', 
                            jumlah_salinan=$jumlah_salinan, 
                            deskripsi='$deskripsi' 
                            $cover_query_part
                          WHERE id=$id";
                
                if (mysqli_query($conn, $query)) {
                    $message = "Katalog buku berhasil diperbarui.";
                    $message_type = "success";
                    $action = 'list';
                } else {
                    $message = "Gagal memperbarui buku: " . mysqli_error($conn);
                    $message_type = "danger";
                    $action = 'edit';
                    $edit_id = $id;
                }
            } else {
                // Add mode
                $query = "INSERT INTO books (judul, pengarang, penerbit, tahun_terbit, isbn, jumlah_salinan, deskripsi, cover) 
                          VALUES ('$judul', '$pengarang', '$penerbit', $tahun_terbit, '$isbn', $jumlah_salinan, '$deskripsi', " . ($cover_name ? "'$cover_name'" : "NULL") . ")";
                
                if (mysqli_query($conn, $query)) {
                    $message = "Buku baru berhasil ditambahkan.";
                    $message_type = "success";
                    $action = 'list';
                } else {
                    $message = "Gagal menambahkan buku: " . mysqli_error($conn);
                    $message_type = "danger";
                    $action = 'add';
                }
            }
        }
    }
}

// Handle Delete Action
if ($action === 'delete' && $edit_id) {
    $delete_id = (int)$edit_id;
    
    // Delete cover file if exists
    $old_res = mysqli_query($conn, "SELECT cover FROM books WHERE id = $delete_id");
    if ($old_res && $old_row = mysqli_fetch_assoc($old_res)) {
        $upload_dir = '../assets/images/covers/';
        if (!empty($old_row['cover']) && file_exists($upload_dir . $old_row['cover'])) {
            @unlink($upload_dir . $old_row['cover']);
        }
    }
    
    $query = "DELETE FROM books WHERE id=$delete_id";
    if (mysqli_query($conn, $query)) {
        $message = "Buku berhasil dihapus dari katalog.";
        $message_type = "success";
    } else {
        $message = "Gagal menghapus buku: " . mysqli_error($conn);
        $message_type = "danger";
    }
    $action = 'list';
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
}
</style>

<!-- Page Header -->
<div class="admin-page-header">
    <div class="admin-page-title">
        <i>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
        </i>
        Data Buku
    </div>
    
    <?php if ($action === 'list'): ?>
    <form action="buku.php" method="GET" class="search-container">
        <input type="text" name="search" class="search-pill-input" placeholder="Cari judul, pengarang, ISBN..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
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
        $data = ['id' => '', 'judul' => '', 'pengarang' => '', 'penerbit' => '', 'tahun_terbit' => date('Y'), 'isbn' => '', 'jumlah_salinan' => '1', 'deskripsi' => '', 'cover' => ''];
        if ($action === 'edit' && $edit_id) {
            $fetch_id = (int)$edit_id;
            $res = mysqli_query($conn, "SELECT * FROM books WHERE id=$fetch_id");
            if (mysqli_num_rows($res) > 0) {
                $data = mysqli_fetch_assoc($res);
            }
        }
        // If there was an upload error, override the loaded data with form submissions to preserve user input
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_book'])) {
            $data['id'] = $_POST['id'] ?? '';
            $data['judul'] = $_POST['judul'] ?? '';
            $data['pengarang'] = $_POST['pengarang'] ?? '';
            $data['penerbit'] = $_POST['penerbit'] ?? '';
            $data['tahun_terbit'] = $_POST['tahun_terbit'] ?? date('Y');
            $data['isbn'] = $_POST['isbn'] ?? '';
            $data['jumlah_salinan'] = $_POST['jumlah_salinan'] ?? '1';
            $data['deskripsi'] = $_POST['deskripsi'] ?? '';
        }
        ?>
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                </svg>
                <?= $action === 'add' ? 'Tambah Buku Baru' : 'Edit Katalog Buku' ?>
            </h3>
            <a href="buku.php" class="btn btn-light btn-sm">Batal / Kembali</a>
        </div>

        <form action="buku.php" method="POST" enctype="multipart/form-data" style="max-width: 600px; margin-top: 1rem;">
            <input type="hidden" name="id" value="<?= htmlspecialchars($data['id']) ?>">
            
            <div class="form-group">
                <label class="form-label" for="judul">Judul Buku *</label>
                <input type="text" id="judul" name="judul" class="form-control" value="<?= htmlspecialchars($data['judul']) ?>" placeholder="Masukkan judul lengkap buku" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="pengarang">Pengarang / Penulis *</label>
                <input type="text" id="pengarang" name="pengarang" class="form-control" value="<?= htmlspecialchars($data['pengarang']) ?>" placeholder="Nama penulis/pengarang" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="penerbit">Penerbit *</label>
                <input type="text" id="penerbit" name="penerbit" class="form-control" value="<?= htmlspecialchars($data['penerbit']) ?>" placeholder="Nama penerbit buku" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="tahun_terbit">Tahun Terbit *</label>
                <input type="number" id="tahun_terbit" name="tahun_terbit" class="form-control" value="<?= htmlspecialchars($data['tahun_terbit']) ?>" placeholder="Contoh: 2024" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="isbn">ISBN</label>
                <input type="text" id="isbn" name="isbn" class="form-control" value="<?= htmlspecialchars($data['isbn']) ?>" placeholder="Nomor ISBN buku (opsional)">
            </div>

            <div class="form-group">
                <label class="form-label" for="jumlah_salinan">Jumlah Stok Salinan *</label>
                <input type="number" id="jumlah_salinan" name="jumlah_salinan" class="form-control" value="<?= htmlspecialchars($data['jumlah_salinan']) ?>" min="1" placeholder="Jumlah salinan yang tersedia" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="cover">Cover Buku</label>
                <?php if (!empty($data['cover'])): ?>
                    <div style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 1rem;">
                        <img src="../assets/images/covers/<?= htmlspecialchars($data['cover']) ?>" style="width: 60px; height: 82px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-dark); box-shadow: var(--shadow-sm);">
                        <span style="font-size: 0.85rem; color: var(--text-muted);">Cover saat ini. Upload baru untuk mengganti.</span>
                    </div>
                <?php endif; ?>
                <input type="file" id="cover" name="cover" class="form-control" accept="image/*">
                <small style="color: var(--text-muted); font-size: 0.75rem; display: block; margin-top: 0.25rem;">Format didukung: JPG, JPEG, PNG, WEBP, GIF.</small>
            </div>

            <div class="form-group">
                <label class="form-label" for="deskripsi">Sinopsis / Deskripsi Buku</label>
                <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Tulis sinopsis singkat buku..."><?= htmlspecialchars($data['deskripsi']) ?></textarea>
            </div>

            <button type="submit" name="save_book" class="btn btn-gold" style="margin-top: 0.5rem;">Simpan Buku</button>
        </form>

    <?php else: ?>
        <!-- List Mode -->
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="9" y1="3" x2="9" y2="21"></line>
                </svg>
                Katalog Inventaris Buku
            </h3>
            <a href="buku.php?action=add" class="btn btn-gold">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Tambah Buku
            </a>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">No</th>
                        <th>Judul Buku</th>
                        <th>Penerbit</th>
                        <th>ISBN</th>
                        <th style="text-align: center; width: 120px;">Stok</th>
                        <th style="text-align: center; width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $search = mysqli_real_escape_string($conn, trim($_GET['search'] ?? ''));
                    $query_str = "SELECT * FROM books";
                    if (!empty($search)) {
                        $query_str .= " WHERE judul LIKE '%$search%' OR pengarang LIKE '%$search%' OR penerbit LIKE '%$search%' OR isbn LIKE '%$search%'";
                    }
                    $query_str .= " ORDER BY id DESC";
                    $result = mysqli_query($conn, $query_str);
                    $no = 1;
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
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
                                echo "          <div class='book-avatar-placeholder bg-gradient-" . (($row['id'] % 6) + 1) . "'>📖</div>";
                                echo "      </div>";
                            }
                            echo "      <div>";
                            echo "          <div class='row-item-main'>" . htmlspecialchars($row['judul']) . "</div>";
                            echo "          <div class='row-item-sub'>Oleh: " . htmlspecialchars($row['pengarang']) . "</div>";
                            echo "      </div>";
                            echo "  </div>";
                            echo "</td>";
                            
                            echo "<td>";
                            echo "  <div class='row-item-main'>" . htmlspecialchars($row['penerbit']) . "</div>";
                            echo "  <div class='row-item-sub'>Tahun: " . htmlspecialchars($row['tahun_terbit']) . "</div>";
                            echo "</td>";
                            
                            echo "<td style='font-family: monospace; font-size: 0.85rem; color: var(--text-main);'>" . (!empty($row['isbn']) ? htmlspecialchars($row['isbn']) : '-') . "</td>";
                            
                            echo "<td style='text-align: center;'>";
                            echo "  <span class='badge badge-primary'>{$row['jumlah_salinan']} exp</span>";
                            echo "</td>";
                            
                            echo "<td style='text-align: center;'>";
                            echo "  <div class='action-btn-group' style='justify-content: center;'>";
                            echo "      <a href='buku.php?action=edit&id={$row['id']}' class='action-btn action-btn-edit' title='Edit'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><path d='M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'></path><path d='M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z'></path></svg>";
                            echo "      </a>";
                            echo "      <a href='buku.php?action=delete&id={$row['id']}' class='action-btn action-btn-delete' title='Hapus' onclick='return confirm(\"Apakah Anda yakin ingin menghapus buku ini?\")'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='3 6 5 6 21 6'></polyline><path d='M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2'></path><line x1='10' y1='11' x2='10' y2='17'></line><line x1='14' y1='11' x2='14' y2='17'></line></svg>";
                            echo "      </a>";
                            echo "  </div>";
                            echo "</td>";
                            echo "</tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Tidak ada buku dalam katalog.</td></tr>";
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
