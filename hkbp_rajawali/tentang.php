
<?php
require __DIR__ . '/config.php';

// Ambil informasi Tentang Kami
$about = $pdo->query(
    'SELECT * FROM about_content WHERE id = 1'
)->fetch(PDO::FETCH_ASSOC);

// Ambil struktur fungsional
$functions = $pdo->query(
    'SELECT * FROM functional_structure ORDER BY sort_order, id'
)->fetchAll(PDO::FETCH_ASSOC);

// Ambil unit pelayanan
$units = $pdo->query(
    "SELECT * FROM ministry_units
     ORDER BY FIELD(ministry, 'Koinonia', 'Marturia', 'Diakonia'),
     sort_order, id"
)->fetchAll(PDO::FETCH_ASSOC);

// Kelompokkan unit pelayanan
$groupedUnits = [
    'Koinonia' => [],
    'Marturia' => [],
    'Diakonia' => []
];

foreach ($units as $unit) {
    if (isset($groupedUnits[$unit['ministry']])) {
        $groupedUnits[$unit['ministry']][] = $unit;
    }
}

$judul = $about['title'] ?? 'HKBP Rajawali Pademangan';
$deskripsi = $about['description']
    ?? 'Tempat beribadah, bertumbuh dalam iman, bersekutu, dan melayani.';

function tentang_h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tentang Kami - HKBP Rajawali Pademangan</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="assets/css/ai-chat.css">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Newsreader:wght@400;500&display=swap" rel="stylesheet">

<style>
:root {
    --red: #a21f24;
    --red-dark: #781619;
    --gold: #d8b34f;
    --cream: #faf8f4;
    --white: #ffffff;
    --ink: #211b19;
    --muted: #76665e;
    --line: #e7ddd2;
    --sans: 'Bricolage Grotesque', sans-serif;
    --serif: 'Newsreader', Georgia, serif;
}

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
    scroll-padding-top: 20px;
}

body {
    margin: 0;
    background: var(--cream);
    color: var(--ink);
    font: 17px/1.7 var(--serif);
}

h1, h2, h3, nav, button {
    font-family: var(--sans);
}

a {
    color: inherit;
    text-decoration: none;
}

.container {
    width: 100%;
    max-width: 1120px;
    margin: 0 auto;
    padding: 0 24px;
}

/* HEADER */
header {
    background: #fff;
    border-bottom: 1px solid var(--line);
}

.header-inner {
    min-height: 82px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    font: 800 15px/1.3 var(--sans);
}

.brand img {
    width: 48px;
    height: 48px;
    object-fit: contain;
}

.brand small {
    display: block;
    margin-top: 4px;
    color: var(--muted);
    font-size: 12px;
    font-weight: 500;
}

nav {
    display: flex;
    align-items: center;
    gap: 5px;
    flex-wrap: wrap;
}

nav a {
    padding: 9px 12px;
    border-radius: 5px;
    color: #594c46;
    font-size: 14px;
    font-weight: 700;
}

nav a:hover,
nav a.active {
    background: var(--red);
    color: #fff;
}

/* HERO */
.hero {
    background: var(--red);
    color: white;
    padding: 64px 0 54px;
}

.eyebrow {
    color: #e6c66c;
    font: 800 12px var(--sans);
    letter-spacing: 2.5px;
    text-transform: uppercase;
}

.hero h1 {
    max-width: 850px;
    margin: 12px 0;
    font-size: clamp(36px, 6vw, 62px);
    line-height: 1.08;
    letter-spacing: -1.5px;
    overflow-wrap: anywhere;
}

.hero p {
    max-width: 750px;
    margin: 16px 0 0;
    font-size: 19px;
    white-space: pre-line;
}

.ulos {
    height: 12px;
    background: repeating-linear-gradient(
        45deg,
        var(--red-dark) 0 8px,
        var(--gold) 8px 12px,
        #fff 12px 16px,
        var(--red) 16px 24px
    );
}

/* KONTEN */
main {
    padding-top: 48px;
    padding-bottom: 72px;
}

.section {
    margin-bottom: 60px;
}

.section-heading {
    margin-bottom: 25px;
}

.section-heading .eyebrow {
    color: #a97819;
}

.section-heading h2 {
    margin: 8px 0;
    font-size: clamp(28px, 4vw, 40px);
    line-height: 1.2;
}

.section-heading p {
    margin: 0;
    color: var(--muted);
}

.intro {
    background: white;
    border: 1px solid var(--line);
    padding: 28px;
}

.intro h2 {
    margin-top: 0;
    color: var(--red);
}

.intro p {
    white-space: pre-line;
}

.empty {
    background: #fff;
    border: 1px dashed #d9c9ba;
    padding: 24px;
    color: var(--muted);
}

/* STRUKTUR FUNGSIONAL */

/* STRUKTUR FUNGSIONAL */
.structure {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
    width: 100%;
    align-items: stretch;
}

.person {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 0;
    padding: 28px 20px;
    background: #ffffff;
    border: 1px solid #e7ddd2;
    border-radius: 10px;
    text-align: center;
    overflow-wrap: anywhere;
}

.person-photo,
.person-photo-placeholder {
    width: 130px;
    height: 155px;
    flex: 0 0 auto;
    margin: 0 auto 18px;
    display: block;
    border-radius: 9px;
    border: 1px solid #e7ddd2;
    background: #f8e9e4;
}

.person-photo {
    object-fit: cover;
    object-position: center top;
}

.person-photo-placeholder {
    display: grid;
    place-items: center;
    color: #a21f24;
    font: 800 30px var(--sans);
}

.person .position {
    margin-bottom: 8px;
    color: #a97819;
    font: 800 12px/1.5 var(--sans);
    letter-spacing: 1px;
    text-transform: uppercase;
}

.person h3 {
    margin: 0;
    color: #a21f24;
    font: 700 20px/1.4 var(--sans);
}

.person p {
    margin: 10px 0 0;
    color: #76665e;
    font: 16px/1.6 var(--serif);
}

@media (max-width: 800px) {
    .structure {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
}

@media (max-width: 520px) {
    .structure {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .person {
        padding: 24px 18px;
    }

    .person-photo,
    .person-photo-placeholder {
        width: 120px;
        height: 145px;
    }
}


.

/* POHON PELAYANAN */
.tree-section {
    margin-top: 70px;
}

.tree-chart {
    padding: 28px 0;
}

.tree-root {
    position: relative;
    width: min(100%, 460px);
    margin: 0 auto;
    padding: 22px;
    border: 3px solid var(--gold);
    border-radius: 8px;
    background: var(--red);
    color: #fff;
    text-align: center;
    font: 800 20px/1.4 var(--sans);
    overflow-wrap: anywhere;
}

.tree-root small {
    display: block;
    margin-top: 6px;
    color: #f7df9b;
    font: 500 13px/1.5 var(--sans);
}

.tree-trunk {
    width: 3px;
    height: 38px;
    margin: 0 auto;
    background: var(--gold);
}

.tree-branches {
    position: relative;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.tree-branches::before {
    content: "";
    position: absolute;
    top: 0;
    left: 16.66%;
    right: 16.66%;
    height: 3px;
    background: var(--gold);
}

.tree-branch {
    position: relative;
    min-width: 0;
    padding-top: 28px;
}

.tree-branch::before {
    content: "";
    position: absolute;
    top: 0;
    left: 50%;
    width: 3px;
    height: 28px;
    background: var(--gold);
    transform: translateX(-50%);
}

.tree-main {
    min-height: 130px;
    padding: 22px 12px;
    background: #fff;
    border: 1px solid var(--line);
    border-top: 5px solid var(--red);
    border-radius: 7px;
    text-align: center;
}

.tree-number {
    display: block;
    margin-bottom: 8px;
    color: #a97819;
    font: 800 11px var(--sans);
    letter-spacing: 1.5px;
}

.tree-main h3 {
    margin: 0 0 8px;
    color: var(--red);
    font-size: 23px;
}

.tree-main p {
    margin: 0;
    color: var(--muted);
    font-size: 15px;
}

.tree-subtrunk {
    width: 3px;
    height: 24px;
    margin: 0 auto;
    background: var(--gold);
}

.tree-children {
    display: grid;
    gap: 10px;
}

.tree-child {
    min-width: 0;
    padding: 14px;
    background: #fff;
    border: 1px solid var(--line);
    border-left: 4px solid var(--gold);
    border-radius: 5px;
    overflow-wrap: anywhere;
}

.tree-child strong {
    display: block;
    color: var(--ink);
    font: 700 15px/1.5 var(--sans);
}

.tree-child span {
    display: block;
    margin-top: 4px;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.5;
    white-space: pre-line;
}

.tree-note {
    margin-top: 24px;
    padding: 18px 20px;
    background: #f5eddf;
    border-left: 4px solid var(--gold);
    color: #63513d;
    font-size: 14px;
}

/* FOOTER */
footer {
    background: #fff;
    border-top: 1px solid var(--line);
}

.footer-inner {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    padding-top: 30px;
    padding-bottom: 30px;
    color: var(--muted);
    font: 13px/1.8 var(--sans);
}

.footer-inner strong {
    color: var(--ink);
    font-size: 15px;
}

/* RESPONSIVE */
@media (max-width: 800px) {
    .container {
        padding-left: 18px;
        padding-right: 18px;
    }

    .structure {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .tree-branches {
        grid-template-columns: 1fr;
        gap: 22px;
    }

    .tree-branches::before {
        display: none;
    }

    .tree-branch {
        padding-top: 24px;
    }

    .tree-branch::before {
        height: 24px;
    }

    .tree-main {
        min-height: auto;
    }

    .hero {
        padding: 44px 0;
    }
}

@media (max-width: 500px) {
    .header-inner {
        padding-top: 12px;
        padding-bottom: 12px;
    }

    nav a {
        padding: 8px;
        font-size: 12px;
    }

    .structure {
        grid-template-columns: 1fr;
    }

    .intro {
        padding: 20px;
    }

    .tree-root {
        padding: 18px 12px;
        font-size: 17px;
    }
}
/* NILAI DAN PERSEKUTUAN: DALIHAN NA TOLU */
.dnt-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.dnt-card {
    padding: 24px;
    border: 1px solid var(--line);
    background: #ffffff;
    border-radius: 10px;
}

.dnt-card b {
    display: block;
    margin-bottom: 8px;
    color: var(--red);
    font: 700 18px var(--sans);
}

.dnt-card span {
    color: var(--muted);
    font-size: 15px;
    line-height: 1.6;
}

@media (max-width: 768px) {
    .dnt-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<header>
    <div class="container header-inner">
        <a class="brand" href="index.php">
            <img src="assets/logo.png" alt="Logo HKBP">
            <span>
                HKBP RAJAWALI PADEMANGAN

            </span>
        </a>

        <nav aria-label="Navigasi utama">
            <a href="index.php#jadwal">Jadwal Ibadah</a>
            <a href="warta.php">Warta Jemaat</a>
            <a href="artikel.php">Artikel</a>
            <a href="tentang.php" class="active">Tentang Kami</a>
            <a href="admin/login.php">Admin</a>
        </nav>
    </div>
</header>

<section class="hero">
    <div class="container">
        <div class="eyebrow">Tentang Gereja Kami</div>
        <h1><?= tentang_h($judul) ?></h1>
        <p><?= tentang_h($deskripsi) ?></p>
    </div>
</section>

<div class="ulos"></div>

<main class="container">

    <!-- STRUKTUR FUNGSIONAL -->
    <section class="section" id="struktur">
        <div class="section-heading">
            <div class="eyebrow">Organisasi Gereja</div>
            <h2>Struktur Fungsional</h2>
            <p>
                Pengurus dan pelayan yang menjalankan tugas pelayanan
                di HKBP Rajawali Pademangan.
            </p>
        </div>

        <?php if (empty($functions)): ?>
            <div class="empty">
                Belum ada data struktur fungsional.
                Silakan tambahkan melalui halaman admin.
            </div>
        <?php else: ?>
            <div class="structure">
                <?php foreach ($functions as $i => $person): ?>
                    <article class="person">
                      
<?php if (!empty($person['photo'])): ?>
    <img
        class="person-photo"
        src="uploads/pengurus/<?= rawurlencode(basename($person['photo'])) ?>"
        alt="<?= tentang_h($person['person_name']) ?>"
        loading="lazy"
    >
<?php else: ?>
    <div class="person-photo-placeholder">
        <?= $i + 1 ?>
    </div>
<?php endif; ?>
                        <div class="position">
                            <?= tentang_h($person['position_name']) ?>
                        </div>

                        <h3><?= tentang_h($person['person_name']) ?></h3>

                        <?php if (trim($person['description'] ?? '') !== ''): ?>
                            <p><?= tentang_h($person['description']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- POHON PELAYANAN -->
    <section class="section tree-section" id="pohon-pelayanan">
        <div class="section-heading">
            <div class="eyebrow">Tri Tugas Panggilan Gereja</div>
            <h2>Pohon Pelayanan Gereja</h2>
            <p>
                Tiga bidang pelayanan gereja: persekutuan, kesaksian,
                dan pelayanan kasih.
            </p>
        </div>

        <div class="tree-chart">

            <div class="tree-root">
                HKBP Rajawali Pademangan
                <small>Pelayanan dan Pertumbuhan Jemaat</small>
            </div>

            <div class="tree-trunk"></div>

            <div class="tree-branches">

                <!-- KOINONIA -->
                <div class="tree-branch">
                    <div class="tree-main">
                        <span class="tree-number">BIDANG 01</span>
                        <h3>Koinonia</h3>
                        <p>Persekutuan</p>
                    </div>

                    <div class="tree-subtrunk"></div>

                    <div class="tree-children">
                        <?php if (empty($groupedUnits['Koinonia'])): ?>
                            <div class="empty">
                                Belum ada unit Koinonia.
                            </div>
                        <?php else: ?>
                            <?php foreach ($groupedUnits['Koinonia'] as $unit): ?>
                                <div class="tree-child">
                                    <strong><?= tentang_h($unit['unit_name']) ?></strong>

                                    <?php if (trim($unit['description'] ?? '') !== ''): ?>
                                        <span><?= tentang_h($unit['description']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- MARTURIA -->
                <div class="tree-branch">
                    <div class="tree-main">
                        <span class="tree-number">BIDANG 02</span>
                        <h3>Marturia</h3>
                        <p>Kesaksian</p>
                    </div>

                    <div class="tree-subtrunk"></div>

                    <div class="tree-children">
                        <?php if (empty($groupedUnits['Marturia'])): ?>
                            <div class="empty">
                                Belum ada unit Marturia.
                            </div>
                        <?php else: ?>
                            <?php foreach ($groupedUnits['Marturia'] as $unit): ?>
                                <div class="tree-child">
                                    <strong><?= tentang_h($unit['unit_name']) ?></strong>

                                    <?php if (trim($unit['description'] ?? '') !== ''): ?>
                                        <span><?= tentang_h($unit['description']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- DIAKONIA -->
                <div class="tree-branch">
                    <div class="tree-main">
                        <span class="tree-number">BIDANG 03</span>
                        <h3>Diakonia</h3>
                        <p>Pelayanan Kasih</p>
                    </div>

                    <div class="tree-subtrunk"></div>

                    <div class="tree-children">
                        <?php if (empty($groupedUnits['Diakonia'])): ?>
                            <div class="empty">
                                Belum ada unit Diakonia.
                            </div>
                        <?php else: ?>
                            <?php foreach ($groupedUnits['Diakonia'] as $unit): ?>
                                <div class="tree-child">
                                    <strong><?= tentang_h($unit['unit_name']) ?></strong>

                                    <?php if (trim($unit['description'] ?? '') !== ''): ?>
                                        <span><?= tentang_h($unit['description']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>

        <div class="tree-note">
            <strong>Tri Tugas Panggilan Gereja:</strong>
            Koinonia berarti persekutuan, Marturia berarti kesaksian,
            dan Diakonia berarti pelayanan kasih. Unit yang ditampilkan
            mengikuti data yang dikelola oleh admin.
        </div>
    </section>

    <!-- NILAI DAN PERSEKUTUAN: DALIHAN NA TOLU -->
    <section class="section" id="dalihan-na-tolu">
        <div class="section-heading">
            <div class="eyebrow">Nilai dan Persekutuan</div>
            <h2>Dalihan Na Tolu</h2>
            <p>
                Falsafah hidup Batak tentang hormat, kasih, dan saling menjaga yang selaras dengan kehidupan berjemaat.
            </p>
        </div>

        <div class="dnt-grid">
            <div class="dnt-card">
                <b>Somba marhula-hula</b>
                <span>
                    Menghormati pihak hula-hula dan menjaga hubungan kekeluargaan.
                </span>
            </div>

            <div class="dnt-card">
                <b>Elek marboru</b>
                <span>
                    Mengasihi dan memperlakukan pihak boru dengan kelembutan.
                </span>
            </div>

            <div class="dnt-card">
                <b>Manat mardongan tubu</b>
                <span>
                    Bersikap hati-hati, saling menghargai, dan menjaga sesama saudara.
                </span>
            </div>
        </div>
    </section>

</main>

<footer>
    <div class="container footer-inner">
        <div>
            <strong>HKBP RAJAWALI PADEMANGAN</strong><br>
            Jakarta Utara · Tuhan memberkati
        </div>
        <div>
            &copy; <?= date('Y') ?> · Pelayanan Jemaat
        </div>
    </div>
</footer>

<script src="assets/js/ai-chat.js" defer></script>
</body>
</html>

