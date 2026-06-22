<?php
require_once 'header.php';

$message = '';
$message_type = '';
$user_id = $_SESSION['user_id'];

// Handle Book Borrowing Request
if (isset($_POST['request_borrow'])) {
    $book_id = (int)$_POST['book_id'];
    
    // Check if book exists and has stock
    $check_book = mysqli_query($conn, "SELECT judul, jumlah_salinan FROM books WHERE id = $book_id");
    $book = mysqli_fetch_assoc($check_book);
    
    if ($book) {
        if ($book['jumlah_salinan'] > 0) {
            // Check if user already requested or currently borrowing this exact book
            $check_duplicate = mysqli_query($conn, "
                SELECT id FROM borrowing 
                WHERE user_id = $user_id AND book_id = $book_id AND status IN ('diajukan', 'dipinjam')
            ");
            
            if (mysqli_num_rows($check_duplicate) > 0) {
                $message = "Anda sudah meminjam atau mengajukan peminjaman untuk buku '{$book['judul']}'!";
                $message_type = "danger";
            } else {
                $tanggal_pinjam = date('Y-m-d');
                $tanggal_kembali = date('Y-m-d', strtotime('+7 days')); // 7-day standard period
                
                $query = "INSERT INTO borrowing (user_id, book_id, tanggal_pinjam, tanggal_kembali, status) 
                          VALUES ($user_id, $book_id, '$tanggal_pinjam', '$tanggal_kembali', 'diajukan')";
                
                if (mysqli_query($conn, $query)) {
                    $message = "Pengajuan peminjaman untuk buku '{$book['judul']}' berhasil dibuat. Silakan tunggu persetujuan petugas.";
                    $message_type = "success";
                } else {
                    $message = "Gagal memproses pengajuan peminjaman: " . mysqli_error($conn);
                    $message_type = "danger";
                }
            }
        } else {
            $message = "Stok buku '{$book['judul']}' sedang kosong!";
            $message_type = "danger";
        }
    }
}

// Handle Search Query
$search = mysqli_real_escape_string($conn, $_GET['search'] ?? '');
$query_books = "SELECT * FROM books";
if (!empty($search)) {
    $query_books .= " WHERE judul LIKE '%$search%' OR pengarang LIKE '%$search%' OR penerbit LIKE '%$search%'";
}
$query_books .= " ORDER BY id DESC";
$res_books = mysqli_query($conn, $query_books);
?>

<style>
/* Dashboard-Specific Classy Style Overrides */
.dashboard-welcome-banner {
    background: linear-gradient(135deg, #0b091e 0%, #1a163a 100%);
    border: 1px solid rgba(79, 70, 229, 0.2);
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
    background: radial-gradient(circle, rgba(79, 70, 229, 0.15) 0%, transparent 70%);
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
    color: var(--primary);
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    z-index: 2;
    transition: var(--transition);
}

.welcome-date:hover {
    transform: translateY(-2px);
    border-color: rgba(79, 70, 229, 0.3);
    box-shadow: 0 6px 15px rgba(79, 70, 229, 0.15);
}

.search-filter-row {
    display: flex;
    gap: 0.75rem;
    margin-bottom: 2.5rem;
    flex-wrap: wrap;
    background-color: #ffffff;
    padding: 1.1rem;
    border-radius: 16px;
    border: 1px solid rgba(15, 23, 42, 0.05);
    box-shadow: var(--shadow-sm);
    align-items: center;
}

.search-input-group {
    flex-grow: 1;
    position: relative;
}

.search-input-group input.form-control {
    padding-left: 2.8rem;
    border-radius: 10px;
    border: 1px solid var(--border-dark);
}

.search-icon-svg {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
    transition: var(--transition);
}

.search-input-group input.form-control:focus ~ .search-icon-svg {
    color: var(--primary);
}

.books-catalog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 2.2rem;
}

.visitor-book-card {
    background: #ffffff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
    border: 1px solid rgba(0, 0, 0, 0.05);
    transition: var(--transition);
    display: flex;
    flex-direction: column;
    height: 100%;
}

.visitor-book-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
    border-color: rgba(79, 70, 229, 0.15);
}

.visitor-book-cover-wrapper {
    padding: 2rem 2rem 1rem 2rem;
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    overflow: hidden;
}

.visitor-book-card:hover .book-cover-css {
    transform: translateY(-6px) scale(1.05) rotate(-2deg);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
}

.book-card-info {
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.book-card-author {
    font-size: 0.75rem;
    text-transform: uppercase;
    font-weight: 800;
    color: var(--primary);
    margin-bottom: 0.5rem;
    letter-spacing: 0.08em;
}

.book-card-title {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 0.5rem;
    line-height: 1.35;
    font-family: 'Sora', sans-serif;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.book-card-meta {
    font-size: 0.8rem;
    color: var(--text-muted);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

.book-card-desc {
    font-size: 0.875rem;
    color: #4b5563;
    margin-bottom: 1.5rem;
    flex-grow: 1;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.6;
}

.book-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #f1f5f9;
    padding-top: 1rem;
    margin-bottom: 1.25rem;
}

.book-card-isbn {
    font-size: 0.75rem;
    color: var(--text-muted);
    background: #f1f5f9;
    padding: 0.25rem 0.6rem;
    border-radius: 6px;
    font-weight: 500;
}

.book-card-stock {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--secondary-hover);
}

.book-footer-borrow {
    border-top: 1px dashed #e2e8f0;
    padding-top: 1.25rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* Custom styled alerts */
.alert-glass {
    backdrop-filter: blur(12px);
    background: rgba(16, 185, 129, 0.08);
    color: #065f46;
    border: 1px solid rgba(16, 185, 129, 0.18);
    padding: 1rem 1.25rem;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    border-left: 4px solid var(--secondary);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.925rem;
    font-weight: 600;
}

.alert-glass-danger {
    background: rgba(239, 68, 68, 0.08);
    color: #991b1b;
    border-color: rgba(239, 68, 68, 0.18);
    border-left-color: var(--danger);
}
</style>

<?php if ($message): ?>
    <div class="alert-glass <?= $message_type === 'danger' ? 'alert-glass-danger' : '' ?>">
        <?php if ($message_type === 'danger'): ?>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <?php else: ?>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
        <?php endif; ?>
        <span><?= $message ?></span>
    </div>
<?php endif; ?>

<!-- Welcome Hero Banner -->
<div class="dashboard-welcome-banner">
    <div class="welcome-text">
        <h2>Selamat Datang Kembali, <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Anggota') ?>! 👋</h2>
        <p>Jelajahi koleksi buku Perpustakaan Cibinong dan nikmati kemudahan membaca.</p>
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

<div class="card-panel">
    <div class="card-panel-header">
        <h3>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px; color: #dca124;">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
            Katalog Koleksi Buku Perpustakaan
        </h3>
    </div>

    <!-- Search Form -->
    <form action="dashboard.php" method="GET" class="search-filter-row">
        <div class="search-input-group">
            <input type="text" name="search" class="form-control" placeholder="Cari buku berdasarkan judul, pengarang, atau penerbit..." value="<?= htmlspecialchars($search) ?>">
            <svg class="search-icon-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        </div>
        <button type="submit" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            Cari Koleksi
        </button>
        <?php if (!empty($search)): ?>
            <a href="dashboard.php" class="btn btn-light">Reset</a>
        <?php endif; ?>
    </form>

    <!-- Books Grid -->
    <div class="books-catalog-grid">
        <?php if (mysqli_num_rows($res_books) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($res_books)): ?>
                <div class="visitor-book-card">
                    <div class="visitor-book-cover-wrapper">
                        <!-- Typographic geometric premium CSS cover fallback -->
                        <div class="book-cover-css cover-grad-<?= ($row['id'] % 5) + 1 ?>" style="padding: <?= !empty($row['cover']) ? '0' : '1.5rem 1.25rem' ?>;">
                            <?php if (!empty($row['cover'])): ?>
                                <img src="../assets/images/covers/<?= htmlspecialchars($row['cover']) ?>" alt="Cover">
                            <?php else: ?>
                                <div class="cover-pattern"></div>
                                <div class="cover-accent-line"></div>
                                <div class="cover-badge">Cibinong Pustaka</div>
                                <div class="cover-title"><?= htmlspecialchars($row['judul']) ?></div>
                                <div class="cover-divider"></div>
                                <div class="cover-author"><?= htmlspecialchars($row['pengarang']) ?></div>
                                <div class="cover-footer">
                                    <span class="cover-year"><?= htmlspecialchars($row['tahun_terbit']) ?></span>
                                    <span class="cover-icon">📖</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="book-card-info">
                        <div class="book-card-author">
                            <?= htmlspecialchars($row['pengarang']) ?>
                        </div>
                        <h3 class="book-card-title">
                            <?= htmlspecialchars($row['judul']) ?>
                        </h3>
                        <div class="book-card-meta">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted);"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                            <span>Penerbit: <?= htmlspecialchars($row['penerbit']) ?> (<?= htmlspecialchars($row['tahun_terbit']) ?>)</span>
                        </div>
                        <p class="book-card-desc">
                            <?= htmlspecialchars($row['deskripsi'] ?: 'Tidak ada sinopsis untuk buku ini.') ?>
                        </p>
                        
                        <div class="book-card-footer">
                            <span class="book-card-isbn">
                                ISBN: <?= htmlspecialchars($row['isbn'] ?: '-') ?>
                            </span>
                            <span class="book-card-stock">
                                Stok: <?= htmlspecialchars($row['jumlah_salinan']) ?> eks
                            </span>
                        </div>
                        
                        <div class="book-footer-borrow">
                            <div>
                                <?php if ($row['jumlah_salinan'] > 0): ?>
                                    <span class="badge badge-success">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Habis</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($row['jumlah_salinan'] > 0): ?>
                                <form action="dashboard.php?search=<?= urlencode($search) ?>" method="POST" style="margin: 0;">
                                    <input type="hidden" name="book_id" value="<?= $row['id'] ?>">
                                    <button type="submit" name="request_borrow" class="btn btn-primary btn-sm">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                                        Pinjam Buku
                                    </button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn btn-light btn-sm" disabled>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                                    Pinjam Buku
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 4rem 0; color: var(--text-muted);" class="empty-katalog-state">
                <div class="empty-icon" style="font-size: 3rem; margin-bottom: 1rem;">🔍</div>
                <h4 style="margin-bottom: 0.5rem; font-family: 'Sora', sans-serif;">Tidak ada hasil</h4>
                <p>Tidak ada buku yang cocok dengan pencarian Anda. Coba kata kunci lainnya.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</main>
</div>
</body>
</html>
