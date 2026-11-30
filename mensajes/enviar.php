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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode((string)$rawInput, true);
if (!is_array($data)) {
    $data =$_POST;
}

$tipo       = trim((string) ($data['tipo'] ?? 'mensaje'));$mensaje    = trim((string) ($data['mensaje'] ?? ''));$datosExtra = isset($data['datos_extra']) && trim((string)$data['datos_extra']) !== ''
    ? trim((string) $data['datos_extra'])
    : null;

if (!tipoNotificacionValido($tipo) || $mensaje === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Tipo o mensaje inválido.']);
    exit;
}

try {
    $usuarioId = (int)$_SESSION['usuario_id'];
    $remitente = (string) ($_SESSION['usuario_nombre'] ?? 'Usuario');

    $stmt = $pdo->prepare( 'INSERT INTO notificaciones (id_usuario, tipo, mensaje, datos_extra, leida) VALUES (:id_usuario, :tipo, :mensaje, :datos_extra, 0)' );$stmt->execute([
        ':id_usuario'  => $usuarioId,
        ':tipo'        => $tipo,
        ':mensaje'     => $mensaje,
        ':datos_extra' => $datosExtra,
    ]);

    $idInsertado = (int)$pdo->lastInsertId();

    $stmtSelect =$pdo->prepare(
        'SELECT n.id, n.id_usuario, n.tipo, n.mensaje, n.datos_extra, n.leida, n.fecha, u.nombre AS remitente
         FROM notificaciones n
         INNER JOIN usuarios u ON u.id_usuario = n.id_usuario
         WHERE n.id = :id
         LIMIT 1'
    );
    $stmtSelect->execute([':id' =>$idInsertado]);
    $notificacion = $stmtSelect->fetch();

    echo json_encode([
        'ok'           => true,
        'notificacion' => $notificacion,
        'remitente'    => $remitente,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al guardar la notificación.']);
}