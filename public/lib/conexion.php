<?php
// Lee el .env y abre la conexión a la base.
// Quien incluye este archivo recibe dos variables: $env y $conexion.
// Dentro de una función, $conexion se usa con: global $conexion;

// El .env está fuera de public, así que no se puede abrir desde el navegador
$env = parse_ini_file(__DIR__ . '/../../.env');

$conexion = new PDO(
    "mysql:host={$env['BD_HOST']};dbname={$env['BD_NOMBRE']};charset=utf8mb4",
    $env['BD_USUARIO'],
    $env['BD_CLAVE'],
    [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // cada fila llega con los nombres de sus campos
        PDO::ATTR_EMULATE_PREPARES => false,               // los datos viajan aparte del SQL: evita inyección
    ]
);
