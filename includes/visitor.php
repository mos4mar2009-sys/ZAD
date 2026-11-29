<?php

require_once __DIR__ . '/database.php';

function trackVisitor($pdo) {

    $cookieName = 'zad_visitor';

    $visitorToken = $_COOKIE[$cookieName] ?? '';

    // Create visitor token
    if (
        !is_string($visitorToken) ||
        !preg_match('/^[a-f0-9]{64}$/', $visitorToken)
    ) {

        $visitorToken = bin2hex(random_bytes(32));

        setcookie($cookieName, $visitorToken, [
            'expires' => time() + (365 * 24 * 60 * 60),
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) &&
                        $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

    }

    $hashedToken = hash('sha256', $visitorToken);

    // Find visitor
    $stmt = $pdo->prepare("
        SELECT id
        FROM visitors
        WHERE visitor_token = ?
    ");

    $stmt->execute([$hashedToken]);

    $visitor = $stmt->fetch();

    if (!$visitor) {

        $stmt = $pdo->prepare("
            INSERT INTO visitors (visitor_token)
            VALUES (?)
        ");

        $stmt->execute([$hashedToken]);

        $visitorId = $pdo->lastInsertId();

    } else {

        $visitorId = $visitor['id'];

        $stmt = $pdo->prepare("
            UPDATE visitors
            SET last_seen = CURRENT_TIMESTAMP
            WHERE id = ?
        ");

        $stmt->execute([$visitorId]);

    }

    // Daily visit
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO visitor_daily
        (visitor_id, visit_date)
        VALUES (?, CURDATE())
    ");

    $stmt->execute([$visitorId]);

}


