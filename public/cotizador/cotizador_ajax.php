<?php
// API del cotizador: siempre recibe por POST y siempre contesta en JSON.
//
// Códigos de las tablas que se usan aquí:
//   insueverif: 1 cotiza, 2 inspección, 3 no asegurable, 4 deriva a asesor
//   insuecotiz: 1 cotizada, 2 en inspección, 3 rechazada, 4 emitiendo, 5 emitida, 6 error

require __DIR__ . '/../lib/funciones.php';

// Si algo falla, el cliente ve un mensaje general y el detalle queda en el registro, sin datos personales
set_exception_handler(function ($error) {
    error_log(get_class($error) . ' ' . $error->getCode() . ' en ' . $error->getFile() . ':' . $error->getLine());
    responder(['mensaje' => 'Ocurrió un error, intenta de nuevo', 'reintentar' => true], 500);
});

require __DIR__ . '/../lib/conexion.php';

switch ($_POST['accion'] ?? '') {
    case 'calcular':
        calcular();
        break;
    case 'cotizar':
        cotizar();
        break;
    case 'consultar':
        consultar();
        break;
    case 'emitir':
        emitir($env['ASEGURADORA_URL']);
        break;
    default:
        responder(['mensaje' => 'Acción no válida'], 404);
}

// Muestra el precio mientras se llena el formulario; no guarda nada ni pide datos personales
function calcular()
{
    $datos = leer_formulario();
    $errores = array_intersect_key(validar($datos), ['anio' => 1, 'valor' => 1, 'uso' => 1, 'deducible' => 1]);
    if ($errores) {
        responder(['mensaje' => 'Revisa los datos', 'errores' => $errores], 422);
    }

    responder(evaluar($datos));
}

// Valida todo, calcula y guarda la cotización
function cotizar()
{
    $datos = leer_formulario();
    $errores = validar($datos);
    if ($errores) {
        responder(['mensaje' => 'Revisa los datos', 'errores' => $errores], 422);
    }

    $evaluacion = evaluar($datos);
    $codigo = guardar($datos, $evaluacion);

    responder(['codigo' => $codigo] + $evaluacion, 201);
}

// Los campos que no lleguen quedan vacíos y fallan en la validación
function leer_formulario()
{
    $campos = ['nombres', 'apellidos', 'cedula', 'correo', 'marca', 'modelo', 'anio', 'valor', 'uso', 'deducible', 'acepta'];

    return array_map('trim', $_POST) + array_fill_keys($campos, '');
}

// Decide si el auto cotiza y calcula su precio
function evaluar($datos)
{
    global $conexion;
    $valor = (float) $datos['valor'];

    // La antigüedad decide primero; si el auto cotiza, se revisa que el valor esté en el rango
    $tasa = leer_tasa(max(0, date('Y') - (int) $datos['anio']));  // un modelo del próximo año cuenta como 0
    $verificacion = $tasa['tasat_cod_everif'];
    $limite = $conexion->query('SELECT * FROM insuvalasg')->fetch();
    if ($verificacion === 1 && ($valor < $limite['valasg_val_min'] || $valor > $limite['valasg_val_max'])) {
        $verificacion = 4;
    }

    $estado = 1;
    $motivo = null;
    $prima = ['prima_neta' => null, 'detalle' => [], 'total' => null];

    if ($verificacion === 1) {
        $prima = calcular_prima($valor, $tasa['tasat_por_tasa'], (int) $datos['uso'], (int) $datos['deducible'], leer_rubros());
    } elseif ($verificacion === 2) {
        $estado = 2;
        $motivo = 'Tu auto necesita una inspección previa';
    } elseif ($verificacion === 3) {
        $estado = 3;
        $motivo = 'No podemos asegurar autos de esta antigüedad';
    } else {
        $estado = 3;
        $motivo = 'Este valor no se cotiza en línea, un asesor te contactará';
    }

    return ['estado' => $estado, 'motivo' => $motivo, 'tasa' => $tasa['tasat_por_tasa']] + $prima;
}

// Muestra una cotización guardada, con la cédula y el correo tapados
function consultar()
{
    global $conexion;
    $fila = buscar();

    // Los rubros cobrados, ordenados por su código
    $consulta = $conexion->prepare(
        'SELECT dcotiz_cod_rubros, dcotiz_val_base AS base, dcotiz_val_aplic AS aplicado, dcotiz_val_total AS total
         FROM insudcotiz WHERE dcotiz_cod_cotiz = ? ORDER BY dcotiz_cod_rubros'
    );
    $consulta->execute([$fila['cotiz_cod_cotiz']]);

    responder([
        'codigo' => $fila['cotiz_cod_cotiz'],
        'estado' => $fila['cotiz_cod_ecotiz'],
        'motivo' => $fila['cotiz_mot_cotiz'],
        'poliza' => $fila['cotiz_num_poliz'],
        'cliente' => $fila['clien_nom_clien'] . ' ' . $fila['clien_ape_clien'],
        'cedula' => substr($fila['clien_ced_clien'], 0, 2) . '******' . substr($fila['clien_ced_clien'], -2),  // 17******65
        'correo' => preg_replace('/^(.).*@/', '$1***@', $fila['clien_cor_clien']),                             // l***@ejemplo.com
        'auto' => $fila['vehi_mar_vehi'] . ' ' . $fila['vehi_mod_vehi'] . ' ' . $fila['vehi_ani_vehi'],
        'valor' => $fila['cotiz_val_aseg'],
        'prima_neta' => $fila['cotiz_pri_neta'],
        'detalle' => $consulta->fetchAll(PDO::FETCH_UNIQUE),  // el código del rubro queda como índice
        'total' => $fila['cotiz_val_total'],
    ]);
}

// Pide la póliza a la aseguradora
function emitir($url)
{
    global $conexion;
    $fila = buscar();
    $codigo = $fila['cotiz_cod_cotiz'];

    apartar($codigo, $fila['cotiz_cod_vehi']);
    $poliza = pedir_poliza($url, $codigo, $fila['clien_ced_clien'], (float) $fila['cotiz_val_total']);

    // Solo queda emitida si la aseguradora entregó el número; cualquier otra cosa es error y se puede reintentar
    $estado = $poliza ? 5 : 6;
    $motivo = $poliza ? null : 'La aseguradora no confirmó la emisión';
    $conexion->prepare('UPDATE insucotiz SET cotiz_cod_ecotiz = ?, cotiz_num_poliz = ?, cotiz_mot_cotiz = ? WHERE cotiz_cod_cotiz = ?')
        ->execute([$estado, $poliza, $motivo, $codigo]);

    if ($poliza) {
        responder(['codigo' => $codigo, 'estado' => 5, 'poliza' => $poliza]);
    }
    responder(['mensaje' => 'No pudimos confirmar la emisión, intenta de nuevo', 'reintentar' => true], 503);
}

// Deja la cotización en 4 (emitiendo) antes de llamar a la aseguradora, para que nadie más la emita a la vez
function apartar($codigo, $vehiculo)
{
    global $conexion;
    $conexion->beginTransaction();

    // FOR UPDATE: si llegan dos solicitudes del mismo auto, la segunda espera aquí hasta que termine la primera
    $consulta = $conexion->prepare(
        'SELECT cotiz_cod_cotiz, cotiz_cod_ecotiz, cotiz_num_poliz, cotiz_fec_actu > NOW() - INTERVAL 1 MINUTE AS reciente
         FROM insucotiz WHERE cotiz_cod_vehi = ? FOR UPDATE'
    );
    $consulta->execute([$vehiculo]);

    foreach ($consulta->fetchAll() as $cotizacion) {
        $estado = $cotizacion['cotiz_cod_ecotiz'];

        if ($estado === 5) {
            responder(['mensaje' => 'Este auto ya tiene la póliza ' . $cotizacion['cotiz_num_poliz']], 409);
        }
        if ($cotizacion['cotiz_cod_cotiz'] !== $codigo) {
            // Otra cotización del auto quedó sin confirmar: pudo haberse emitido, así que se termina esa primero
            if ($estado === 4 || $estado === 6) {
                responder(['mensaje' => 'Este auto tiene una emisión pendiente con el código ' . $cotizacion['cotiz_cod_cotiz']], 409);
            }
        } elseif ($estado === 2 || $estado === 3) {
            responder(['mensaje' => 'Esta cotización no se puede emitir'], 409);
        } elseif ($estado === 4 && $cotizacion['reciente']) {  // pasado un minuto se da por caída y se puede reintentar
            responder(['mensaje' => 'La emisión ya está en proceso, intenta en un minuto', 'reintentar' => true], 409);
        }
    }

    $conexion->prepare('UPDATE insucotiz SET cotiz_cod_ecotiz = 4, cotiz_fec_actu = NOW() WHERE cotiz_cod_cotiz = ?')->execute([$codigo]);
    $conexion->commit();
}

// Llama a la aseguradora; devuelve el número de póliza, o null si falló o no respondió
function pedir_poliza($url, $codigo, $cedula, $total)
{
    $pedido = curl_init($url);
    curl_setopt_array($pedido, [
        CURLOPT_POSTFIELDS => json_encode(['cotizacion_id' => $codigo, 'cedula' => $cedula, 'prima_total' => $total]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,  // devuelve la respuesta en lugar de imprimirla
        CURLOPT_TIMEOUT => 10,           // segundos que se espera como máximo
    ]);
    $respuesta = json_decode((string) curl_exec($pedido), true);

    return curl_getinfo($pedido, CURLINFO_RESPONSE_CODE) === 201 ? ($respuesta['numero_poliza'] ?? null) : null;
}

// Busca por código o número de póliza, siempre junto con la cédula: así nadie ve la cotización de otra persona
function buscar()
{
    global $conexion;
    $consulta = $conexion->prepare(
        'SELECT * FROM insucotiz
         JOIN insuvehi ON vehi_cod_vehi = cotiz_cod_vehi
         JOIN insuclien ON clien_cod_clien = vehi_cod_clien
         WHERE (cotiz_cod_cotiz = ? OR cotiz_num_poliz = ?) AND clien_ced_clien = ?'
    );
    $codigo = trim($_POST['codigo'] ?? '');
    $consulta->execute([$codigo, $codigo, trim($_POST['cedula'] ?? '')]);
    $fila = $consulta->fetch();

    if (!$fila) {  // el mismo mensaje si falla el código o la cédula, para no dar pistas
        responder(['mensaje' => 'No encontramos una cotización con esos datos'], 404);
    }

    return $fila;
}

// Devuelve los errores por campo; si no hay, devuelve un arreglo vacío
function validar($datos)
{
    $errores = [];

    foreach (['nombres', 'apellidos', 'marca', 'modelo'] as $campo) {
        if ($datos[$campo] === '' || mb_strlen($datos[$campo]) > 100) {
            $errores[$campo] = 'Completa este campo, máximo 100 letras';
        }
    }
    if (!cedula_valida($datos['cedula'])) {
        $errores['cedula'] = 'Ingresa tu cédula de 10 dígitos, no el RUC';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) || strlen($datos['correo']) > 100) {
        $errores['correo'] = 'Ingresa un correo válido';
    }
    if (!preg_match('/^\d{4}$/', $datos['anio']) || $datos['anio'] < 1950 || $datos['anio'] > date('Y') + 1) {
        $errores['anio'] = 'Ingresa un año válido';
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $datos['valor']) || $datos['valor'] <= 0) {
        $errores['valor'] = 'Ingresa el valor en dólares, sin comas';
    }
    if (!in_array($datos['uso'], ['1', '2'], true)) {
        $errores['uso'] = 'Elige el uso del auto';
    }
    if (!in_array($datos['deducible'], ['1', '2'], true)) {
        $errores['deducible'] = 'Elige el deducible';
    }
    if ($datos['acepta'] !== '1') {
        $errores['acepta'] = 'Debes autorizar el uso de tus datos';
    }

    return $errores;
}

// Guarda cliente, auto, cotización y detalle: se guarda todo o nada
function guardar($datos, $evaluacion)
{
    global $conexion;
    $conexion->beginTransaction();  // si algo falla antes del commit, la base deshace todo

    // Si la cédula ya existe se usa ese cliente, sin cambiar sus datos: no hay login para saber quién escribe
    $consulta = $conexion->prepare('SELECT clien_cod_clien FROM insuclien WHERE clien_ced_clien = ?');
    $consulta->execute([$datos['cedula']]);
    $cliente = $consulta->fetchColumn();
    if (!$cliente) {
        $conexion->prepare('INSERT INTO insuclien (clien_ced_clien, clien_nom_clien, clien_ape_clien, clien_cor_clien) VALUES (?, ?, ?, ?)')
            ->execute([$datos['cedula'], $datos['nombres'], $datos['apellidos'], $datos['correo']]);
        $cliente = $conexion->lastInsertId();
    }

    // Lo mismo con el auto: igual cliente, marca, modelo y año es el mismo auto
    $auto = [$cliente, $datos['marca'], $datos['modelo'], $datos['anio']];
    $consulta = $conexion->prepare('SELECT vehi_cod_vehi FROM insuvehi WHERE vehi_cod_clien = ? AND vehi_mar_vehi = ? AND vehi_mod_vehi = ? AND vehi_ani_vehi = ?');
    $consulta->execute($auto);
    $vehiculo = $consulta->fetchColumn();
    if (!$vehiculo) {
        $conexion->prepare('INSERT INTO insuvehi (vehi_cod_clien, vehi_mar_vehi, vehi_mod_vehi, vehi_ani_vehi) VALUES (?, ?, ?, ?)')
            ->execute($auto);
        $vehiculo = $conexion->lastInsertId();
    }

    $codigo = nuevo_codigo();
    $conexion->prepare(
        'INSERT INTO insucotiz (cotiz_cod_cotiz, cotiz_cod_vehi, cotiz_cod_ecotiz, cotiz_val_aseg, cotiz_uso_vehi, cotiz_tip_deduc,
                                cotiz_por_tasa, cotiz_pri_neta, cotiz_val_total, cotiz_mot_cotiz, cotiz_fec_acept)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    )->execute([$codigo, $vehiculo, $evaluacion['estado'], $datos['valor'], $datos['uso'], $datos['deducible'],
                $evaluacion['tasa'], $evaluacion['prima_neta'], $evaluacion['total'], $evaluacion['motivo']]);

    // Una fila por cada rubro cobrado; si no hubo precio, el detalle está vacío
    $consulta = $conexion->prepare('INSERT INTO insudcotiz VALUES (?, ?, ?, ?, ?)');
    foreach ($evaluacion['detalle'] as $rubro => $fila) {
        $consulta->execute([$codigo, $rubro, $fila['base'], $fila['aplicado'], $fila['total']]);
    }

    $conexion->commit();

    return $codigo;
}

// Código de 8 letras y números al azar, sin 0, O, 1 ni I para que no se confundan
function nuevo_codigo()
{
    $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $codigo = '';
    for ($i = 0; $i < 8; $i++) {
        $codigo .= $letras[random_int(0, 31)];
    }

    return $codigo;
}
