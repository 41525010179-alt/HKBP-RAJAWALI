
<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/includes/visitor_tracker.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(404);
    exit('Tata ibadah tidak ditemukan.');
}

// Ambil jadwal ibadah dari database
$st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
$st->execute([$id]);
$service = $st->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    http_response_code(404);
    exit('Tata ibadah tidak ditemukan.');
}

// Catat pengunjung halaman
track_page_view($pdo, 'ibadah:' . (int) $service['id']);

// Ambil susunan tata ibadah
$st = $pdo->prepare(
    'SELECT * FROM liturgy_items
     WHERE service_id = ?
     ORDER BY sort_order, id'
);
$st->execute([$service['id']]);
$items = $st->fetchAll(PDO::FETCH_ASSOC);

// Siapkan data untuk desain HTML
$bagian = [];

foreach ($items as $item) {
    $isi = [];

    if (!empty($item['song_title'])) {
        $isi[] = [
            'peran' => 'Nyanyian',
            'teks' => $item['song_title']
                . (!empty($item['song_number'])
                    ? ' (' . $item['song_number'] . ')'
                    : '')
        ];
    }

    if (!empty($item['bible_reference'])) {
        $isi[] = [
            'peran' => 'Bacaan Alkitab',
            'teks' => $item['bible_reference']
        ];
    }

    if (!empty($item['content'])) {
        $isi[] = [
            'peran' => 'Isi',
            'teks' => $item['content']
        ];
    }

    if (!empty($item['response_text'])) {
        $isi[] = [
            'peran' => 'Respons Jemaat',
            'teks' => $item['response_text']
        ];
    }

    $bagian[] = [
        'judul' => $item['section_title'] ?: 'Bagian Ibadah',
        'tipe' => !empty($item['song_title']) ? 'Nyanyian' : 'Liturgi',
        'isi' => $isi
    ];
}

$judul = $service['title'] ?? 'Tata Ibadah';

$tanggal = !empty($service['service_date'])
    ? date('d F Y', strtotime($service['service_date']))
    : '';

$waktu = trim(
    ($service['service_time'] ?? '') .
    (!empty($service['start_time'])
        ? ' · ' . substr($service['start_time'], 0, 5) . ' WIB'
        : '')
);

$infoWaktu = trim(
    ($tanggal ? $tanggal : '') .
    ($tanggal && $waktu ? ' · ' : '') .
    ($waktu ? $waktu : '')
);

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($judul) ?> - HKBP Rajawali Pademangan</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700;800&family=Newsreader:ital,wght@0,400;0,500;1,400&display=swap" rel="stylesheet">

<style>
:root {
    --navy: #12306b;
    --navy-d: #0c2250;
    --blue: #2b5fb8;
    --gold: #c8a24a;
    --bg: #f8faff;
    --card: #ffffff;
    --soft: #eaf0fb;
    --line: #dce4f1;
    --ink: #101a33;
    --mute: #586380;
    --cue-bg: #fdf3d6;
    --cue-ink: #6b4e00;
    --fs: 19px;
    --sans: 'Bricolage Grotesque', system-ui, sans-serif;
    --serif: 'Newsreader', Georgia, serif;
}

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
    scroll-padding-top: 16px;
}

body {
    margin: 0;
    background: var(--bg);
    color: var(--ink);
    font: 17px/1.65 var(--serif);
}

h1, h2, h3, button, nav, .sans {
    font-family: var(--sans);
}

a {
    color: inherit;
    text-decoration: none;
}

:focus-visible {
    outline: 3px solid var(--gold);
    outline-offset: 3px;
}

.w {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 24px;
}

/* Header */
.hd {
    background: var(--card);
    border-bottom: 1px solid var(--line);
}

.hd .w {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 76px;
    flex-wrap: wrap;
}

.br {
    display: flex;
    align-items: center;
    gap: 12px;
    font: 700 15px/1.2 var(--sans);
}

.br img {
    width: 44px;
    height: 44px;
    object-fit: contain;
}

.br small {
    display: block;
    margin-top: 5px;
    font-weight: 500;
    color: var(--mute);
    font-size: 12px;
}

.menu {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.menu a {
    padding: 10px 16px;
    border-radius: 999px;
    font: 600 14px var(--sans);
    color: var(--mute);
}

.menu a[aria-current="page"] {
    background: var(--navy-d);
    color: #fff;
}

/* Banner */
.ban {
    background: var(--navy-d);
    color: #f6f8fc;
}

.ban .w {
    padding-top: 48px;
    padding-bottom: 38px;
}

.ban h1 {
    margin: 0 0 12px;
    font-size: clamp(32px, 6vw, 54px);
    line-height: 1.1;
    letter-spacing: -.03em;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.ban p {
    margin: 0;
    font-size: 18px;
    opacity: .9;
}

.ulos {
    display: block;
    width: 100%;
    height: 14px;
}

/* Toolbar */
.sec {
    padding-top: 36px;
    padding-bottom: 16px;
}

.tb {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.tb button {
    min-height: 44px;
    border-radius: 6px;
    border: 1px solid var(--line);
    background: var(--card);
    color: var(--navy);
    font: 600 14px var(--sans);
    padding: 0 16px;
    cursor: pointer;
}

.tb button:hover {
    border-color: var(--blue);
}

/* Main layout */
.lit {
    display: grid;
    grid-template-columns: 260px minmax(0, 1fr);
    gap: 32px;
    align-items: start;
}

.toc {
    position: sticky;
    top: 16px;
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 6px;
    padding: 16px;
    max-height: calc(100vh - 32px);
    overflow: auto;
}

.toc h3 {
    margin: 0 0 8px 10px;
    font-size: 15px;
    color: var(--mute);
}

.toc ol {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    gap: 2px;
}

.toc a {
    display: flex;
    gap: 10px;
    padding: 10px;
    border-radius: 6px;
    font: 600 14px var(--sans);
    color: var(--mute);
}

.toc a i {
    font-style: normal;
    color: var(--blue);
    min-width: 20px;
}

.toc a.on {
    background: var(--navy-d);
    color: #fff;
}

.toc a.on i {
    color: var(--gold);
}

/* Cards */
details.blk {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 6px;
    margin-bottom: 16px;
    scroll-margin-top: 16px;
}

details.blk > summary {
    list-style: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 24px;
    min-height: 72px;
}

details.blk > summary::-webkit-details-marker {
    display: none;
}



.nb {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: var(--navy-d);
    color: #fff;
    display: grid;
    place-items: center;
    font: 700 15px var(--sans);
    flex: none;
}

summary h2 {
    margin: 0;
    flex: 1;
    min-width: 0;
    font-size: 21px;
    letter-spacing: -.01em;
    overflow-wrap: anywhere;
}

.ty {
    font: 700 12px var(--sans);
    color: var(--blue);
    background: var(--soft);
    border-radius: 999px;
    padding: 5px 12px;
    white-space: nowrap;
}

.body {
    padding: 4px 24px 26px;
}

.body-item {
    margin-bottom: 20px;
}

.body-item:last-child {
    margin-bottom: 0;
}

.lb {
    display: block;
    font: 700 12px var(--sans);
    color: var(--blue);
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.pm, .jm {
    margin: 0 0 12px;
    font-size: var(--fs);
    line-height: 1.75;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

.jm {
    padding: 12px 16px;
    background: var(--soft);
    color: var(--navy);
    border-radius: 6px;
}

.empty {
    background: var(--card);
    border: 1px solid var(--line);
    padding: 24px;
    border-radius: 6px;
}

.nx {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-top: 8px;
}

.nx button {
    min-height: 44px;
    padding: 0 22px;
    background: none;
    border: 1.5px solid var(--navy);
    border-radius: 6px;
    color: var(--navy);
    font: 700 15px var(--sans);
    cursor: pointer;
}

.nx button:hover {
    background: var(--navy-d);
    color: #fff;
}

/* Footer */
.ft {
    background: var(--navy-d);
    color: #dbe6fa;
    margin-top: 64px;
}

.ft .w {
    display: flex;
    justify-content: space-between;
    gap: 24px;
    flex-wrap: wrap;
    padding-top: 32px;
    padding-bottom: 32px;
    font-size: 15px;
}

.ft b {
    font: 700 18px var(--sans);
    color: #fff;
}

@media (max-width: 860px) {
    .lit {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .toc {
        position: static;
        max-height: none;
        padding: 8px;
    }

    .toc h3 {
        display: none;
    }

    .toc ol {
        display: flex;
        overflow-x: auto;
        gap: 6px;
    }

    .toc a {
        white-space: nowrap;
    }

    .w {
        padding: 0 16px;
    }

    details.blk > summary {
        padding: 14px 16px;
        gap: 10px;
    }

    .body {
        padding: 4px 16px 20px;
    }

    .ty {
        font-size: 11px;
        padding: 5px 8px;
    }
}

@media (max-width: 480px) {
    .hd .w {
        padding-top: 12px;
        padding-bottom: 12px;
    }

    .menu a {
        padding: 8px 10px;
        font-size: 12px;
    }

    .ban .w {
        padding-top: 34px;
        padding-bottom: 30px;
    }

    .ban h1 {
        font-size: 34px;
    }

    summary h2 {
        font-size: 17px;
    }

    .nx button {
        padding: 0 12px;
        font-size: 13px;
    }
}

@media print {
    body {
        background: #fff;
        color: #111;
    }

    .no-print,
    .hd,
    .tb,
    .toc,
    .nx,
    .ft,
    .ulos {
        display: none !important;
    }

    .ban {
        background: #fff;
        color: #111;
        border-bottom: 2px solid #12306b;
    }

    .ban .w {
        padding: 10px 0 20px;
    }

    .ban h1 {
        font-size: 25px;
    }

    .w {
        max-width: none;
        padding: 0;
    }

    .sec {
        padding-top: 16px;
    }

    .lit {
        display: block;
    }

    details.blk {
        break-inside: avoid;
        border: 1px solid #ddd;
        margin-bottom: 12px;
    }

    details.blk:not([open]) > .body {
        display: block !important;
    }

    details.blk > summary::after {
        display: none;
    }

    .body {
        padding-bottom: 16px;
    }

    .lb {
        color: #12306b;
    }

    .jm {
        background: #f3f5f8;
        color: #111;
    }
}

@media (prefers-reduced-motion: reduce) {
    * {
        transition: none !important;
        scroll-behavior: auto !important;
    }
}
/* Semua bagian tata ibadah tampil terbuka */
details.blk > summary {
    cursor: default;
}

details.blk > summary::after {
    display: none;
}

details.blk > .body {
    display: block !important;
}
</style>
</head>

<body>

<header class="hd no-print">
    <div class="w">
        <a class="br" href="index.php">
            <img src="assets/logo.png" alt="Logo HKBP">
            <span>
                HKBP Rajawali
                <small>Pademangan</small>
            </span>
        </a>

        <nav class="menu" aria-label="Menu utama">
            <a href="index.php">Beranda</a>
            <a href="warta.php">Warta Jemaat</a>
            <a href="artikel.php">Artikel</a>
            <a href="tentang.php">Tentang Kami</a>
            <a href="ibadah.php?id=<?= (int) $service['id'] ?>" aria-current="page">Tata Ibadah</a>
        </nav>
    </div>
</header>

<section class="ban">
    <div class="w">
        <h1 id="judul"><?= e($judul) ?></h1>
        <p id="waktu"><?= e($infoWaktu ?: 'HKBP Rajawali Pademangan') ?></p>
    </div>

    <svg class="ulos" viewBox="0 0 32 14" preserveAspectRatio="none" aria-hidden="true">
        <defs>
            <pattern id="motif-ulos" width="32" height="14" patternUnits="userSpaceOnUse">
                <rect width="32" height="14" fill="#0c2250"/>
                <path d="M0 7L8 0L16 7L8 14Z" fill="#2b5fb8"/>
                <path d="M16 7L24 0L32 7L24 14Z" fill="#f6f8fc"/>
                <path d="M20 7L24 3L28 7L24 11Z" fill="#c8a24a"/>
            </pattern>
        </defs>
        <rect width="32" height="14" fill="url(#motif-ulos)"/>
    </svg>
</section>

<main class="w sec">
    <div class="tb no-print" role="toolbar" aria-label="Alat baca">
        <button id="kecil" type="button" aria-label="Perkecil huruf">A−</button>
        <button id="besar" type="button" aria-label="Perbesar huruf">A+</button>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <?php if (empty($items)): ?>
        <div class="empty">
            <strong>Susunan tata ibadah belum tersedia.</strong>
            <p>Silakan tambahkan bagian tata ibadah melalui halaman admin.</p>
        </div>
    <?php else: ?>
        <div class="lit">
            <nav class="toc no-print" aria-label="Urutan ibadah">
                <h3>Urutan ibadah</h3>
                <ol id="toc"></ol>
            </nav>

            <div>
                <div id="list"></div>

                <div class="nx no-print">
                    <button id="prev" type="button">Sebelumnya</button>
                    <button id="next" type="button">Berikutnya</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<footer class="ft">
    <div class="w">
        <div>
            <b>HKBP Rajawali Pademangan</b><br>
            Tuhan memberkati.
        </div>

        <div>
            Tata Ibadah<br>
            <?= e($infoWaktu ?: 'Ibadah Minggu') ?>
        </div>

        <div>
            <b>Mauliate.</b><br>
            Horas, Tuhan memberkati.
        </div>
    </div>
</footer>

<script>
const IBADAH = <?= json_encode(
    [
        'judul' => $judul,
        'waktu' => $infoWaktu,
        'bagian' => $bagian
    ],
    JSON_UNESCAPED_UNICODE
    | JSON_HEX_TAG
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
    | JSON_HEX_AMP
) ?>;

(function () {
    const $ = id => document.getElementById(id);
    const list = $('list');
    const toc = $('toc');

    if (!list || !toc || !IBADAH.bagian.length) return;

    const cards = [];
    const tocLinks = [];
    let current = 0;

    function el(tag, cls, text) {
        const node = document.createElement(tag);

        if (cls) node.className = cls;
        if (text !== undefined && text !== null) {
            node.textContent = text;
        }

        return node;
    }

    function go(index) {
        index = Math.max(0, Math.min(cards.length - 1, index));

        cards[index].open = true;
        setCurrent(index);

        cards[index].scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    function setCurrent(index) {
        current = index;

        tocLinks.forEach((link, i) => {
            link.classList.toggle('on', i === index);
            link.setAttribute('aria-current', i === index ? 'location' : 'false');
        });
    }

    IBADAH.bagian.forEach((bagian, index) => {
        const nomor = index + 1;
        const card = el('details', 'blk');
        card.id = 'bagian-' + nomor;

            card.open = true;
        const summary = el('summary');
        summary.appendChild(el('span', 'nb', String(nomor)));
        summary.appendChild(el('h2', '', bagian.judul));
        summary.appendChild(el('span', 'ty', bagian.tipe));

        card.appendChild(summary);

        const body = el('div', 'body');

        
(bagian.isi || []).forEach(item => {
    if (!item.teks || !item.teks.trim()) {
        return;
    }

    const wrapper = el('div', 'body-item');

    wrapper.appendChild(
        el('span', 'lb', item.peran || 'Isi')
    );

    const kelas = item.peran === 'Respons Jemaat'
        ? 'jm'
        : 'pm';

    wrapper.appendChild(
        el('p', kelas, item.teks)
    );

    body.appendChild(wrapper);
});


        card.appendChild(body);
        list.appendChild(card);
        cards.push(card);

        const li = el('li');
        const link = el('a');

        link.href = '#bagian-' + nomor;
        link.appendChild(el('i', '', String(nomor)));
        link.appendChild(document.createTextNode(bagian.judul));

        link.addEventListener('click', event => {
            event.preventDefault();
            go(index);
        });

        li.appendChild(link);
        toc.appendChild(li);
        tocLinks.push(link);

        card.addEventListener('toggle', () => {
            if (card.open) setCurrent(index);
        });
    });

    $('prev').addEventListener('click', () => go(current - 1));
    $('next').addEventListener('click', () => go(current + 1));

    setCurrent(0);

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const index = cards.indexOf(entry.target);
                    if (index !== -1) setCurrent(index);
                }
            });
        }, {
            rootMargin: '-20% 0px -65% 0px'
        });

        cards.forEach(card => observer.observe(card));
    }

    // Pengaturan ukuran huruf
    const sizes = [17, 19, 21, 24, 28];
    let sizeIndex = 1;

    try {
        const saved = parseInt(localStorage.getItem('ibadah-fs'), 10);

        if (saved >= 0 && saved < sizes.length) {
            sizeIndex = saved;
        }
    } catch (error) {}

    function applySize() {
        document.documentElement.style.setProperty('--fs', sizes[sizeIndex] + 'px');

        try {
            localStorage.setItem('ibadah-fs', sizeIndex);
        } catch (error) {}
    }

    $('kecil').addEventListener('click', () => {
        sizeIndex = Math.max(0, sizeIndex - 1);
        applySize();
    });

    $('besar').addEventListener('click', () => {
        sizeIndex = Math.min(sizes.length - 1, sizeIndex + 1);
        applySize();
    });

    applySize();
})();
</script>

