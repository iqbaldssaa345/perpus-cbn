<?php
session_start();
require_once 'koneksi.php';

$message = '';
$message_type = '';

// Handle Guest Book Form Submission
if (isset($_POST['submit_attendance'])) {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $keperluan = mysqli_real_escape_string($conn, trim($_POST['keperluan']));

    if (!empty($nama) && !empty($keperluan)) {
        $query = "INSERT INTO attendance (nama, role, keperluan) VALUES ('$nama', '$role', '$keperluan')";
        if (mysqli_query($conn, $query)) {
            $message = "Terima kasih! Kehadiran Anda berhasil dicatat.";
            $message_type = "success";
        } else {
            $message = "Gagal mencatat kehadiran: " . mysqli_error($conn);
            $message_type = "danger";
        }
    } else {
        $message = "Semua kolom kehadiran wajib diisi!";
        $message_type = "danger";
    }
}

// Fetch search and category filters
$search_query = isset($_GET['search']) ? mysqli_real_escape_string($conn, trim($_GET['search'])) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, trim($_GET['category'])) : 'semua';

// Build book query
$book_query = "SELECT * FROM books";
$conditions = [];

if (!empty($search_query)) {
    $conditions[] = "(judul LIKE '%$search_query%' OR pengarang LIKE '%$search_query%' OR penerbit LIKE '%$search_query%' OR deskripsi LIKE '%$search_query%')";
}

if (!empty($category_filter) && $category_filter !== 'semua') {
    if ($category_filter === 'fiksi') {
        $conditions[] = "(judul LIKE '%Laskar%' OR judul LIKE '%Bumi%' OR judul LIKE '%Dilan%' OR deskripsi LIKE '%kisah%' OR deskripsi LIKE '%petualangan%')";
    } elseif ($category_filter === 'non-fiksi') {
        $conditions[] = "(judul NOT LIKE '%Laskar%' AND judul NOT LIKE '%Bumi%' AND judul NOT LIKE '%Dilan%' AND deskripsi NOT LIKE '%kisah%' AND deskripsi NOT LIKE '%petualangan%')";
    }
}

if (!empty($conditions)) {
    $book_query .= " WHERE " . implode(" AND ", $conditions);
}
$book_query .= " ORDER BY id DESC";
$books_result = mysqli_query($conn, $book_query);

// Fetch recent attendance logs for live visitor feed
$attendance_feed_query = "SELECT * FROM attendance ORDER BY waktu_hadir DESC LIMIT 3";
$attendance_feed_result = mysqli_query($conn, $attendance_feed_query);

// Relative time formatting function
function get_relative_time($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 5) {
        return "Baru saja";
    }
    
    $intervals = [
        31536000 => 'tahun',
        2592000 => 'bulan',
        604800 => 'minggu',
        86400 => 'hari',
        3600 => 'jam',
        60 => 'menit',
        1 => 'detik'
    ];
    
    foreach ($intervals as $secs => $label) {
        $div = $diff / $secs;
        if ($div >= 1) {
            $value = round($div);
            return $value . ' ' . $label . ' yang lalu';
        }
    }
    return $datetime;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal Resmi Perpustakaan Cibinong. Cari koleksi buku, isi buku tamu kehadiran, dan akses layanan digital keanggotaan kami.">
    <title>Perpustakaan Cibinong - Portal Utama & Buku Tamu</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Modernized variables & aesthetic resets */
        :root {
            --gold-gradient: linear-gradient(135deg, #f59e0b 0%, #dca124 50%, #b45309 100%);
            --hero-gradient: radial-gradient(circle at 10% 20%, #0f0a2e 0%, #060416 90.2%);
            --card-gradient: linear-gradient(180deg, rgba(255, 255, 255, 0.07) 0%, rgba(255, 255, 255, 0.02) 100%);
            --accent-glow: 0 0 20px rgba(79, 70, 229, 0.3);
        }

        /* Custom resets & layouts for landing page */
        .landing-hero {
            background: var(--hero-gradient);
            position: relative;
            overflow: hidden;
            padding: 9rem 1.5rem 6rem 1.5rem; /* Clear header */
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        /* Ambient glowing orbs animations */
        @keyframes floatOrb1 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(60px, -45px) scale(1.15); }
            100% { transform: translate(0, 0) scale(1); }
        }
        @keyframes floatOrb2 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(-50px, 50px) scale(1.1); }
            100% { transform: translate(0, 0) scale(1); }
        }
        @keyframes floatOrb3 {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(40px, 40px) scale(1.12); }
            100% { transform: translate(0, 0) scale(1); }
        }
        @keyframes pulseGreen {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
            70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .landing-hero::before, .landing-hero::after, .landing-hero-orb-3 {
            content: '';
            position: absolute;
            border-radius: 50%;
            filter: blur(130px);
            z-index: 1;
            opacity: 0.16;
            pointer-events: none;
        }
        .landing-hero::before {
            width: 350px;
            height: 350px;
            background: var(--primary);
            top: 8%;
            left: -120px;
            animation: floatOrb1 16s infinite ease-in-out;
        }
        .landing-hero::after {
            width: 420px;
            height: 420px;
            background: var(--gold);
            bottom: -120px;
            right: -120px;
            animation: floatOrb2 20s infinite ease-in-out;
        }
        .landing-hero-orb-3 {
            width: 300px;
            height: 300px;
            background: var(--secondary);
            top: 45%;
            left: 30%;
            animation: floatOrb3 18s infinite ease-in-out;
        }

        /* Decorative Grid Overlay */
        .hero-grid-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
            background-size: 50px 50px;
            z-index: 1;
            pointer-events: none;
        }

        /* Header styling */
        .main-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(15, 10, 46, 0.8);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
            transition: var(--transition);
        }
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.1rem 1.5rem;
            gap: 1.5rem;
        }
        .header-logo {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-family: 'Sora', sans-serif;
            font-size: 1.45rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.02em;
        }
        .header-logo .logo-icon {
            font-size: 1.7rem;
            filter: drop-shadow(0 2px 10px rgba(79, 70, 229, 0.4));
        }
        .header-logo .text-accent {
            color: var(--gold);
            text-shadow: 0 0 12px rgba(220, 161, 36, 0.25);
        }
        .header-search {
            flex: 1;
            max-width: 440px;
        }
        .search-box {
            position: relative;
            width: 100%;
        }
        .search-box input {
            width: 100%;
            padding: 0.7rem 1.2rem 0.7rem 3rem;
            font-size: 0.9rem;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.05);
            color: #ffffff;
            outline: none;
            transition: var(--transition);
        }
        .search-box input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        .search-box input:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(220, 161, 36, 0.2);
        }
        .search-box button {
            position: absolute;
            left: 1.1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.4);
            cursor: pointer;
            display: flex;
            align-items: center;
            padding: 0;
            transition: var(--transition);
        }
        .search-box input:focus + button {
            color: var(--gold);
        }
        .header-nav {
            display: flex;
            align-items: center;
            gap: 1.75rem;
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.75);
            font-weight: 600;
            font-size: 0.95rem;
            position: relative;
            padding: 0.25rem 0;
            transition: var(--transition);
        }
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: var(--gold);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.3s ease;
        }
        .nav-link:hover {
            color: #ffffff;
        }
        .nav-link:hover::after {
            transform: scaleX(1);
            transform-origin: left;
        }
        .nav-auth-buttons {
            display: flex;
            gap: 0.85rem;
        }
        .btn-login-header {
            background: transparent;
            border: 2px solid var(--gold);
            color: var(--gold);
            padding: 0.55rem 1.25rem;
            font-size: 0.9rem;
            font-weight: 700;
            border-radius: 9999px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .btn-login-header:hover {
            background: var(--gold);
            color: #ffffff;
            box-shadow: 0 4px 15px var(--gold-glow);
            transform: translateY(-2px);
        }
        .btn-register-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
            color: #ffffff;
            padding: 0.55rem 1.25rem;
            font-size: 0.9rem;
            font-weight: 700;
            border-radius: 9999px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .btn-register-header:hover {
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.4);
            transform: translateY(-2px);
        }

        /* Welcome Box metrics styling */
        .welcome-metrics {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.25rem;
            margin: 2.5rem 0;
        }
        .metric-box {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: var(--transition);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }
        .metric-box:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(220, 161, 36, 0.3);
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }
        .metric-icon-wrapper {
            background: rgba(220, 161, 36, 0.1);
            border: 1px solid rgba(220, 161, 36, 0.2);
            color: var(--gold);
            border-radius: 12px;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: var(--transition);
        }
        .metric-box:hover .metric-icon-wrapper {
            background: var(--gold);
            color: #ffffff;
            box-shadow: 0 0 15px var(--gold-glow);
        }
        .metric-box-num {
            font-family: 'Sora', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.2;
        }
        .metric-box-label {
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
            margin-top: 0.15rem;
        }

        /* Carousel/Slideshow styles */
        .featured-slider {
            position: relative;
            width: 100%;
            margin-top: 2rem;
            border-radius: 20px;
            overflow: hidden;
            aspect-ratio: 16 / 9;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.08);
            z-index: 2;
        }
        .slider-container {
            display: flex;
            width: 300%;
            height: 100%;
            transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .slide {
            width: 33.3333%;
            height: 100%;
            position: relative;
            display: flex;
            align-items: flex-end;
            padding: 3rem 2.5rem;
            overflow: hidden;
        }
        .slide-bg {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 1;
            transition: transform 6.5s ease-out;
        }
        .slide.active-slide .slide-bg {
            transform: scale(1.08) translate(8px, -4px);
        }
        .slide-gradient {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(0deg, rgba(8, 6, 26, 0.95) 0%, rgba(8, 6, 26, 0.4) 60%, transparent 100%);
            z-index: 2;
        }
        .slide-content {
            position: relative;
            z-index: 3;
            color: #ffffff;
            max-width: 85%;
        }
        .slide-content > * {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.5s ease, transform 0.5s ease;
        }
        .slide.active-slide .slide-content > * {
            opacity: 1;
            transform: translateY(0);
        }
        .slide.active-slide .slide-content .slide-tag { transition-delay: 0.1s; }
        .slide.active-slide .slide-content .slide-title { transition-delay: 0.2s; }
        .slide.active-slide .slide-content .slide-desc { transition-delay: 0.3s; }

        .slide-tag {
            display: inline-block;
            background: var(--gold-gradient);
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            padding: 0.3rem 0.75rem;
            border-radius: 6px;
            margin-bottom: 0.75rem;
            letter-spacing: 0.08em;
            box-shadow: 0 4px 10px rgba(220, 161, 36, 0.3);
        }
        .slide-title {
            font-family: 'Sora', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 0.6rem;
            line-height: 1.3;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }
        .slide-desc {
            font-size: 0.95rem;
            opacity: 0.85;
            line-height: 1.5;
            text-shadow: 0 1px 2px rgba(0,0,0,0.5);
        }
        .slider-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 4;
            background: rgba(255, 255, 255, 0.07);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #ffffff;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            opacity: 0;
        }
        .featured-slider:hover .slider-arrow {
            opacity: 1;
        }
        .slider-arrow:hover {
            background: var(--gold);
            border-color: var(--gold);
            box-shadow: 0 0 15px rgba(220, 161, 36, 0.4);
        }
        .slider-arrow-left { left: 1.25rem; transform: translateY(-50%) translateX(-10px); }
        .slider-arrow-right { right: 1.25rem; transform: translateY(-50%) translateX(10px); }
        .featured-slider:hover .slider-arrow-left { transform: translateY(-50%) translateX(0); }
        .featured-slider:hover .slider-arrow-right { transform: translateY(-50%) translateX(0); }

        .slider-dots {
            position: absolute;
            bottom: 1.25rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 4;
            display: flex;
            gap: 0.6rem;
        }
        .slider-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.35);
            cursor: pointer;
            transition: var(--transition);
        }
        .slider-dot.active {
            background: var(--gold);
            width: 24px;
            border-radius: 4px;
        }
        .slider-progress-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--gold) 0%, var(--primary) 100%);
            width: 0%;
            z-index: 5;
            transition: width 6000ms linear;
        }

        /* Glassmorphism Guest Book container styling */
        .glass-auth-container {
            backdrop-filter: blur(25px) saturate(180%);
            -webkit-backdrop-filter: blur(25px) saturate(180%);
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 1px rgba(255, 255, 255, 0.08);
            z-index: 2;
            position: relative;
            border-radius: 20px;
            padding: 2.5rem;
            width: 100%;
            transition: border-color 0.3s ease;
        }
        .glass-auth-container:hover {
            border-color: rgba(220, 161, 36, 0.25);
        }
        .glass-auth-container .auth-header h2 {
            color: #ffffff;
            font-size: 1.6rem;
            font-weight: 700;
        }
        .glass-auth-container .auth-header p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
            margin-top: 0.35rem;
        }
        
        /* Glass form fields */
        .glass-form .form-group {
            margin-bottom: 1.5rem;
        }
        .glass-form .form-label {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }
        .glass-form .form-control {
            background-color: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-radius: 12px;
            padding: 0.85rem 1.1rem;
            font-size: 0.95rem;
            transition: var(--transition);
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.2);
        }
        .glass-form .form-control::placeholder {
            color: rgba(255, 255, 255, 0.35);
        }
        .glass-form .form-control:focus {
            background-color: rgba(255, 255, 255, 0.12);
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(220, 161, 36, 0.25), inset 0 1px 1px rgba(255, 255, 255, 0.1);
        }
        .glass-form select.form-control {
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='rgba(255,255,255,0.7)' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1.1rem center;
            background-size: 1.1rem;
            padding-right: 2.5rem;
        }
        .glass-form select.form-control option {
            background-color: #0d0a21;
            color: #ffffff;
        }
        .glass-form .btn-submit {
            background: var(--gold-gradient);
            color: #ffffff;
            box-shadow: 0 6px 20px rgba(220, 161, 36, 0.3);
            font-family: 'Sora', sans-serif;
            font-weight: 700;
            border-radius: 12px;
            padding: 0.9rem 1.5rem;
            font-size: 0.95rem;
            transition: var(--transition);
            letter-spacing: 0.02em;
        }
        .glass-form .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 161, 36, 0.45);
        }

        /* Live Activity Feed Styling */
        .live-feed-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 0.85rem 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            transition: var(--transition);
        }
        .live-feed-card:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.1);
            transform: translateX(4px);
        }

        /* Book Catalog Section layout */
        .katalog-section {
            background-color: #f8fafc;
            padding: 6rem 1.5rem;
            scroll-margin-top: 80px;
            position: relative;
        }
        .katalog-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .katalog-header {
            text-align: center;
            margin-bottom: 3.5rem;
        }
        .katalog-header h2 {
            font-size: 2.4rem;
            margin-bottom: 0.75rem;
            color: var(--dark);
            position: relative;
            display: inline-block;
            padding-bottom: 0.85rem;
            font-weight: 800;
        }
        .katalog-header h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--gold-gradient);
            border-radius: 2px;
            box-shadow: 0 2px 10px var(--gold-glow);
        }
        .katalog-header p {
            color: var(--text-muted);
            font-size: 1.1rem;
        }

        /* Category Filter Tabs */
        .katalog-tabs {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 3rem;
            flex-wrap: wrap;
        }
        .tab-btn {
            padding: 0.7rem 1.8rem;
            border-radius: 9999px;
            font-weight: 600;
            font-size: 0.95rem;
            background: #ffffff;
            color: var(--text-main);
            border: 1px solid var(--border-dark);
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }
        .tab-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
            background: var(--gold-light);
            transform: translateY(-2px);
        }
        .tab-btn.active {
            background: var(--gold-gradient);
            color: #ffffff;
            border-color: var(--gold);
            box-shadow: 0 8px 20px var(--gold-glow);
            transform: translateY(-2px);
        }

        /* Premium Book Grid & Cards */
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2.5rem;
        }
        .book-premium-card {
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
        .book-premium-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border-color: rgba(220, 161, 36, 0.15);
        }
        .book-card-cover-wrapper {
            padding: 2rem 2rem 1rem 2rem;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .book-premium-card:hover .book-cover-css {
            transform: translateY(-6px) scale(1.05) rotate(-2deg);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }
        
        /* Typographic Cover CSS overrides */
        .book-cover-css {
            width: 100%;
            max-width: 180px;
            aspect-ratio: 2/3;
            border-radius: 12px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .cover-pattern {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            opacity: 0.08;
            background-image: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.8) 1px, transparent 1px);
            background-size: 20px 20px;
        }
        .cover-accent-line {
            position: absolute;
            top: 0;
            left: 15px;
            width: 2px;
            height: 100%;
            background: linear-gradient(to bottom, rgba(255,255,255,0) 0%, rgba(255,255,255,0.2) 20%, rgba(255,255,255,0.2) 80%, rgba(255,255,255,0) 100%);
        }
        .cover-badge {
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            font-weight: 800;
            opacity: 0.9;
            color: rgba(255,255,255,0.8);
            font-family: 'Sora', sans-serif;
        }
        .cover-title {
            font-size: 1.1rem;
            font-weight: 800;
            line-height: 1.25;
            font-family: 'Sora', sans-serif;
            margin-top: auto;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .cover-divider {
            width: 40px;
            height: 3px;
            background: rgba(255, 255, 255, 0.3);
            margin-bottom: 0.75rem;
            border-radius: 2px;
        }
        .cover-author {
            font-size: 0.8rem;
            font-weight: 600;
            color: rgba(255,255,255,0.9);
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
            font-family: 'Outfit', sans-serif;
        }
        .cover-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.75rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 0.5rem;
        }
        .cover-year {
            font-size: 0.7rem;
            opacity: 0.8;
            font-weight: 500;
        }
        .cover-icon {
            font-size: 0.9rem;
        }
        
        .cover-grad-1 { background: linear-gradient(135deg, #4f46e5 0%, #1e1b4b 100%); }
        .cover-grad-2 { background: linear-gradient(135deg, #10b981 0%, #064e3b 100%); }
        .cover-grad-3 { background: linear-gradient(135deg, #f59e0b 0%, #78350f 100%); }
        .cover-grad-4 { background: linear-gradient(135deg, #ec4899 0%, #701a75 100%); }
        .cover-grad-5 { background: linear-gradient(135deg, #06b6d4 0%, #164e63 100%); }

        .book-card-info {
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .book-card-author {
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 0.6rem;
            letter-spacing: 0.1em;
        }
        .book-card-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.6rem;
            line-height: 1.35;
            font-family: 'Sora', sans-serif;
        }
        .book-card-meta {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .book-card-desc {
            font-size: 0.9rem;
            color: #4b5563;
            margin-bottom: 1.75rem;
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
            padding-top: 1.25rem;
            margin-top: auto;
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
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        /* Alert glass style */
        .alert-glass {
            backdrop-filter: blur(12px);
            background: rgba(16, 185, 129, 0.15);
            color: #ffffff;
            border: 1px solid rgba(16, 185, 129, 0.25);
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--secondary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .alert-glass-danger {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.25);
            border-left-color: var(--danger);
        }

        /* Footer Section */
        .main-footer {
            background: #070514;
            color: rgba(255, 255, 255, 0.65);
            padding: 6rem 1.5rem 2.5rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            position: relative;
        }
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 3.5rem;
            margin-bottom: 4rem;
        }
        .footer-column h3 {
            color: #ffffff;
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            position: relative;
            display: inline-block;
            padding-bottom: 0.6rem;
        }
        .footer-column h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 35px;
            height: 3px;
            background: var(--gold-gradient);
            border-radius: 2px;
        }
        .footer-desc {
            line-height: 1.7;
            font-size: 0.95rem;
        }
        .footer-hours {
            list-style: none;
            padding: 0;
        }
        .footer-hours li {
            display: flex;
            justify-content: space-between;
            padding: 0.6rem 0;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            font-size: 0.9rem;
        }
        .footer-hours li span:last-child {
            color: var(--gold);
            font-weight: 600;
        }
        .footer-contact {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            font-size: 0.9rem;
        }
        .footer-contact-item {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .footer-contact-item svg {
            color: var(--gold);
            flex-shrink: 0;
        }
        .footer-bottom {
            max-width: 1200px;
            margin: 0 auto;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding-top: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.4);
        }
        .footer-bottom-links {
            display: flex;
            gap: 2rem;
        }
        .footer-bottom-links a {
            color: rgba(255,255,255,0.4);
            transition: var(--transition);
        }
        .footer-bottom-links a:hover {
            color: var(--gold);
        }

        /* Search Information Alert */
        .search-alert-box {
            background: rgba(79, 70, 229, 0.05);
            border: 1px solid rgba(79, 70, 229, 0.15);
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 3rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--primary);
            font-weight: 600;
            box-shadow: var(--shadow-sm);
        }
        .search-alert-actions {
            display: flex;
            gap: 1rem;
        }
        .search-alert-reset {
            color: var(--gold);
            font-weight: 700;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .search-alert-reset:hover {
            color: var(--gold-hover);
            transform: translateX(2px);
        }

        /* Empty state style */
        .empty-katalog-state {
            text-align: center;
            padding: 5rem 2rem;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
            border: 1px solid rgba(0,0,0,0.04);
            max-width: 600px;
            margin: 3rem auto;
        }
        .empty-icon {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
        }

        /* Responsiveness overrides */
        @media (max-width: 991px) {
            .landing-grid {
                grid-template-columns: 1fr !important;
                gap: 3.5rem;
            }
            .welcome-box {
                padding: 1rem 0;
            }
        }
        @media (max-width: 768px) {
            .landing-hero {
                padding-top: 8rem;
            }
            .welcome-box h1 {
                font-size: 2.3rem;
            }
            .header-search {
                display: none; /* Hide header search on mobile */
            }
            .header-nav {
                gap: 0.85rem;
            }
            .nav-link {
                display: none; /* Hide text nav links on small screens */
            }
            .footer-container {
                grid-template-columns: 1fr;
                gap: 2.5rem;
            }
            .footer-bottom {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sticky Glass Header Navigation -->
    <header class="main-header">
        <div class="header-container">
            <a href="index.php" class="header-logo" id="logoLink">
                <span class="logo-icon">📚</span>
                <span class="logo-text">Perpus<span class="text-accent">Cibinong</span></span>
            </a>
            
            <!-- Dynamic header search box -->
            <form action="index.php#katalog" method="GET" class="header-search" id="searchForm">
                <div class="search-box">
                    <input type="text" name="search" id="searchInput" placeholder="Cari judul buku atau pengarang..." value="<?= htmlspecialchars(isset($_GET['search']) ? $_GET['search'] : '') ?>">
                    <button type="submit" aria-label="Cari Koleksi" id="searchSubmitBtn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </button>
                </div>
            </form>
            
            <nav class="header-nav">
                <a href="index.php" class="nav-link">Beranda</a>
                <a href="#katalog" class="nav-link">Katalog Buku</a>
                <div class="nav-auth-buttons">
                    <a href="login.php" class="btn-login-header" id="headerLoginBtn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                        Masuk
                    </a>
                    <a href="register.php" class="btn-register-header" id="headerRegisterBtn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        Daftar
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Showcase Section -->
    <main class="landing-hero">
        <div class="hero-grid-overlay"></div>
        <div class="landing-hero-orb-3"></div>
        
        <div class="landing-grid" style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 3rem; max-width: 1200px; margin: 0 auto; width: 100%; z-index: 2;">
            <!-- Left Column: Branding and Spotlight Slideshow -->
            <div class="welcome-box">
                <h1 style="color: #ffffff; font-size: 3rem; line-height: 1.2; margin-bottom: 1rem; font-family: 'Sora', sans-serif; font-weight: 800;">
                    Selamat Datang di <br><span style="background: var(--gold-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Perpustakaan Cibinong</span>
                </h1>
                <p style="font-size: 1.15rem; margin-bottom: 1.5rem; opacity: 0.9; line-height: 1.6; color: rgba(255, 255, 255, 0.85);">
                    Temukan ribuan koleksi buku menarik dan nikmati fasilitas modern kami untuk mendukung proses belajar dan penelitian Anda. Saling terhubung dengan portal digital kami.
                </p>
                
                <!-- Micro Statistics Section -->
                <div class="welcome-metrics">
                    <div class="metric-box">
                        <div class="metric-icon-wrapper">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                        </div>
                        <div>
                            <div class="metric-box-num">3,000+</div>
                            <div class="metric-box-label">Koleksi Buku</div>
                        </div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-icon-wrapper">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        </div>
                        <div>
                            <div class="metric-box-num">1,500+</div>
                            <div class="metric-box-label">Anggota Aktif</div>
                        </div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-icon-wrapper">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                        </div>
                        <div>
                            <div class="metric-box-num">100%</div>
                            <div class="metric-box-label">Akses Digital</div>
                        </div>
                    </div>
                </div>

                <!-- Spotlight Carousel/Slideshow -->
                <div class="featured-slider" id="featuredSlider">
                    <div class="slider-container" id="sliderContainer">
                        <!-- Slide 1 -->
                        <div class="slide">
                            <div class="slide-bg" style="background: url('assets/images/digital_library_banner.png') center/cover no-repeat;"></div>
                            <div class="slide-gradient"></div>
                            <div class="slide-content">
                                <span class="slide-tag">Portal Digital</span>
                                <h3 class="slide-title">Akses E-Book & Koleksi Digital 24/7</h3>
                                <p class="slide-desc">Nikmati kemudahan membaca ribuan pustaka digital langsung dari perangkat Anda kapan saja.</p>
                            </div>
                        </div>
                        <!-- Slide 2 -->
                        <div class="slide">
                            <div class="slide-bg" style="background: url('assets/images/podcast_banner.png') center/cover no-repeat;"></div>
                            <div class="slide-gradient"></div>
                            <div class="slide-content">
                                <span class="slide-tag">Podcast</span>
                                <h3 class="slide-title">Podcast Pustakawan: Tips Beasiswa</h3>
                                <p class="slide-desc">Dengarkan kupas tuntas kiat meraih beasiswa pendidikan bersama narasumber inspiratif kami.</p>
                            </div>
                        </div>
                        <!-- Slide 3 -->
                        <div class="slide">
                            <div class="slide-bg" style="background: url('assets/images/study_space_banner.png') center/cover no-repeat;"></div>
                            <div class="slide-gradient"></div>
                            <div class="slide-content">
                                <span class="slide-tag">Fasilitas</span>
                                <h3 class="slide-title">Ruang Baca & Belajar Modern</h3>
                                <p class="slide-desc">Fasilitas AC nyaman, area diskusi, dan koneksi internet cepat untuk mendukung riset Anda.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Timer Progress Bar -->
                    <div class="slider-progress-bar" id="sliderProgressBar"></div>
                    
                    <!-- Arrows -->
                    <button class="slider-arrow slider-arrow-left" id="prevSlide" aria-label="Slide Sebelumnya">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    </button>
                    <button class="slider-arrow slider-arrow-right" id="nextSlide" aria-label="Slide Berikutnya">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>
                    
                    <!-- Dots -->
                    <div class="slider-dots" id="sliderDots">
                        <span class="slider-dot active" data-index="0"></span>
                        <span class="slider-dot" data-index="1"></span>
                        <span class="slider-dot" data-index="2"></span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Glassmorphism Guest Book Form -->
            <div class="glass-auth-container" id="attendanceContainer">
                <div class="auth-header">
                    <h2 style="display: flex; align-items: center; gap: 0.6rem; font-family: 'Sora', sans-serif;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        Buku Tamu Kehadiran
                    </h2>
                    <p>Silakan isi daftar kehadiran Anda sebelum memasuki area perpustakaan</p>
                </div>

                <div style="margin-top: 1.5rem;">
                    <?php if ($message): ?>
                        <div class="alert-glass <?= $message_type === 'danger' ? 'alert-glass-danger' : '' ?>" id="attendanceAlert">
                            <?php if ($message_type === 'danger'): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            <?php else: ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <?php endif; ?>
                            <span><?= $message ?></span>
                        </div>
                    <?php endif; ?>

                    <form action="index.php" method="POST" class="glass-form" id="attendanceForm">
                        <div class="form-group">
                            <label class="form-label" for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="role">Kategori Pengunjung</label>
                            <select id="role" name="role" class="form-control">
                                <option value="pengunjung">Anggota Terdaftar</option>
                                <option value="umum">Umum (Bukan Anggota)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="keperluan">Keperluan / Tujuan Kunjungan</label>
                            <textarea id="keperluan" name="keperluan" class="form-control" placeholder="Contoh: Membaca buku, mengembalikan buku, dll" required></textarea>
                        </div>

                        <button type="submit" name="submit_attendance" id="submitAttendanceBtn" class="btn btn-submit" style="width: 100%;">
                            Kirim & Catat Kehadiran
                        </button>
                    </form>
                </div>

                <!-- Dynamic Live Visitor Feed -->
                <div class="live-activity-feed" style="margin-top: 2rem; border-top: 1px solid rgba(255, 255, 255, 0.08); padding-top: 1.5rem;">
                    <h3 style="color: #ffffff; font-size: 0.95rem; font-weight: 700; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; font-family: 'Sora', sans-serif;">
                        <span style="display: inline-block; width: 8px; height: 8px; background-color: var(--secondary); border-radius: 50%; box-shadow: 0 0 10px var(--secondary); animation: pulseGreen 1.8s infinite;"></span>
                        Aktivitas Pengunjung Terbaru
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php if ($attendance_feed_result && mysqli_num_rows($attendance_feed_result) > 0): ?>
                            <?php while ($log = mysqli_fetch_assoc($attendance_feed_result)): ?>
                                <div class="live-feed-card">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span style="font-weight: 700; color: #ffffff; font-size: 0.85rem; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($log['nama']) ?></span>
                                        <span style="font-size: 0.75rem; color: rgba(255, 255, 255, 0.4); display: flex; align-items: center; gap: 0.25rem;">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                            <?= get_relative_time($log['waktu_hadir']) ?>
                                        </span>
                                    </div>
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                        <span class="badge" style="font-size: 0.65rem; padding: 0.1rem 0.45rem; border-radius: 4px; font-weight: 700; text-transform: uppercase; background: <?= $log['role'] === 'pengunjung' ? 'rgba(79, 70, 229, 0.2)' : 'rgba(220, 161, 36, 0.2)' ?>; color: <?= $log['role'] === 'pengunjung' ? '#a5b4fc' : '#fef08a' ?>; border: 1px solid <?= $log['role'] === 'pengunjung' ? 'rgba(79, 70, 229, 0.3)' : 'rgba(220, 161, 36, 0.3)' ?>;">
                                            <?= $log['role'] === 'pengunjung' ? 'Anggota' : 'Umum' ?>
                                        </span>
                                        <span style="font-size: 0.78rem; color: rgba(255, 255, 255, 0.55); text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 150px;" title="<?= htmlspecialchars($log['keperluan']) ?>">
                                            <?= htmlspecialchars($log['keperluan']) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="font-size: 0.85rem; color: rgba(255, 255, 255, 0.4); text-align: center; font-style: italic; padding: 0.5rem 0;">Belum ada kunjungan hari ini.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Dynamic Book Catalog Section -->
    <section class="katalog-section" id="katalog">
        <div class="katalog-container">
            <div class="katalog-header">
                <h2>Rekomendasi Koleksi Pilihan</h2>
                <p>Temukan literatur berkualitas tinggi yang dikurasi khusus untuk perkembangan wawasan Anda</p>
            </div>

            <!-- Search & Filters Navigation -->
            <div class="katalog-tabs" id="catalogCategoryTabs">
                <a href="index.php?category=semua#katalog" class="tab-btn <?= $category_filter === 'semua' ? 'active' : '' ?>">Semua</a>
                <a href="index.php?category=fiksi#katalog" class="tab-btn <?= $category_filter === 'fiksi' ? 'active' : '' ?>">Fiksi / Novel</a>
                <a href="index.php?category=non-fiksi#katalog" class="tab-btn <?= $category_filter === 'non-fiksi' ? 'active' : '' ?>">Non-Fiksi / Umum</a>
            </div>

            <!-- Active Search Feedback Alert -->
            <?php if (!empty($search_query) || ($category_filter !== 'semua')): ?>
                <div class="search-alert-box" id="searchFeedbackBox">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <span>
                            Menampilkan hasil untuk: 
                            <strong>
                                <?php 
                                $feedback_parts = [];
                                if (!empty($search_query)) $feedback_parts[] = 'Pencarian "' . htmlspecialchars($search_query) . '"';
                                if ($category_filter !== 'semua') $feedback_parts[] = 'Kategori "' . ($category_filter === 'fiksi' ? 'Fiksi' : 'Non-Fiksi') . '"';
                                echo implode(" & ", $feedback_parts);
                                ?>
                            </strong>
                        </span>
                    </div>
                    <div class="search-alert-actions">
                        <a href="index.php#katalog" class="search-alert-reset" id="resetSearchLink">
                            Hapus Filter
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Books Listing Grid -->
            <div class="books-grid" id="booksGrid">
                <?php if ($books_result && mysqli_num_rows($books_result) > 0): ?>
                    <?php while ($book = mysqli_fetch_assoc($books_result)): ?>
                        <div class="book-premium-card">
                            <div class="book-card-cover-wrapper">
                                <!-- Typographic geometric premium CSS cover fallback -->
                                <div class="book-cover-css cover-grad-<?= ($book['id'] % 5) + 1 ?>" style="padding: <?= !empty($book['cover']) ? '0' : '1.5rem 1.25rem' ?>;">
                                    <?php if (!empty($book['cover'])): ?>
                                        <img src="assets/images/covers/<?= htmlspecialchars($book['cover']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="cover-pattern"></div>
                                        <div class="cover-accent-line"></div>
                                        <div class="cover-badge">Cibinong Pustaka</div>
                                        <div class="cover-title"><?= htmlspecialchars($book['judul']) ?></div>
                                        <div class="cover-divider"></div>
                                        <div class="cover-author"><?= htmlspecialchars($book['pengarang']) ?></div>
                                        <div class="cover-footer">
                                            <span class="cover-year"><?= htmlspecialchars($book['tahun_terbit']) ?></span>
                                            <span class="cover-icon">📖</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="book-card-info">
                                <div class="book-card-author"><?= htmlspecialchars($book['pengarang']) ?></div>
                                <h3 class="book-card-title"><?= htmlspecialchars($book['judul']) ?></h3>
                                <div class="book-card-meta">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted);"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                                    <span>Penerbit: <?= htmlspecialchars($book['penerbit']) ?> (<?= htmlspecialchars($book['tahun_terbit']) ?>)</span>
                                </div>
                                <p class="book-card-desc">
                                    <?= htmlspecialchars($book['deskripsi'] ? $book['deskripsi'] : 'Tidak ada deskripsi singkat untuk koleksi buku ini.') ?>
                                </p>
                                <div class="book-card-footer">
                                    <span class="book-card-isbn">ISBN: <?= htmlspecialchars($book['isbn'] ? $book['isbn'] : '-') ?></span>
                                    <span class="book-card-stock">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                        Tersedia: <?= htmlspecialchars($book['jumlah_salinan']) ?> eks
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-katalog-state" style="grid-column: 1 / -1;">
                        <div class="empty-icon">🔍</div>
                        <h3 style="margin-bottom: 0.5rem; font-family: 'Sora', sans-serif; font-weight: 700; color: var(--dark);">Tidak ada koleksi buku</h3>
                        <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Maaf, koleksi buku yang Anda cari dengan kriteria di atas belum tersedia.</p>
                        <a href="index.php#katalog" class="btn btn-primary btn-sm">Lihat Semua Koleksi</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Modern Premium Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <!-- Col 1: About -->
            <div class="footer-column">
                <h3>Tentang Perpus</h3>
                <p class="footer-desc">
                    Perpustakaan Cibinong berkomitmen untuk menghadirkan layanan literasi terbaik untuk masyarakat Cibinong dan sekitarnya melalui penyediaan koleksi fisik & portal pustaka digital yang komprehensif.
                </p>
            </div>
            <!-- Col 2: Hours -->
            <div class="footer-column">
                <h3>Jam Operasional</h3>
                <ul class="footer-hours">
                    <li><span>Senin - Kamis</span> <span>08:00 - 15:30</span></li>
                    <li><span>Jumat</span> <span>08:00 - 16:00</span></li>
                    <li><span>Sabtu</span> <span>09:00 - 13:00</span></li>
                    <li><span>Minggu & Hari Libur</span> <span>Tutup</span></li>
                </ul>
            </div>
            <!-- Col 3: Contact & Info -->
            <div class="footer-column">
                <h3>Kontak & Lokasi</h3>
                <div class="footer-contact">
                    <div class="footer-contact-item">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        <span>Jl. Tegar Beriman, Cibinong, Bogor</span>
                    </div>
                    <div class="footer-contact-item">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                        <span>(021) 8790-1234</span>
                    </div>
                    <div class="footer-contact-item">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                        <span>info@perpustakaancibinong.go.id</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer Bottom Links & Copy -->
        <div class="footer-bottom">
            <div>
                &copy; 2026 Perpustakaan Cibinong. All rights reserved.
            </div>
            <div class="footer-bottom-links">
                <a href="#logoLink">Kembali ke Atas</a>
                <a href="login.php">Portal Petugas</a>
                <a href="register.php">Registrasi Anggota</a>
            </div>
        </div>
    </footer>

    <!-- Interactive Carousel Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sliderContainer = document.getElementById('sliderContainer');
            const slides = document.querySelectorAll('.slide');
            const dots = document.querySelectorAll('.slider-dot');
            const prevBtn = document.getElementById('prevSlide');
            const nextBtn = document.getElementById('nextSlide');
            const progressBar = document.getElementById('sliderProgressBar');
            
            let currentSlide = 0;
            const totalSlides = slides.length;
            let slideInterval;
            
            // Set first slide active initially
            slides[0].classList.add('active-slide');
            
            function resetProgressBar() {
                if (progressBar) {
                    progressBar.style.transition = 'none';
                    progressBar.style.width = '0%';
                    // Force reflow
                    void progressBar.offsetWidth;
                    progressBar.style.transition = 'width 6000ms linear';
                    progressBar.style.width = '100%';
                }
            }
            
            function updateSlider() {
                sliderContainer.style.transform = `translateX(-${currentSlide * (100 / totalSlides)}%)`;
                slides.forEach((slide, index) => {
                    if (index === currentSlide) {
                        slide.classList.add('active-slide');
                    } else {
                        slide.classList.remove('active-slide');
                    }
                });
                dots.forEach((dot, index) => {
                    if (index === currentSlide) {
                        dot.classList.add('active');
                    } else {
                        dot.classList.remove('active');
                    }
                });
                resetProgressBar();
            }
            
            function nextSlide() {
                currentSlide = (currentSlide + 1) % totalSlides;
                updateSlider();
            }
            
            function prevSlide() {
                currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
                updateSlider();
            }
            
            // Auto slide
            function startSlideShow() {
                resetProgressBar();
                slideInterval = setInterval(nextSlide, 6000);
            }
            
            function resetSlideShow() {
                clearInterval(slideInterval);
                startSlideShow();
            }
            
            if (nextBtn) {
                nextBtn.addEventListener('click', () => {
                    nextSlide();
                    resetSlideShow();
                });
            }
            
            if (prevBtn) {
                prevBtn.addEventListener('click', () => {
                    prevSlide();
                    resetSlideShow();
                });
            }
            
            dots.forEach(dot => {
                dot.addEventListener('click', (e) => {
                    currentSlide = parseInt(e.target.getAttribute('data-index'));
                    updateSlider();
                    resetSlideShow();
                });
            });
            
            startSlideShow();
        });
    </script>
</body>
</html>
