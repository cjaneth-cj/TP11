<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/funciones.php';

iniciarSesionSegura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/index.php');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    $_SESSION['auth_error'] = 'Ingresá un correo y contraseña válidos.';
    header('Location: ../public/index.php');
    exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT id_usuario, nombre, email, password_hash FROM usuarios WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
        $_SESSION['auth_error'] = 'Credenciales incorrectas.';
        header('Location: ../public/index.php');
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id']     = (int) $usuario['id_usuario'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_email']  = $usuario['email'];

    header('Location: ../public/dashboard.php');
    exit;
} catch (PDOException $e) {
    $_SESSION['auth_error'] = 'Error al iniciar sesión.';
    header('Location: ../public/index.php');
    exit;
}