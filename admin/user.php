<?php
require_once 'header.php';

$message = '';
$message_type = '';

$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['id'] ?? null;

// Handle CRUD Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_user'])) {
        $id = mysqli_real_escape_string($conn, $_POST['id'] ?? '');
        $nama_lengkap = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
        $username = mysqli_real_escape_string($conn, trim($_POST['username']));
        $password = trim($_POST['password']);
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $no_telp = mysqli_real_escape_string($conn, trim($_POST['no_telp']));
        $alamat = mysqli_real_escape_string($conn, trim($_POST['alamat']));
        $role = mysqli_real_escape_string($conn, $_POST['role']);

        if ($id) {
            // Edit mode
            // Check username uniqueness
            $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username' AND id != $id");
            if (mysqli_num_rows($check) > 0) {
                $message = "Username sudah digunakan oleh orang lain!";
                $message_type = "danger";
                $action = 'edit';
            } else {
                // Prevent demoting self or locking self out of admin
                if ($id == $_SESSION['user_id'] && $role !== 'admin') {
                    $message = "Gagal: Anda tidak dapat mengubah peran Admin Anda sendiri!";
                    $message_type = "danger";
                    $action = 'edit';
                } else {
                    $query = "UPDATE users SET nama_lengkap='$nama_lengkap', username='$username', email='$email', no_telp='$no_telp', alamat='$alamat', role='$role'";
                    if (!empty($password)) {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $query .= ", password='$hashed'";
                    }
                    $query .= " WHERE id=$id";
                    
                    if (mysqli_query($conn, $query)) {
                        $message = "Data user berhasil diperbarui.";
                        $message_type = "success";
                        $action = 'list';
                    } else {
                        $message = "Gagal memperbarui data: " . mysqli_error($conn);
                        $message_type = "danger";
                        $action = 'edit';
                    }
                }
            }
        } else {
            // Add mode
            $check = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
            if (mysqli_num_rows($check) > 0) {
                $message = "Username sudah terdaftar!";
                $message_type = "danger";
                $action = 'add';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO users (nama_lengkap, username, password, email, no_telp, alamat, role) 
                          VALUES ('$nama_lengkap', '$username', '$hashed', '$email', '$no_telp', '$alamat', '$role')";
                
                if (mysqli_query($conn, $query)) {
                    $message = "User baru berhasil ditambahkan.";
                    $message_type = "success";
                    $action = 'list';
                } else {
                    $message = "Gagal menambahkan user: " . mysqli_error($conn);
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
    if ($delete_id === (int)$_SESSION['user_id']) {
        $message = "Gagal: Anda tidak dapat menghapus akun Anda sendiri!";
        $message_type = "danger";
    } else {
        $query = "DELETE FROM users WHERE id=$delete_id";
        if (mysqli_query($conn, $query)) {
            $message = "Data user berhasil dihapus.";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
    $action = 'list';
}
?>
<div class="admin-page-header">
    <div class="admin-page-title">
        <i>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
        </i>
        Data User
    </div>
    
    <?php if ($action === 'list'): ?>
    <form action="user.php" method="GET" class="search-container">
        <input type="text" name="search" class="search-pill-input" placeholder="Cari username / role..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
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
        $data = ['id' => '', 'nama_lengkap' => '', 'username' => '', 'email' => '', 'no_telp' => '', 'alamat' => '', 'role' => 'pengunjung'];
        if ($action === 'edit' && $edit_id) {
            $fetch_id = (int)$edit_id;
            $res = mysqli_query($conn, "SELECT * FROM users WHERE id=$fetch_id");
            if (mysqli_num_rows($res) > 0) {
                $data = mysqli_fetch_assoc($res);
            }
        }
        ?>
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                </svg>
                <?= $action === 'add' ? 'Tambah User Baru' : 'Edit Data User' ?>
            </h3>
            <a href="user.php" class="btn btn-light btn-sm">Batal / Kembali</a>
        </div>

        <form action="user.php" method="POST" style="max-width: 600px; margin-top: 1rem;">
            <input type="hidden" name="id" value="<?= htmlspecialchars($data['id']) ?>">
            
            <div class="form-group">
                <label class="form-label" for="nama_lengkap">Nama Lengkap *</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($data['nama_lengkap']) ?>" placeholder="Masukkan nama lengkap" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="username">Username *</label>
                <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($data['username']) ?>" placeholder="Masukkan username" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password <?= $action === 'edit' ? '(Biarkan kosong jika tidak diubah)' : '*' ?></label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" <?= $action === 'add' ? 'required' : '' ?>>
            </div>

            <div class="form-group">
                <label class="form-label" for="role">Hak Akses / Role *</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="admin" <?= ($data['role'] === 'admin') ? 'selected' : '' ?>>ADMIN</option>
                    <option value="petugas" <?= ($data['role'] === 'petugas') ? 'selected' : '' ?>>PETUGAS</option>
                    <option value="pengunjung" <?= ($data['role'] === 'pengunjung') ? 'selected' : '' ?>>PENGUNJUNG</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">E-mail</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email']) ?>" placeholder="Contoh: nama@domain.com">
            </div>

            <div class="form-group">
                <label class="form-label" for="no_telp">Nomor Telepon</label>
                <input type="text" id="no_telp" name="no_telp" class="form-control" value="<?= htmlspecialchars($data['no_telp']) ?>" placeholder="Masukkan nomor telepon">
            </div>

            <div class="form-group">
                <label class="form-label" for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" class="form-control" placeholder="Masukkan alamat lengkap"><?= htmlspecialchars($data['alamat']) ?></textarea>
            </div>

            <button type="submit" name="save_user" class="btn btn-gold" style="margin-top: 0.5rem;">Simpan Data User</button>
        </form>

    <?php else: ?>
        <!-- List Mode -->
        <div class="card-panel-header">
            <h3>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                    <line x1="8" y1="6" x2="21" y2="6"></line>
                    <line x1="8" y1="12" x2="21" y2="12"></line>
                    <line x1="8" y1="18" x2="21" y2="18"></line>
                    <line x1="3" y1="6" x2="3.01" y2="6"></line>
                    <line x1="3" y1="12" x2="3.01" y2="12"></line>
                    <line x1="3" y1="18" x2="3.01" y2="18"></line>
                </svg>
                Daftar Pengguna Aplikasi
            </h3>
            <a href="user.php?action=add" class="btn btn-gold">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <line x1="20" y1="8" x2="20" y2="14"></line>
                    <line x1="23" y1="11" x2="17" y2="11"></line>
                </svg>
                Tambah User
            </a>
        </div>

        <div class="table-responsive">
            <table class="table user-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Hak Akses (Role)</th>
                        <th style="text-align: center; width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $search = mysqli_real_escape_string($conn, trim($_GET['search'] ?? ''));
                    
                    $query_str = "SELECT * FROM users";
                    if (!empty($search)) {
                        $query_str .= " WHERE username LIKE '%$search%' OR role LIKE '%$search%' OR nama_lengkap LIKE '%$search%'";
                    }
                    $query_str .= " ORDER BY id DESC";
                    
                    $result = mysqli_query($conn, $query_str);
                    
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            $role_class = '';
                            if ($row['role'] === 'admin') {
                                $role_class = 'badge-role-admin';
                            } elseif ($row['role'] === 'petugas') {
                                $role_class = 'badge-role-petugas';
                            } else {
                                $role_class = 'badge-role-pengunjung';
                            }
                            
                            // Map pengunjung display to PENGUNJUNG
                            $role_label = ($row['role'] === 'pengunjung') ? 'PENGUNJUNG' : strtoupper($row['role']);
                            
                            echo "<tr>";
                            echo "<td>";
                            echo "<div class='username-cell'>";
                            echo "  <div class='username-avatar'>";
                            echo "      <svg width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><path d='M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2'></path><circle cx='12' cy='7' r='4'></circle></svg>";
                            echo "  </div>";
                            echo "  <div>";
                            echo "      <div style='font-weight: 600; color: var(--dark);'>" . htmlspecialchars($row['username']) . "</div>";
                            echo "      <div style='font-size: 0.8rem; color: var(--text-muted);'>" . htmlspecialchars($row['nama_lengkap']) . "</div>";
                            echo "  </div>";
                            echo "</div>";
                            echo "</td>";
                            
                            echo "<td><span class='badge-role {$role_class}'>{$role_label}</span></td>";
                            
                            echo "<td style='text-align: center;'>";
                            echo "  <div class='action-btn-group' style='justify-content: center;'>";
                            echo "      <a href='user.php?action=edit&id={$row['id']}' class='action-btn action-btn-edit' title='Edit'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><path d='M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'></path><path d='M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z'></path></svg>";
                            echo "      </a>";
                            echo "      <a href='user.php?action=delete&id={$row['id']}' class='action-btn action-btn-delete' title='Hapus' onclick='return confirm(\"Apakah Anda yakin ingin menghapus user ini?\")'>";
                            echo "          <svg width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='3 6 5 6 21 6'></polyline><path d='M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2'></path><line x1='10' y1='11' x2='10' y2='17'></line><line x1='14' y1='11' x2='14' y2='17'></line></svg>";
                            echo "      </a>";
                            echo "  </div>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3' style='text-align: center; color: var(--text-muted); padding: 2rem 1rem;'>Tidak ada user terdaftar.</td></tr>";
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
