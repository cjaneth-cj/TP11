<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

iniciarSesionSegura();

if (!empty($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errorAuth = $_SESSION['auth_error'] ?? null;
unset($_SESSION['auth_error']);
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tienda Nexo · Central de Avisos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="styles.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center p-3">
  <div class="card auth-card border-0">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <span class="badge text-bg-info text-dark mb-2">Tienda Nexo · Ops en Vivo</span>
        <h1 class="h4 fw-bold mb-1">Central de Notificaciones</h1>
        <p class="text-body-secondary small mb-0">Ingresá con tu cuenta del equipo para ver pedidos y avisos al instante</p>
      </div>

      <?php if ($errorAuth): ?>
        <div class="alert alert-danger py-2 small" role="alert">
          <?= escapar((string) $errorAuth) ?>
        </div>
      <?php endif; ?>

      <ul class="nav nav-pills nav-fill mb-3" id="authTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" id="login-tab" data-bs-toggle="pill" data-bs-target="#login-pane" type="button" role="tab">
            Iniciar sesión
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="registro-tab" data-bs-toggle="pill" data-bs-target="#registro-pane" type="button" role="tab">
            Alta de operador
          </button>
        </li>
      </ul>

      <div class="tab-content" id="authTabsContent">
        <div class="tab-pane fade show active" id="login-pane" role="tabpanel">
          <form action="../auth/login.php" method="POST">
            <div class="mb-3">
              <label for="loginEmail" class="form-label">Correo del equipo</label>
              <input type="email" class="form-control" id="loginEmail" name="email" required placeholder="ventas@tiendanexo.com.ar">
            </div>
            <div class="mb-3">
              <label for="loginPassword" class="form-label">Contraseña</label>
              <input type="password" class="form-control" id="loginPassword" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary w-100">Entrar al tablero</button>
          </form>
        </div>

        <div class="tab-pane fade" id="registro-pane" role="tabpanel">
          <form action="../auth/registro.php" method="POST">
            <div class="mb-3">
              <label for="regNombre" class="form-label">Nombre y rol</label>
              <input type="text" class="form-control" id="regNombre" name="nombre" required placeholder="Lucía · Mostrador / Depósito">
            </div>
            <div class="mb-3">
              <label for="regEmail" class="form-label">Correo electrónico</label>
              <input type="email" class="form-control" id="regEmail" name="email" required placeholder="lucia@tiendanexo.com.ar">
            </div>
            <div class="mb-3">
              <label for="regPassword" class="form-label">Contraseña (mín. 6 caracteres)</label>
              <input type="password" class="form-control" id="regPassword" name="password" minlength="6" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-success w-100">Registrar operador</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>