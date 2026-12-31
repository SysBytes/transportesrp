# Guía de Despliegue — Transportes Ruiz Pino

Plataforma unificada en **Laravel 12 + MySQL + Filament PHP v3 (Light Mode) + Bootstrap 5** con arquitectura multidominio desde un único directorio `public/`.

- **Sitio web público**: `https://transporteruizpino.com` (`APP_DOMAIN`)
- **Panel administrativo y financiero**: `https://app.transporteruizpino.com` (`APP_ADMIN_DOMAIN`)

---

## 1. Requisitos del servidor (VPS)
- PHP **8.3** o **8.4** con extensiones: `bcmath`, `curl`, `exif`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `xml`, `zip`
- Composer **2.x**
- MySQL **8.0+** (o MariaDB 10.6+)
- Nginx (ej. **CloudPanel**, Forge o VPS Ubuntu estándar)

---

## 2. DNS en Cloudflare

Configura los siguientes registros DNS apuntando a la IP pública de tu VPS (`TU_IP_VPS`):

| Tipo | Nombre | Contenido | Proxy |
|---|---|---|---|
| `A` | `@` | `TU_IP_VPS` | Proxied (naranja) |
| `CNAME` | `www` | `transporteruizpino.com` | Proxied (naranja) |
| `A` | `app` | `TU_IP_VPS` | Proxied (naranja) |

En **SSL/TLS → Overview** de Cloudflare selecciona **Full (strict)** y asegúrate de tener certificados SSL activos en el servidor (Let's Encrypt o Cloudflare Origin Certificate para `transporteruizpino.com`, `www.transporteruizpino.com` y `app.transporteruizpino.com`).

---

## 3. Configuración de Nginx / CloudPanel

En **CloudPanel**, crea el sitio PHP para `transporteruizpino.com` apuntando a `/home/trp/htdocs/transporteruizpino.com/public` y agrega `www.transporteruizpino.com` y `app.transporteruizpino.com` como dominios adicionales (o añade `app.transporteruizpino.com` al `server_name` del vhost).

Ejemplo de configuración Nginx:

```nginx
# Redirigir www hacia el dominio raíz
server {
    listen 80;
    listen 443 ssl http2;
    server_name www.transporteruizpino.com;

    ssl_certificate     /etc/nginx/ssl/transporteruizpino.crt;
    ssl_certificate_key /etc/nginx/ssl/transporteruizpino.key;

    return 301 https://transporteruizpino.com$request_uri;
}

# Dominio raíz público y subdominio administrativo comparten el mismo public/
server {
    listen 80;
    listen 443 ssl http2;
    server_name transporteruizpino.com app.transporteruizpino.com;

    root /home/trp/htdocs/transporteruizpino.com/public;
    index index.php;

    ssl_certificate     /etc/nginx/ssl/transporteruizpino.crt;
    ssl_certificate_key /etc/nginx/ssl/transporteruizpino.key;

    # Permitir subida de comprobantes bancarios hasta 5 MB (margen a 10 MB)
    client_max_body_size 10M;

    charset utf-8;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

> **Importante**: no definas `SESSION_DOMAIN` compartido si deseas aislar completamente las cookies de sesión del subdominio administrativo (`SESSION_DOMAIN=null`).

---

## 4. Variables `.env` de producción

```env
APP_NAME="Transportes Ruiz Pino"
APP_ENV=production
APP_KEY=base64:GENERAR_CON_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://transporteruizpino.com
APP_DOMAIN=transporteruizpino.com
APP_ADMIN_DOMAIN=app.transporteruizpino.com
APP_WHATSAPP_NUMBER=57XXXXXXXXXX

APP_LOCALE=es
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=es_CO
APP_TIMEZONE=America/Bogota

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=transporte_rp
DB_USERNAME=USUARIO_MYSQL
DB_PASSWORD=PASSWORD_SEGURO

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database
```

---

## 5. Primer despliegue en producción

```bash
# 1. Instalar dependencias PHP optimizadas (sin paquetes dev)
composer install --no-dev --optimize-autoloader

# 2. Preparar .env y clave de aplicación
cp .env.example .env
php artisan key:generate

# 3. Permisos de escritura
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 4. Enlace simbólico para comprobantes adjuntos
php artisan storage:link

# 5. Migraciones y datos iniciales (solo primera vez)
php artisan migrate --force
php artisan db:seed --force
```

> **Acción obligatoria de seguridad**: inmediatamente después del primer despliegue, inicia sesión en `https://app.transporteruizpino.com`, cambia la contraseña (`password`) de los usuarios iniciales desde **Mi Perfil** / **Usuarios**, o desactiva los usuarios de prueba que no necesites.

```bash
# 6. Optimización y cachés de producción
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize

# 7. Verificación de integridad contable
php artisan ledger:reconcile --fix-report
```

---

## 6. Procedimiento para futuras actualizaciones

```bash
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize
php artisan ledger:reconcile
php artisan up
```

---

## 7. Auditoría periódica y respaldos

- **Auditoría contable (CLI / Cron)**: programa diariamente:
  ```bash
  php artisan ledger:reconcile
  ```
  El comando retorna código `0` cuando todo cuadra y código `1` si detecta cualquier discrepancia entre `bank_accounts.current_balance`, `SUM(pockets.balance)` y el historial inmutable `pocket_transactions`.
- **Respaldos diarios recomendados**:
  - Dump MySQL (`mysqldump --single-transaction transporte_rp`).
  - Copia de `storage/app/public/` (comprobantes de depósitos y pagos a placas).
