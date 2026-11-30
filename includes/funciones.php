<?php
declare(strict_types=1);

function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function requerirLogin(): void
{
    iniciarSesionSegura();
    if (empty($_SESSION['usuario_id'])) {
        header('Location: ../public/index.php');
        exit;
    }
}

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function tipoNotificacionValido(string $tipo): bool
{
    return in_array($tipo, ['mensaje', 'mencion', 'archivo', 'sistema'], true);
}