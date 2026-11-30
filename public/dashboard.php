<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

requerirLogin();

$usuarioNombre = (string) ($_SESSION['usuario_nombre'] ?? 'Operador');
$usuarioEmail  = (string) ($_SESSION['usuario_email'] ?? '');
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tienda Nexo · Avisos en Tiempo Real</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="styles.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand-lg border-bottom sticky-top">
    <div class="container">
      <a class="navbar-brand fw-semibold" href="dashboard.php">
        Tienda Nexo · Avisos
      </a>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span id="estadoWs" class="badge rounded-pill text-bg-secondary estado-badge">Conectando...</span>
        <span class="badge rounded-pill text-bg-primary">
          Avisos: <span id="contadorNoLeidas">0</span>
        </span>
        <button id="btnTema" type="button" class="btn btn-outline-secondary btn-sm">
          Cambiar tema
        </button>
        <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">Cerrar sesión</a>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="card border-0">
          <div class="card-body p-4">
            <h1 class="h5 fw-bold mb-1">Emitir aviso de tienda</h1>
            <p class="text-body-secondary small mb-3">
              Operador activo: <strong><?= escapar($usuarioNombre) ?></strong> (<?= escapar($usuarioEmail) ?>)
            </p>

            <form id="formNotificacion">
              <div class="mb-3">
                <label for="tipoNotificacion" class="form-label">Categoría del aviso</label>
                <select class="form-select" id="tipoNotificacion" name="tipo">
                  <option value="mensaje">Pedido / Consulta de cliente</option>
                  <option value="mencion">Mención a sector o compañero</option>
                  <option value="archivo">Comprobante, remito o catálogo</option>
                  <option value="sistema">Alerta de stock o caja</option>
                </select>
              </div>

                <div class="mb-3">
                <label for="textoNotificacion" class="form-label">Detalle del aviso</label>
                <textarea class="form-control" id="textoNotificacion" name="mensaje" rows="3" required placeholder="Ej.: Encargo #312 listo (2 resmas A4 + carpetas), pasar a retirar por caja."></textarea>
              </div>

              <div class="mb-3">
                <label for="datosExtra" class="form-label">Referencia adicional (opcional)</label>
                <input type="text" class="form-control" id="datosExtra" name="datos_extra" placeholder="Ej.: #312, @Mostrador, presupuesto_312.pdf, Stock < 6 u.">
              </div>
              
              <button type="submit" class="btn btn-primary w-100">
                Enviar y emitir en vivo
              </button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="card border-0">
          <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
              <h2 class="h5 fw-bold mb-0">Feed de tienda en vivo</h2>
              <select id="filtroTipo" class="form-select form-select-sm w-auto" aria-label="Filtrar por categoría">
                <option value="todos">Todas las categorías</option>
                <option value="mensaje">Pedidos / Mensajes</option>
                <option value="mencion">Menciones</option>
                <option value="archivo">Comprobantes / Archivos</option>
                <option value="sistema">Alertas de sistema</option>
              </select>
            </div>

            <div id="listaNotificaciones" class="notif-feed">
              <div class="text-center text-body-secondary py-4">Cargando avisos de la tienda...</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <div
    id="appConfig"
    data-ws-url="ws://localhost:8080/notificaciones"
    data-usuario-nombre="<?= escapar($usuarioNombre) ?>"
    hidden
  ></div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="ws.js"></script>
</body>
</html>