# Gestión de reparaciones · versión núcleo (entrega 1)

Esta versión contiene los requisitos del núcleo del RFTP (R00–R07 y R16). El resto (documentos PDF, QR, imágenes,
correos, avisos, cron, panel ampliado, informes y configuración) se incorpora en la segunda entrega.

# Gestión de reparaciones

Aplicación web para gestionar el ciclo completo de reparación de equipos informáticos
en un servicio técnico. Proyecto intermodular del ciclo de Desarrollo de Aplicaciones Web.

## Características (núcleo)

- Tres roles (comercial, técnico, administración) con permisos comprobados **siempre en servidor**.
- Clientes y equipos, con historial de reparaciones por equipo.
- Reparaciones con identificador `REP-AAAA-NNNNN`, técnico asignado y código público opaco para el QR.
- Máquina de estados con transiciones válidas por rol e **historial completo** de cambios.
- Diagnóstico e intervenciones del técnico con cómputo de tiempo.
- Presupuestos con líneas, IVA y totales recalculados en servidor; aprobación por **enlace con token
  seguro** (hash en BD, caducidad, un solo uso) o registro manual (teléfono / presencial).
- Registro de actividad (accesos, intentos fallidos, acciones relevantes) y bloqueo por intentos.

## Requisitos mínimos

| Componente | Versión mínima |
|---|---|
| PHP | 7.3 (probado también en 8.3) con extensiones `pdo_mysql`, `mbstring`, `json` |
| MariaDB / MySQL | 10.4 / 5.7 |
| Servidor web | Apache 2.4 con `mod_rewrite` (o el servidor de desarrollo de PHP) |
| Composer | opcional, solo para PHPUnit |

La aplicación **no depende de Composer** en producción: usa un autocargador propio (`app/Core/autoload.php`).

## Instalación rápida (desarrollo)

```bash
cp .env.example .env            # y ajustar credenciales
mysql -u root -p -e "CREATE DATABASE reparaciones CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p reparaciones < database/schema.sql
php database/seed.php admin@tudominio.es UnaContraseñaSegura   # roles, permisos, estados y admin
php database/datos_prueba.php                                   # opcional: datos ficticios
php -S localhost:8080 -t public public/index.php               # servidor de desarrollo
```

Para Apache en producción, ver `docs/INSTALACION.md`.

## Pruebas

```bash
composer install            # instala PHPUnit 9 (o descarga phpunit-9.phar)
vendor/bin/phpunit          # o: php phpunit-9.phar
```

## Estructura

```
public/           Único directorio expuesto por el servidor web (front controller + assets)
app/Core/         Router, Controller base, View, Auth, Session, Csrf, Database, Config
app/Controllers/  Un controlador por recurso
app/Models/       Acceso a datos con PDO y consultas preparadas
app/Services/     Lógica de negocio (máquina de estados, presupuestos, tokens, log)
app/Views/        Plantillas PHP con Bootstrap
config/           Rutas, estados/transiciones y permisos (fuente de verdad para la BD)
database/         Esquema SQL, seed y datos de prueba
tests/            Pruebas unitarias PHPUnit
storage/          Logs (fuera del DocumentRoot)
docs/             Manual de instalación, guía paso a paso, RFTP y diagramas
```

## Licencia

MIT.
