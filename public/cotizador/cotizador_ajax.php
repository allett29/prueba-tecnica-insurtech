<?php
// API del cotizador: siempre recibe por POST y siempre contesta en JSON.
//
// Códigos de las tablas que se usan aquí:
//   insueverif: 1 cotiza, 2 inspección, 3 no asegurable, 4 deriva a asesor
//   insuecotiz: 1 cotizada, 2 en inspección, 3 rechazada

require __DIR__ . '/../lib/funciones.php';

// Si algo falla, el cliente ve un mensaje general y el detalle queda en el registro, sin datos personales
set_exception_handler(function ($error) {
    error_log(get_class($error) . ' ' . $error->getCode() . ' en ' . $error->getFile() . ':' . $error->getLine());
    responder(['mensaje' => 'Ocurrió un error, intenta de nuevo'], 500);
});

require __DIR__ . '/../lib/conexion.php';

switch ($_POST['accion'] ?? '') {
    case 'cotizar':
        cotizar($conexion);
        break;
    default:
        responder(['mensaje' => 'Acción no válida'], 404);
}

function cotizar($conexion)
{
    // Los campos que no lleguen quedan vacíos y fallan en la validación
    $campos = ['nombres', 'apellidos', 'cedula', 'correo', 'marca', 'modelo', 'anio', 'valor', 'uso', 'deducible', 'acepta'];
    $datos = array_map('trim', $_POST) + array_fill_keys($campos, '');

    $errores = validar($datos);
    if ($errores) {
        responder(['mensaje' => 'Revisa los datos', 'errores' => $errores], 422);
    }

    $anio = (int) $datos['anio'];
    $valor = (float) $datos['valor'];
    $uso = (int) $datos['uso'];
    $deducible = (int) $datos['deducible'];

    // La antigüedad decide primero; si el auto cotiza, se revisa que el valor esté en el rango
    $tasa = leer_tasa($conexion, max(0, date('Y') - $anio));  // un modelo del próximo año cuenta como 0
    $verificacion = $tasa['tasat_cod_everif'];
    $limite = $conexion->query('SELECT * FROM insuvalasg')->fetch();
    if ($verificacion === 1 && ($valor < $limite['valasg_val_min'] || $valor > $limite['valasg_val_max'])) {
        $verificacion = 4;
    }

    $estado = 1;
    $motivo = null;
    $prima = ['prima_neta' => null, 'detalle' => [], 'total' => null];

    if ($verificacion === 1) {
        $prima = calcular_prima($valor, $tasa['tasat_por_tasa'], $uso, $deducible, leer_rubros($conexion));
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

    $codigo = guardar($conexion, $datos, $estado, $motivo, $tasa['tasat_por_tasa'], $prima);

    responder(['codigo' => $codigo, 'estado' => $estado, 'motivo' => $motivo] + $prima, 201);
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
function guardar($conexion, $datos, $estado, $motivo, $tasa, $prima)
{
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
    )->execute([$codigo, $vehiculo, $estado, $datos['valor'], $datos['uso'], $datos['deducible'],
                $tasa, $prima['prima_neta'], $prima['total'], $motivo]);

    // Una fila por cada rubro cobrado; si no hubo precio, el detalle está vacío
    $consulta = $conexion->prepare('INSERT INTO insudcotiz VALUES (?, ?, ?, ?, ?)');
    foreach ($prima['detalle'] as $rubro => $fila) {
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
