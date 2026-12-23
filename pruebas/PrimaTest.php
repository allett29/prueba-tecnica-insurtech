<?php
// Casos de prueba del cálculo de la prima y de la cédula.
// Las tasas y los rubros se leen de la base; los autos de prueba son inventados.
// Se ejecuta con: composer test
//
// assertSame(esperado, obtenido): los dos deben ser iguales
// assertTrue / assertFalse:       debe dar verdadero / falso
//
// Códigos: uso 1 particular, 2 comercial; deducible 1 estándar, 2 bajo

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../public/lib/funciones.php';

class PrimaTest extends TestCase
{
    private $conexion;
    private $rubros;

    // PHPUnit lo ejecuta solo, antes de cada prueba: abre la base y lee los rubros
    protected function setUp(): void
    {
        require __DIR__ . '/../public/lib/conexion.php';  // deja lista la variable $conexion
        $this->conexion = $conexion;
        $this->rubros = leer_rubros($conexion);
    }

    // Atajo para no repetir: busca la tasa según los años y calcula la prima
    private function prima($valor, $anios, $uso, $deducible)
    {
        $tasa = leer_tasa($this->conexion, $anios)['tasat_por_tasa'];

        return calcular_prima($valor, $tasa, $uso, $deducible, $this->rubros);
    }

    // ¿El precio sale bien? Los totales esperados se calcularon a mano
    public function test_totales()
    {
        //                 esperado             valor  años uso deducible
        $this->assertSame(768.89, $this->prima(20000, 3, 1, 1)['total']);  // particular, estándar: sin recargos
        $this->assertSame(827.77, $this->prima(20000, 3, 1, 2)['total']);  // mismo auto con deducible bajo: +8 %
        $this->assertSame(406.78, $this->prima(8000, 3, 2, 2)['total']);   // comercial y bajo: los dos recargos
        $this->assertSame(493.81, $this->prima(10000, 8, 1, 1)['total']);  // auto de 8 años: usa la otra tasa
    }

    // ¿La prima neta sube al mínimo? 5.000 al 3,2 % da 160 y debe quedar en 250
    public function test_prima_minima()
    {
        $this->assertSame(250.0, $this->prima(5000, 3, 1, 1)['prima_neta']);
    }

    // ¿Las líneas que ve el cliente suman exactamente el total?
    public function test_detalle_suma_total()
    {
        $prima = $this->prima(12345, 8, 2, 2);  // valor poco redondo, para que haya decimales
        $suma = $prima['prima_neta'] + array_sum(array_column($prima['detalle'], 'total'));

        $this->assertSame($prima['total'], round($suma, 2));
    }

    // ¿Cada edad cae en su rango? Se prueban los bordes, que es donde suele fallar
    // Códigos de insueverif: 1 cotiza, 2 inspección, 3 no asegurable
    public function test_antiguedad()
    {
        $this->assertSame(1, leer_tasa($this->conexion, 0)['tasat_cod_everif']);   // auto nuevo
        $this->assertSame(1, leer_tasa($this->conexion, 5)['tasat_cod_everif']);   // último año de la primera tasa
        $this->assertSame(1, leer_tasa($this->conexion, 10)['tasat_cod_everif']);  // último año que cotiza
        $this->assertSame(2, leer_tasa($this->conexion, 11)['tasat_cod_everif']);  // primero que va a inspección
        $this->assertSame(2, leer_tasa($this->conexion, 15)['tasat_cod_everif']);  // último que va a inspección
        $this->assertSame(3, leer_tasa($this->conexion, 16)['tasat_cod_everif']);  // ya no es asegurable
    }

    // ¿Acepta una cédula correcta y rechaza las malas?
    public function test_cedula()
    {
        $this->assertTrue(cedula_valida('1710034065'));      // correcta
        $this->assertFalse(cedula_valida('1710034066'));     // el último dígito no corresponde
        $this->assertFalse(cedula_valida('9910034065'));     // no existe la provincia 99
        $this->assertFalse(cedula_valida('1710034065001'));  // es un RUC, tiene 13 dígitos
    }
}
