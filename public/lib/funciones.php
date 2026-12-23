<?php
// Funciones comunes del sistema.

// Códigos de las tablas que se usan aquí:
//   insutrubro: 1 porcentaje, 2 fijo
//   insurubros: 1 recargo comercial, 2 deducible bajo, 3 y 4 contribuciones,
//               5 derechos de emisión, 6 prima mínima, 7 IVA
//   insueverif: 1 cotiza, 2 inspección, 3 no asegurable, 4 deriva a asesor
//   insucotiz:  uso 1 particular, 2 comercial; deducible 1 estándar, 2 bajo

// Contesta en JSON y termina
function responder($datos, $codigo = 200)
{
    http_response_code($codigo);
    header('Content-Type: application/json');
    echo json_encode($datos);
    exit;
}

// Revisa que la cédula esté bien formada; no confirma que la persona exista
function cedula_valida($cedula)
{
    // 10 dígitos: provincia (01 a 24, o 30), tercer dígito de 0 a 5 y siete más
    if (!preg_match('/^(0[1-9]|1\d|2[0-4]|30)[0-5]\d{7}$/D', $cedula)) {
        return false;
    }

    $suma = 0;
    for ($i = 0; $i < 9; $i++) {
        $valor = $cedula[$i] * ($i % 2 === 0 ? 2 : 1);  // se multiplica por 2, 1, 2, 1...
        $suma += $valor > 9 ? $valor - 9 : $valor;      // si pasa de 9, se le resta 9
    }

    // Lo que falta para la siguiente decena debe ser igual al último dígito
    return (10 - $suma % 10) % 10 === (int) $cedula[9];
}

// Lee los rubros de la base. $rubros[7] es el IVA, porque 7 es su código en insurubros
function leer_rubros()
{
    global $conexion;
    $rubros = [];
    foreach ($conexion->query('SELECT * FROM insurubros') as $fila) {
        $rubros[$fila['rubros_cod_rubros']] = [
            'tipo' => $fila['rubros_cod_trubro'],            // 1 porcentaje, 2 fijo
            'valor' => (float) $fila['rubros_val_rubros'],  // la base lo entrega como texto
        ];
    }

    return $rubros;
}

// Busca en insutasat el rango de años del auto: devuelve su tasa y su código de insueverif
function leer_tasa($antiguedad)
{
    global $conexion;
    // El último rango no tiene límite: su "hasta" es NULL
    $consulta = $conexion->prepare(
        'SELECT tasat_por_tasa, tasat_cod_everif FROM insutasat
         WHERE tasat_ani_desde <= ? AND (tasat_ani_hasta >= ? OR tasat_ani_hasta IS NULL)'
    );
    $consulta->execute([$antiguedad, $antiguedad]);

    return $consulta->fetch();
}

// Devuelve la base, lo aplicado y el total de un rubro
function aplicar_rubro($rubro, $base)
{
    if ($rubro['tipo'] === 2) {  // fijo: vale lo mismo siempre
        return ['base' => null, 'aplicado' => $rubro['valor'], 'total' => $rubro['valor']];
    }

    // porcentaje: se calcula sobre la base
    return ['base' => $base, 'aplicado' => $rubro['valor'], 'total' => round($base * $rubro['valor'] / 100, 2)];
}

// Calcula el precio completo. $detalle guarda cada rubro con su código, igual que insudcotiz
function calcular_prima($valor, $tasa, $uso, $deducible, $rubros)
{
    $neta = max(round($valor * $tasa / 100, 2), $rubros[6]['valor']);  // nunca menos que la prima mínima
    $detalle = [];

    if ($uso === 2) {  // comercial
        $detalle[1] = aplicar_rubro($rubros[1], $neta);  // recargo comercial
    }
    if ($deducible === 2) {  // bajo
        $detalle[2] = aplicar_rubro($rubros[2], $neta);  // recargo por deducible bajo
    }
    $detalle[3] = aplicar_rubro($rubros[3], $neta);  // primera contribución
    $detalle[4] = aplicar_rubro($rubros[4], $neta);  // segunda contribución
    $detalle[5] = aplicar_rubro($rubros[5], $neta);  // derechos de emisión

    $subtotal = $neta + array_sum(array_column($detalle, 'total'));  // prima neta más todos los rubros
    $detalle[7] = aplicar_rubro($rubros[7], round($subtotal, 2));    // IVA sobre el subtotal

    $total = round($subtotal + $detalle[7]['total'], 2);

    return ['prima_neta' => $neta, 'detalle' => $detalle, 'total' => $total];
}
