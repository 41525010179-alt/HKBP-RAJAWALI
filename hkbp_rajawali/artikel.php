<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/includes/visitor_tracker.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
$categoryFilter = trim($_GET['kategori'] ?? '');

function tanggalIndo($date) {
    if (!$date) return '—';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus', 'September',
        'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($date);
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

// JIKA MEMBUKA DETAIL SATU ARTIKEL
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ? AND is_published = 1');
    $stmt->execute([$id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        http_response_code(404);
        $pageTitle = 'Artikel Tidak Ditemukan | HKBP Rajawali';
    } else {
        $pageTitle = e($article['title']) . ' | HKBP Rajawali';
        track_page_view($pdo, 'artikel:' . (int)$article['id']);

        // Ambil 3 artikel terkait lainnya
        $stmtRelated = $pdo->prepare('SELECT * FROM articles WHERE is_published = 1 AND id != ? ORDER BY published_at DESC, id DESC LIMIT 3');
        $stmtRelated->execute([$article['id']]);
        $relatedArticles = $stmtRelated->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // JIKA MEMBUKA DAFTAR ARTIKEL
    track_page_view($pdo, 'artikel');
    $pageTitle = 'Artikel & Renungan | HKBP Rajawali Pademangan';

    // Ambil daftar kategori unik
    $categories = $pdo->query('SELECT DISTINCT category FROM articles WHERE is_published = 1 ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

    if ($categoryFilter !== '') {
        $stmtList = $pdo->prepare('SELECT * FROM articles WHERE is_published = 1 AND category = ? ORDER BY published_at DESC, id DESC');
        $stmtList->execute([$categoryFilter]);
    } else {
        $stmtList = $pdo->query('SELECT * FROM articles WHERE is_published = 1 ORDER BY published_at DESC, id DESC');
    }
    $articlesList = $stmtList->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $pageTitle ?></title>
    <link rel="icon" type="image/png" href="assets/logo.png">`r`n    <link rel="stylesheet" href="assets/css/ai-chat.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&display=swap" rel="stylesheet">

    <style>
        :root {
            --red: #a21f24;
            --red-dark: #781619;
            --gold: #b58b42;
            --cream: #faf8f4;
            --card: #ffffff;
            --ink: #211b19;
            --muted: #6f6560;
            --line: #e7ddd2;
            --sans: 'Bricolage Grotesque', sans-serif;
            --serif: 'Newsreader', Georgia, serif;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--cream);
            color: var(--ink);
            font: 17px/1.7 var(--serif);
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .ulos {
            height: 6px;
            background: repeating-linear-gradient(
                90deg,
                var(--red) 0 20px,
                var(--gold) 20px 28px,
                #1a1a1a 28px 48px,
                var(--gold) 48px 56px
            );
        }

        /* HEADER */
        .site-header {
            background: #fff;
            border-bottom: 1px solid var(--line);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .wrap {
            width: min(1120px, calc(100% - 48px));
            margin: 0 auto;
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding-top: 14px;
            padding-bottom: 14px;
            flex-wrap: wrap;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--ink);
            font-family: var(--sans);
            font-weight: 800;
            font-size: 14px;
            letter-spacing: .5px;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            object-fit: contain;
        }

        .brand span {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .brand small {
            font-size: 11.5px;
            color: var(--muted);
            font-weight: 500;
            margin-top: 3px;
        }

        .main-nav {
            display: flex;
            align-items: center;
            gap: 24px;
            font-family: var(--sans);
            font-size: 13.5px;
            font-weight: 700;
            flex-wrap: wrap;
        }

        .main-nav a {
            color: var(--ink);
            transition: color .2s;
        }

        .main-nav a:hover,
        .main-nav a.active {
            color: var(--red);
        }

        /* BANNER / HERO */
        .page-hero {
            background: #fff;
            border-bottom: 1px solid var(--line);
            padding: 44px 0 40px;
        }

        .eyebrow {
            display: block;
            color: var(--gold);
            font: 800 11.5px var(--sans);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .page-hero h1 {
            margin: 0 0 10px;
            font: 800 clamp(28px, 4.5vw, 42px)/1.2 var(--sans);
            color: var(--ink);
        }

        .page-hero p {
            margin: 0;
            color: var(--muted);
            font-size: 17px;
            max-width: 680px;
            line-height: 1.6;
        }

        /* FILTER KATEGORI */
        .category-filter {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 32px 0 24px;
            flex-wrap: wrap;
        }

        .cat-pill {
            display: inline-flex;
            align-items: center;
            padding: 7px 16px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: #fff;
            font: 700 13px var(--sans);
            color: var(--ink);
            transition: all .2s;
            text-decoration: none;
        }

        .cat-pill:hover,
        .cat-pill.active {
            background: var(--red);
            border-color: var(--red);
            color: #fff;
        }

        /* GRID ARTIKEL */
        .article-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            margin-bottom: 64px;
        }

        .article-card {
            display: flex;
            flex-direction: column;
            border: 1px solid var(--line);
            background: var(--card);
            border-radius: 12px;
            overflow: hidden;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .article-card:hover {
            transform: translateY(-3px);
            border-color: #d0c0b2;
            box-shadow: 0 12px 28px rgba(33, 27, 25, 0.07);
        }

        .article-thumb {
            width: 100%;
            height: 200px;
            background: #ede6dc;
            position: relative;
            overflow: hidden;
        }

        .article-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .3s ease;
            display: block;
        }

        .article-card:hover .article-thumb img {
            transform: scale(1.04);
        }

        .article-thumb-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #781619, #a21f24 65%, #b58b42);
            color: #fff;
        }

        .thumb-badge {
            font: 800 18px var(--sans);
            letter-spacing: 2px;
            opacity: 0.9;
            padding: 6px 14px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 6px;
        }

        .article-body {
            padding: 22px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .article-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 12px;
        }

        .article-cat {
            font-family: var(--sans);
            font-weight: 700;
            color: var(--red);
            text-transform: uppercase;
            letter-spacing: .5px;
            font-size: 11px;
            background: #faeae9;
            padding: 3px 8px;
            border-radius: 4px;
        }

        .article-date {
            color: var(--muted);
        }

        .article-card h3 {
            margin: 0 0 10px;
            font: 700 19px/1.35 var(--sans);
        }

        .article-card h3 a {
            color: var(--ink);
            text-decoration: none;
            transition: color .2s;
        }

        .article-card h3 a:hover {
            color: var(--red);
        }

        .article-summary {
            color: var(--muted);
            font-size: 15px;
            line-height: 1.6;
            margin: 0 0 16px;
            flex-grow: 1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .article-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-top: 14px;
            border-top: 1px solid var(--line);
            margin-top: auto;
        }

        .article-author {
            font-size: 12.5px;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .article-read {
            font: 700 13px var(--sans);
            color: var(--red);
            text-decoration: none;
            flex-shrink: 0;
        }

        .article-read:hover {
            text-decoration: underline;
        }

        /* DETAIL ARTIKEL */
        .article-detail-wrap {
            max-width: 820px;
            margin: 40px auto 70px;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: var(--sans);
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .breadcrumb a {
            color: var(--muted);
            transition: color .2s;
        }

        .breadcrumb a:hover {
            color: var(--red);
        }

        .detail-header {
            margin-bottom: 30px;
        }

        .detail-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 14px;
            font-size: 13.5px;
        }

        .detail-title {
            margin: 0 0 18px;
            font: 800 clamp(28px, 4.5vw, 44px)/1.2 var(--sans);
            color: var(--ink);
        }

        .detail-image-box {
            width: 100%;
            max-height: 480px;
            margin: 28px 0;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid var(--line);
            background: #ede6dc;
        }

        .detail-image-box img {
            width: 100%;
            height: 100%;
            max-height: 480px;
            object-fit: cover;
            display: block;
        }

        .detail-lead {
            font-size: 19px;
            line-height: 1.7;
            font-weight: 500;
            color: #3b2f29;
            border-left: 3px solid var(--red);
            padding-left: 18px;
            margin: 24px 0;
            font-style: italic;
        }

        .detail-content {
            font-size: 18px;
            line-height: 1.85;
            color: var(--ink);
            margin-bottom: 40px;
        }

        .detail-content p {
            margin: 0 0 20px;
            white-space: pre-line;
        }

        .detail-nav-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            font: 700 13.5px var(--sans);
            transition: all .2s;
        }

        .detail-nav-back:hover {
            background: var(--red);
            border-color: var(--red);
            color: #fff;
        }

        /* ARTIKEL TERKAIT */
        .related-section {
            margin-top: 56px;
            padding-top: 36px;
            border-top: 1px solid var(--line);
        }

        .related-section h3 {
            margin: 0 0 24px;
            font: 800 22px var(--sans);
        }

        /* EMPTY STATE */
        .empty-box {
            background: #fff;
            border: 1px dashed var(--line);
            border-radius: 12px;
            padding: 48px 24px;
            text-align: center;
            color: var(--muted);
            margin: 40px 0 60px;
        }

        .empty-box h3 {
            margin: 0 0 8px;
            color: var(--ink);
            font-family: var(--sans);
        }

        /* FOOTER */
        footer {
            margin-top: 60px;
            padding: 28px 0;
            border-top: 1px solid var(--line);
            background: var(--card);
            color: var(--muted);
            font-size: 13px;
        }

        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .footer-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .footer-brand img {
            width: 32px;
            height: 32px;
            object-fit: contain;
        }

        @media (max-width: 900px) {
            .article-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .wrap {
                width: calc(100% - 32px);
            }

            .header-inner {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .main-nav {
                width: 100%;
                gap: 14px;
                font-size: 13px;
            }

            .article-grid {
                grid-template-columns: 1fr;
            }

            .article-detail-wrap {
                margin-top: 24px;
            }

            .detail-lead {
                font-size: 17px;
            }

            .detail-content {
                font-size: 16.5px;
            }
        }
    </style>
</head>
<body>

<div class="ulos" aria-hidden="true"></div>

<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="index.php" aria-label="Beranda HKBP Rajawali Pademangan">
            <img class="brand-logo" src="assets/logo.png" alt="Logo HKBP">
            <span>
                HKBP RAJAWALI PADEMANGAN
            </span>
        </a>

        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="index.php">Beranda</a>
            <a href="index.php#jadwal">Jadwal Ibadah</a>
            <a href="warta.php">Warta Jemaat</a>
            <a href="artikel.php" class="active">Artikel</a>
            <a href="tentang.php">Tentang Kami</a>
            <a href="admin/login.php">Admin</a>
        </nav>
    </div>
</header>

<main class="wrap">

    <?php if ($id && !empty($article)): ?>
        <!-- TAMPILAN DETAIL ARTIKEL -->
        <article class="article-detail-wrap">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="index.php">Beranda</a>
                <span>›</span>
                <a href="artikel.php">Artikel</a>
                <span>›</span>
                <span><?= e($article['category']) ?></span>
            </nav>

            <header class="detail-header">
                <div class="detail-meta">
                    <span class="article-cat"><?= e($article['category']) ?></span>
                    <span class="article-date">◷ <?= e(tanggalIndo($article['published_at'])) ?></span>
                    <span class="article-author">Penulis: <strong><?= e($article['author'] ?: 'HKBP Rajawali') ?></strong></span>
                </div>

                <h1 class="detail-title"><?= e($article['title']) ?></h1>
            </header>

            <?php if (!empty($article['image'])): ?>
                <div class="detail-image-box">
                    <img src="uploads/articles/<?= rawurlencode(basename($article['image'])) ?>" alt="<?= e($article['title']) ?>">
                </div>
            <?php endif; ?>

            <?php if (!empty($article['summary'])): ?>
                <div class="detail-lead">
                    <?= e($article['summary']) ?>
                </div>
            <?php endif; ?>

            <div class="detail-content">
                <?php
                // Tampilkan paragraf terpisah dengan rapi
                $paragraphs = explode("\n\n", str_replace(["\r\n", "\r"], "\n", $article['content']));
                foreach ($paragraphs as $para):
                    $para = trim($para);
                    if ($para !== ''):
                ?>
                    <p><?= nl2br(e($para)) ?></p>
                <?php
                    endif;
                endforeach;
                ?>
            </div>

            <a class="detail-nav-back" href="artikel.php">
                ← Kembali ke Semua Artikel
            </a>

            <?php if (!empty($relatedArticles)): ?>
                <section class="related-section">
                    <h3>Artikel Lainnya</h3>
                    <div class="article-grid">
                        <?php foreach ($relatedArticles as $rel): ?>
                            <article class="article-card">
                                <a href="artikel.php?id=<?= (int)$rel['id'] ?>" class="article-thumb-link">
                                    <div class="article-thumb">
                                        <?php if (!empty($rel['image'])): ?>
                                            <img src="uploads/articles/<?= rawurlencode(basename($rel['image'])) ?>" alt="<?= e($rel['title']) ?>" loading="lazy">
                                        <?php else: ?>
                                            <div class="article-thumb-placeholder">
                                                <span class="thumb-badge">HKBP</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </a>

                                <div class="article-body">
                                    <div class="article-meta">
                                        <span class="article-cat"><?= e($rel['category']) ?></span>
                                        <span class="article-date"><?= e(date('d M Y', strtotime($rel['published_at']))) ?></span>
                                    </div>

                                    <h3>
                                        <a href="artikel.php?id=<?= (int)$rel['id'] ?>"><?= e($rel['title']) ?></a>
                                    </h3>

                                    <div class="article-footer">
                                        <span class="article-author"><?= e($rel['author'] ?: 'HKBP Rajawali') ?></span>
                                        <a class="article-read" href="artikel.php?id=<?= (int)$rel['id'] ?>">Baca ↗</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </article>

    <?php elseif ($id && empty($article)): ?>
        <!-- JIKA ARTIKEL TIDAK DITEMUKAN -->
        <div class="article-detail-wrap">
            <div class="empty-box">
                <h3>Artikel Tidak Ditemukan</h3>
                <p>Artikel yang Anda cari mungkin sudah dihapus atau tautan yang Anda tuju salah.</p>
                <div style="margin-top:20px;">
                    <a class="detail-nav-back" href="artikel.php">← Lihat Semua Artikel</a>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- DAFTAR SEMUA ARTIKEL -->
        <section class="page-hero">
            <span class="eyebrow">Kabar &amp; Renungan Jemaat</span>
            <h1>Artikel &amp; Renungan</h1>
            <p>
                Renungan firman, kabar pelayanan, serta artikel pertumbuhan rohani bagi seluruh jemaat HKBP Rajawali Pademangan.
            </p>

            <?php if (!empty($categories) && count($categories) > 1): ?>
                <div class="category-filter">
                    <a href="artikel.php" class="cat-pill <?= $categoryFilter === '' ? 'active' : '' ?>">
                        Semua Kategori
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="artikel.php?kategori=<?= urlencode($cat) ?>" class="cat-pill <?= $categoryFilter === $cat ? 'active' : '' ?>">
                            <?= e($cat) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if (empty($articlesList)): ?>
            <div class="empty-box">
                <h3>Belum Ada Artikel</h3>
                <p>
                    <?= $categoryFilter !== ''
                        ? 'Belum ada artikel dalam kategori "' . e($categoryFilter) . '".'
                        : 'Belum ada artikel yang diterbitkan saat ini. Silakan kunjungi kembali nanti.' ?>
                </p>
                <?php if ($categoryFilter !== ''): ?>
                    <div style="margin-top:16px;">
                        <a class="cat-pill active" href="artikel.php">Tampilkan Semua Artikel</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="article-grid" style="margin-top:36px;">
                <?php foreach ($articlesList as $art): ?>
                    <article class="article-card">
                        <a href="artikel.php?id=<?= (int)$art['id'] ?>" class="article-thumb-link" aria-label="<?= e($art['title']) ?>">
                            <div class="article-thumb">
                                <?php if (!empty($art['image'])): ?>
                                    <img src="uploads/articles/<?= rawurlencode(basename($art['image'])) ?>" alt="<?= e($art['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="article-thumb-placeholder">
                                        <span class="thumb-badge">HKBP</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="article-body">
                            <div class="article-meta">
                                <span class="article-cat"><?= e($art['category']) ?></span>
                                <span class="article-date"><?= e(date('d M Y', strtotime($art['published_at']))) ?></span>
                            </div>

                            <h3>
                                <a href="artikel.php?id=<?= (int)$art['id'] ?>"><?= e($art['title']) ?></a>
                            </h3>

                            <p class="article-summary">
                                <?= e($art['summary'] ?: mb_strimwidth(strip_tags($art['content']), 0, 130, '...')) ?>
                            </p>

                            <div class="article-footer">
                                <span class="article-author"><?= e($art['author'] ?: 'HKBP Rajawali') ?></span>
                                <a class="article-read" href="artikel.php?id=<?= (int)$art['id'] ?>">
                                    Baca ↗
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</main>

<footer>
    <div class="wrap footer-inner">
        <div class="footer-brand">
            <img src="assets/logo.png" alt="Logo HKBP">
            <span>
                HKBP RAJAWALI PADEMANGAN<br>
                <small style="font-weight:400;color:var(--muted)">
                    Jakarta Utara · Tuhan memberkati
                </small>
            </span>
        </div>

        <span>
            © <?= date('Y') ?> · Dibangun untuk pelayanan jemaat
        </span>
    </div>
</footer>

<script src="assets/js/ai-chat.js" defer></script>`r`n</body>`r`n</html>

