FROM php:8.2-cli

# Instalar dependencias incluyendo unzip y curl
RUN apt-get update && apt-get install -y \
    sqlite3 \
    libsqlite3-dev \
    unzip \
    curl \
    && docker-php-ext-install pdo pdo_sqlite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Copiar archivos de la aplicación
COPY ./src /var/www/html/
COPY ./data /var/www/data/

# Descargar y extraer Swagger UI en la ubicación correcta
RUN curl -L https://github.com/swagger-api/swagger-ui/archive/refs/heads/master.zip -o /tmp/swagger-ui.zip \
    && unzip /tmp/swagger-ui.zip -d /tmp/ \
    && mkdir -p /var/www/html/swagger \
    && cp -r /tmp/swagger-ui-master/dist/* /var/www/html/swagger/ \
    && rm -rf /tmp/swagger-ui.zip /tmp/swagger-ui-master

# Configurar Swagger UI para usar nuestro openapi.yaml
RUN if [ -f /var/www/html/swagger/swagger-initializer.js ]; then \
    sed -i 's|url: "https://petstore.swagger.io/v2/swagger.json"|url: "/openapi.yaml"|g' /var/www/html/swagger/swagger-initializer.js; \
    fi

# Verificar que Swagger se instaló
RUN ls -la /var/www/html/swagger/

# Crear directorio data con permisos
RUN mkdir -p /var/www/data && chmod 777 /var/www/data

EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "-t", "/var/www/html", "/var/www/html/router.php"]