
<?php
require __DIR__ . '/../config.php';
admin_required();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: warta.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_warta']) ||
    !hash_equals($_SESSION['csrf_warta'], $token)
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan kembali dan coba lagi.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($id) {
    $stmt = $pdo->prepare(
        'SELECT pdf_file FROM warta_jemaat WHERE id = ?'
    );
    $stmt->execute([$id]);
    $warta = $stmt->fetch();

    if ($warta) {
        $delete = $pdo->prepare(
            'DELETE FROM warta_jemaat WHERE id = ?'
        );
        $delete->execute([$id]);

        if (!empty($warta['pdf_file'])) {
            $filename = basename($warta['pdf_file']);
            $path = __DIR__ . '/../uploads/warta/' . $filename;

            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}

header('Location: warta.php?status=deleted');
exit;
