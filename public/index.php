<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Insurtech</title>
    <link rel="stylesheet" href="lib/estilos.css">
</head>
<body>
    <!-- Encabezado: marca a la izquierda, menú al centro y login a la derecha -->
    <header>
        <a class="marca" href="index.php">Insurtech</a>
        <!-- Los que dicen "Próximamente" todavía no llevan a ninguna página -->
        <nav>
            <div class="menu">
                <button>Cotiza</button>
                <div class="submenu">
                    <a href="cotizador/cotizador.php">Cotizador en línea</a>
                    <span title="Próximamente">Contacta a un asesor</span>
                </div>
            </div>
            <div class="menu">
                <button>Consulta</button>
                <div class="submenu">
                    <span title="Próximamente">Mi póliza</span>
                </div>
            </div>
            <span class="proximo" title="Próximamente">Reporte</span>
        </nav>
        <button class="boton" title="Próximamente" disabled>Login</button>
    </header>
    <!-- Portada: la imagen de fondo está en estilos.css -->
    <section class="portada">
        <h1>Tu próximo viaje, asegurado.</h1>
        <ul>
            <li>Precio detallado, sin cargos ocultos</li>
            <li>Cotiza sin registrarte</li>
            <li>Solicita tu póliza en línea</li>
            <li>Tus datos, protegidos</li>
        </ul>
        <a class="boton cotiza" href="cotizador/cotizador.php">Cotiza ahora</a>
    </section>
</body>
</html>
