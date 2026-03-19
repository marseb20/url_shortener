<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$conn = getDbConnection();
$code = trim($_GET['code'] ?? '');

if ($code === '') {
    http_response_code(400);
    echo '<h1>400 - Código no proporcionado</h1>';
    exit;
}

$stmt = $conn->prepare('SELECT id, original_url, is_active FROM urls WHERE short_code = ? LIMIT 1');
$stmt->bind_param('s', $code);
$stmt->execute();
$result = $stmt->get_result();

if (!$urlData = $result->fetch_assoc()) {
    http_response_code(404);
    echo '<h1>404 - URL no encontrada</h1>';
    exit;
}

if ((int)$urlData['is_active'] !== 1) {
    http_response_code(403);
    echo '<h1>403 - Esta URL está desactivada</h1>';
    exit;
}

$urlId = (int)$urlData['id'];
$ipAddress = getClientIp();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
$referrer = $_SERVER['HTTP_REFERER'] ?? null;

$visitStmt = $conn->prepare(
    'INSERT INTO visits (url_id, ip_address, user_agent, referrer) VALUES (?, ?, ?, ?)'
);
$visitStmt->bind_param('isss', $urlId, $ipAddress, $userAgent, $referrer);
$visitStmt->execute();

header('Location: ' . $urlData['original_url'], true, 302);
exit;