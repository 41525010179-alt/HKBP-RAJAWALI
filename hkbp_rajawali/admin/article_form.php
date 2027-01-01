<?php
require __DIR__ . '/../config.php';
admin_required();

if (empty($_SESSION['csrf_article'])) {
    $_SESSION['csrf_article'] = bin2hex(random_bytes(32));
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
$error = '';

$article = [
    'title' => '',
    'category' => 'Renungan',
    'author' => 'HKBP Rajawali',
    'published_at' => date('Y-m-d'),
    'summary' => '',
    'content' => '',
    'image' => '',
    'is_published' => 1
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$found) {
        http_response_code(404);
        exit('Artikel tidak ditemukan.');
    }
    $article = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_article'], $token)) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $author = trim($_POST['author'] ?? '') ?: 'HKBP Rajawali';
        $publishedAt = trim($_POST['published_at'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $isPublished = isset($_POST['is_published']) ? 1 : 0;
        $removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

        // Validasi format tanggal
        $d = DateTime::createFromFormat('!Y-m-d', $publishedAt);
        $validDate = $d && $d->format('Y-m-d') === $publishedAt;

        // Pertahankan isian form jika gagal
        $article['title'] = $title;
        $article['category'] = $category;
        $article['author'] = $author;
        $article['published_at'] = $publishedAt;
        $article['summary'] = $summary;
        $article['content'] = $content;
        $article['is_published'] = $isPublished;

        if ($title === '' || $category === '' || $content === '' || !$validDate) {
            $error = 'Judul, kategori, tanggal terbit, dan isi artikel wajib diisi dengan benar.';
        } else {
            $imageFileName = $article['image'];

            // Opsi hapus gambar saat ini
            if ($removeImage && !empty($imageFileName)) {
                $oldPath = __DIR__ . '/../uploads/articles/' . basename($imageFileName);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
                $imageFileName = null;
            }

            // Upload gambar baru jika ada
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Gambar gagal diunggah.';
                } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                    $error = 'Ukuran gambar maksimal 5 MB.';
                } else {
                    $tmp = $_FILES['image']['tmp_name'];
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($tmp);

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($allowedTypes[$mime])) {
                        $error = 'Format file harus berupa gambar JPG, PNG, atau WEBP.';
                    } else {
                        $uploadDir = __DIR__ . '/../uploads/articles/';
                        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                            $error = 'Folder uploads/articles gagal dibuat.';
                        } else {
                            $newFilename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                            if (move_uploaded_file($tmp, $uploadDir . $newFilename)) {
                                // Hapus gambar lama jika ada
                                if (!empty($article['image'])) {
                                    $oldPath = $uploadDir . basename($article['image']);
                                    if (is_file($oldPath)) {
                                        unlink($oldPath);
                                    }
                                }
                                $imageFileName = $newFilename;
                            } else {
                                $error = 'Gambar gagal disimpan di server.';
                            }
                        }
                    }
                }
            }

            if ($error === '') {
                if ($id) {
                    $stmt = $pdo->prepare('
                        UPDATE articles
                        SET title = ?, category = ?, author = ?, published_at = ?, summary = ?, content = ?, image = ?, is_published = ?
                        WHERE id = ?
                    ');
                    $stmt->execute([
                        $title,
                        $category,
                        $author,
                        $publishedAt,
                        $summary,
                        $content,
                        $imageFileName,
                        $isPublished,
                        $id
                    ]);
                    header('Location: articles.php?status=updated');
                    exit;
                } else {
                    $stmt = $pdo->prepare('
                        INSERT INTO articles
                        (title, category, author, published_at, summary, content, image, is_published)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([
                        $title,
                        $category,
                        $author,
                        $publishedAt,
                        $summary,
                        $content,
                        $imageFileName,
                        $isPublished
                    ]);
                    header('Location: articles.php?status=added');
                    exit;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $id ? 'Edit' : 'Tambah' ?> Artikel | HKBP Rajawali</title>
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
            width: min(920px, calc(100% - 32px));
            margin: 38px auto 70px;
        }

        .heading { margin-bottom: 25px; }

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

        .panel {
            background: #fff;
            border: 1px solid #e1e5dc;
            border-radius: 14px;
            padding: clamp(20px, 4vw, 36px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
        }

        .alert-error {
            margin-bottom: 22px;
            padding: 14px 18px;
            border-radius: 8px;
            background: #fdf2f2;
            border: 1px solid #f9d2d2;
            color: #a21f24;
            font-weight: 600;
            font-size: 14px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 22px;
        }

        .field label {
            font-size: 13.5px;
            font-weight: 700;
            color: #173d32;
        }

        .field small {
            color: #78847d;
            font-size: 12px;
            line-height: 1.4;
        }

        .field input[type="text"],
        .field input[type="date"],
        .field select,
        .field textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce2d9;
            border-radius: 8px;
            font: inherit;
            color: #173d32;
            background: #fff;
            transition: border-color .2s;
        }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: none;
            border-color: #245743;
        }

        .field textarea {
            min-height: 280px;
            line-height: 1.7;
            resize: vertical;
        }

        .field-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
        }

        .checkbox-label input {
            width: 18px;
            height: 18px;
            accent-color: #245743;
            cursor: pointer;
        }

        .img-preview-box {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 12px;
            border: 1px solid #e1e5dc;
            border-radius: 8px;
            background: #fafbf8;
            margin-bottom: 10px;
        }

        .img-preview-box img {
            width: 100px;
            height: 68px;
            object-fit: cover;
            border-radius: 6px;
        }

        .form-actions {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-top: 32px;
            padding-top: 22px;
            border-top: 1px solid #edf0ea;
        }

        .btn-submit {
            padding: 12px 24px;
            border-radius: 8px;
            border: none;
            background: #245743;
            color: #fff;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s;
        }

        .btn-submit:hover {
            background: #194031;
        }

        .btn-cancel {
            padding: 12px 20px;
            border-radius: 8px;
            border: 1px solid #dce2d9;
            background: #fff;
            color: #55625a;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all .2s;
        }

        .btn-cancel:hover {
            background: #f0f3ee;
            color: #173d32;
        }

        @media (max-width: 650px) {
            .field-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .form-actions {
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .btn-submit, .btn-cancel {
                text-align: center;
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
        <a href="articles.php">← Daftar Artikel</a>
        <a href="index.php">Dashboard</a>
        <a href="logout.php">Keluar</a>
    </nav>
</header>

<main class="wrap">
    <div class="heading">
        <span class="eyebrow"><?= $id ? 'Edit Konten' : 'Konten Baru' ?></span>
        <h1><?= $id ? 'Edit Artikel' : 'Tambah Artikel Baru' ?></h1>
        <p>Lengkapi informasi artikel atau renungan rohani yang akan dipublikasikan.</p>
    </div>

    <?php if ($error): ?>
        <div class="alert-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="panel">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_article']) ?>">

            <div class="field">
                <label for="title">Judul Artikel <span style="color:#a21f24">*</span></label>
                <input type="text" id="title" name="title" value="<?= e($article['title']) ?>" placeholder="Misal: Menemukan Sukacita dalam Pelayanan Bersama" required>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="category">Kategori <span style="color:#a21f24">*</span></label>
                    <input type="text" id="category" name="category" list="category-suggestions" value="<?= e($article['category']) ?>" placeholder="Pilih atau ketik kategori" required>
                    <datalist id="category-suggestions">
                        <option value="Renungan">
                        <option value="Warta & Berita">
                        <option value="Pendidikan Iman">
                        <option value="Kegiatan Jemaat">
                        <option value="Sejarah & Tradisi">
                    </datalist>
                </div>

                <div class="field">
                    <label for="author">Penulis / Sumber</label>
                    <input type="text" id="author" name="author" value="<?= e($article['author']) ?>" placeholder="Misal: Pendeta HKBP Rajawali / Seksi Marturia">
                </div>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="published_at">Tanggal Terbit <span style="color:#a21f24">*</span></label>
                    <input type="date" id="published_at" name="published_at" value="<?= e($article['published_at']) ?>" required>
                </div>

                <div class="field">
                    <label>Status Publikasi</label>
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_published" value="1" <?= $article['is_published'] ? 'checked' : '' ?>>
                        Terbitkan artikel ini di website publik
                    </label>
                </div>
            </div>

            <div class="field">
                <label for="summary">Ringkasan Singkat (Lead / Excerpt)</label>
                <textarea id="summary" name="summary" style="min-height:90px;" placeholder="Ringkasan 1-2 kalimat yang akan muncul di kartu artikel pada beranda"><?= e($article['summary']) ?></textarea>
                <small>Opsional. Jika dikosongkan, ringkasan akan diambil otomatis dari potongan isi artikel.</small>
            </div>

            <div class="field">
                <label for="content">Isi Lengkap Artikel <span style="color:#a21f24">*</span></label>
                <textarea id="content" name="content" placeholder="Tuliskan naskah artikel atau renungan selengkapnya di sini. Gunakan baris baru antar paragraf." required><?= e($article['content']) ?></textarea>
            </div>

            <div class="field">
                <label for="image">Gambar Sampul (Thumbnail)</label>
                <?php if (!empty($article['image'])): ?>
                    <div class="img-preview-box">
                        <img src="../uploads/articles/<?= rawurlencode(basename($article['image'])) ?>" alt="Gambar saat ini">
                        <div>
                            <div style="font-weight: 600; font-size: 13px;">Gambar saat ini</div>
                            <label class="checkbox-label" style="margin-top:6px; color:#a21f24;">
                                <input type="checkbox" name="remove_image" value="1"> Hapus gambar ini
                            </label>
                        </div>
                    </div>
                <?php endif; ?>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <small>Format: JPG, PNG, atau WEBP. Maksimal ukuran 5 MB. Biarkan kosong jika tidak ingin mengubah gambar.</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit">
                    <?= $id ? 'Simpan Perubahan' : 'Terbitkan Artikel' ?>
                </button>
                <a href="articles.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</main>

</body>
</html>
