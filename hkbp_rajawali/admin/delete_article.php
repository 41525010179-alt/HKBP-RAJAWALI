<?php
require __DIR__ . '/../config.php';
admin_required();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: articles.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (
    empty($_SESSION['csrf_article']) ||
    !hash_equals($_SESSION['csrf_article'], $token)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan kembali dan coba lagi.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($id) {
    $stmt = $pdo->prepare('SELECT image FROM articles WHERE id = ?');
    $stmt->execute([$id]);
    $art = $stmt->fetch();

    if ($art) {
        $del = $pdo->prepare('DELETE FROM articles WHERE id = ?');
        $del->execute([$id]);

        if (!empty($art['image'])) {
            $filename = basename($art['image']);
            $path = __DIR__ . '/../uploads/articles/' . $filename;
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}

header('Location: articles.php?status=deleted');
exit;

