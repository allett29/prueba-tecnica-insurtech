<?php
// Lee el .env y abre la conexión a la base.

$env = parse_ini_file(__DIR__ . '/../../.env');

$conexion = new PDO(
    "mysql:host={$env['BD_HOST']};dbname={$env['BD_NOMBRE']};charset=utf8mb4",
    $env['BD_USUARIO'],
    $env['BD_CLAVE'],
    [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
);
