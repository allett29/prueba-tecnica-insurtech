<?php
// API simulada de la aseguradora: recibe una cotización y devuelve su número de póliza.

function responder($codigo, $datos)
{
    http_response_code($codigo);
    header('Content-Type: application/json');
    echo json_encode($datos);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SERVER['REQUEST_URI'] !== '/emisiones') {
    responder(404, ['error' => 'ruta no encontrada']);
}

$datos = json_decode(file_get_contents('php://input'), true);

if (empty($datos['cotizacion_id']) || empty($datos['cedula']) || empty($datos['prima_total'])) {
    responder(400, ['error' => 'datos incompletos']);
}

// Falla al azar en 1 de cada 5 llamadas
if (random_int(1, 5) === 1) {
    responder(503, ['error' => 'servicio no disponible']);
}

// Si la cotización ya tiene póliza, devuelve la misma; si no, crea una
$archivo = __DIR__ . '/emisiones.json';
$polizas = is_file($archivo) ? json_decode(file_get_contents($archivo), true) : [];
$polizas[$datos['cotizacion_id']] ??= sprintf('POL-%06d', count($polizas) + 1);
file_put_contents($archivo, json_encode($polizas));

responder(201, ['numero_poliza' => $polizas[$datos['cotizacion_id']], 'estado' => 'EMITIDA']);
