<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/funciones.php';

iniciarSesionSegura();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autenticado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode((string) $rawInput, true);
    $id = isset($data['id']) ? (int) $data['id'] : 0;

    if ($id > 0) {
        $stmtUpdate = $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE id = :id');
        $stmtUpdate->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'id' => $id]);
        exit;
    }
}

try {
    $stmt = $pdo->query(
        'SELECT n.id, n.id_usuario, n.tipo, n.mensaje, n.datos_extra, n.leida, n.fecha, u.nombre AS remitente
         FROM notificaciones n
         INNER JOIN usuarios u ON u.id_usuario = n.id_usuario
         ORDER BY n.fecha DESC, n.id DESC
         LIMIT 50'
    );
    $items = $stmt->fetchAll();

    echo json_encode([
        'ok'             => true,
        'notificaciones' => $items,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al obtener el historial.']);
}