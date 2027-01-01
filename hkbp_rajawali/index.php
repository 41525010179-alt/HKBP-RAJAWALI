<?php
/**
 * HKBP RAJAWALI PADEMANGAN
 * Modern Cinematic Parallax Homepage
 */

require __DIR__ . '/config.php';
require_once __DIR__ . '/includes/visitor_tracker.php';

// Catat pengunjung halaman beranda
track_page_view($pdo, 'beranda');

// Helper format tanggal Indonesia
if (!function_exists('tglIndo')) {
    function tglIndo($date) {
        if (!$date) return '—';
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April',
            'Mei', 'Juni', 'Juli', 'Agustus', 'September',
            'Oktober', 'November', 'Desember'
        ];
        $ts = strtotime($date);
        return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }
}

// 1. Ambil jadwal ibadah terbit yang akan datang
$stmt = $pdo->query("
    SELECT * FROM services
    WHERE published = 1 AND service_date >= CURDATE()
    ORDER BY service_date, FIELD(service_time, 'Pagi', 'Siang', 'Sore'), start_time
    LIMIT 6
");
$services = $stmt->fetchAll();

// Jika tidak ada jadwal mendatang, ambil jadwal terakhir yang diterbitkan
if (!$services) {
    $stmt = $pdo->query("
        SELECT * FROM services
        WHERE published = 1
        ORDER BY service_date DESC, FIELD(service_time, 'Pagi', 'Siang', 'Sore')
        LIMIT 6
    ");
    $services = $stmt->fetchAll();
}

// 2. Ambil artikel terbit terbaru untuk beranda
$articles = $pdo->query("
    SELECT * FROM articles
    WHERE is_published = 1
    ORDER BY published_at DESC, id DESC
    LIMIT 3
")->fetchAll();

// 3. Ambil warta jemaat terbaru
$wartas = $pdo->query("
    SELECT * FROM warta_jemaat
    ORDER BY issue_date DESC, id DESC
    LIMIT 2
")->fetchAll();

// 4. Ambil profil Tentang Kami dari database
$about = $pdo->query("
    SELECT * FROM about_content WHERE id = 1
")->fetch(PDO::FETCH_ASSOC);

$aboutTitle = $about['title'] ?? 'HKBP Rajawali Pademangan';
$aboutDesc = $about['description'] ?? 'Tempat beribadah, bertumbuh dalam iman, bersekutu, dan melayani.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">

    <title>HKBP Rajawali Pademangan | Integrated Church Management System</title>
    <meta name="description" content="Website resmi HKBP Rajawali Pademangan Jakarta Utara. Informasi jadwal ibadah, tata ibadah liturgi, warta jemaat, dan renungan firman Tuhan.">

    <link rel="icon" type="image/png" href="assets/logo.png">

    <!-- Google Fonts: Bricolage Grotesque & Newsreader -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Newsreader:ital,wght@0,400;0,500;1,400;1,500&display=swap" rel="stylesheet">

    <!-- Parallax Homepage Stylesheet & AI Assistant -->
    <link rel="stylesheet" href="assets/css/parallax-home.css?v=<?= file_exists(__DIR__ . '/assets/css/parallax-home.css') ? filemtime(__DIR__ . '/assets/css/parallax-home.css') : time() ?>">
    <link rel="stylesheet" href="assets/css/ai-chat.css?v=<?= file_exists(__DIR__ . '/assets/css/ai-chat.css') ? filemtime(__DIR__ . '/assets/css/ai-chat.css') : time() ?>">
</head>

<body>

    <!-- NAVBAR (GLASSMORPHISM ON SCROLL) -->
    <header class="navbar" id="navbar">
        <div class="container nav-container">
            <a class="nav-brand" href="index.php" aria-label="Beranda HKBP Rajawali Pademangan">
                <img class="nav-brand-logo" src="assets/logo.png" alt="Logo HKBP">
                <div class="nav-brand-text">
                    <strong>HKBP RAJAWALI</strong>
                    <small>Pademangan · Jakarta Utara</small>
                </div>
            </a>

            <!-- Mobile Dropdown Menu Button (Khusus Pengguna HP - Tersembunyi di Desktop) -->
            <button class="nav-mobile-toggle" id="navToggle" aria-label="Buka pilihan menu navigasi" aria-expanded="false" aria-controls="mobileMenuDropdown" style="display: none;">
                <span class="nav-toggle-icon" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
                <span class="nav-toggle-text">Menu</span>
                <span class="nav-toggle-chevron" aria-hidden="true">▾</span>
            </button>

            <!-- Navigation Links (Desktop) -->
            <nav class="nav-desktop" id="navDesktop" aria-label="Navigasi Utama Desktop">
                <ul class="nav-menu">
                    <li><a class="nav-link active" href="index.php">Beranda</a></li>
                    <li><a class="nav-link" href="#tentang">Tentang Kami</a></li>
                    <li><a class="nav-link" href="#jadwal">Jadwal Ibadah</a></li>
                    <li><a class="nav-link" href="#warta">Warta Jemaat</a></li>
                    <li><a class="nav-link" href="artikel.php">Artikel &amp; Renungan</a></li>
                    <li>
                        <a class="nav-btn-admin" href="admin/login.php">
                            <span>Admin Portal</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>

        <!-- Mobile Menu Dropdown Panel (Khusus Pengguna HP - Tersembunyi di Desktop) -->
        <div class="mobile-menu-dropdown" id="mobileMenuDropdown" aria-label="Pilihan Menu Pengguna HP" style="display: none;">
            <div class="mobile-dropdown-inner">
                <div class="mobile-dropdown-header">
                    <span class="mobile-dropdown-badge">MENU NAVIGASI</span>
                    <small class="mobile-dropdown-sub">Pilih menu untuk langsung berpindah:</small>
                </div>
                <ul class="mobile-dropdown-links">
                    <li>
                        <a class="mobile-nav-link active" href="index.php">
                            <span class="link-icon">⛪</span>
                            <span class="link-text">Beranda</span>
                            <span class="link-chevron">›</span>
                        </a>
                    </li>
                    <li>
                        <a class="mobile-nav-link" href="#tentang">
                            <span class="link-icon">📖</span>
                            <span class="link-text">Tentang Kami &amp; Profil</span>
                            <span class="link-chevron">›</span>
                        </a>
                    </li>
                    <li>
                        <a class="mobile-nav-link" href="#jadwal">
                            <span class="link-icon">◷</span>
                            <span class="link-text">Jadwal &amp; Liturgi Ibadah</span>
                            <span class="link-chevron">›</span>
                        </a>
                    </li>
                    <li>
                        <a class="mobile-nav-link" href="#warta">
                            <span class="link-icon">📰</span>
                            <span class="link-text">Warta Jemaat Mingguan</span>
                            <span class="link-chevron">›</span>
                        </a>
                    </li>
                    <li>
                        <a class="mobile-nav-link" href="artikel.php">
                            <span class="link-icon">✍</span>
                            <span class="link-text">Artikel &amp; Renungan Rohani</span>
                            <span class="link-chevron">›</span>
                        </a>
                    </li>
                    <li>
                        <a class="mobile-nav-link" href="tentang.php">
                            <span class="link-icon">🌿</span>
                            <span class="link-text">Pohon Pelayanan &amp; Pengurus</span>
                            <span class="link-chevron">›</span>
                        </a>
                    </li>
                </ul>
                <div class="mobile-dropdown-footer">
                    <a class="mobile-nav-btn-admin" href="admin/login.php">
                        <span>🔐 Portal Masuk Admin Gereja</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Drawer Backdrop -->
    <div class="nav-backdrop" id="navBackdrop" aria-hidden="true"></div>

    <!-- HERO SECTION (CINEMATIC PARALLAX) -->
    <section class="hero-parallax" id="beranda">
        <!-- Parallax Background Layer -->
        <div class="hero-bg-layer" id="heroBg" aria-hidden="true"></div>

        <!-- Multi-Stop Gradient Overlay -->
        <div class="hero-overlay" aria-hidden="true"></div>

        <!-- Hero Content -->
        <div class="hero-content">

            <h1 class="hero-title">
                SELAMAT DATANG DI<br>
                <span>HKBP RAJAWALI</span> PADEMANGAN
            </h1>

            <p class="hero-subtitle">
                “Bertumbuh dalam Iman, Bersatu dalam Kasih, dan Melayani dalam Kristus.”
            </p>

            <div class="hero-actions">
                <a class="btn btn-primary" href="#tentang">
                    <span>Jelajahi Gereja</span>
                    <span aria-hidden="true">↓</span>
                </a>
                <a class="btn btn-secondary" href="#jadwal">
                    <span>Jadwal Ibadah</span>
                    <span aria-hidden="true">◷</span>
                </a>
            </div>
        </div>

        <!-- Scroll Indicator -->
      
    </section>

    <!-- Ulos Accent Ribbon -->
    <div class="ulos-stripe" aria-hidden="true"></div>

    <!-- MAIN CONTENT -->
    <main>

        <!-- SECTION TENTANG KAMI (EDITORIAL LAYOUT + ASYMMETRIC GRID) -->
        <section class="about-preview section-pad" id="tentang">
            <div class="container">
                <div class="about-grid">
                    <!-- Left Visual Column with Parallax Frame -->
                    <div class="about-visual reveal">
                        <div class="about-image-wrapper">
                            <img class="about-image" src="assets/hero-bg1.png" alt="HKBP Rajawali Pademangan" loading="lazy">
                        </div>
                        <div class="about-badge-card">
                            <h4>Gereja Berakar &amp; Berbuah</h4>
                            <p>
                                Mengabarkan kabar baik Kristus dan merawat persekutuan jemaat yang berakar pada kasih karunia Allah.
                            </p>
                        </div>
                    </div>

                    <!-- Right Editorial Content Column -->
                    <div class="about-content reveal">
                        <span class="section-eyebrow">Panggilan &amp; Persekutuan</span>
                        <h2 class="section-title">Persekutuan yang Hangat, Iman yang Berakar Kuat</h2>

                        <p class="lead-text">
                            <?= e($aboutDesc) ?>
                        </p>

                        <p>
                            Gereja HKBP Rajawali Pademangan hadir di tengah masyarakat Pademangan, Jakarta Utara, sebagai rumah doa dan persemaian iman Kristiani. Kami menyambut setiap jiwa untuk beribadah dalam sukacita, saling menguatkan dalam persekutuan, dan melayani sesama dalam terang firman Tuhan.
                        </p>

                        <!-- Tri Tugas Panggilan Gereja -->
                        <div class="church-pillars">
                            <div class="pillar-item">
                                <strong>Koinonia</strong>
                                <span>Persekutuan sehati dalam kasih persaudaraan Kristus.</span>
                            </div>
                            <div class="pillar-item">
                                <strong>Marturia</strong>
                                <span>Kesaksian hidup dan pemberitaan Injil kebenaran.</span>
                            </div>
                            <div class="pillar-item">
                                <strong>Diakonia</strong>
                                <span>Pelayanan kasih dan kepedulian nyata bagi sesama.</span>
                            </div>
                        </div>

                        <!-- Falsafah Budaya Batak Dalihan Na Tolu -->
                        <div class="dnt-strip" title="Falsafah Budaya Batak dalam Kehidupan Berjemaat">
                            <span class="dnt-pill">🌿 Somba marhula-hula</span>
                            <span class="dnt-pill">🌿 Elek marboru</span>
                            <span class="dnt-pill">🌿 Manat mardongan tubu</span>
                        </div>

                        <a class="btn btn-primary" href="tentang.php">
                            <span>Selengkapnya Tentang Kami</span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION JADWAL IBADAH (MODERN CARDS) -->
        <section class="services-section section-pad" id="jadwal">
            <div class="container">
                <div class="section-head center reveal">
                    <span class="section-eyebrow">Kalender Pelayanan</span>
                    <h2 class="section-title">Jadwal &amp; Tata Ibadah</h2>
                    <p class="section-desc">
                        Sambut sabda Tuhan bersama keluarga dalam ibadah tatap muka setiap hari Minggu. Pilih jadwal untuk membuka tata ibadah dan lagu liturgi lengkap.
                    </p>
                </div>

                <?php if (empty($services)): ?>
                    <div class="empty-state reveal">
                        <h3>Jadwal Ibadah Belum Diterbitkan</h3>
                        <p>Sekretariat gereja sedang mempersiapkan jadwal ibadah terbaru. Silakan periksa kembali dalam waktu dekat.</p>
                    </div>
                <?php else: ?>
                    <div class="service-grid reveal reveal-stagger">
                        <?php foreach ($services as $s): ?>
                            <?php
                            $timeClass = strtolower((string) ($s['service_time'] ?? 'pagi'));
                            $timeIcon = ($s['service_time'] === 'Pagi') ? '☼' : (($s['service_time'] === 'Siang') ? '◉' : '☾');
                            ?>
                            <article class="service-card <?= e($timeClass) ?>">
                                <div class="card-top">
                                    <div class="service-icon-badge" aria-hidden="true">
                                        <?= e($timeIcon) ?>
                                    </div>
                                    <span class="service-time-pill">
                                        Ibadah <?= e($s['service_time']) ?>
                                    </span>
                                </div>

                                <p class="card-date">
                                    <?= e(tglIndo($s['service_date'])) ?>
                                </p>

                                <div class="card-time-display font-sans">
                                    <?= !empty($s['start_time']) ? e(substr($s['start_time'], 0, 5)) : '—' ?>
                                    <span>WIB</span>
                                </div>

                                <h3 class="card-service-title font-sans">
                                    <?= e($s['title']) ?>
                                </h3>

                                <p class="card-theme">
                                    <?= !empty($s['theme']) ? '“' . e($s['theme']) . '”' : 'Tata Ibadah & Liturgi Resmi Minggu' ?>
                                </p>

                                <div class="card-meta-list">
                                    <?php if (!empty($s['bible_reading'])): ?>
                                        <div>
                                            <strong>Bacaan Firman:</strong> <?= e($s['bible_reading']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($s['preacher'])): ?>
                                        <div>
                                            <strong>Pengkhotbah:</strong> <?= e($s['preacher']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <a class="btn btn-primary" href="ibadah.php?id=<?= (int)$s['id'] ?>">
                                    <span>Buka Liturgi Ibadah</span>
                                    <span aria-hidden="true">↗</span>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- SCRIPTURE BANNER (AYAT FIRMAN MAZMUR) -->
        <section class="scripture-banner" aria-label="Ayat Firman Peneguhan">
            <div class="ulos-stripe thin" aria-hidden="true"></div>
            <div class="scripture-content reveal">
                <div class="scripture-quote-mark" aria-hidden="true">“</div>
                <blockquote class="scripture-text">
                    “Firman-Mu itu pelita bagi kakiku dan terang bagi jalanku.”
                </blockquote>
                <cite class="scripture-ref">— Mazmur 119:105</cite>
            </div>
            <div class="ulos-stripe thin" aria-hidden="true"></div>
        </section>

        <!-- SECTION WARTA JEMAAT (DIGITAL EDITORIAL MAGAZINE) -->
        <section class="warta-section section-pad" id="warta">
            <div class="container">
                <div class="section-head reveal">
                    <span class="section-eyebrow">Informasi Pelayanan</span>
                    <h2 class="section-title">Warta Jemaat</h2>
                    <p class="section-desc">
                        Warta mingguan, pengumuman pelayanan, pokok doa, dan laporan kegiatan jemaat HKBP Rajawali Pademangan.
                    </p>
                </div>

                <?php if (empty($wartas)): ?>
                    <div class="empty-state reveal">
                        <p>Dokumen Warta Jemaat belum tersedia. Silakan hubungi sekretariat gereja.</p>
                    </div>
                <?php else: ?>
                    <div class="warta-grid reveal reveal-stagger">
                        <?php foreach ($wartas as $w): ?>
                            <article class="warta-card">
                                <div class="warta-card-top">
                                    <span class="warta-meta-tag">Warta Mingguan</span>
                                    <time class="warta-date font-sans" datetime="<?= e($w['issue_date']) ?>">
                                        <?= e(tglIndo($w['issue_date'])) ?>
                                    </time>
                                    <h3 class="warta-title font-sans">
                                        <?= e($w['title']) ?>
                                    </h3>
                                    <p class="warta-excerpt">
                                        <?= e(mb_strimwidth(strip_tags($w['description'] ?? ''), 0, 160, '...')) ?>
                                    </p>
                                </div>

                                <div class="warta-footer-actions">
                                    <span class="warta-pdf-badge">
                                        <?php if (!empty($w['pdf_file'])): ?>
                                            <span>📄 Berkas PDF Tersedia</span>
                                        <?php else: ?>
                                            <span>📋 Informasi Tertulis</span>
                                        <?php endif; ?>
                                    </span>
                                    <a class="warta-link-btn font-sans" href="warta.php">
                                        <span>Baca Warta</span>
                                        <span aria-hidden="true">→</span>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div style="margin-top: 36px; text-align: center;" class="reveal">
                        <a class="btn btn-outline-pine" href="warta.php">
                            <span>Lihat Seluruh Arsip Warta Jemaat</span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- SECTION ARTIKEL & RENUNGAN -->
        <section class="articles-section section-pad" id="artikel">
            <div class="container">
                <div class="section-head reveal">
                    <span class="section-eyebrow">Kabar &amp; Renungan Firman</span>
                    <h2 class="section-title">Artikel &amp; Renungan Rohani</h2>
                    <p class="section-desc">
                        Santapan rohani, refleksi firman Tuhan, dan kabar persekutuan jemaat yang membangun iman.
                    </p>
                </div>

                <?php if (empty($articles)): ?>
                    <div class="empty-state reveal">
                        <p>Belum ada artikel yang diterbitkan oleh pengurus gereja.</p>
                    </div>
                <?php else: ?>
                    <div class="article-grid reveal reveal-stagger">
                        <?php foreach ($articles as $art): ?>
                            <article class="article-card">
                                <a class="article-thumb-wrapper" href="artikel.php?id=<?= (int)$art['id'] ?>" aria-label="<?= e($art['title']) ?>">
                                    <?php if (!empty($art['image'])): ?>
                                        <img class="article-thumb" src="uploads/articles/<?= rawurlencode(basename($art['image'])) ?>" alt="<?= e($art['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="article-thumb-placeholder font-sans">
                                            <span>HKBP</span>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="article-body">
                                    <div class="article-meta-row font-sans">
                                        <span class="article-category"><?= e($art['category']) ?></span>
                                        <time class="article-date" datetime="<?= e($art['published_at']) ?>">
                                            <?= e(tglIndo($art['published_at'])) ?>
                                        </time>
                                    </div>

                                    <h3 class="article-title font-sans">
                                        <a href="artikel.php?id=<?= (int)$art['id'] ?>"><?= e($art['title']) ?></a>
                                    </h3>

                                    <p class="article-summary">
                                        <?= e($art['summary'] ?: mb_strimwidth(strip_tags($art['content']), 0, 130, '...')) ?>
                                    </p>

                                    <div class="article-footer font-sans">
                                        <span class="article-author"><?= e($art['author'] ?: 'HKBP Rajawali') ?></span>
                                        <a class="article-read-link" href="artikel.php?id=<?= (int)$art['id'] ?>">
                                            <span>Baca Lebih Lanjut...</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div style="margin-top: 40px; text-align: center;" class="reveal">
                        <a class="btn btn-outline-pine" href="artikel.php">
                            <span>Lihat Semua Artikel &amp; Renungan</span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- SECTION PENUTUP (CINEMATIC PARALLAX CTA BANNER) -->
        <section class="cta-parallax" aria-label="Ajakan Beribadah dan Bersekutu">
            <!-- Background Layer -->
            <div class="cta-bg-layer" id="ctaBg" aria-hidden="true"></div>

            <!-- Overlay -->
            <div class="cta-overlay" aria-hidden="true"></div>

            <!-- Content -->
            <div class="cta-content reveal">
                <span class="hero-badge">
                    <span class="hero-badge-dot"></span>
                    <span>Panggilan Pelayanan</span>
                </span>

                <h2 class="cta-title font-sans">
                    BERSAMA BERTUMBUH DALAM IMAN DAN KASIH KRISTUS
                </h2>

                <p class="cta-desc">
                    Pintu gereja kami senantiasa terbuka menyambut Bapak, Ibu, dan Saudara untuk bersekutu, memuji Tuhan, dan bersama-sama menjadi berkat bagi sesama di HKBP Rajawali Pademangan.
                </p>

                <div class="cta-actions">
                    <a class="btn btn-gold" href="#jadwal">
                        <span>Jadwal Ibadah Minggu</span>
                        <span aria-hidden="true">◷</span>
                    </a>
                    <a class="btn btn-secondary" href="tentang.php">
                        <span>Profil &amp; Struktur Gereja</span>
                        <span aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <!-- FOOTER -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <!-- Column 1: Brand & Identity -->
                <div class="footer-col-brand">
                    <a class="brand" href="index.php">
                        <img class="brand-logo" src="assets/logo.png" alt="Logo HKBP">
                        <div>
                            <strong>HKBP RAJAWALI</strong>
                            <small>Pademangan · Jakarta Utara</small>
                        </div>
                    </a>
                    <p class="footer-desc">
                        Huria Kristen Batak Protestan (HKBP) Rajawali Pademangan berakar dalam firman Tuhan, bertumbuh dalam persekutuan, dan melayani dengan kasih dan kerendahan hati.
                    </p>
                    <p style="font-size: 13px; color: var(--gold-light); margin: 0;">
                        Resort Rajawali · Distrik XXI Jakarta-3
                    </p>
                </div>

                <!-- Column 2: Navigation Links -->
                <div>
                    <h4 class="footer-heading font-sans">Navigasi</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Beranda</a></li>
                        <li><a href="#tentang">Tentang Kami</a></li>
                        <li><a href="#jadwal">Jadwal Ibadah</a></li>
                        <li><a href="#warta">Warta Jemaat</a></li>
                        <li><a href="artikel.php">Artikel &amp; Renungan</a></li>
                        <li><a href="tentang.php#pohon-pelayanan">Pohon Pelayanan</a></li>
                    </ul>
                </div>

                <!-- Column 3: Waktu Ibadah -->
                <div>
                    <h4 class="footer-heading font-sans">Waktu Ibadah</h4>
                    <ul class="footer-schedule-list font-sans">
                        <li>
                            <strong>Ibadah Minggu Pagi</strong>
                            <span>Pukul 07.00 WIB</span>
                        </li>
                        <li>
                            <strong>Ibadah Minggu Siang</strong>
                            <span>Pukul 10.00 WIB</span>
                        </li>
                        <li>
                            <strong>Ibadah Minggu Sore</strong>
                            <span>Pukul 18.00 WIB</span>
                        </li>
                    </ul>
                </div>

                <!-- Column 4: Kontak & Lokasi -->
                <div class="footer-contact-info">
                    <h4 class="footer-heading font-sans">Alamat &amp; Kontak</h4>
                    <p>
                        <strong>Gereja HKBP Rajawali</strong><br>
                        Pademangan, Jakarta Utara<br>
                        DKI Jakarta, Indonesia
                    </p>
                    <p style="font-size: 13.5px; color: rgba(255,255,255,0.7);">
                        Pelayanan sekretariat gereja buka setiap hari kerja dan hari Minggu.
                    </p>
                </div>
            </div>

            <!-- Footer Bottom Bar -->
            <div class="footer-bottom font-sans">
                <div>
                    © <?= date('Y') ?> HKBP Rajawali Pademangan. Seluruh hak cipta dilindungi.
                </div>
                <div>
                    <a href="admin/login.php">Portal Administrasi Gereja →</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Parallax Homepage Controller & AI Assistant Widget -->
    <script src="assets/js/parallax-home.js?v=<?= file_exists(__DIR__ . '/assets/js/parallax-home.js') ? filemtime(__DIR__ . '/assets/js/parallax-home.js') : time() ?>" defer></script>
    <script src="assets/js/ai-chat.js?v=<?= file_exists(__DIR__ . '/assets/js/ai-chat.js') ? filemtime(__DIR__ . '/assets/js/ai-chat.js') : time() ?>" defer></script>
</body>
</html>
