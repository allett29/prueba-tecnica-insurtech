<?php // Encabezado: marca a la izquierda, menú al centro y login a la derecha. Lo incluyen todas las páginas ?>
<header>
    <a class="marca" href="/index.php">Insurtech</a>
    <?php // Los que dicen "Próximamente" todavía no llevan a ninguna página ?>
    <nav>
        <div class="menu">
            <button>Cotiza</button>
            <div class="submenu">
                <a href="/cotizador/cotizador.php">Cotizador en línea</a>
                <span title="Próximamente">Contacta a un asesor</span>
            </div>
        </div>
        <div class="menu">
            <button>Consulta</button>
            <div class="submenu">
                <a href="/cotizador/consulta.php">Mi póliza</a>
            </div>
        </div>
        <span class="proximo" title="Próximamente">Reporte</span>
    </nav>
    <button class="boton" title="Próximamente" disabled>Login</button>
</header>
