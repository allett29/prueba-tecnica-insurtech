<?php
// API simulada de la aseguradora: recibe una cotización y devuelve su número de póliza.
// Es un sistema externo: no usa nuestra base, y nosotros solo la llamamos por HTTP.
//
// Respuestas: 201 emitida, 400 faltan datos, 404 ruta incorrecta, 503 no disponible

// Contesta en JSON y termina
function responder($codigo, $datos)
{
    http_response_code($codigo);
    header('Content-Type: application/json');
    echo json_encode($datos);
    exit;
}

// Solo existe una ruta: POST /emisiones
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SERVER['REQUEST_URI'] !== '/emisiones') {
    responder(404, ['error' => 'ruta no encontrada']);
}

// Lee el JSON que envía el cotizador
$datos = json_decode(file_get_contents('php://input'), true);

if (empty($datos['cotizacion_id']) || empty($datos['cedula']) || empty($datos['prima_total'])) {
    responder(400, ['error' => 'datos incompletos']);
}

// Falla al azar en 1 de cada 5 llamadas
if (random_int(1, 5) === 1) {
    responder(503, ['error' => 'servicio no disponible']);
}

// Si la cotización ya tiene póliza, devuelve la misma; si no, crea una
$archivo = __DIR__ . '/emisiones.json';  // aquí recuerda qué cotizaciones ya emitió
$polizas = is_file($archivo) ? json_decode(file_get_contents($archivo), true) : [];
$polizas[$datos['cotizacion_id']] ??= sprintf('POL-%06d', random_int(1, 999999));  // ??= solo asigna si no existe
file_put_contents($archivo, json_encode($polizas));

responder(201, ['numero_poliza' => $polizas[$datos['cotizacion_id']], 'estado' => 'EMITIDA']);
