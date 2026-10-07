# Guía para probar el proyecto en local

Dos caminos: **Ubuntu nativo** (recomendado para desarrollar) y **Docker** (para tener el entorno idéntico en
cualquier máquina y probar la compatibilidad con PHP 7.3). Al final hay una lista de comprobaciones común.

En ambos casos parte del zip del proyecto o del repositorio:

```bash
git clone git@github.com:shaeongit/reparaciones.git && cd reparaciones
# o: unzip reparaciones-proyecto-completo.zip && cd reparaciones
```

---

## A. Ubuntu nativo (22.04 / 24.04)

### A1. Instalar lo necesario

```bash
sudo apt update
sudo apt install -y php php-cli php-mysql php-mbstring php-xml php-curl mariadb-server git unzip
php -v        # 8.x en Ubuntu reciente; la aplicación es compatible desde 7.3
```

No hace falta Apache para probar: se usa el servidor de desarrollo de PHP. Tampoco Composer ni la
extensión GD: las librerías van en `lib/` y los QR se generan como SVG.

### A2. Base de datos

```bash
sudo mysql -e "CREATE DATABASE reparaciones CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'reparaciones'@'localhost' IDENTIFIED BY 'cambiar';
GRANT ALL ON reparaciones.* TO 'reparaciones'@'localhost'; FLUSH PRIVILEGES;"
mysql -u reparaciones -pcambiar reparaciones < database/schema.sql
mysql -u reparaciones -pcambiar reparaciones -e "SHOW TABLES" | wc -l     # 21 (20 tablas + cabecera)
```

### A3. Configuración

```bash
cp .env.example .env
nano .env       # DB_PASS=cambiar  ·  APP_URL=http://localhost:8080  ·  MAIL_HOST=127.0.0.1 MAIL_PORT=1025
chmod -R u+rwX storage
```

### A4. Datos iniciales

```bash
php database/seed.php admin@demo.es Admin1234    # roles, permisos, estados, parámetros, plantillas y administrador
php database/datos_prueba.php                     # 5 clientes, 9 equipos, reparaciones en todos los estados
```

Usuarios de prueba (contraseña `demo1234`): `comercial@reparaciones.local`, `tecnico@reparaciones.local`,
`tecnico2@reparaciones.local`, `sofia@reparaciones.local` (administración). Administrador: `admin@demo.es / Admin1234`.

### A5. Arrancar

```bash
php -S localhost:8080 -t public public/index.php
```

Abre http://localhost:8080 e inicia sesión. Deja esta terminal abierta; los errores de PHP aparecen ahí.

### A6. Correo con Mailpit (opcional, para ver los correos sin enviarlos)

```bash
sudo bash < <(curl -sL https://raw.githubusercontent.com/axllent/mailpit/develop/install.sh)
mailpit &                      # SMTP en 1025, interfaz web en http://localhost:8025
php scripts/cron/procesar_correos.php     # envía la cola; los correos aparecen en Mailpit
```

### A7. Pruebas unitarias

```bash
wget -q https://phar.phpunit.de/phpunit-9.phar
php phpunit-9.phar             # OK (27 tests)
```

(Con Composer instalado: `composer install && vendor/bin/phpunit`.)

### A8. Tareas de cron a mano

```bash
php scripts/cron/avisos_tiempo.php
php scripts/cron/backup.php && ls storage/backups
php scripts/cron/retencion_imagenes.php
cat storage/logs/cron.log
```

### A9. Reiniciar desde cero

```bash
sudo mysql -e "DROP DATABASE reparaciones; CREATE DATABASE reparaciones CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u reparaciones -pcambiar reparaciones < database/schema.sql
php database/seed.php admin@demo.es Admin1234 && php database/datos_prueba.php
rm -f storage/imagenes/*.jpg storage/imagenes/*.png storage/imagenes/*.webp
```

---

## B. Docker (cualquier sistema con Docker Desktop o Docker Engine)

### B1. Instalar Docker en Ubuntu

```bash
sudo apt install -y docker.io docker-compose-v2
sudo usermod -aG docker $USER && newgrp docker
docker --version && docker compose version
```

### B2. Configuración y arranque

```bash
cp .env.example .env
nano .env       # DB_HOST=db · DB_PASS=cambiar · APP_URL=http://localhost:8080 · MAIL_HOST=mailpit · MAIL_PORT=1025
docker compose up -d --build        # la primera vez tarda unos minutos (construye la imagen PHP)
docker compose ps                   # web, db y mailpit en estado running / healthy
```

El esquema se carga solo la primera vez que arranca el contenedor `db` (`database/schema.sql` va montado en
`docker-entrypoint-initdb.d`).

### B3. Datos iniciales (dentro del contenedor web)

```bash
docker compose exec web php database/seed.php admin@demo.es Admin1234
docker compose exec web php database/datos_prueba.php
```

### B4. Probar

- Aplicación: http://localhost:8080
- Mailpit (correos capturados): http://localhost:8025
- Pruebas: `docker compose exec web sh -c "wget -q https://phar.phpunit.de/phpunit-9.phar && php phpunit-9.phar"`
- Cron a mano: `docker compose exec web php scripts/cron/procesar_correos.php`
- Logs de PHP/Apache: `docker compose logs -f web`

### B5. Comprobar la compatibilidad con PHP 7.3

```bash
docker compose down
PHP_VERSION=7.3 docker compose up -d --build
docker compose exec web php -v                    # PHP 7.3.x
docker compose exec web php phpunit-9.phar        # las pruebas deben pasar igual
```

### B6. Parar y limpiar

```bash
docker compose down            # para los contenedores, conserva la base de datos (volumen db_data)
docker compose down -v         # además borra la base de datos: siguiente arranque desde cero
```

---

## C. Lista de comprobaciones (vale para los dos entornos)

| # | Prueba | Resultado esperado |
|---|---|---|
| 1 | Entrar con una contraseña incorrecta 5 veces | Mensaje de cuenta bloqueada 15 minutos |
| 2 | Entrar como `tecnico@...` y abrir `/usuarios` o `/configuracion` escribiendo la URL | Página 403 y entrada en Registro de actividad |
| 3 | Como técnico, abrir una reparación no asignada por URL | 403 |
| 4 | Como comercial, dar de alta un cliente, un equipo y una reparación | Código `REP-2026-NNNNN`, estado Recibido, historial con una línea |
| 5 | En la ficha, botones Consentimiento PDF y Etiqueta QR | PDF con el QR; etiqueta sin datos personales |
| 6 | Escanear el QR con el móvil (misma red, usar la IP del PC en APP_URL) | Pide sesión y abre la ficha |
| 7 | Como técnico, cambiar estado: solo aparecen las transiciones válidas | Recibido → solo "En diagnóstico" |
| 8 | Forzar una transición no válida con curl (ver guía paso a paso, R05) | 403 y la BD no cambia |
| 9 | Como administración, crear un presupuesto con dos líneas y cambiar el total desde el inspector del navegador | El servidor guarda el total correcto |
| 10 | Enviar el presupuesto y abrir el enlace `/p/<token>` en una ventana privada | Página pública; aprobar cambia el estado a En reparación |
| 11 | Volver a abrir el mismo enlace, o alterar un carácter | "Enlace no válido / ya respondido" |
| 12 | Registrar una aprobación manual por teléfono | Historial con usuario, fecha y medio "telefono" |
| 13 | Subir una imagen: un PNG real y un `.php` renombrado a `.jpg` | La primera se guarda; la segunda se rechaza |
| 14 | Abrir la URL de una imagen en una ventana privada | Redirige al login |
| 15 | Pasar una reparación a "Listo para recoger" | Correo en la cola (Notificaciones) y aviso en la campanita |
| 16 | `php scripts/cron/procesar_correos.php` con Mailpit arrancado | Correo visible en Mailpit; estado "enviado" |
| 17 | Lo mismo con Mailpit parado, tres veces | Intentos 1, 2, 3 y estado "error" |
| 18 | Configuración: IVA a 10 y crear un presupuesto nuevo | El formulario usa 10 % |
| 19 | Informes: cambiar el periodo y exportar CSV | Totales coherentes; CSV se abre con acentos correctos |
| 20 | `php phpunit-9.phar` | OK (27 tests) |

Si algo falla, mira primero la terminal donde corre `php -S` (o `docker compose logs web`) y
`storage/logs/cron.log` para las tareas programadas.
