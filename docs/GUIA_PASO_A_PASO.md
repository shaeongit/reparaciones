# Guía paso a paso: construcción del núcleo y commits

> **Nota (octubre de 2026):** el historial de Git se genera con `scripts/historial_1_nucleo` y
> `scripts/historial_2_resto` (versiones `.bat` para Windows y `.sh` para Linux), que agrupan las tareas con los
> códigos exactos de la hoja RFTP y no generan commits vacíos. Los comandos `git commit` de esta guía quedan como
> referencia de qué ficheros corresponden a cada bloque; para crear el repositorio usa los scripts.


Esta guía acompaña al código del proyecto. Cubre el **núcleo** del RFTP (R00 a R07 y R16) y está
pensada para seguirse en orden. Cada bloque indica qué ficheros se añaden, qué comprobar y el
commit que hay que hacer. Los mensajes de commit llevan el código RFTP para que el Gantt real sea
contrastable con Git, como pide la guía del proyecto.

> Antes de hacer cada commit, lee los ficheros que vas a añadir. En la defensa te preguntarán por
> cualquiera de ellos, y la memoria debe explicarlos con tus palabras.

## Dos formas de seguir esta guía

- **Paso a paso** (recomendada la primera vez): sigue las secciones de abajo, prueba cada bloque y haz los commits a mano. Así entiendes cada fichero antes de confirmarlo.
- **Rápida**: `bash scripts/crear_historial_git.sh` crea el repositorio, configura tu usuario y realiza los 42 commits en el mismo orden. Después solo queda `git push -u origin develop && git push origin main --tags`. Aun así, lee el código: en la defensa se pregunta por él.

En ambos casos, antes de empezar comprueba que la aplicación funciona en tu máquina (sección 0 y bloque R00).

## 0. Preparación (una sola vez)

```bash
# Entorno local en Linux
sudo apt update
sudo apt install apache2 mariadb-server php php-cli php-mysql php-mbstring php-xml git
sudo mysql -e "CREATE DATABASE reparaciones CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'reparaciones'@'localhost' IDENTIFIED BY 'cambiar';
GRANT ALL ON reparaciones.* TO 'reparaciones'@'localhost'; FLUSH PRIVILEGES;"

# Repositorio
mkdir reparaciones && cd reparaciones
git init -b main
git config user.name "shaeongit"
git config user.email "shaeon@gmail.com"
```

Crea un repositorio vacío llamado `reparaciones` en GitHub con la cuenta **shaeongit** (privado hasta la entrega, sin README ni .gitignore) y enlázalo:

```bash
git remote add origin git@github.com:shaeongit/reparaciones.git
```

Flujo de ramas: `main` solo recibe versiones entregables (parciales y final); el trabajo diario va en
`develop`. Cuando termines un requisito, `git merge develop` en `main` y pon una etiqueta.

```bash
git checkout -b develop
```

Registro de horas: apunta en la hoja RFTP las horas reales de cada tarea el mismo día. Sin eso no
podrás rellenar el Gantt real ni el presupuesto.

---

## R00 · Base técnica

### R00F01 · Repositorio y entorno

Ficheros: `README.md`, `.gitignore`, `.env.example`, `storage/logs/.gitkeep`, `storage/imagenes/.gitkeep`,
`composer.json`, `database/schema.sql`.

```bash
cp .env.example .env         # ajusta DB_PASS y APP_URL
mysql -u reparaciones -p reparaciones < database/schema.sql
mysql -u reparaciones -p reparaciones -e "SHOW TABLES"   # deben salir 20 tablas
git add README.md .gitignore .env.example storage composer.json
git commit -m "R00F01T01 Repositorio inicial: README, .gitignore y configuración de ejemplo"
git add database/schema.sql
git commit -m "R00F01T02 Esquema de la base de datos (20 tablas)"
git commit --allow-empty -m "R00F01T03 Versiones mínimas fijadas: PHP 7.3+, MariaDB 10.4+ (ver README)"
```

`.env` nunca se sube: está en `.gitignore`. Comprueba con `git status` que no aparece.

### R00F02 · MVC mínimo

Ficheros: `public/index.php`, `public/.htaccess`, `app/Core/autoload.php`, `app/Core/App.php`,
`app/Core/Config.php`, `app/Core/Request.php`, `app/Core/Router.php`, `app/Core/HttpException.php`,
`app/Core/helpers.php`, `app/Core/View.php`, `app/Core/Controller.php`, `app/Core/Database.php`,
`app/Models/Modelo.php`, `app/Views/layout.php`, `app/Views/layout_publico.php`,
`app/Views/errores/error.php`, `public/assets/` (Bootstrap local, `app.css`, `app.js`), `config/rutas.php`.

Prueba (R00F02T01P01): arranca el servidor de desarrollo y pide una ruta inexistente.

```bash
php -S localhost:8080 -t public public/index.php
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/noexiste    # 404
```

```bash
git add public app/Core/autoload.php app/Core/App.php app/Core/Config.php app/Core/Request.php \
        app/Core/Router.php app/Core/HttpException.php app/Core/helpers.php config/rutas.php
git commit -m "R00F02T01 Front controller, router y carga de configuración desde .env"
git add app/Core/View.php app/Core/Controller.php app/Views/layout.php app/Views/layout_publico.php app/Views/errores
git commit -m "R00F02T02 Vistas con layout Bootstrap y escapado de salida"
git add app/Core/Database.php app/Models/Modelo.php
git commit -m "R00F02T03 Acceso a datos con PDO y consultas preparadas"
```

### R00F03 · Entorno de pruebas

Ficheros: `phpunit.xml`, `tests/bootstrap.php`.

```bash
# Opción A (Composer moderno):  composer install && vendor/bin/phpunit
# Opción B (sin Composer):      wget https://phar.phpunit.de/phpunit-9.phar && php phpunit-9.phar
git add phpunit.xml tests/bootstrap.php
git commit -m "R00F03T01 Configuración de PHPUnit 9"
```

Mailpit (R00F03T02) se instala cuando lleguemos a los correos (R11); no forma parte del núcleo.

---

## R01 · Acceso y roles

Ficheros: `config/permisos.php`, `database/seed.php`, `app/Models/Usuario.php`, `app/Core/Session.php`,
`app/Core/Auth.php`, `app/Core/Csrf.php`, `app/Controllers/AuthController.php`, `app/Views/auth/login.php`,
`app/Controllers/DashboardController.php`, `app/Views/dashboard/index.php`,
`app/Controllers/UsuarioController.php`, `app/Views/usuarios/`, `app/Services/LogService.php`,
`app/Controllers/ActividadController.php`, `app/Views/actividad/index.php`.

```bash
php database/seed.php admin@tudominio.es UnaContraseñaSegura
```

Pruebas manuales en el navegador (`http://localhost:8080/login`):

| Prueba | Qué comprobar |
|---|---|
| R01F01T01P01 | `SELECT password_hash FROM usuarios` empieza por `$2y$` (bcrypt) |
| R01F01T02P01 | Login incorrecto muestra error; tras "Salir", el botón atrás no da acceso |
| R01F01T03P01 | 5 intentos fallidos → mensaje de cuenta bloqueada 15 minutos |
| R01F02T01P01 | `curl -d "email=a&password=b" http://localhost:8080/login` devuelve 403 (sin token CSRF) |
| R01F03T01P01 | Con un usuario técnico, abrir `/usuarios` por URL devuelve 403 y queda en Actividad |
| R01F04T01P01 | Desactivar un usuario desde Usuarios: ya no puede iniciar sesión |
| R01F05T01P01 | En Actividad aparecen el login fallido y el cambio de rol con usuario, fecha e IP |

```bash
git add config/permisos.php database/seed.php app/Models/Usuario.php
git commit -m "R01F01T01 Usuarios con contraseña cifrada, roles y permisos (seed)"
git add app/Core/Session.php app/Core/Auth.php app/Controllers/AuthController.php app/Views/auth \
        app/Controllers/DashboardController.php app/Views/dashboard
git commit -m "R01F01T02 Login y logout con sesión segura y regeneración de id"
git commit --allow-empty -m "R01F01T03 Bloqueo temporal tras intentos fallidos (Usuario::registrarIntentoFallido)"
git add app/Core/Csrf.php
git commit -m "R01F02T01 Protección CSRF en todos los formularios"
git commit --allow-empty -m "R01F03T01 Autorización por permiso comprobada en servidor (Controller::requierePermiso)"
git add app/Controllers/UsuarioController.php app/Views/usuarios
git commit -m "R01F04T01 Gestión de usuarios: alta, edición, rol y desactivación"
git add app/Services/LogService.php app/Controllers/ActividadController.php app/Views/actividad
git commit -m "R01F05T01 Registro de actividad y pantalla de consulta"
```

Los commits `--allow-empty` marcan tareas cuyo código está dentro de ficheros ya añadidos. Si prefieres
evitarlos, agrupa esas tareas en el commit anterior citando los dos códigos en el mensaje.

---

## R02 · Clientes

Ficheros: `app/Models/Cliente.php`, `app/Controllers/ClienteController.php`, `app/Views/clientes/`,
`app/Services/FuenteClientes.php`, `app/Services/FuenteClientesManual.php`.

Pruebas: crear un cliente con email `no-es-email` (error de validación), buscar por un fragmento del
teléfono (R02F02T01P01).

```bash
git add app/Models/Cliente.php app/Controllers/ClienteController.php app/Views/clientes
git commit -m "R02F01T01 Alta, edición y consulta de clientes con validación en servidor"
git commit --allow-empty -m "R02F02T01 Búsqueda de clientes por nombre, teléfono, email o código"
git add app/Services/FuenteClientes.php app/Services/FuenteClientesManual.php
git commit -m "R02F03T01 Interfaz FuenteClientes con implementación manual (punto de extensión para el ERP)"
```

---

## R03 · Equipos

Ficheros: `app/Models/Equipo.php`, `app/Controllers/EquipoController.php`, `app/Views/equipos/`.

Prueba: dar de alta dos equipos con el mismo número de serie (aviso) y abrir la ficha de un equipo con
varias reparaciones (R03F02T01P01).

```bash
git add app/Models/Equipo.php app/Controllers/EquipoController.php app/Views/equipos
git commit -m "R03F01T01 Equipos vinculados a cliente con control de número de serie"
git commit --allow-empty -m "R03F02T01 Ficha de equipo con historial de reparaciones"
```

---

## R04 · Alta de reparación

Ficheros: `app/Models/Reparacion.php`, `app/Services/CodigoService.php`, `app/Services/ReparacionService.php`
(método `crear`), `app/Controllers/ReparacionController.php`, `app/Views/reparaciones/`.

Pruebas: dos altas consecutivas reciben `REP-2026-00001` y `REP-2026-00002`; reasignar el técnico deja
una línea en el historial; la ficha muestra todas las secciones.

```bash
git add app/Models/Reparacion.php app/Services/CodigoService.php app/Services/ReparacionService.php \
        app/Controllers/ReparacionController.php app/Views/reparaciones/formulario.php \
        app/Views/reparaciones/index.php app/Views/reparaciones/_tabla.php
git commit -m "R04F01T01 Alta de reparaciones en estado Recibido con código REP-AAAA-NNNNN"
git commit --allow-empty -m "R04F02T01 Asignación y reasignación de técnico con registro en historial"
git add app/Views/reparaciones/ver.php
git commit -m "R04F03T01 Ficha de la reparación"
```

---

## R05 · Máquina de estados

Ficheros: `config/estados.php`, `app/Models/Estado.php`, `app/Services/MaquinaEstados.php`,
`tests/MaquinaEstadosTest.php`.

`config/estados.php` es la única fuente de verdad: `seed.php` la vuelca a las tablas `estados` y
`transiciones`, y las pruebas unitarias la cargan directamente.

Prueba clave (R05F02T01P01), la que demuestra la pauta del tutor. Inicia sesión como comercial, abre una
reparación en Recibido, copia el token CSRF del formulario y lanza una transición que la interfaz no
ofrece:

```bash
curl -b cookies.txt -d "_csrf=TOKEN&estado=ENTREGADO" -o /dev/null -w "%{http_code}\n" \
     http://localhost:8080/reparaciones/1/estado        # 403 y la BD no cambia
```

```bash
php phpunit-9.phar --filter MaquinaEstados      # todas en verde
git add config/estados.php app/Models/Estado.php
git commit -m "R05F01T01 Estados y transiciones por rol (config + tablas)"
git add app/Services/MaquinaEstados.php
git commit -m "R05F02T01 puedeTransicionar(): validación en servidor de cada cambio de estado"
git add tests/MaquinaEstadosTest.php
git commit -m "R05F02T02 Pruebas unitarias de todas las transiciones estado/rol"
git commit --allow-empty -m "R05F03T01 Historial de cambios de estado (anterior, nuevo, usuario, fecha, medio)"
git commit --allow-empty -m "R05F04T01 La ficha solo ofrece las transiciones válidas para el rol"
git commit --allow-empty -m "R05F05T01 Bloqueo: no se pasa a reparación sin presupuesto aprobado (salvo garantía)"
git add database/migraciones
git commit -m "R05F05T02 Garantía revocable o concedible tras el diagnóstico, con motivo, historial y aviso"
```

---

## R06 · Intervenciones

Ficheros: `app/Models/Intervencion.php`, `app/Controllers/IntervencionController.php`.

Prueba: una intervención con fin anterior al inicio se rechaza; 30 + 45 minutos muestran 1 h 15 min.

```bash
git add app/Models/Intervencion.php app/Controllers/IntervencionController.php
git commit -m "R06F01T01 Registro de intervenciones del técnico"
git commit --allow-empty -m "R06F02T01 Cómputo del tiempo total de intervención"
```

---

## R07 · Presupuestos

Ficheros: `app/Models/Presupuesto.php`, `app/Services/PresupuestoService.php`,
`app/Controllers/PresupuestoController.php`, `app/Views/presupuestos/`, `app/Controllers/PublicoController.php`,
`app/Views/publico/presupuesto.php`, `tests/PresupuestoCalculoTest.php`, `tests/PresupuestoTokenTest.php`.

Pruebas:

| Prueba | Qué comprobar |
|---|---|
| R07F01T02P01 | Cambiar el total en el navegador (inspector) no altera el importe guardado: el servidor recalcula |
| R07F02T01P01 | Alterar un carácter del enlace, o reutilizarlo tras aprobar, muestra "enlace no válido" / "ya respondido" |
| R07F03T01P01 | Aprobar desde el enlace pasa la reparación a En reparación y deja `medio = enlace` en el historial |
| R07F04T01P01 | Aprobación manual: el historial muestra usuario, fecha y medio (teléfono / presencial) |

```bash
php phpunit-9.phar        # 21 pruebas en verde
git add app/Models/Presupuesto.php app/Services/PresupuestoService.php \
        app/Controllers/PresupuestoController.php app/Views/presupuestos
git commit -m "R07F01T01 Presupuestos con líneas, IVA y totales calculados en servidor"
git commit --allow-empty -m "R07F01T02 Formulario dinámico de líneas con recálculo en cliente (app.js)"
git commit --allow-empty -m "R07F01T03 Estados del presupuesto: borrador, enviado, aprobado, rechazado, caducado"
git add tests/PresupuestoCalculoTest.php
git commit -m "R07F01T04 Pruebas unitarias del cálculo de base, IVA y total"
git commit --allow-empty -m "R07F02T01 Enlace de aprobación con token aleatorio (hash en BD, caducidad, un solo uso)"
git add tests/PresupuestoTokenTest.php
git commit -m "R07F02T02 Pruebas unitarias de validación del token"
git add app/Controllers/PublicoController.php app/Views/publico
git commit -m "R07F03T01 Página pública de aprobación o rechazo por el cliente"
git commit --allow-empty -m "R07F04T01 Registro de aprobación manual con medio y observaciones"
```

---

## R16 · Despliegue

Ficheros: `database/datos_prueba.php`, `docs/INSTALACION.md`.

```bash
php database/datos_prueba.php      # 5 clientes, 9 equipos y reparaciones en todos los estados
git add database/datos_prueba.php
git commit -m "R16F04T01 Script de datos de prueba"
git add docs/INSTALACION.md
git commit -m "R16F05T01 Manual de instalación y requisitos mínimos"
```

El despliegue en el servidor (R16F01 a R16F03) no genera código: sigue `docs/INSTALACION.md` y anota las
horas. La prueba R16F05T01P01 es instalar desde cero en una máquina limpia siguiendo solo el manual.

---

## Cierre del bloque

```bash
git push -u origin develop
git checkout main && git merge --no-ff develop -m "Núcleo funcional: R00-R07 y R16"
git tag -a v0.1-nucleo -m "Primera versión con el núcleo completo"
git push origin main --tags
git checkout develop
```

Con esto tienes la primera parcial cubierta en cuanto a código. Lo que queda del RFTP, en orden
recomendado: R17 (parámetros), R08 (PDF), R09 (QR), R11 y R13 (correos y cron), R14 (dashboard y
filtros), R12, R10 y R15.

## Cuenta de administrador y datos de prueba

`seed.php` crea el administrador con el email y contraseña que le pases. `datos_prueba.php` crea además
`comercial@reparaciones.local`, `tecnico@reparaciones.local`, `tecnico2@reparaciones.local` y
`sofia@reparaciones.local` (administración), todos con contraseña `demo1234`. Solo para desarrollo.

---

# Segunda entrega: resto del RFTP

Mismo método: por bloques, con su prueba y sus commits. Antes de empezar, actualiza los datos maestros y
copia el ejemplo de configuración de correo al `.env`:

```bash
php database/seed.php admin@tudominio.es UnaContraseñaSegura   # crea permisos, parámetros y plantillas nuevos
tail -8 .env.example >> .env                                     # bloque MAIL_*
```

## Librerías externas

Ficheros: `lib/dompdf/`, `lib/phpmailer/`, `lib/phpqrcode/` (con sus licencias). Van empaquetadas para que
producción no dependa de Composer. En `lib/phpqrcode/CAMBIOS.txt` se documentan dos líneas cambiadas para PHP 8.

```bash
git add lib
git commit -m "LIB Dompdf 2.0.8, PHPMailer 6.9.3 y phpqrcode empaquetados en lib/"
```

## R17 · Parámetros configurables

Ficheros: `config/parametros.php`, `app/Models/Parametro.php`, `app/Controllers/ConfiguracionController.php`,
`app/Views/configuracion/`, cambios en `database/seed.php`, `PresupuestoService`, `PresupuestoController` y `layout_publico.php`.

Prueba (R17F02T01P01): cambia el IVA en Configuración y abre un presupuesto nuevo: el formulario usa el valor nuevo.
Introduce un IVA negativo: el formulario marca el campo en rojo.

```bash
git add config/parametros.php app/Models/Parametro.php database/seed.php app/Services/PresupuestoService.php app/Controllers/PresupuestoController.php app/Views/layout_publico.php config/permisos.php
git commit -m "R17F01T01 Tabla de parámetros con valores por defecto y caché por petición"
git add app/Controllers/ConfiguracionController.php app/Views/configuracion
git commit -m "R17F02T01 Pantalla de configuración con validación"
```

## R08 · Documentos PDF y R09 · Etiqueta QR

Ficheros: `app/Services/DocumentoService.php`, `app/Services/QrService.php`, `app/Views/pdf/`,
`app/Controllers/DocumentoController.php`, `app/Views/reparaciones/etiqueta.php`, cambios en `Reparacion.php`,
`reparaciones/ver.php`, `config/rutas.php`, `tests/QrServiceTest.php`.

Pruebas: desde la ficha, abre los tres PDF y la etiqueta; escanea el QR con el móvil: pide iniciar sesión y abre la
ficha (R09F02T01P01). El contenido del QR es `/r/<código aleatorio>`, sin id ni datos del cliente (R09F01T01P01).

```bash
git add app/Services/DocumentoService.php app/Views/pdf app/Controllers/DocumentoController.php
git commit -m "R08F01T01 Hoja de consentimiento en PDF con cláusula RGPD (Dompdf)"
git commit --allow-empty -m "R08F02T01 Presupuesto en PDF"
git commit --allow-empty -m "R08F03T01 Justificante de entrega en PDF"
git add app/Views/reparaciones/ver.php app/Models/Reparacion.php config/rutas.php
git commit -m "R08F04T01 Acceso a los documentos desde la ficha de la reparación"
git add app/Services/QrService.php tests/QrServiceTest.php
git commit -m "R09F01T01 Generación de QR como SVG con el código público opaco"
git add app/Views/reparaciones/etiqueta.php
git commit -m "R09F02T01 Etiqueta imprimible 62x38 mm y acceso por /r/{codigo}"
```

## R10 · Imágenes

Ficheros: `app/Models/Imagen.php`, `app/Services/ImagenService.php`, `app/Controllers/ImagenController.php`,
`scripts/cron/retencion_imagenes.php`, galería en `reparaciones/ver.php`.

Pruebas: renombra un `.php` a `.jpg` y súbelo: se rechaza (R10F01T01P01). Pide la URL de una imagen sin sesión:
redirige al login (R10F02T01P01).

```bash
git add app/Models/Imagen.php app/Services/ImagenService.php app/Controllers/ImagenController.php
git commit -m "R10F01T01 Subida de imágenes con validación del tipo real y nombre aleatorio"
git commit --allow-empty -m "R10F02T01 Imágenes fuera del directorio público, servidas con control de acceso"
git commit --allow-empty -m "R10F03T01 Galería de imágenes en la ficha"
git add scripts/cron/_comun.php scripts/cron/retencion_imagenes.php
git commit -m "R10F04T01 Retención de imágenes (RGPD): borrado tras el plazo configurado"
```

## R11 · Correos automáticos y R12 · Avisos internos

Ficheros: `config/plantillas.php`, `app/Models/Notificacion.php`, `app/Models/Aviso.php`,
`app/Services/NotificacionService.php`, `app/Controllers/NotificacionController.php`, `app/Views/notificaciones/`,
`app/Controllers/AvisoController.php`, `app/Views/avisos/`, cambios en `ReparacionService`, `PresupuestoService`,
`ReparacionController`, `Usuario.php`, `layout.php`, `app.js`, `tests/NotificacionPlantillaTest.php`.

Pruebas: pasa una reparación a "Listo para recoger": aparece un correo pendiente en Notificaciones y un aviso en la
campanita de administración (R11F01T01P01, R12F01T01P01). El cambio responde al momento aunque no haya SMTP
(R11F03T01P01).

```bash
git add config/plantillas.php app/Models/Notificacion.php app/Services/NotificacionService.php app/Models/Usuario.php app/Services/ReparacionService.php app/Services/PresupuestoService.php
git commit -m "R11F01T01 Reglas de notificación por estado y destinatario"
git add tests/NotificacionPlantillaTest.php
git commit -m "R11F02T01 Plantillas con variables y pruebas de sustitución"
git commit --allow-empty -m "R11F03T01 Cola de envío: los cambios de estado solo encolan"
git add app/Controllers/NotificacionController.php app/Views/notificaciones
git commit -m "R11F04T01 Administración de reglas, plantillas y registro de envíos"
git add app/Models/Aviso.php app/Controllers/ReparacionController.php
git commit -m "R12F01T01 Avisos internos ante asignación, cambio de estado y respuesta a presupuesto"
git add app/Controllers/AvisoController.php app/Views/avisos app/Views/layout.php public/assets/js/app.js
git commit -m "R12F02T01 Campanita con consulta AJAX y marcado como leído"
```

## R13 · Tareas programadas

Ficheros: `app/Services/CorreoService.php`, `scripts/cron/procesar_correos.php`, `avisos_tiempo.php`, `backup.php`,
`crontab.ejemplo`, bloque `MAIL_*` en `.env.example`.

Pruebas: con Mailpit parado, `php scripts/cron/procesar_correos.php` deja el correo pendiente con el error anotado y
tras 3 intentos lo marca como error (R13F01T01P01). Con Mailpit arrancado, lo envía. `php scripts/cron/backup.php`
crea `storage/backups/bd-*.sql.gz`; restáuralo sobre una BD vacía (R13F03T01P01). Llamar a un script por web
devuelve 403/404 (R13F04T01P01).

```bash
git add app/Services/CorreoService.php scripts/cron/procesar_correos.php .env.example
git commit -m "R13F01T01 Procesador de la cola de correos con PHPMailer y reintentos"
git add scripts/cron/avisos_tiempo.php
git commit -m "R13F02T01 Avisos por tiempo en Listo para recoger y propuesta de abandono"
git add scripts/cron/backup.php scripts/cron/crontab.ejemplo .gitignore storage/backups/.gitkeep
git commit -m "R13F03T01 Copia de seguridad de BD e imágenes con rotación"
git commit --allow-empty -m "R13F04T01 Los scripts de cron solo se ejecutan desde consola"
```

## R14 · Panel y listado

Ficheros: `public/assets/vendor/chart.umd.min.js`, cambios en `DashboardController`, `dashboard/index.php`,
`Reparacion.php`, `ReparacionController.php`, `reparaciones/index.php`, `_tabla.php`, `app.js`.

Pruebas: combina estado + técnico + fechas en el listado y comprueba el resultado (R14F03T01P01); abre una ficha y
vuelve: los filtros se mantienen (R14F03T02P01).

```bash
git add app/Controllers/DashboardController.php app/Views/dashboard/index.php
git commit -m "R14F01T01 Panel por rol con contadores enlazados y avisos pendientes"
git add public/assets/vendor/chart.umd.min.js
git commit -m "R14F02T01 Gráfico de reparaciones por estado con Chart.js local"
git add app/Models/Reparacion.php app/Controllers/ReparacionController.php app/Views/reparaciones/index.php app/Views/reparaciones/_tabla.php
git commit -m "R14F03T01 Listado con búsqueda, filtros avanzados, ordenación y paginación"
git commit --allow-empty -m "R14F03T02 Filtros persistentes en sesión"
```

## R15 · Informes

Ficheros: `app/Models/Informe.php`, `app/Controllers/InformeController.php`, `app/Views/informes/`, `tests/CsvTest.php`.

Pruebas: compara los totales del informe con un recuento manual sobre los datos de prueba (R15F01T01P01); abre el
CSV en LibreOffice/Excel: acentos correctos y columnas separadas (R15F02T01P01).

```bash
git add app/Models/Informe.php app/Controllers/InformeController.php app/Views/informes
git commit -m "R15F01T01 Informes por estado, técnico, tipo de equipo, mes y presupuestos"
git add tests/CsvTest.php
git commit -m "R15F02T01 Exportación CSV con BOM UTF-8 y separador ;"
git add README.md docs
git commit -m "DOC README, manual de instalación y guía de la segunda entrega"
git checkout main && git merge --no-ff develop -m "Segunda entrega: R08-R15 y R17" && git tag -a v0.2-completo -m "Aplicación completa según el RFTP" && git push origin develop main --tags && git checkout develop
```

Con esto queda implementado todo el RFTP. Lo que sigue es memoria, Gantt real frente al previsto y presentación.
