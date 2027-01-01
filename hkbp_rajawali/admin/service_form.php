
<?php
require __DIR__ . '/../config.php';
admin_required();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$s = [
    'service_date' => '',
    'service_time' => 'Pagi',
    'start_time' => '',
    'title' => 'Tata Ibadah Minggu',
    'theme' => '',
    'bible_reading' => '',
    'preacher' => '',
    'published' => 1
];

if ($id) {
    $st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $st->execute([$id]);
    $found = $st->fetch(PDO::FETCH_ASSOC);

    if (!$found) {
        http_response_code(404);
        exit('Jadwal tidak ditemukan.');
    }

    $s = $found;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        trim($_POST['service_date'] ?? ''),
        $_POST['service_time'] ?? 'Pagi',
        ($_POST['start_time'] ?? '') ?: null,
        trim($_POST['title'] ?? ''),
        trim($_POST['theme'] ?? ''),
        trim($_POST['bible_reading'] ?? ''),
        trim($_POST['preacher'] ?? ''),
        isset($_POST['published']) ? 1 : 0
    ];

    // Pertahankan isian jika validasi gagal.
    $s = [
        'service_date' => $data[0],
        'service_time' => $data[1],
        'start_time' => $data[2] ?? '',
        'title' => $data[3],
        'theme' => $data[4],
        'bible_reading' => $data[5],
        'preacher' => $data[6],
        'published' => $data[7]
    ];

    if (
        !$data[0] ||
        !in_array($data[1], ['Pagi', 'Siang', 'Sore'], true) ||
        !$data[3]
    ) {
        $error = 'Tanggal, jadwal, dan judul wajib diisi.';
    } else {
        if ($id) {
            $st = $pdo->prepare(
                'UPDATE services
                 SET service_date = ?, service_time = ?, start_time = ?,
                     title = ?, theme = ?, bible_reading = ?,
                     preacher = ?, published = ?
                 WHERE id = ?'
            );

            $st->execute([...$data, $id]);
        } else {
            $st = $pdo->prepare(
                'INSERT INTO services
                 (service_date, service_time, start_time, title,
                  theme, bible_reading, preacher, published)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $st->execute($data);
            $id = (int) $pdo->lastInsertId();
        }

        header('Location: items.php?service_id=' . $id);
        exit;
    }
}
?>
<!doctype html>
<html lang="id">
    <link rel="icon" type="image/png" href="assets/logo.png">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= $id ? 'Edit' : 'Tambah' ?> Jadwal | HKBP Rajawali</title>

    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin-form.css">
</head>

<body class="admin-bg">

<main class="service-form-page">

    <a class="back-link" href="index.php">
        &larr; Kembali ke dashboard
    </a>

    <header class="service-form-heading">
        <span class="eyebrow">PENGELOLAAN JADWAL</span>

        <h1>
            <?= $id ? 'Edit jadwal ibadah' : 'Tambah jadwal ibadah' ?>
        </h1>

        <p class="form-description">
            Atur tanggal, waktu, tema, dan informasi pelayanan
            sebelum menyusun tata ibadah.
        </p>
    </header>

    <?php if ($error): ?>
        <div class="alert" role="alert">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="service-form-card">

        <div class="service-form-grid">

            <div class="form-group">
                <label for="service_date">Tanggal ibadah *</label>

                <input
                    type="date"
                    id="service_date"
                    name="service_date"
                    value="<?= e($s['service_date']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="service_time">Jadwal ibadah *</label>

                <select id="service_time" name="service_time" required>
                    <?php foreach (['Pagi', 'Siang', 'Sore'] as $t): ?>
                        <option
                            value="<?= e($t) ?>"
                            <?= $s['service_time'] === $t ? 'selected' : '' ?>
                        >
                            <?= e($t) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="start_time">Jam mulai</label>

                <input
                    type="time"
                    id="start_time"
                    name="start_time"
                    value="<?= e(
                        !empty($s['start_time'])
                            ? substr($s['start_time'], 0, 5)
                            : ''
                    ) ?>"
                >
            </div>

            <div class="form-group">
                <label for="title">Judul ibadah *</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    value="<?= e($s['title']) ?>"
                    placeholder="Contoh: Tata Ibadah Minggu"
                    required
                >
            </div>

            <div class="form-group full-width">
                <label for="theme">Tema ibadah</label>

                <input
                    type="text"
                    id="theme"
                    name="theme"
                    value="<?= e($s['theme'] ?? '') ?>"
                    placeholder="Tuliskan tema ibadah"
                >
            </div>

            <div class="form-group full-width">
                <label for="bible_reading">Bacaan Alkitab</label>

                <input
                    type="text"
                    id="bible_reading"
                    name="bible_reading"
                    value="<?= e($s['bible_reading'] ?? '') ?>"
                    placeholder="Contoh: Mazmur 23; Yohanes 10:11-18"
                >
            </div>

            <div class="form-group full-width">
                <label for="preacher">Pelayan / pengkhotbah</label>

                <input
                    type="text"
                    id="preacher"
                    name="preacher"
                    value="<?= e($s['preacher'] ?? '') ?>"
                    placeholder="Nama pelayan atau pengkhotbah"
                >
            </div>

            <div class="form-group full-width">
                <label class="publish-option" for="published">
                    <input
                        type="checkbox"
                        id="published"
                        name="published"
                        value="1"
                        <?= $s['published'] ? 'checked' : '' ?>
                    >

                    <span>
                        <strong>Tampilkan di website jemaat</strong>
                        <small>
                            Jadwal dapat dilihat oleh pengunjung
                            jika opsi ini diaktifkan.
                        </small>
                    </span>
                </label>
            </div>

        </div>

        <div class="form-actions">
            <a class="btn btn-outline" href="index.php">
                Batal
            </a>

            <button type="submit" class="btn btn-dark">
                Simpan &amp; atur liturgi
            </button>
        </div>

    </form>

</main>

</body>
</html>
