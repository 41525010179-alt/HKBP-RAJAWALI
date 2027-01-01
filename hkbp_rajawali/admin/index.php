<?php
/**
 * HKBP RAJAWALI PADEMANGAN
 * Redesigned Shadcn Admin Dashboard
 */

require __DIR__ . '/../config.php';
admin_required();

// 1. DATA JADWAL & TATA IBADAH (CRUD UTAMA)
$services = $pdo->query("
    SELECT s.*,
        (
            SELECT COUNT(*)
            FROM liturgy_items li
            WHERE li.service_id = s.id
        ) AS item_count
    FROM services s
    ORDER BY
        service_date DESC,
        FIELD(service_time, 'Pagi', 'Siang', 'Sore')
")->fetchAll();

// 2. METRIK & STATISTIK REAL DARI DATABASE
$totalVisitors = (int)$pdo->query("SELECT COUNT(*) FROM daily_page_visitors")->fetchColumn();
$todayVisitors = (int)$pdo->query("SELECT COUNT(*) FROM daily_page_visitors WHERE visit_date = CURDATE()")->fetchColumn();
$uniqueVisitors = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_hash) FROM daily_page_visitors")->fetchColumn();

$servicesCount = count($services);
$articlesCount = (int)$pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
$wartaCount = (int)$pdo->query("SELECT COUNT(*) FROM warta_jemaat")->fetchColumn();
$liturgyCount = (int)$pdo->query("SELECT COUNT(*) FROM liturgy_items")->fetchColumn();
$totalContent = $servicesCount + $articlesCount + $wartaCount + $liturgyCount;

$trackedPagesCount = (int)$pdo->query("SELECT COUNT(DISTINCT page_key) FROM daily_page_visitors")->fetchColumn();
$displayPages = max(6, $trackedPagesCount);

// 3. TREN PENGUNJUNG UNTUK CHART.JS
$trendStmt = $pdo->query("
    SELECT visit_date, COUNT(*) as count
    FROM daily_page_visitors
    GROUP BY visit_date
    ORDER BY visit_date ASC
    LIMIT 14
");
$trends = $trendStmt->fetchAll(PDO::FETCH_ASSOC);

$chartData = [];
foreach ($trends as $t) {
    $chartData[] = [
        'date' => $t['visit_date'],
        'label' => date('d M', strtotime($t['visit_date'])),
        'count' => (int)$t['count']
    ];
}

// 4. AKTIVITAS TERBARU (KONTEN TERBARU)
$recentItems = [];

// Dari Jadwal Ibadah
$latestServices = $pdo->query("SELECT id, title, service_date, created_at FROM services ORDER BY created_at DESC LIMIT 2")->fetchAll();
foreach ($latestServices as $ls) {
    $recentItems[] = [
        'type' => 'jadwal',
        'badge' => 'Jadwal Ibadah',
        'title' => $ls['title'],
        'date' => $ls['created_at'] ?: $ls['service_date'],
        'url' => 'service_form.php?id=' . (int)$ls['id']
    ];
}

// Dari Artikel & Renungan
$latestArticles = $pdo->query("SELECT id, title, published_at, created_at FROM articles ORDER BY created_at DESC LIMIT 2")->fetchAll();
foreach ($latestArticles as $la) {
    $recentItems[] = [
        'type' => 'artikel',
        'badge' => 'Artikel',
        'title' => $la['title'],
        'date' => $la['created_at'] ?: $la['published_at'],
        'url' => 'article_form.php?id=' . (int)$la['id']
    ];
}

// Dari Warta Jemaat
$latestWarta = $pdo->query("SELECT id, title, issue_date, created_at FROM warta_jemaat ORDER BY created_at DESC LIMIT 2")->fetchAll();
foreach ($latestWarta as $lw) {
    $recentItems[] = [
        'type' => 'warta',
        'badge' => 'Warta Jemaat',
        'title' => $lw['title'],
        'date' => $lw['created_at'] ?: $lw['issue_date'],
        'url' => 'warta.php'
    ];
}

// Urutkan aktivitas berdasarkan tanggal terbaru
usort($recentItems, function ($a, $b) {
    return strtotime($b['date']) <=> strtotime($a['date']);
});
$recentItems = array_slice($recentItems, 0, 5);

$adminUsername = $_SESSION['admin_username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Dashboard Admin | HKBP Rajawali Pademangan</title>

    <link rel="icon" type="image/png" href="../assets/logo.png">

    <!-- Stylesheets: Shadcn Admin Design -->
    <link rel="stylesheet" href="../assets/css/admin-shadcn.css">
</head>

<body>
    <div class="admin-layout">

        <!-- SIDEBAR NAVIGATION -->
        <aside class="admin-sidebar" id="adminSidebar">
            <!-- Sidebar Header -->
            <div class="sidebar-header">
                <a class="sidebar-brand" href="index.php">
                    <img class="sidebar-logo" src="../assets/logo.png" alt="Logo HKBP">
                    <div class="sidebar-brand-text">
                        <strong>HKBP RAJAWALI</strong>
                        <small>Admin Dashboard</small>
                    </div>
                </a>
            </div>

            <!-- Sidebar Navigation Content -->
            <div class="sidebar-content">
                <!-- Group 1: Ringkasan -->
                <div class="sidebar-group">
                    <span class="sidebar-group-label">Ringkasan</span>
                    <ul class="sidebar-menu">
                        <li>
                            <a class="sidebar-link active" href="index.php">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="7" height="9" x="3" y="3" rx="1"/>
                                    <rect width="7" height="5" x="14" y="3" rx="1"/>
                                    <rect width="7" height="9" x="14" y="12" rx="1"/>
                                    <rect width="7" height="5" x="3" y="16" rx="1"/>
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Group 2: Konten Website -->
                <div class="sidebar-group">
                    <span class="sidebar-group-label">Konten Website</span>
                    <ul class="sidebar-menu">
                        <li>
                            <a class="sidebar-link" href="#tabel-jadwal">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>
                                </svg>
                                <span>Jadwal Ibadah</span>
                                <span class="sidebar-badge"><?= $servicesCount ?></span>
                            </a>
                        </li>
                        <li>
                            <a class="sidebar-link" href="articles.php">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>
                                </svg>
                                <span>Artikel &amp; Renungan</span>
                                <span class="sidebar-badge"><?= $articlesCount ?></span>
                            </a>
                        </li>
                        <li>
                            <a class="sidebar-link" href="warta.php">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>
                                </svg>
                                <span>Warta Jemaat</span>
                                <span class="sidebar-badge"><?= $wartaCount ?></span>
                            </a>
                        </li>
                        <li>
                            <a class="sidebar-link" href="tentang.php">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                                </svg>
                                <span>Tentang Kami &amp; Pengurus</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Group 3: Sistem & Portal -->
                <div class="sidebar-group">
                    <span class="sidebar-group-label">Sistem</span>
                    <ul class="sidebar-menu">
                        <li>
                            <a class="sidebar-link" href="../index.php" target="_blank" rel="noopener">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M15 3h6v6"/><path d="M10 14L21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                </svg>
                                <span>Lihat Website Publik</span>
                            </a>
                        </li>
                        <li>
                            <a class="sidebar-link" href="logout.php">
                                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                                </svg>
                                <span>Keluar</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Sidebar User Profile Footer -->
            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="sidebar-avatar">
                        <?= strtoupper(substr($adminUsername, 0, 2)) ?>
                    </div>
                    <div class="sidebar-user-info">
                        <span class="sidebar-user-name"><?= e($adminUsername) ?></span>
                        <span class="sidebar-user-role">Administrator</span>
                    </div>
                </div>
                <a class="sidebar-logout-btn" href="logout.php" title="Keluar dari akun">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>
                    </svg>
                </a>
            </div>
        </aside>

        <!-- Mobile Sidebar Backdrop -->
        <div class="sidebar-mobile-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

        <!-- MAIN CONTENT WRAPPER -->
        <div class="admin-main-wrap">

            <!-- TOP NAVIGATION BAR -->
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle-btn" id="sidebarToggle" aria-label="Toggle Sidebar">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>
                        </svg>
                    </button>

                    <nav class="breadcrumbs" aria-label="Breadcrumb">
                        <span>Admin</span>
                        <span class="breadcrumb-separator">/</span>
                        <span class="current">Dashboard</span>
                    </nav>
                </div>

                <div class="topbar-right">
                    <!-- Instant Table Search -->
                    <div class="topbar-search-wrap">
                        <svg class="topbar-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input class="topbar-search-input" id="tableSearchInput" type="search" placeholder="Cari jadwal, tema, pengkhotbah..." autocomplete="off">
                    </div>

                    <!-- Shortcut Website Publik -->
                    

                    <!-- Profile Dropdown -->
                    <div class="topbar-user-dropdown">
                        <button class="topbar-user-btn" id="topbarUserBtn" aria-label="Menu Pengguna" aria-expanded="false">
                            <div class="topbar-avatar">
                                <?= strtoupper(substr($adminUsername, 0, 1)) ?>
                            </div>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        <div class="topbar-user-dropdown-menu" id="topbarUserMenu">
                            <div class="dropdown-header">
                                <strong><?= e($adminUsername) ?></strong>
                                <small>HKBP Rajawali Pademangan</small>
                            </div>
                            <a class="dropdown-item" href="../index.php" target="_blank" rel="noopener">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                </svg>
                                <span>Lihat Beranda</span>
                            </a>
                           
                        </div>
                    </div>
                </div>
            </header>

            <!-- MAIN DASHBOARD CONTENT -->
            <main class="admin-content">

                <!-- Welcome Header Banner -->
                <div class="dashboard-header-banner">
                    <div class="welcome-text">
                        <h1>Selamat datang kembali, <?= e($adminUsername) ?> 👋</h1>
                        <p>Kelola jadwal ibadah, susunan liturgi, warta jemaat, dan publikasi gereja HKBP Rajawali Pademangan.</p>
                    </div>

                    <div class="dashboard-quick-actions">
                        <a class="btn-shadcn btn-shadcn-primary" href="service_form.php">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14"/><path d="M12 5v14"/>
                            </svg>
                            <span>Tambah Jadwal</span>
                        </a>
                        <a class="btn-shadcn btn-shadcn-secondary" href="article_form.php">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/>
                            </svg>
                            <span>Tulis Artikel</span>
                        </a>
                    </div>
                </div>

                <!-- FOUR METRIC CARDS (SHADCN KPI CARDS) -->
                <div class="metrics-grid">
                    <!-- Card 1: Total Pengunjung -->
                    <div class="metric-card">
                        <div class="metric-top">
                            <span class="metric-label">Total Pengunjung</span>
                            <div class="metric-icon-wrap">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </div>
                        </div>
                        <div class="metric-value"><?= number_format($totalVisitors, 0, ',', '.') ?></div>
                        <div class="metric-footer">
                            <span class="metric-trend-badge up">Aktif</span>
                            <span><?= number_format($uniqueVisitors, 0, ',', '.') ?> perangkat unik terdata</span>
                        </div>
                    </div>

                    <!-- Card 2: Pengunjung Hari Ini -->
                    <div class="metric-card">
                        <div class="metric-top">
                            <span class="metric-label">Pengunjung Hari Ini</span>
                            <div class="metric-icon-wrap">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                                </svg>
                            </div>
                        </div>
                        <div class="metric-value"><?= number_format($todayVisitors, 0, ',', '.') ?></div>
                        <div class="metric-footer">
                            <span class="metric-trend-badge neutral">Hari ini</span>
                            <span>Sesi kunjungan tercatat</span>
                        </div>
                    </div>

                    <!-- Card 3: Total Halaman Website -->
                    <div class="metric-card">
                        <div class="metric-top">
                            <span class="metric-label">Halaman Website</span>
                            <div class="metric-icon-wrap">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/>
                                </svg>
                            </div>
                        </div>
                        <div class="metric-value"><?= $displayPages ?></div>
                        <div class="metric-footer">
                            <span class="metric-trend-badge neutral">Publik</span>
                            <span>Modul informasi jemaat</span>
                        </div>
                    </div>

                    <!-- Card 4: Total Konten Gereja -->
                    <div class="metric-card">
                        <div class="metric-top">
                            <span class="metric-label">Total Konten Gereja</span>
                            <div class="metric-icon-wrap">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><circle cx="7" cy="7" r=".5" fill="currentColor"/>
                                </svg>
                            </div>
                        </div>
                        <div class="metric-value"><?= $totalContent ?></div>
                        <div class="metric-footer">
                            <span class="metric-trend-badge up">Terbit</span>
                            <span><?= $servicesCount ?> Jadwal · <?= $articlesCount ?> Artikel · <?= $wartaCount ?> Warta</span>
                        </div>
                    </div>
                </div>

                <!-- ANALYTICS ROW: CHART & RECENT ACTIVITY -->
                <div class="analytics-row">
                    <!-- Chart Card -->
                    <div class="dashboard-card" id="statistik-pengunjung">
                        <div class="dashboard-card-header">
                            <div class="card-title-group">
                                <h2>Aktivitas Pengunjung</h2>
                                <p>Tren kunjungan harian website HKBP Rajawali Pademangan</p>
                            </div>
                            <div class="metric-trend-badge neutral">
                                Data MySQL Real
                            </div>
                        </div>
                        <div class="dashboard-card-body">
                            <div class="chart-container">
                                <canvas id="visitorAnalyticsChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity Card -->
                    <div class="dashboard-card">
                        <div class="dashboard-card-header">
                            <div class="card-title-group">
                                <h3>Pembaruan Terkini</h3>
                                <p>Konten dan agenda yang baru dipublikasikan</p>
                            </div>
                        </div>
                        <div class="dashboard-card-body">
                            <?php if (empty($recentItems)): ?>
                                <p style="color: var(--slate-400); font-size: 13px;">Belum ada aktivitas konten tercatat.</p>
                            <?php else: ?>
                                <ul class="activity-list">
                                    <?php foreach ($recentItems as $act): ?>
                                        <li class="activity-item">
                                            <div class="activity-icon <?= $act['type'] ?>">
                                                <?php if ($act['type'] === 'jadwal'): ?>
                                                    ◷
                                                <?php elseif ($act['type'] === 'artikel'): ?>
                                                    ✎
                                                <?php else: ?>
                                                    📄
                                                <?php endif; ?>
                                            </div>
                                            <div class="activity-details">
                                                <a class="activity-title" href="<?= e($act['url']) ?>">
                                                    <?= e($act['title']) ?>
                                                </a>
                                                <div class="activity-meta">
                                                    <span><?= e($act['badge']) ?></span>
                                                    <span>·</span>
                                                    <span><?= e(date('d/m/Y', strtotime($act['date']))) ?></span>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- TABLE SECTION: JADWAL & TATA IBADAH -->
                <div class="table-card" id="tabel-jadwal">
                    <div class="table-toolbar">
                        <div class="card-title-group">
                            <h2>Jadwal &amp; Tata Ibadah</h2>
                            <p>Kelola jadwal ibadah mingguan, susunan liturgi, lagu buku ende, dan tema khotbah.</p>
                        </div>

                        <div class="table-filter-group">
                            <a class="btn-shadcn btn-shadcn-primary" href="service_form.php">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14"/><path d="M12 5v14"/>
                                </svg>
                                <span>+ Tambah Jadwal</span>
                            </a>
                        </div>
                    </div>

                    <div class="shadcn-table-wrapper">
                        <table class="shadcn-table" id="servicesTable">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Waktu</th>
                                    <th>Judul / Tema Khotbah</th>
                                    <th>Liturgi</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($services)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 36px; color: var(--slate-400);">
                                            Belum ada jadwal ibadah. Klik tombol <strong>+ Tambah Jadwal</strong> untuk mulai membuat jadwal.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($services as $s): ?>
                                        <?php
                                        $timeType = strtolower($s['service_time']);
                                        ?>
                                        <tr>
                                            <td style="font-weight: 600; color: var(--slate-900);">
                                                <?= e(date('d/m/Y', strtotime($s['service_date']))) ?>
                                            </td>

                                            <td>
                                                <span class="pill-badge <?= $timeType ?>">
                                                    <?= e($s['service_time']) ?>
                                                    <?= !empty($s['start_time']) ? ' · ' . e(substr($s['start_time'], 0, 5)) : '' ?>
                                                </span>
                                            </td>

                                            <td>
                                                <strong style="color: var(--slate-900); display: block; font-size: 13.5px;">
                                                    <?= e($s['title']) ?>
                                                </strong>
                                                <?php if (!empty($s['theme'])): ?>
                                                    <span style="color: var(--slate-500); font-size: 12px; display: block; margin-top: 2px;">
                                                        “<?= e($s['theme']) ?>”
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <span style="font-weight: 600; color: var(--slate-700);">
                                                    <?= (int)$s['item_count'] ?> bagian
                                                </span>
                                            </td>

                                            <td>
                                                <span class="pill-badge <?= $s['published'] ? 'success' : 'muted' ?>">
                                                    <?= $s['published'] ? '● Terbit' : '○ Draft' ?>
                                                </span>
                                            </td>

                                            <td style="text-align: right;">
                                                <div class="table-actions-group" style="justify-content: flex-end;">
                                                    <a class="table-btn btn-liturgi" href="items.php?service_id=<?= (int)$s['id'] ?>" title="Kelola Liturgi">
                                                        <span>Liturgi</span>
                                                    </a>

                                                    <a class="table-btn" href="service_form.php?id=<?= (int)$s['id'] ?>" title="Ubah Jadwal">
                                                        <span>Edit</span>
                                                    </a>

                                                    <a class="table-btn" href="../ibadah.php?id=<?= (int)$s['id'] ?>" target="_blank" rel="noopener" title="Lihat Tampilan Jemaat">
                                                        <span>Lihat ↗</span>
                                                    </a>

                                                    <form method="post" action="delete_service.php" onsubmit="return confirm('Hapus jadwal ibadah ini beserta seluruh bagian liturginya?')" style="display: inline; margin: 0;">
                                                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                        <button class="table-btn btn-delete" type="submit" title="Hapus Jadwal">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- Pass real visitor analytics data to JavaScript -->
    <script>
        window.HKBP_VISITOR_TRENDS = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE) ?>;
    </script>

    <!-- Scripts: Chart.js Local & Shadcn Dashboard Controller -->
    <script src="../assets/js/chart.min.js"></script>
    <script src="../assets/js/admin-shadcn.js"></script>
</body>
</html>
