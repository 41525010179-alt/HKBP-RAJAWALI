
<?php
require __DIR__ . '/config.php';

$wartas = $pdo->query(
    'SELECT * FROM warta_jemaat ORDER BY issue_date DESC, id DESC'
)->fetchAll();

function tanggalWarta($date) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus', 'September',
        'Oktober', 'November', 'Desember'
    ];

    $timestamp = strtotime($date);

    return date('j', $timestamp) . ' ' .
        $bulan[(int)date('n', $timestamp)] . ' ' .
        date('Y', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Warta Jemaat | HKBP Rajawali Pademangan</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f7f6f0;
            color: #173d32;
            font-family: Arial, sans-serif;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            padding: 14px clamp(16px, 5vw, 60px);
            background: white;
            border-bottom: 1px solid #e5e7df;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #173d32;
            text-decoration: none;
        }

        .brand-mark { width: 46px; height: 46px; flex-shrink: 0; }
        .brand-mark img { width: 100%; height: 100%; object-fit: contain; }
        .brand strong, .brand small { display: block; }
        .brand strong { font-size: 14px; }
        .brand small { margin-top: 5px; color: #758078; font-size: 12px; }

        nav { display: flex; flex-wrap: wrap; gap: 20px; }
        nav a { color: #173d32; text-decoration: none; font-size: 13px; font-weight: 700; }

        .container {
            width: min(1000px, calc(100% - 32px));
            margin: 42px auto 70px;
        }

        .eyebrow {
            color: #b58b42;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        h1 {
            margin: 12px 0;
            font-size: clamp(32px, 5vw, 46px);
        }

        .intro { color: #758078; line-height: 1.8; }

        .warta-list { display: flex; flex-direction: column; gap: 28px; margin-top: 32px; }

        .warta-card {
            width: 100%;
            padding: clamp(24px, 5vw, 60px);
            border: 1px solid #e1e5dc;
            border-radius: 16px;
            background: white;
            box-shadow: 0 8px 30px rgba(23, 61, 50, .04);
        }

        .warta-card h2 {
            margin: 0 0 14px;
            text-align: center;
            font-size: clamp(24px, 4vw, 35px);
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .warta-date {
            margin-bottom: 30px;
            padding-bottom: 22px;
            border-bottom: 1px solid #e5e7df;
            color: #9b793e;
            text-align: center;
            font-size: 13px;
        }

        .warta-description {
            color: #263d34;
            font-size: 16px;
            line-height: 2;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .warta-pdf {
            margin-top: 36px;
            padding-top: 24px;
            border-top: 1px solid #e5e7df;
        }

        .warta-pdf h3 { margin: 0 0 18px; font-size: 18px; }

        .warta-pdf iframe {
            display: block;
            width: 100%;
            height: min(85vh, 900px);
            min-height: 500px;
            border: 1px solid #e1e5dc;
            border-radius: 12px;
            background: #f4f4f4;
        }

        .empty {
            padding: 50px 24px;
            border: 1px solid #e1e5dc;
            border-radius: 16px;
            background: white;
            text-align: center;
        }

        .empty h2 { margin-top: 0; }
        .empty p { color: #758078; line-height: 1.8; }

        footer {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 24px clamp(16px, 5vw, 60px);
            background: white;
            border-top: 1px solid #e1e5dc;
            color: #758078;
            font-size: 12px;
        }

        @media (max-width: 560px) {
            .topbar { align-items: flex-start; flex-direction: column; }
            .container { margin-top: 28px; }
            .warta-card { padding: 24px 18px; }
            .warta-description { font-size: 15px; line-height: 1.9; }
            .warta-pdf iframe { height: 65vh; min-height: 380px; }
        }
    </style>
</head>
<body>

<header class="topbar">
    <a class="brand" href="index.php">
        <span class="brand-mark">
            <img src="assets/logo.png" alt="Logo HKBP">
        </span>
        <span>
            <strong>HKBP RAJAWALI PADEMANGAN</strong>

        </span>
    </a>

    <nav aria-label="Navigasi utama">
        <a href="index.php">Beranda</a>
        <a href="index.php#jadwal">Jadwal Ibadah</a>
        <a href="artikel.php">Artikel</a>
        <a href="tentang.php">Tentang Kami</a>
    </nav>
</header>

<main class="container">
    <span class="eyebrow">INFORMASI JEMAAT</span>
    <h1>Warta Jemaat</h1>
    <p class="intro">
        Informasi, pengumuman, dan warta mingguan
        HKBP Rajawali Pademangan.
    </p>

    <?php if (!$wartas): ?>
        <section class="empty">
            <h2>Belum ada warta jemaat</h2>
            <p>Warta yang diterbitkan gereja akan muncul di halaman ini.</p>
        </section>
    <?php else: ?>
        <div class="warta-list">
            <?php foreach ($wartas as $w): ?>
                <article class="warta-card">
                    <h2><?= e($w['title']) ?></h2>

                    <div class="warta-date">
                        <?= e(tanggalWarta($w['issue_date'])) ?>
                    </div>

                    <div class="warta-description"><?= e($w['description'] ?? '') ?></div>

                    <?php if (!empty($w['pdf_file'])): ?>
                        <section class="warta-pdf">
                            <h3>Lampiran Warta Jemaat</h3>

                            <iframe
                                src="uploads/warta/<?= rawurlencode(basename($w['pdf_file'])) ?>#toolbar=0"
                                title="Lampiran PDF: <?= e($w['title']) ?>"
                                loading="lazy"
                            ></iframe>
                        </section>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<footer>
    <span>HKBP RAJAWALI PADEMANGAN</span>
    <span>© <?= date('Y') ?> · Warta Jemaat</span>
</footer>

