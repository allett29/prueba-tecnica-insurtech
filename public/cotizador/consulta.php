<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mi póliza | Insurtech</title>
    <link rel="stylesheet" href="/lib/estilos.css">
    <script src="/lib/formulario.js" defer></script>
    <script src="consulta.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/../lib/encabezado.php'; ?>

    <main class="cotizador">
        <h1>Consulta tu póliza</h1>

        <!-- method="post": la cédula nunca debe quedar en la dirección de la página -->
        <form id="formulario" class="tarjeta" method="post" novalidate>
            <div class="campos una">
                <label>Código de la cotización o número de póliza
                    <input name="codigo" maxlength="10" autocapitalize="characters" autocomplete="off" required>
                    <small data-mensaje="Ingresa el código o el número de póliza"></small>
                </label>
                <label>Cédula
                    <input name="cedula" inputmode="numeric" pattern="\d{10}" maxlength="13" required>
                    <small data-mensaje="Ingresa tu cédula de 10 dígitos, no el RUC"></small>
                </label>
            </div>

            <button class="boton cotiza">Consultar</button>
            <p id="aviso" class="error" role="alert"></p>
        </form>

        <!-- Siempre visible: consulta.js cambia los guiones por los datos que envía el servidor -->
        <section id="resultado" class="tarjeta">
            <h2>Tu cotización</h2>
            <dl>
                <div><dt>Estado</dt><dd id="estado">—</dd></div>
                <div><dt>Póliza</dt><dd id="poliza">—</dd></div>
                <div><dt>Cliente</dt><dd id="cliente">—</dd></div>
                <div><dt>Auto</dt><dd id="auto">—</dd></div>
                <div><dt>Valor asegurado</dt><dd id="valor">—</dd></div>
                <div class="corte"><dt>Prima neta</dt><dd id="neta">—</dd></div>
                <div><dt>Recargo por uso comercial</dt><dd id="recargo_uso">—</dd></div>
                <div><dt>Recargo por deducible bajo</dt><dd id="recargo_deducible">—</dd></div>
                <div><dt>Contribuciones</dt><dd id="contribuciones">—</dd></div>
                <div><dt>Derechos de emisión</dt><dd id="derechos">—</dd></div>
                <div><dt>IVA</dt><dd id="iva">—</dd></div>
                <div><dt>Total</dt><dd id="total">—</dd></div>
            </dl>
            <p id="mensaje" role="status"></p>
            <button id="emitir" class="boton cotiza" hidden>Solicitar emisión</button>
        </section>
    </main>
</body>
</html>
