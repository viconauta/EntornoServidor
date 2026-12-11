<?php
declare(strict_types=1);

$usar_https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $usar_https,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

function es_administrador(): bool
{
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'administrador';
}

function es_socio(): bool
{
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'socio';
}

function exigir_acceso(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: acceder.php');
        exit;
    }
}

function exigir_administrador(): void
{
    if (!es_administrador()) {
        header('Location: ../index.php');
        exit;
    }
}

function exigir_socio(): void
{
    if (!es_socio()) {
        header('Location: ../index.php');
        exit;
    }
}
