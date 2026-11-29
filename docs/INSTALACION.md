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

## 5. HTTPS

El sitio HTTP solo redirige a HTTPS y la aplicación se sirve por el puerto 443. Hay ejemplos de los dos sitios en
`docs/despliegue/`. Los certificados y sus claves se guardan en el servidor, fuera del proyecto, y **nunca se suben
al repositorio** (`.gitignore` excluye `*.pem` y `*.key`).

### 5.1 Servidor local o de pruebas: mkcert

Para un servidor sin dominio público (como `reparaciones.local`). mkcert crea una autoridad de certificación (CA)
propia y con ella firma el certificado; basta con que el equipo desde el que se accede confíe en esa CA.

```bash
sudo apt install mkcert libnss3-tools
sudo mkcert -install                  # crea la CA y la instala como de confianza en el servidor
sudo mkdir -p /etc/ssl/reparaciones && cd /etc/ssl/reparaciones
sudo mkcert -cert-file reparaciones.local.pem -key-file reparaciones.local-key.pem reparaciones.local
sudo chmod 600 reparaciones.local-key.pem
sudo mkcert -CAROOT                   # carpeta de rootCA.pem (normalmente /root/.local/share/mkcert)
```

Sitios de Apache, a partir de los ejemplos:

```bash
sudo cp /var/www/reparaciones/docs/despliegue/reparaciones-ssl.conf.ejemplo /etc/apache2/sites-available/reparaciones-ssl.conf
sudo cp /var/www/reparaciones/docs/despliegue/reparaciones.conf.ejemplo /etc/apache2/sites-available/reparaciones.conf
sudo a2enmod ssl
sudo a2ensite reparaciones reparaciones-ssl
sudo apache2ctl configtest && sudo systemctl reload apache2
```

En cada equipo cliente, instala **solo** `rootCA.pem` como entidad raíz de confianza (nunca `rootCA-key.pem`). En
Windows, con una consola de administrador, después de renombrarlo a `rootCA.crt`:

```bat
certutil -addstore -f "ROOT" C:\ruta\rootCA.crt
```

Reinicia el navegador. Firefox usa su propio almacén: activa `security.enterprise_roots.enabled` en `about:config`
o importa el certificado en sus ajustes.

### 5.2 Producción con dominio público: Let's Encrypt

```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d tudominio.es
```

certbot obtiene el certificado, configura el sitio de Apache por el 443 y la redirección, y programa la renovación.

### 5.3 Después, en los dos casos

**Imprescindible:** en `.env`, `APP_URL` tiene que empezar por `https://` (`https://reparaciones.local` o
`https://tudominio.es`). La aplicación construye con `APP_URL` todas las rutas: CSS, JavaScript, formularios, enlaces
de los correos, del presupuesto y del QR. Si se queda en `http://`, al entrar por HTTPS el navegador bloquea el CSS y
el JavaScript por ser contenido mixto: la página se ve sin estilos y el login enviaría la contraseña sin cifrar. No hace
falta reiniciar Apache, porque el `.env` se lee en cada petición; basta con recargar con Ctrl+F5. La cookie de sesión
se marca como `Secure` sola cuando la conexión es HTTPS. Comprueba:

```bash
curl -sI http://reparaciones.local/login | head -3                          # 301 hacia https://
curl -s -o /dev/null -w "%{http_code}\n" https://reparaciones.local/login   # 200, sin errores de certificado
curl -s https://reparaciones.local/login | grep -o 'href="[^"]*bootstrap.min.css"'   # tiene que empezar por https://
```

## 5b. Correo y tareas programadas

Configura el SMTP en `.env` (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USER`, `MAIL_PASS`, `MAIL_SECURE`, `MAIL_FROM`). En desarrollo,
[Mailpit](https://mailpit.axllent.org) en el puerto 1025 captura los correos sin enviarlos.

Instala las tareas programadas en el cron del usuario de Apache (`sudo crontab -u www-data -e`), a partir de
`scripts/cron/crontab.ejemplo`:

```
*/5 * * * *  php /var/www/reparaciones/scripts/cron/procesar_correos.php
15  8 * * *  php /var/www/reparaciones/scripts/cron/avisos_tiempo.php
30  2 * * *  php /var/www/reparaciones/scripts/cron/backup.php
45  3 * * 0  php /var/www/reparaciones/scripts/cron/retencion_imagenes.php
```

Los scripts solo se ejecutan desde consola (devuelven 403 si se llaman por web) y escriben en `storage/logs/cron.log`.
Si los lanzas a mano, hazlo también como `www-data` (`sudo -u www-data php scripts/cron/backup.php`): ejecutados como
root crean ficheros en `storage/` que después el cron no puede modificar.

Zona horaria: la aplicación fija la de `APP_TIMEZONE` en PHP y en la conexión con MariaDB, así que funciona aunque el
servidor esté en UTC. Para que los registros del sistema (cron, Apache) coincidan con la hora de la aplicación,
conviene poner también el servidor en esa zona: `sudo timedatectl set-timezone Europe/Madrid`.
Las copias quedan en `storage/backups/`; conviene copiarlas además a otra máquina.

Si tu base de datos es anterior al 8/10/2026, aplica los scripts de `database/migraciones/` en orden (garantía y edición de intervenciones).
Tras cualquier actualización, vuelve a ejecutar `php database/seed.php` para crear los permisos,
parámetros y plantillas nuevos (no modifica los datos existentes).

## 6. Comprobación

1. Abre `https://reparaciones.local/login` (o `http://` si aún no has configurado el apartado 5) e inicia sesión con el administrador creado por `seed.php`.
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
Para comprobar la compatibilidad con la versión mínima: `PHP_VERSION=7.3 docker compose up -d --build`. Comprobado el
29/11/2026 con la imagen `php:7.3-apache` (PHP 7.3.33): sintaxis de los 107 ficheros, PHPUnit, el script funcional
completo y las tareas programadas sin errores ni avisos de PHP. La salida está en `docs/pruebas/salida_php73.txt`.
Para producción se recomienda PHP 8.3 o superior, que sigue recibiendo parches de seguridad.
Mailpit queda en `http://localhost:8025`. El despliegue en producción sigue siendo el de las secciones 1 a 5.
