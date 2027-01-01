<?php
require __DIR__ . '/../config.php';
admin_required();

if (empty($_SESSION['csrf_article'])) {
    $_SESSION['csrf_article'] = bin2hex(random_bytes(32));
}

$status = $_GET['status'] ?? '';
$success = '';
if ($status === 'added') {
    $success = 'Artikel berhasil ditambahkan.';
} elseif ($status === 'updated') {
    $success = 'Artikel berhasil diperbarui.';
} elseif ($status === 'deleted') {
    $success = 'Artikel berhasil dihapus.';
}

$articles = $pdo->query('
    SELECT * FROM articles
    ORDER BY published_at DESC, id DESC
')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Artikel | HKBP Rajawali</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f7f6f0;
            color: #173d32;
            font-family: Arial, sans-serif;
        }

        a { color: inherit; }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            padding: 14px clamp(16px, 5vw, 60px);
            background: #fff;
            border-bottom: 1px solid #e5e7df;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .brand-mark {
            width: 46px;
            height: 46px;
            flex-shrink: 0;
        }

        .brand-mark img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand strong, .brand small { display: block; }
        .brand strong { font-size: 14px; }
        .brand small { margin-top: 5px; color: #78847d; font-size: 12px; }

        nav { display: flex; flex-wrap: wrap; gap: 18px; }
        nav a { font-size: 13px; font-weight: 700; text-decoration: none; }

        .wrap {
            width: min(1140px, calc(100% - 32px));
            margin: 38px auto 70px;
        }

        .heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 25px;
        }

        .eyebrow {
            color: #b58b42;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            margin: 8px 0;
            font-size: clamp(26px, 4vw, 36px);
        }

        .heading p { color: #758078; margin: 0; line-height: 1.6; }

        .btn-add {
            display: inline-flex;
            align-items: center;
            padding: 12px 20px;
            background: #245743;
            color: #fff;
            border-radius: 9px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: background .2s;
        }

        .btn-add:hover {
            background: #194031;
        }

        .alert-success {
            margin-bottom: 22px;
            padding: 14px 18px;
            border-radius: 9px;
            background: #eaf6ea;
            border: 1px solid #c2e6c2;
            color: #205c26;
            font-weight: 600;
            font-size: 14px;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e1e5dc;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }

        table {
            width: 100%;
            min-width: 820px;
            border-collapse: collapse;
        }

        th, td {
            padding: 16px 16px;
            text-align: left;
            vertical-align: middle;
            border-bottom: 1px solid #edf0ea;
        }

        th {
            font-size: 11px;
            letter-spacing: .5px;
            text-transform: uppercase;
            color: #78847d;
            background: #fafbf8;
        }

        td {
            font-size: 13.5px;
        }

        .thumb-preview {
            width: 60px;
            height: 44px;
            border-radius: 6px;
            object-fit: cover;
            display: block;
            background: #e5e0d8;
        }

        .thumb-placeholder {
            width: 60px;
            height: 44px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8ebe4;
            color: #78847d;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
        }

        .status-published {
            background: #e4f4e7;
            color: #1e632b;
        }

        .status-draft {
            background: #fdf3dc;
            color: #8b6814;
        }

        .badge-cat {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            background: #f0f3ee;
            color: #3b5c4f;
            font-size: 11.5px;
            font-weight: 600;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #dce2d9;
            background: #fff;
            color: #173d32;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all .15s;
        }

        .btn-action:hover {
            background: #f0f3ee;
            border-color: #bcc6b7;
        }

        .btn-delete {
            color: #a21f24;
            border-color: #f0cece;
            background: #fff;
        }

        .btn-delete:hover {
            background: #faeae9;
            border-color: #e5a3a3;
        }

        .empty-state {
            padding: 50px 20px;
            text-align: center;
            color: #758078;
        }

        .empty-state h3 {
            margin: 0 0 8px;
            color: #173d32;
        }

        @media (max-width: 600px) {
            .heading {
                flex-direction: column;
                align-items: flex-start;
            }

            .btn-add {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<header class="topbar">
    <a class="brand" href="index.php">
        <span class="brand-mark">
            <img src="../assets/logo.png" alt="Logo HKBP">
        </span>
        <span>
            <strong>HKBP RAJAWALI PADEMANGAN</strong>
            <small>Dashboard Admin</small>
        </span>
    </a>

    <nav aria-label="Navigasi admin">
        <a href="index.php">Dashboard</a>
        <a href="warta.php">Warta Jemaat</a>
        <a href="tentang.php">Tentang Kami</a>
        <a href="../artikel.php" target="_blank" rel="noopener">Lihat Artikel ↗</a>
        <a href="logout.php">Keluar</a>
    </nav>
</header>

<main class="wrap">
    <div class="heading">
        <div>
            <span class="eyebrow">Pengelolaan Konten</span>
            <h1>Kelola Artikel &amp; Renungan</h1>
            <p>Terbitkan renungan rohani, kabar pelayanan jemaat, dan artikel gereja.</p>
        </div>

        <a class="btn-add" href="article_form.php">+ Tambah Artikel</a>
    </div>

    <?php if ($success): ?>
        <div class="alert-success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <?php if (empty($articles)): ?>
            <div class="empty-state">
                <h3>Belum Ada Artikel</h3>
                <p>Klik tombol "+ Tambah Artikel" di atas untuk membuat artikel pertama Anda.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th style="width: 70px;">Gambar</th>
                        <th>Judul &amp; Ringkasan</th>
                        <th>Kategori</th>
                        <th>Penulis</th>
                        <th>Tanggal Terbit</th>
                        <th>Status</th>
                        <th style="width: 180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($articles as $art): ?>
                        <tr>
                            <td>
                                <?php if (!empty($art['image'])): ?>
                                    <img class="thumb-preview" src="../uploads/articles/<?= rawurlencode(basename($art['image'])) ?>" alt="<?= e($art['title']) ?>">
                                <?php else: ?>
                                    <div class="thumb-placeholder">Teks</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($art['title']) ?></strong>
                                <div style="color: #758078; font-size: 12px; margin-top: 4px; max-width: 380px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= e($art['summary'] ?: strip_tags($art['content'])) ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge-cat"><?= e($art['category']) ?></span>
                            </td>
                            <td>
                                <?= e($art['author'] ?: 'HKBP Rajawali') ?>
                            </td>
                            <td>
                                <?= e(date('d/m/Y', strtotime($art['published_at']))) ?>
                            </td>
                            <td>
                                <?php if ($art['is_published']): ?>
                                    <span class="badge-status status-published">Terbit</span>
                                <?php else: ?>
                                    <span class="badge-status status-draft">Draf</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn-action" href="article_form.php?id=<?= (int)$art['id'] ?>">Edit</a>
                                    
                                    <a class="btn-action" href="../artikel.php?id=<?= (int)$art['id'] ?>" target="_blank" title="Lihat di website">Lihat ↗</a>

                                    <form method="POST" action="delete_article.php" style="margin: 0;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus artikel \'<?= addslashes(e($art['title'])) ?>\'?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_article']) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$art['id'] ?>">
                                        <button type="submit" class="btn-action btn-delete">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</main>

</body>
</html>

