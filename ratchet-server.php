<?php
declare(strict_types=1);

use Ratchet\ConnectionInterface;
use Ratchet\Http\HttpServer;
use Ratchet\MessageComponentInterface;
use Ratchet\Server\IoServer;
use Ratchet\WebSocket\WsServer;

require __DIR__ . '/vendor/autoload.php';

final class NotificacionesServer implements MessageComponentInterface
{
    /** @var SplObjectStorage<ConnectionInterface, array> */
    private SplObjectStorage $clientes;

    private const TIPOS_VALIDOS = ['mensaje', 'mencion', 'archivo', 'sistema'];

    public function __construct()
    {
        $this->clientes = new SplObjectStorage();
    }

    public function onOpen(ConnectionInterface $conn): void
    {
        $this->clientes->attach($conn, [
            'conectado_en' => date('Y-m-d H:i:s'),
        ]);
        echo "Nueva conexión ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        $data = json_decode((string) $msg, true);
        if (!is_array($data)) {
            $from->send(json_encode([
                'error' => 'Formato JSON inválido.',
            ], JSON_UNESCAPED_UNICODE));
            return;
        }

        $tipo    = (string) ($data['tipo'] ?? 'mensaje');
        $mensaje = trim((string) ($data['mensaje'] ?? ''));

        if ($mensaje === '' || !in_array($tipo, self::TIPOS_VALIDOS, true)) {
            $from->send(json_encode([
                'error' => 'Notificación inválida: revisá tipo y mensaje.',
            ], JSON_UNESCAPED_UNICODE));
            return;
        }

        $payload = json_encode([
            'id'         => $data['id'] ?? null,
            'tipo'       => $tipo,
            'mensaje'    => $mensaje,
            'remitente'  => (string) ($data['remitente'] ?? 'Usuario'),
            'datos_extra'=> $data['datos_extra'] ?? null,
            'fecha'      => (string) ($data['fecha'] ?? date('H:i:s')),
        ], JSON_UNESCAPED_UNICODE);

        foreach ($this->clientes as $cliente) {
            if ($from !== $cliente) {
                $cliente->send($payload);
            }
        }
    }

    public function onClose(ConnectionInterface $conn): void
    {
        $this->clientes->detach($conn);
        echo "Conexión cerrada ({$conn->resourceId})\n";
    }

    public function onError(ConnectionInterface $conn, \Throwable $e): void
    {
        echo "Error en conexión {$conn->resourceId}: {$e->getMessage()}\n";
        $conn->close();
    }
}

$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new NotificacionesServer()
        )
    ),
    8080,
    '0.0.0.0'
);

echo "Servidor WebSocket escuchando en ws://localhost:8080/notificaciones\n";
$server->run();