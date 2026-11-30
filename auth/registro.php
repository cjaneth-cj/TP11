<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/funciones.php';

iniciarSesionSegura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../public/index.php');
    exit;
}

$nombre   = trim($_POST['nombre'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    $_SESSION['auth_error'] = 'Completá nombre, un correo válido y una contraseña de al menos 6 caracteres.';
    header('Location: ../public/index.php');
    exit;
}

try {
    $stmtCheck = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE email = :email LIMIT 1');
    $stmtCheck->execute([':email' => $email]);
    if ($stmtCheck->fetch()) {
        $_SESSION['auth_error'] = 'Ese correo ya está registrado.';
        header('Location: ../public/index.php');
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmtInsert = $pdo->prepare(
        'INSERT INTO usuarios (nombre, email, password_hash) VALUES (:nombre, :email, :password_hash)'
    );
    $stmtInsert->execute([
        ':nombre'        => $nombre,
        ':email'         => $email,
        ':password_hash' => $hash,
    ]);

    $_SESSION['usuario_id']     = (int) $pdo->lastInsertId();
    $_SESSION['usuario_nombre'] = $nombre;
    $_SESSION['usuario_email']  = $email;

    header('Location: ../public/dashboard.php');
    exit;
} catch (PDOException $e) {
    $_SESSION['auth_error'] = 'No se pudo completar el registro.';
    header('Location: ../public/index.php');
    exit;
}