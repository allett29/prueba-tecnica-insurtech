<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cotiza tu seguro | Insurtech</title>
    <link rel="stylesheet" href="/lib/estilos.css">
    <script src="/lib/formulario.js" defer></script>
    <script src="cotizador.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/../lib/encabezado.php'; ?>

    <main class="cotizador">
        <h1>Cotiza tu seguro</h1>

        <!-- novalidate: los errores los muestra cotizador.js debajo de cada campo, con el texto de data-mensaje -->
        <form id="formulario" class="tarjeta" method="post" novalidate>
            <h2>Tus datos</h2>
            <div class="campos">
                <label>Nombres
                    <input name="nombres" maxlength="100" autocomplete="given-name" required>
                    <small data-mensaje="Completa este campo"></small>
                </label>
                <label>Apellidos
                    <input name="apellidos" maxlength="100" autocomplete="family-name" required>
                    <small data-mensaje="Completa este campo"></small>
                </label>
                <label>Cédula
                    <input name="cedula" inputmode="numeric" pattern="\d{10}" maxlength="13" required>
                    <small data-mensaje="Ingresa tu cédula de 10 dígitos, no el RUC"></small>
                </label>
                <label>Correo
                    <input name="correo" type="email" maxlength="100" autocomplete="email" required>
                    <small data-mensaje="Ingresa un correo válido"></small>
                </label>
            </div>

            <h2>Tu auto</h2>
            <!-- Año y valor son de texto: un campo numérico cambia solo al mover la rueda del mouse -->
            <div class="campos">
                <label>Marca
                    <input name="marca" maxlength="100" required>
                    <small data-mensaje="Completa este campo"></small>
                </label>
                <label>Modelo
                    <input name="modelo" maxlength="100" required>
                    <small data-mensaje="Completa este campo"></small>
                </label>
                <label>Año
                    <input name="anio" inputmode="numeric" pattern="(19[5-9]|20\d)\d" maxlength="4" required>
                    <small data-mensaje="Ingresa un año válido"></small>
                </label>
                <label>Valor asegurado (USD)
                    <input name="valor" inputmode="decimal" pattern="\d{1,8}(\.\d{1,2})?" maxlength="11" required>
                    <small data-mensaje="Ingresa el valor en dólares, sin comas"></small>
                </label>
            </div>

            <!-- Los valores son los códigos de la base: uso 1 particular, 2 comercial; deducible 1 estándar, 2 bajo -->
            <fieldset>
                <legend>Uso</legend>
                <label><input type="radio" name="uso" value="1" checked> Particular</label>
                <label><input type="radio" name="uso" value="2"> Comercial</label>
            </fieldset>
            <fieldset>
                <legend>Deducible</legend>
                <label><input type="radio" name="deducible" value="1" checked> Estándar</label>
                <label><input type="radio" name="deducible" value="2"> Bajo</label>
            </fieldset>

            <label class="acepta">
                <input type="checkbox" name="acepta" value="1" required>
                Autorizo el uso de mis datos para cotizar y emitir este seguro, según la Ley Orgánica de Protección de Datos Personales
                <small data-mensaje="Debes autorizar el uso de tus datos"></small>
            </label>

            <button class="boton cotiza">Cotizar</button>
            <p id="aviso" class="error" role="alert"></p>
        </form>

        <!-- Siempre visible: cotizador.js cambia los guiones por los valores que envía el servidor -->
        <section id="resultado" class="tarjeta">
            <h2>Tu cotización</h2>
            <dl>
                <div><dt>Código</dt><dd id="codigo">—</dd></div>
                <div><dt>Prima neta</dt><dd id="neta">—</dd></div>
                <div><dt>Recargo por uso comercial</dt><dd id="recargo_uso">—</dd></div>
                <div><dt>Recargo por deducible bajo</dt><dd id="recargo_deducible">—</dd></div>
                <div><dt>Contribuciones</dt><dd id="contribuciones">—</dd></div>
                <div><dt>Derechos de emisión</dt><dd id="derechos">—</dd></div>
                <div><dt>IVA</dt><dd id="iva">—</dd></div>
                <div><dt>Total</dt><dd id="total">—</dd></div>
            </dl>
            <p id="mensaje" role="status"></p>
            <button id="emitir" class="boton cotiza" hidden>Solicitar emisión</button>
            <!-- Sale cuando el auto no se puede cotizar en línea; por ahora no tiene acción -->
            <button id="asesor" class="boton" hidden>Contacta a un asesor</button>
        </section>
    </main>
</body>
</html>
