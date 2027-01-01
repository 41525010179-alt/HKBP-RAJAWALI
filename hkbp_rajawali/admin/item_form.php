
<?php
require __DIR__ . '/../config.php';
admin_required();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);

if (!$serviceId && $id) {
    $st = $pdo->prepare(
        'SELECT service_id FROM liturgy_items WHERE id = ?'
    );
    $st->execute([$id]);
    $serviceId = (int) $st->fetchColumn();
}

if (!$serviceId) {
    http_response_code(400);
    exit('Jadwal ibadah tidak valid.');
}

$st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
$st->execute([$serviceId]);
$service = $st->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    http_response_code(404);
    exit('Jadwal ibadah tidak ditemukan.');
}

$item = [
    'sort_order' => 1,
    'section_title' => '',
    'content' => '',
    'song_title' => '',
    'song_number' => '',
    'bible_reference' => '',
    'response_text' => ''
];

if ($id) {
    $st = $pdo->prepare(
        'SELECT * FROM liturgy_items
         WHERE id = ? AND service_id = ?'
    );
    $st->execute([$id, $serviceId]);
    $existing = $st->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        http_response_code(404);
        exit('Bagian liturgi tidak ditemukan.');
    }

    $item = array_merge($item, $existing);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item['sort_order'] = max(
        1,
        (int) ($_POST['sort_order'] ?? 1)
    );

    $item['section_title'] = trim(
        $_POST['section_title'] ?? ''
    );

    $item['content'] = trim($_POST['content'] ?? '');
    $item['song_title'] = trim($_POST['song_title'] ?? '');
    $item['song_number'] = trim($_POST['song_number'] ?? '');
    $item['bible_reference'] = trim(
        $_POST['bible_reference'] ?? ''
    );

    $item['response_text'] = trim(
        $_POST['response_text'] ?? ''
    );

    if ($item['section_title'] === '') {
        $errors[] = 'Judul bagian wajib diisi.';
    }

    if (!$errors) {
        $columns = [
            'sort_order',
            'section_title',
            'content',
            'song_title',
            'song_number',
            'response_text',
            'bible_reference'
        ];

        $values = [];

        foreach ($columns as $column) {
            $values[] = $item[$column];
        }

        if ($id) {
            $sets = [];

            foreach ($columns as $column) {
                $sets[] = "$column = ?";
            }

            $sql = 'UPDATE liturgy_items SET '
                . implode(', ', $sets)
                . ' WHERE id = ? AND service_id = ?';

            $values[] = $id;
            $values[] = $serviceId;

            $st = $pdo->prepare($sql);
            $st->execute($values);
        } else {
            $sql = 'INSERT INTO liturgy_items
                (service_id, ' . implode(', ', $columns) . ')
                VALUES (' . implode(
                    ', ',
                    array_fill(0, count($columns) + 1, '?')
                ) . ')';

            array_unshift($values, $serviceId);

            $st = $pdo->prepare($sql);
            $st->execute($values);
        }

        header(
            'Location: items.php?service_id=' . $serviceId
        );
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
    <link rel="icon" type="image/png" href="assets/logo.png">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $id ? 'Edit' : 'Tambah' ?> Bagian Liturgi</title>

    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin-form.css">
</head>
<body>

<main class="form-page">

    <a href="items.php?service_id=<?= (int) $serviceId ?>">
        &larr; Kembali ke liturgi
    </a>

    <h1><?= $id ? 'Edit bagian' : 'Tambah bagian' ?> liturgi</h1>

    <p class="form-subtitle">
        <?= e($service['title'] ?? 'Jadwal ibadah') ?>
        · <?= e($service['service_time'] ?? '') ?>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="form-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">

        <label for="sort_order">Urutan bagian</label>
        <input
            type="number"
            id="sort_order"
            name="sort_order"
            min="1"
            value="<?= (int) $item['sort_order'] ?>"
            required
        >

        <label for="section_title">Judul bagian *</label>
        <input
            type="text"
            id="section_title"
            name="section_title"
            value="<?= e($item['section_title']) ?>"
            required
        >

        <label for="content">Isi liturgi / lirik lagu</label>
        <textarea
            id="content"
            name="content"
            rows="12"
            placeholder="Tuliskan isi liturgi. Pisahkan setiap bait dengan satu baris kosong."
        ><?= e($item['content']) ?></textarea>

        <label for="song_title">Judul lagu</label>
        <input
            type="text"
            id="song_title"
            name="song_title"
            value="<?= e($item['song_title']) ?>"
        >

        <label for="song_number">Nomor lagu</label>
        <input
            type="text"
            id="song_number"
            name="song_number"
            value="<?= e($item['song_number']) ?>"
        >

        <label for="bible_reference">Referensi Alkitab</label>
        <input
            type="text"
            id="bible_reference"
            name="bible_reference"
            value="<?= e($item['bible_reference']) ?>"
            placeholder="Contoh: Yohanes 3:16-21"
        >

        <label for="response_text">Respons jemaat</label>
        <textarea
            id="response_text"
            name="response_text"
            rows="4"
            placeholder="Tuliskan respons jemaat di sini."
        ><?= e($item['response_text']) ?></textarea>

        <button type="submit">Simpan bagian liturgi</button>

    </form>

</main>

</body>
</html>
