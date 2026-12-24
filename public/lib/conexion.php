<?php
// Lee el .env y abre la conexión a la base.
// Quien incluye este archivo recibe dos variables: $env y $conexion.
// Dentro de una función, $conexion se usa con: global $conexion;

// En desarrollo las claves están en el .env, fuera de public para que no se abra desde el navegador.
// Publicado no hay .env: son variables del servidor.
$archivo_env = __DIR__ . '/../../.env';
$env = is_file($archivo_env) ? parse_ini_file($archivo_env) : getenv();

$conexion = new PDO(
    "mysql:host={$env['BD_HOST']};dbname={$env['BD_NOMBRE']};charset=utf8mb4",
    $env['BD_USUARIO'],
    $env['BD_CLAVE'],
    [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // cada fila llega con los nombres de sus campos
        PDO::ATTR_EMULATE_PREPARES => false,               // los datos viajan aparte del SQL: evita inyección
    ]
);
