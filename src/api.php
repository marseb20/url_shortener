<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/config.php';

$conn = getDbConnection();
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'shorten') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);

    if (!is_array($data)) {
        jsonResponse([
            'success' => false,
            'message' => 'El cuerpo de la solicitud debe ser JSON válido'
        ], 400);
    }

    $url = trim($data['url'] ?? '');

    if ($url === '') {
        jsonResponse([
            'success' => false,
            'message' => 'La URL es obligatoria'
        ], 400);
    }

    if (!isValidUrl($url)) {
        jsonResponse([
            'success' => false,
            'message' => 'La URL no es válida. Debe iniciar con http:// o https://'
        ], 400);
    }

    $stmt = $conn->prepare('SELECT id, original_url, short_code, created_at FROM urls WHERE original_url = ? LIMIT 1');
    $stmt->bind_param('s', $url);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($existing = $result->fetch_assoc()) {
        jsonResponse([
            'success' => true,
            'message' => 'La URL ya existía',
            'data' => [
                'original_url' => $existing['original_url'],
                'short_code'   => $existing['short_code'],
                'short_url'    => BASE_URL . '/' . $existing['short_code'],
                'created_at'   => $existing['created_at']
            ]
        ]);
    }

    do {
        $shortCode = generateShortCode(6);

        $checkStmt = $conn->prepare('SELECT id FROM urls WHERE short_code = ? LIMIT 1');
        $checkStmt->bind_param('s', $shortCode);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        $exists = $checkResult->num_rows > 0;
        $checkStmt->close();
    } while ($exists);

    $insertStmt = $conn->prepare('INSERT INTO urls (original_url, short_code) VALUES (?, ?)');
    $insertStmt->bind_param('ss', $url, $shortCode);

    if (!$insertStmt->execute()) {
        jsonResponse([
            'success' => false,
            'message' => 'No se pudo guardar la URL'
        ], 500);
    }

    jsonResponse([
        'success' => true,
        'message' => 'URL acortada correctamente',
        'data' => [
            'original_url' => $url,
            'short_code'   => $shortCode,
            'short_url'    => BASE_URL . '/' . $shortCode
        ]
    ], 201);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'stats') {
    $code = trim($_GET['code'] ?? '');

    if ($code === '') {
        jsonResponse([
            'success' => false,
            'message' => 'El parámetro code es obligatorio'
        ], 400);
    }

    $stmt = $conn->prepare(
        'SELECT 
            u.id,
            u.original_url,
            u.short_code,
            u.created_at,
            u.is_active,
            COUNT(v.id) AS total_visits
         FROM urls u
         LEFT JOIN visits v ON u.id = v.url_id
         WHERE u.short_code = ?
         GROUP BY u.id, u.original_url, u.short_code, u.created_at, u.is_active
         LIMIT 1'
    );

    $stmt->bind_param('s', $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$urlData = $result->fetch_assoc()) {
        jsonResponse([
            'success' => false,
            'message' => 'No existe una URL asociada a ese código'
        ], 404);
    }

    jsonResponse([
        'success' => true,
        'message' => 'Estadísticas obtenidas correctamente',
        'data' => [
            'original_url'  => $urlData['original_url'],
            'short_code'    => $urlData['short_code'],
            'short_url'     => BASE_URL . '/' . $urlData['short_code'],
            'created_at'    => $urlData['created_at'],
            'is_active'     => (bool) $urlData['is_active'],
            'total_visits'  => (int) $urlData['total_visits']
        ]
    ]);
}

jsonResponse([
    'success' => false,
    'message' => 'Endpoint no encontrado o método no permitido'
], 404);