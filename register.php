<?php
session_start();
require_once 'koneksi.php';

// Redirect if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'petugas') {
        header('Location: petugas/dashboard.php');
    } elseif ($_SESSION['role'] === 'pengunjung') {
        header('Location: pengunjung/dashboard.php');
    }
    exit;
}

// Fetch stats for the luxury showcase side panel
$books_count_query = mysqli_query($conn, "SELECT SUM(jumlah_salinan) as total FROM books");
$books_count = mysqli_fetch_assoc($books_count_query)['total'] ?? 0;

$users_count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'pengunjung'");
$users_count = mysqli_fetch_assoc($users_count_query)['total'] ?? 0;

$borrowing_count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrowing WHERE status = 'dipinjam'");
$borrowing_count = mysqli_fetch_assoc($borrowing_count_query)['total'] ?? 0;

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);
    $nama_lengkap = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $no_telp = mysqli_real_escape_string($conn, trim($_POST['no_telp']));
    $alamat = mysqli_real_escape_string($conn, trim($_POST['alamat']));

    if (!empty($username) && !empty($password) && !empty($nama_lengkap)) {
        // Check if username already exists
        $check_query = "SELECT id FROM users WHERE username = '$username'";
        $check_result = mysqli_query($conn, $check_query);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username sudah terdaftar! Pilih username lain.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $insert_query = "INSERT INTO users (username, password, nama_lengkap, email, no_telp, alamat, role) 
                             VALUES ('$username', '$hashed_password', '$nama_lengkap', '$email', '$no_telp', '$alamat', 'pengunjung')";

            if (mysqli_query($conn, $insert_query)) {
                $success = "Pendaftaran berhasil! Silakan masuk.";
            } else {
                $error = "Terjadi kesalahan saat mendaftar: " . mysqli_error($conn);
            }
        }
    } else {
        $error = "Username, Password, dan Nama Lengkap wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Anggota - Perpustakaan Cibinong</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --luxury-bg: radial-gradient(circle at 50% 50%, #ffffff 0%, #faf6ee 60%, #eedfc6 100%);
            --gold-gradient: linear-gradient(135deg, #f59e0b 0%, #dca124 50%, #b45309 100%);
            --gold-glow: rgba(220, 161, 36, 0.25);
            --dark-gold: #78350f;
            --dark-slate: #1e293b;
            --muted-slate: #475569;
            --showcase-bg: linear-gradient(135deg, #0b091e 0%, #17153a 50%, #060416 100%);
            --gold: #dca124;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: var(--luxury-bg);
            font-family: 'Outfit', sans-serif;
            overflow-x: hidden;
        }

        .auth-split-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Left showcase panel */
        .auth-showcase-panel {
            flex: 1.15;
            background: var(--showcase-bg);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 4rem;
            color: #ffffff;
        }

        .showcase-bg-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(120px);
            z-index: 1;
            opacity: 0.15;
            pointer-events: none;
        }
        .showcase-orb-1 {
            width: 350px;
            height: 350px;
            background: #dca124;
            top: -50px;
            left: -50px;
            animation: floatShowcaseOrb1 20s infinite ease-in-out;
        }
        .showcase-orb-2 {
            width: 400px;
            height: 400px;
            background: #4f46e5;
            bottom: -80px;
            right: -80px;
            animation: floatShowcaseOrb2 25s infinite ease-in-out;
        }
        .showcase-grid-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-image: linear-gradient(rgba(220, 161, 36, 0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(220, 161, 36, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: 1;
            pointer-events: none;
        }

        @keyframes floatShowcaseOrb1 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(40px, 30px) scale(1.1); }
            100% { transform: translate(0, 0) scale(1); }
        }
        @keyframes floatShowcaseOrb2 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-30px, -40px) scale(1.08); }
            100% { transform: translate(0, 0) scale(1); }
        }

        .showcase-header {
            z-index: 2;
            position: relative;
        }
        .showcase-logo {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-family: 'Sora', sans-serif;
            font-size: 1.75rem;
            font-weight: 800;
            color: #ffffff;
            text-decoration: none;
            letter-spacing: -0.02em;
        }
        .showcase-logo span {
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .showcase-body {
            margin: auto 0;
            z-index: 2;
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 2.5rem;
            max-width: 520px;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(24px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .showcase-welcome {
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .showcase-welcome h1 {
            font-family: 'Sora', sans-serif;
            font-size: 2.2rem;
            font-weight: 800;
            line-height: 1.3;
            margin: 0 0 0.75rem 0;
            color: #ffffff;
            letter-spacing: -0.01em;
        }
        .showcase-welcome p {
            font-size: 1.05rem;
            color: rgba(255, 255, 255, 0.75);
            line-height: 1.6;
            margin: 0;
        }

        /* Showcase Slider */
        .showcase-slider-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 1.25rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            animation: fadeInUp 1s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .showcase-slider {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            aspect-ratio: 16 / 9;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .showcase-slide-img {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1s cubic-bezier(0.4, 0, 0.2, 1), transform 6s ease-out;
            transform: scale(1.05);
        }
        .showcase-slide-img.active {
            opacity: 1;
            transform: scale(1);
        }
        .showcase-slide-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(0deg, rgba(11, 9, 30, 0.8) 0%, rgba(11, 9, 30, 0.1) 100%);
            z-index: 1;
        }
        .showcase-slide-text {
            margin-top: 1rem;
            min-height: 65px;
        }
        .showcase-slide-text h4 {
            font-family: 'Sora', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 0.25rem 0;
        }
        .showcase-slide-text p {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
            line-height: 1.5;
        }
        .showcase-slide-dots {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.75rem;
            justify-content: center;
        }
        .showcase-slide-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .showcase-slide-dot.active {
            background: var(--gold);
            width: 18px;
            border-radius: 3px;
        }

        /* Live Statistics */
        .showcase-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            width: 100%;
            margin-top: auto;
            z-index: 2;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 16px;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: var(--transition);
        }
        .stat-card:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateY(-4px);
            border-color: rgba(220, 161, 36, 0.3);
        }
        .stat-icon {
            font-size: 1.4rem;
            padding: 0.4rem;
            background: rgba(220, 161, 36, 0.12);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .stat-info {
            display: flex;
            flex-direction: column;
        }
        .stat-num {
            font-family: 'Sora', sans-serif;
            font-size: 1.2rem;
            font-weight: 800;
            color: #ffffff;
            margin: 0;
            line-height: 1.2;
        }
        .stat-label {
            font-size: 0.725rem;
            color: rgba(255, 255, 255, 0.55);
            margin-top: 0.1rem;
        }

        /* Right form panel */
        .auth-form-panel {
            flex: 0.85;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
            position: relative;
            background: var(--luxury-bg);
            overflow-y: auto;
        }

        .form-panel-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            z-index: 1;
            opacity: 0.12;
            pointer-events: none;
        }
        .form-orb-1 {
            width: 250px;
            height: 250px;
            background: var(--gold);
            top: 15%;
            left: 10%;
            animation: floatShowcaseOrb1 18s infinite ease-in-out;
        }
        .form-orb-2 {
            width: 300px;
            height: 300px;
            background: #ca8a04;
            bottom: 15%;
            right: 10%;
            animation: floatShowcaseOrb2 22s infinite ease-in-out;
        }

        /* Form Card */
        .auth-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 520px;
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(25px) saturate(180%);
            -webkit-backdrop-filter: blur(25px) saturate(180%);
            border: 1px solid rgba(220, 161, 36, 0.22);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: 0 20px 50px -15px rgba(120, 53, 15, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.5);
            transition: var(--transition);
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .auth-container:hover {
            border-color: rgba(220, 161, 36, 0.45);
            box-shadow: 0 25px 60px -12px rgba(120, 53, 15, 0.12);
        }

        .logo-title {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-family: 'Sora', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--dark-slate);
            margin-bottom: 1.5rem;
            text-align: center;
            letter-spacing: -0.02em;
            text-decoration: none;
        }
        .logo-title span {
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 4px rgba(120, 53, 15, 0.05);
        }

        .auth-header h2 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--dark-slate);
            margin-bottom: 0.5rem;
            text-align: center;
            font-family: 'Sora', sans-serif;
        }
        .auth-header p {
            color: var(--muted-slate);
            font-size: 0.95rem;
            text-align: center;
            margin-bottom: 2rem;
        }

        /* Input Controls */
        .form-group {
            margin-bottom: 1.25rem;
            position: relative;
        }
        .form-label {
            color: var(--dark-gold);
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 0.5rem;
            display: block;
        }
        .form-control {
            width: 100%;
            background-color: rgba(255, 255, 255, 0.75);
            border: 1px solid rgba(220, 161, 36, 0.2);
            color: #0f172a;
            border-radius: 12px;
            padding: 0.85rem 1.1rem 0.85rem 2.8rem;
            font-size: 0.95rem;
            transition: var(--transition);
            box-shadow: inset 0 1px 2px rgba(120, 53, 15, 0.02);
            box-sizing: border-box;
        }
        .form-control::placeholder {
            color: #94a3b8;
        }
        .form-control:focus {
            background-color: #ffffff;
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(220, 161, 36, 0.15), inset 0 1px 1px rgba(255, 255, 255, 0.8);
            outline: none;
        }

        textarea.form-control {
            min-height: 80px;
            resize: vertical;
        }

        .input-icon-wrapper {
            position: absolute;
            left: 1rem;
            top: 2.35rem;
            color: #94a3b8;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.3s ease;
        }
        .form-control:focus ~ .input-icon-wrapper {
            color: var(--gold);
        }

        /* Password Show/Hide Toggle */
        .password-wrapper {
            position: relative;
            width: 100%;
        }
        .password-wrapper .form-control {
            padding-right: 2.8rem;
        }
        .password-wrapper .input-icon-wrapper {
            top: 50%;
            transform: translateY(-50%);
        }
        .btn-toggle-password {
            position: absolute;
            right: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #94a3b8;
            padding: 0.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.3s ease;
            z-index: 10;
        }
        .btn-toggle-password:hover {
            color: var(--gold);
        }

        /* Submit Button with Reflection Shine effect */
        .btn-submit {
            background: var(--gold-gradient);
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(220, 161, 36, 0.3);
            font-family: 'Sora', sans-serif;
            font-weight: 700;
            border-radius: 12px;
            padding: 0.9rem 1.5rem;
            font-size: 0.95rem;
            transition: var(--transition);
            letter-spacing: 0.02em;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            position: relative;
            overflow: hidden;
        }
        .btn-submit::after {
            content: '';
            position: absolute;
            top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: all 0.6s ease;
        }
        .btn-submit:hover::after {
            left: 100%;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(220, 161, 36, 0.45);
        }
        .btn-submit:active {
            transform: translateY(0);
        }

        /* Alert styling */
        .alert-glass {
            backdrop-filter: blur(8px);
            background: rgba(239, 68, 68, 0.08);
            color: #991b1b;
            border: 1px solid rgba(239, 68, 68, 0.18);
            padding: 0.9rem 1.1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #ef4444;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            font-weight: 600;
            animation: fadeIn 0.4s ease;
        }

        .alert-glass-success {
            background: rgba(16, 185, 129, 0.08);
            color: #065f46;
            border: 1px solid rgba(16, 185, 129, 0.18);
            border-left-color: #10b981;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .nav-back-link {
            color: var(--muted-slate);
            font-size: 0.85rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
            font-weight: 500;
        }
        .nav-back-link:hover {
            color: var(--gold);
            transform: translateX(-2px);
        }

        .footer-text-link {
            color: var(--gold-hover);
            font-weight: 700;
            transition: var(--transition);
        }
        .footer-text-link:hover {
            color: var(--gold);
            text-decoration: underline;
        }

        /* Responsive Layout collapse */
        @media (max-width: 991px) {
            .auth-split-wrapper {
                flex-direction: column;
            }
            .auth-showcase-panel {
                display: none;
            }
            .auth-form-panel {
                flex: 1;
                min-height: 100vh;
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-split-wrapper">
        <!-- Left showcase panel (Desktop) -->
        <div class="auth-showcase-panel">
            <div class="showcase-grid-overlay"></div>
            <div class="showcase-bg-orb showcase-orb-1"></div>
            <div class="showcase-bg-orb showcase-orb-2"></div>

            <div class="showcase-header">
                <a href="index.php" class="showcase-logo">
                    📚 <span>PerpusCibinong</span>
                </a>
            </div>

            <div class="showcase-body">
                <div class="showcase-welcome">
                    <h1>Gerbang Pengetahuan & Inspirasi</h1>
                    <p>Selamat datang di portal perpustakaan modern Cibinong. Masuk untuk menjelajahi ribuan literatur berkualitas, meminjam buku favorit Anda, dan mengakses ruang belajar digital.</p>
                </div>

                <!-- Showcase Image Slider -->
                <div class="showcase-slider-card">
                    <div class="showcase-slider">
                        <div class="showcase-slide-img active" style="background-image: url('assets/images/digital_library_banner.png');">
                            <div class="showcase-slide-overlay"></div>
                        </div>
                        <div class="showcase-slide-img" style="background-image: url('assets/images/study_space_banner.png');">
                            <div class="showcase-slide-overlay"></div>
                        </div>
                        <div class="showcase-slide-img" style="background-image: url('assets/images/podcast_banner.png');">
                            <div class="showcase-slide-overlay"></div>
                        </div>
                    </div>
                    <div class="showcase-slide-text">
                        <h4 id="slideTitle">Koleksi Digital Terintegrasi</h4>
                        <p id="slideDesc">Temukan dan pinjam ribuan buku elektronik, karya ilmiah, dan artikel terbaru dengan mudah lewat sistem satu pintu.</p>
                    </div>
                    <div class="showcase-slide-dots">
                        <span class="showcase-slide-dot active" onclick="setSlide(0)"></span>
                        <span class="showcase-slide-dot" onclick="setSlide(1)"></span>
                        <span class="showcase-slide-dot" onclick="setSlide(2)"></span>
                    </div>
                </div>
            </div>

            <!-- Dynamic DB Statistics -->
            <div class="showcase-stats">
                <div class="stat-card">
                    <div class="stat-icon">📚</div>
                    <div class="stat-info">
                        <h4 class="stat-num"><?= number_format($books_count) ?></h4>
                        <span class="stat-label">Total Buku</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <h4 class="stat-num"><?= number_format($users_count) ?></h4>
                        <span class="stat-label">Anggota Aktif</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📖</div>
                    <div class="stat-info">
                        <h4 class="stat-num"><?= number_format($borrowing_count) ?></h4>
                        <span class="stat-label">Buku Dipinjam</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right form panel -->
        <div class="auth-form-panel">
            <div class="form-panel-orb form-orb-1"></div>
            <div class="form-panel-orb form-orb-2"></div>

            <div class="auth-container">
                <a href="index.php" class="logo-title">
                    📚 <span>PerpusCibinong</span>
                </a>

                <div class="auth-header">
                    <h2>Daftar Anggota Baru 👥</h2>
                    <p>Isi formulir di bawah untuk mendaftar keanggotaan</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert-glass">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <span><?= $error ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert-glass alert-glass-success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span><?= $success ?></span>
                    </div>
                    <div style="text-align: center; margin-top: 2rem;">
                        <a href="login.php" class="btn-submit" style="display: flex; text-decoration: none; width: 100%;">
                            Masuk ke Portal Login
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </a>
                    </div>
                <?php else: ?>
                    <form action="register.php" method="POST">
                        <div class="form-group">
                            <label class="form-label" for="nama_lengkap">Nama Lengkap *</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap Anda" required autocomplete="name">
                            <div class="input-icon-wrapper">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="username">Username *</label>
                            <input type="text" id="username" name="username" class="form-control" placeholder="Pilih username" required autocomplete="username">
                            <div class="input-icon-wrapper">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="password">Password *</label>
                            <div class="password-wrapper">
                                <input type="password" id="password" name="password" class="form-control" placeholder="Buat password minimal 6 karakter" required autocomplete="new-password">
                                <div class="input-icon-wrapper">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                </div>
                                <button type="button" class="btn-toggle-password" id="togglePassword" tabindex="-1">
                                    <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">E-mail</label>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Contoh: nama@domain.com" autocomplete="email">
                            <div class="input-icon-wrapper">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="no_telp">Nomor Telepon</label>
                            <input type="text" id="no_telp" name="no_telp" class="form-control" placeholder="Contoh: 08123456789" autocomplete="tel">
                            <div class="input-icon-wrapper">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="alamat">Alamat Lengkap</label>
                            <textarea id="alamat" name="alamat" class="form-control" placeholder="Tulis alamat tempat tinggal saat ini" autocomplete="street-address"></textarea>
                            <div class="input-icon-wrapper" style="top: 2.35rem;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            </div>
                        </div>

                        <button type="submit" name="register" class="btn-submit" style="width: 100%; margin-top: 1.5rem;">
                            Daftar Sebagai Anggota
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                    </form>

                    <div style="text-align: center; margin-top: 2rem; border-top: 1px solid rgba(220, 161, 36, 0.1); padding-top: 1.5rem;">
                        <p style="font-size: 0.9rem; color: var(--muted-slate); margin: 0;">
                            Sudah memiliki akun? <a href="login.php" class="footer-text-link">Masuk di sini</a>
                        </p>
                        <p style="margin-top: 1rem; margin-bottom: 0;">
                            <a href="index.php" class="nav-back-link">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 19"></polyline></svg>
                                Kembali ke Beranda
                            </a>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Slideshow logic
        const slides = [
            {
                title: "Koleksi Digital Terintegrasi",
                desc: "Temukan dan pinjam ribuan buku elektronik, karya ilmiah, dan artikel terbaru dengan mudah lewat sistem satu pintu."
            },
            {
                title: "Ruang Belajar Mandiri",
                desc: "Fasilitas area membaca serta ruang belajar yang hening, nyaman, dan kondusif untuk mendukung kegiatan akademis Anda."
            },
            {
                title: "Podcast & Diskusi Kreatif",
                desc: "Simak dialog interaktif seru dengan tokoh edukatif inspiratif di studio podcast modern Perpustakaan Cibinong."
            }
        ];

        let currentSlide = 0;
        const slideImages = document.querySelectorAll('.showcase-slide-img');
        const dots = document.querySelectorAll('.showcase-slide-dot');
        const titleEl = document.getElementById('slideTitle');
        const descEl = document.getElementById('slideDesc');

        function setSlide(index) {
            slideImages[currentSlide].classList.remove('active');
            dots[currentSlide].classList.remove('active');
            
            currentSlide = index;
            
            slideImages[currentSlide].classList.add('active');
            dots[currentSlide].classList.add('active');
            
            titleEl.textContent = slides[currentSlide].title;
            descEl.textContent = slides[currentSlide].desc;
        }

        function nextSlide() {
            let next = (currentSlide + 1) % slides.length;
            setSlide(next);
        }

        // Auto rotate slides every 5 seconds
        let slideInterval = setInterval(nextSlide, 5000);

        // Reset timer when clicked manually
        function setSlideManual(index) {
            clearInterval(slideInterval);
            setSlide(index);
            slideInterval = setInterval(nextSlide, 5000);
        }

        // Overwrite dots onclick with manual function
        dots.forEach((dot, index) => {
            dot.setAttribute('onclick', `setSlideManual(${index})`);
        });

        // Password Show/Hide Toggle
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        if (togglePassword && password) {
            togglePassword.addEventListener('click', function (e) {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                
                const eyeOpen = this.querySelector('.eye-open');
                const eyeClosed = this.querySelector('.eye-closed');
                if (type === 'text') {
                    eyeOpen.style.display = 'none';
                    eyeClosed.style.display = 'block';
                } else {
                    eyeOpen.style.display = 'block';
                    eyeClosed.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
