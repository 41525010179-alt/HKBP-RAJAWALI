
<?php
require __DIR__ . '/../config.php';
admin_required();

$success = '';
$error = '';

if (empty($_SESSION['csrf_warta'])) {
    $_SESSION['csrf_warta'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_warta'], $token)) {
        $error = 'Permintaan tidak valid. Muat ulang halaman.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $issueDate = $_POST['issue_date'] ?? '';

        $date = DateTime::createFromFormat('!Y-m-d', $issueDate);
        $validDate = $date && $date->format('Y-m-d') === $issueDate;

        if ($title === '' || $description === '' || !$validDate) {
            $error = 'Judul, tanggal, dan isi warta wajib diisi.';
        } else {
            $pdfFile = null;

            if (
                isset($_FILES['pdf_file']) &&
                $_FILES['pdf_file']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                if ($_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'File PDF gagal diunggah.';
                } elseif ($_FILES['pdf_file']['size'] > 10 * 1024 * 1024) {
                    $error = 'Ukuran PDF maksimal 10 MB.';
                } else {
                    $tmp = $_FILES['pdf_file']['tmp_name'];
                    $extension = strtolower(
                        pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION)
                    );

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($tmp);

                    if (
                        $extension !== 'pdf' ||
                        $mime !== 'application/pdf' ||
                        !is_uploaded_file($tmp)
                    ) {
                        $error = 'File yang diunggah harus berupa PDF.';
                    } else {
                        $uploadDir = __DIR__ . '/../uploads/warta/';

                        if (
                            !is_dir($uploadDir) &&
                            !mkdir($uploadDir, 0755, true) &&
                            !is_dir($uploadDir)
                        ) {
                            $error = 'Folder penyimpanan PDF gagal dibuat.';
                        } else {
                            $pdfFile = bin2hex(random_bytes(16)) . '.pdf';

                            if (!move_uploaded_file(
                                $tmp,
                                $uploadDir . $pdfFile
                            )) {
                                $error = 'PDF gagal disimpan.';
                                $pdfFile = null;
                            }
                        }
                    }
                }
            }

            if ($error === '') {
                $stmt = $pdo->prepare(
                    'INSERT INTO warta_jemaat
                    (title, description, issue_date, pdf_file)
                    VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $title,
                    $description,
                    $issueDate,
                    $pdfFile
                ]);

                $_SESSION['csrf_warta'] = bin2hex(random_bytes(32));
                header('Location: warta.php?status=added');
                exit;
            }
        }
    }
}

if (($_GET['status'] ?? '') === 'added') {
    $success = 'Warta jemaat berhasil diterbitkan.';
}

if (($_GET['status'] ?? '') === 'deleted') {
    $success = 'Warta jemaat berhasil dihapus.';
}

$wartas = $pdo->query(
    'SELECT * FROM warta_jemaat ORDER BY issue_date DESC, id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Warta Jemaat | HKBP Rajawali</title>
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
            width: min(1000px, calc(100% - 32px));
            margin: 38px auto 70px;
        }

        .heading { margin-bottom: 25px; }
        .eyebrow {
            color: #b58b42;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
        }

        h1 {
            margin: 12px 0;
            font-size: clamp(30px, 5vw, 42px);
        }

        .heading p { color: #758078; line-height: 1.7; }

        .panel {
            margin-bottom: 24px;
            padding: clamp(20px, 4vw, 32px);
            border: 1px solid #e1e5dc;
            border-radius: 16px;
            background: #fff;
        }

        .panel h2 { margin-top: 0; }

        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 20px;
        }

        .field label { font-size: 13px; font-weight: 700; }

        .field input, .field textarea {
            width: 100%;
            padding: 14px;
            border: 1px solid #dce2d9;
            border-radius: 9px;
            font: inherit;
            color: #173d32;
            background: white;
        }

        .field textarea {
            min-height: 260px;
            line-height: 1.8;
            resize: vertical;
        }

        .help { color: #78847d; font-size: 12px; line-height: 1.6; }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 46px;
            padding: 12px 20px;
            border: 0;
            border-radius: 9px;
            background: #173d32;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .alert {
            margin-bottom: 20px;
            padding: 14px 16px;
            border-radius: 9px;
            background: #fff0ed;
            color: #9a3025;
        }

        .alert.success { background: #eaf5e9; color: #24583e; }

        .warta-entry {
            padding: 20px 0;
            border-bottom: 1px solid #e8ebe4;
        }

        .warta-entry:last-child { border-bottom: 0; }
        .warta-entry h3 { margin: 0 0 8px; }
        .warta-entry p {
            color: #758078;
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .meta { color: #9b793e; font-size: 12px; margin-bottom: 12px; }

        .delete-btn {
            padding: 9px 13px;
            border: 1px solid #f0d7d3;
            border-radius: 8px;
            background: #fff4f2;
            color: #a52c23;
            font-weight: 700;
            cursor: pointer;
        }

        @media (max-width: 560px) {
            .topbar { align-items: flex-start; flex-direction: column; }
            .wrap { margin-top: 25px; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>

<header class="topbar">
    <a class="brand" href="../index.php">
        <span class="brand-mark">
            <img src="../assets/logo.png" alt="Logo HKBP">
        </span>
        <span>
            <strong>HKBP RAJAWALI PADEMANGAN</strong>
            <small>Dashboard Admin</small>
        </span>
    </a>

    <nav>
        <a href="articles.php">Kelola Artikel</a>
        <a href="../warta.php" target="_blank" rel="noopener">Lihat warta ↗</a>
        <a href="index.php">Dashboard</a>
        <a href="logout.php">Keluar</a>
    </nav>
</header>

<main class="wrap">
    <div class="heading">
        <span class="eyebrow">PENGELOLAAN KONTEN</span>
        <h1>Warta Jemaat</h1>
        <p>Tulis informasi dan pengumuman untuk dibaca jemaat di website.</p>
    </div>

    <?php if ($success): ?>
        <div class="alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="panel">
        <h2>Tulis warta baru</h2>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_warta']) ?>">

            <div class="field">
                <label for="title">Judul warta</label>
                <input id="title" name="title" maxlength="200"
                       placeholder="Contoh: Warta Jemaat Minggu"
                       required>
            </div>

            <div class="field">
                <label for="issue_date">Tanggal warta</label>
                <input id="issue_date" name="issue_date" type="date"
                       value="<?= e(date('Y-m-d')) ?>" required>
            </div>

            <div class="field">
                <label for="description">Isi warta jemaat</label>
                <textarea id="description" name="description"
                    placeholder="Tuliskan pengumuman, jadwal kegiatan, dan informasi pelayanan..."
                    required></textarea>
            </div>

            <div class="field">
                <label for="pdf_file">Lampiran PDF (opsional)</label>
                <input id="pdf_file" name="pdf_file" type="file"
                       accept=".pdf,application/pdf">
                <span class="help">
                    Boleh dikosongkan. Jika diunggah, ukuran maksimal 10 MB.
                </span>
            </div>

            <button class="btn" type="submit">Terbitkan Warta</button>
        </form>
    </section>

    <section class="panel">
        <h2>Warta yang sudah diterbitkan</h2>

        <?php if (!$wartas): ?>
            <p>Belum ada warta jemaat.</p>
        <?php else: ?>
            <?php foreach ($wartas as $w): ?>
                <article class="warta-entry">
                    <h3><?= e($w['title']) ?></h3>
                    <div class="meta">
                        <?= e(date('d/m/Y', strtotime($w['issue_date']))) ?>
                    </div>
                    <p><?= e($w['description'] ?? '') ?></p>

                    <?php if (!empty($w['pdf_file'])): ?>
                        <div class="help">Warta ini memiliki lampiran PDF.</div>
                    <?php endif; ?>

                    <form method="post" action="delete_warta.php"
                        onsubmit="return confirm('Yakin ingin menghapus warta ini?')">
                        <input type="hidden" name="csrf_token"
                               value="<?= e($_SESSION['csrf_warta']) ?>">
                        <input type="hidden" name="id"
                               value="<?= (int)$w['id'] ?>">
                        <button class="delete-btn" type="submit">Hapus warta</button>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
