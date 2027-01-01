
<?php
require __DIR__ . '/../config.php';

admin_required();

$sid = filter_input(
    INPUT_GET,
    'service_id',
    FILTER_VALIDATE_INT
);

if (!$sid) {
    http_response_code(400);
    exit('ID jadwal ibadah tidak valid.');
}

// Ambil data jadwal ibadah
$st = $pdo->prepare(
    'SELECT * FROM services WHERE id = ?'
);
$st->execute([$sid]);

$service = $st->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    http_response_code(404);
    exit('Jadwal tidak ditemukan.');
}

// Ambil semua bagian liturgi
$st = $pdo->prepare(
    'SELECT * FROM liturgy_items
     WHERE service_id = ?
     ORDER BY sort_order, id'
);
$st->execute([$sid]);

$items = $st->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="id">
    <link rel="icon" type="image/png" href="assets/logo.png">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Editor Liturgi | HKBP Rajawali</title>

    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin-form.css">
</head>

<body class="admin-bg">

<main class="admin-main liturgy-editor">

    <a class="back-link" href="index.php">
        &larr; Kembali ke dashboard
    </a>

    <header class="editor-header">
        <div>
            <span class="eyebrow">EDITOR LITURGI</span>

            <h1><?= e($service['title']) ?></h1>

            <p class="editor-date">
                <?= e(date(
                    'd F Y',
                    strtotime($service['service_date'])
                )) ?>
                &middot;
                <?= e($service['service_time']) ?>
            </p>
        </div>

        <a
            class="btn btn-dark"
            href="item_form.php?service_id=<?= (int) $sid ?>"
        >
            + Tambah bagian
        </a>
    </header>

    <section class="editor-summary">
        <div>
            <span class="summary-label">TOTAL BAGIAN</span>
            <strong><?= count($items) ?></strong>
        </div>

        <div>
            <span class="summary-label">JADWAL IBADAH</span>
            <strong><?= e($service['service_time']) ?></strong>
        </div>
    </section>

    <section class="item-list-admin">

        <?php if (!$items): ?>

            <div class="empty">
                <h3>Belum ada bagian liturgi</h3>
                <p>
                    Tambahkan bagian pertama untuk mulai
                    menyusun tata ibadah.
                </p>

                <a
                    class="btn btn-dark"
                    href="item_form.php?service_id=<?= (int) $sid ?>"
                >
                    + Tambah bagian pertama
                </a>
            </div>

        <?php else: ?>

            <?php foreach ($items as $it): ?>

                <article class="admin-item">

                    <div class="admin-item-main">

                        <div class="admin-item-heading">
                            <span class="tag">
                                Urutan <?= (int) $it['sort_order'] ?>
                            </span>

                            <h3>
                                <?= e($it['section_title']) ?>
                            </h3>
                        </div>

                        <?php if (!empty($it['song_title'])): ?>

                            <p class="admin-song">
                                <span aria-hidden="true">&#9835;</span>

                                <strong>
                                    <?= e($it['song_title']) ?>
                                </strong>

                                <?php if (!empty($it['song_number'])): ?>
                                    <span>
                                        &middot;
                                        No. <?= e($it['song_number']) ?>
                                    </span>
                                <?php endif; ?>
                            </p>

                        <?php endif; ?>

                        <?php if (!empty($it['bible_reference'])): ?>

                            <p class="admin-reference">
                                <strong>Referensi Alkitab:</strong>
                                <?= e($it['bible_reference']) ?>
                            </p>

                        <?php endif; ?>

                        <?php if (!empty($it['content'])): ?>

                            <p class="preview-text">
                                <?= e(mb_strimwidth(
                                    $it['content'],
                                    0,
                                    200,
                                    '…',
                                    'UTF-8'
                                )) ?>
                            </p>

                        <?php else: ?>

                            <p class="preview-text empty-preview">
                                Belum ada isi liturgi.
                            </p>

                        <?php endif; ?>

                    </div>

                    <div class="actions">

                        <a
                            class="action-edit"
                            href="item_form.php?id=<?= (int) $it['id'] ?>&service_id=<?= (int) $sid ?>"
                        >
                            Edit
                        </a>

                        <form
                            method="post"
                            action="delete_item.php"
                            onsubmit="return confirm('Hapus bagian ini?')"
                        >
                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $it['id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="service_id"
                                value="<?= (int) $sid ?>"
                            >

                            <button
                                type="submit"
                                class="text-danger"
                            >
                                Hapus
                            </button>
                        </form>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <aside class="admin-tip">
        <strong>Tips pengelolaan</strong>

        <p>
            Periksa urutan liturgi, isi lagu, bacaan Alkitab,
            dan respons jemaat sebelum tata ibadah diterbitkan.
        </p>
    </aside>

    <a
        class="btn btn-outline preview-button"
        target="_blank"
        rel="noopener"
        href="../ibadah.php?id=<?= (int) $sid ?>"
    >
        Pratinjau tata ibadah &nearr;
    </a>

</main>

</body>
</html>
