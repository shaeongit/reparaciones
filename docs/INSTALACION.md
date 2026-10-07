# Manual de instalación (Linux + Apache)

Probado en Debian/Ubuntu. Los comandos se ejecutan con `sudo` cuando sea necesario.

## 1. Paquetes

```bash
sudo apt update
sudo apt install apache2 mariadb-server php php-mysql php-mbstring php-xml git
sudo a2enmod rewrite
```

## 2. Base de datos

```bash
sudo mysql
```
```sql
CREATE DATABASE reparaciones CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'reparaciones'@'localhost' IDENTIFIED BY 'UnaContraseñaSegura';
GRANT ALL PRIVILEGES ON reparaciones.* TO 'reparaciones'@'localhost';
FLUSH PRIVILEGES;
```

## 3. Código

```bash
sudo mkdir -p /var/www/reparaciones
sudo chown $USER:www-data /var/www/reparaciones
git clone https://github.com/USUARIO/reparaciones.git /var/www/reparaciones
cd /var/www/reparaciones
cp .env.example .env
nano .env        # APP_URL, credenciales de BD, APP_DEBUG=0 en producción
mysql -u reparaciones -p reparaciones < database/schema.sql
php database/seed.php admin@tudominio.es UnaContraseñaSegura
```

Permisos: el servidor web solo necesita escribir en `storage/`.

```bash
sudo chown -R $USER:www-data storage && sudo chmod -R 775 storage
```

## 4. Virtual host de Apache

`/etc/apache2/sites-available/reparaciones.conf`:

```apache
<VirtualHost *:80>
    ServerName reparaciones.local
    DocumentRoot /var/www/reparaciones/public

    <Directory /var/www/reparaciones/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/reparaciones-error.log
    CustomLog ${APACHE_LOG_DIR}/reparaciones-access.log combined
</VirtualHost>
```

```bash
sudo a2ensite reparaciones && sudo systemctl reload apache2
echo "127.0.0.1 reparaciones.local" | sudo tee -a /etc/hosts   # solo en local
```

Solo `public/` es accesible desde el navegador; el resto del código queda fuera del DocumentRoot.

## 5. HTTPS (producción)

```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d tudominio.es
```
Después cambia `APP_URL=https://tudominio.es` en `.env` para que las cookies de sesión se marquen como `Secure`.

## 5b. Correo y tareas programadas

Configura el SMTP en `.env` (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USER`, `MAIL_PASS`, `MAIL_SECURE`, `MAIL_FROM`). En desarrollo,
[Mailpit](https://mailpit.axllent.org) en el puerto 1025 captura los correos sin enviarlos.

Instala las tareas programadas con `crontab -e` (usuario con permiso de escritura en `storage/`), a partir de
`scripts/cron/crontab.ejemplo`:

```
*/5 * * * *  php /var/www/reparaciones/scripts/cron/procesar_correos.php
15  8 * * *  php /var/www/reparaciones/scripts/cron/avisos_tiempo.php
30  2 * * *  php /var/www/reparaciones/scripts/cron/backup.php
45  3 * * 0  php /var/www/reparaciones/scripts/cron/retencion_imagenes.php
```

Los scripts solo se ejecutan desde consola (devuelven 403 si se llaman por web) y escriben en `storage/logs/cron.log`.
Las copias quedan en `storage/backups/`; conviene copiarlas además a otra máquina.

Si tu base de datos es anterior al 8/10/2026, aplica los scripts de `database/migraciones/` en orden (garantía y edición de intervenciones).
Tras cualquier actualización, vuelve a ejecutar `php database/seed.php` para crear los permisos,
parámetros y plantillas nuevos (no modifica los datos existentes).

## 6. Comprobación

1. Abre `http://reparaciones.local/login` e inicia sesión con el administrador creado por `seed.php`.
2. Cambia la contraseña del administrador desde *Usuarios*.
3. Crea un cliente, un equipo y una reparación; comprueba que aparece el historial.

## 7. Actualizaciones

```bash
cd /var/www/reparaciones && git pull
```
Si una versión cambia el esquema, se indicará el script SQL a ejecutar en las notas de la versión.

## Alternativa: entorno de desarrollo con Docker

```bash
cp .env.example .env            # DB_HOST=db, APP_URL=http://localhost:8080
docker compose up -d --build
docker compose exec web php database/seed.php admin@demo.es Admin1234
docker compose exec web php database/datos_prueba.php
```
Para comprobar la compatibilidad con la versión mínima: `PHP_VERSION=7.3 docker compose up -d --build`.
Mailpit queda en `http://localhost:8025`. El despliegue en producción sigue siendo el de las secciones 1 a 5.
