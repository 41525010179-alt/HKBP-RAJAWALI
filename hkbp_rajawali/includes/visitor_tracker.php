<?php

function track_page_view(PDO $pdo, string $pageKey): void
{
    $cookieName = 'hkbp_visitor';
    $visitorToken = $_COOKIE[$cookieName] ?? '';

    // Buat ID anonim jika browser belum memilikinya.
    if (
        !is_string($visitorToken) ||
        !preg_match('/^[a-f0-9]{64}$/', $visitorToken)
    ) {
        $visitorToken = bin2hex(random_bytes(32));

        $secure = !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off';

        setcookie($cookieName, $visitorToken, [
            'expires' => time() + (365 * 24 * 60 * 60),
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        $_COOKIE[$cookieName] = $visitorToken;
    }

    // Database hanya menyimpan hash token.
    $visitorHash = hash('sha256', $visitorToken);

    // Catat satu kali per browser, halaman, dan tanggal.
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO daily_page_visitors
        (visitor_hash, page_key, visit_date)
        VALUES (?, ?, CURDATE())'
    );

    $stmt->execute([$visitorHash, $pageKey]);
}
