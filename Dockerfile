# Publica la página y la aseguradora simulada en un mismo contenedor
FROM dunglas/frankenphp:php8.3

RUN install-php-extensions pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app
COPY public public
COPY aseguradora aseguradora
COPY base.sql .

# Desde afuera solo se ve la carpeta public. La aseguradora queda interna, en 127.0.0.1
ENV PORT=8000 ASEGURADORA_URL=http://127.0.0.1:8001/emisiones
CMD php -S 127.0.0.1:8001 aseguradora/aseguradora.php & exec frankenphp php-server --root public --listen :$PORT
