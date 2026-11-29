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

## Características (segunda entrega)

- **Garantía revisable**: si tras el diagnóstico la garantía no procede (o sí procede), se cambia con motivo; queda en el historial, avisa a administración y el equipo solo entra en taller con garantía vigente o presupuesto aprobado.
- **Parámetros configurables** desde Administración → Configuración (empresa, IVA, validez, plazos, textos legales).
- **Documentos PDF** con Dompdf: hoja de consentimiento con RGPD, presupuesto y justificante de entrega.
- **Etiqueta con QR** (SVG, sin datos personales) que abre la ficha tras iniciar sesión.
- **Imágenes** del equipo: validación del tipo real, nombre aleatorio, almacenamiento fuera de `public/` y política de retención.
- **Correos automáticos** por reglas (estado → destinatario → plantilla con variables), cola de envío y registro.
- **Avisos internos** con campanita (AJAX) y panel de avisos.
- **Tareas programadas**: procesar la cola de correos, avisos por tiempo en un estado, copias de seguridad con rotación y retención de imágenes.
- **Panel** con gráfico (Chart.js local), listado con filtros avanzados, ordenación, paginación y filtros persistentes.
- **Informes** por periodo (estado, técnico, tipo de equipo, mes, presupuestos) y exportación CSV.

## Requisitos mínimos

| Componente | Versión mínima |
|---|---|
| PHP | 7.3 (probado en 7.3.33 y 8.3.6). Recomendado 8.3 o superior: 7.3 ya no recibe parches de seguridad. Extensiones `pdo_mysql`, `mbstring`, `json`, `dom` (Dompdf) y `fileinfo` (imágenes) |
| MariaDB / MySQL | 10.4 / 5.7 |
| Servidor web | Apache 2.4 con `mod_rewrite` (o el servidor de desarrollo de PHP) |
| Composer | opcional, solo para PHPUnit |
| mysqldump, tar, gzip | para las copias de seguridad (scripts/cron/backup.php) |

La aplicación **no depende de Composer** en producción: usa un autocargador propio (`app/Core/autoload.php`). Las librerías externas van empaquetadas en `lib/` (Dompdf 2.0.8, PHPMailer 6.9.3 y phpqrcode); no hace falta la extensión GD porque los QR se generan como SVG.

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
php phpunit-9.phar                                   # pruebas unitarias (o vendor/bin/phpunit)
bash tests/funcional/recorrido_completo.sh           # pruebas funcionales del RFTP con la aplicación arrancada
```

Las pruebas funcionales recorren el flujo completo (alta, documentos, diagnóstico, presupuesto, aprobación,
entrega y cierre) y comprueban las restricciones por rol. Cada línea del resultado lleva el código de la prueba
del RFTP. Usan la base de datos configurada en `.env`: ejecútalas solo sobre una base de datos de pruebas.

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
scripts/cron/     Tareas programadas (correos, avisos, copias de seguridad, retención)
lib/              Librerías externas empaquetadas (Dompdf, PHPMailer, phpqrcode)
storage/          Imágenes, copias de seguridad y logs (fuera del DocumentRoot)
docs/             Manual de instalación, guía paso a paso, RFTP y diagramas
```

## Uso de inteligencia artificial

En el desarrollo se ha utilizado Claude (Anthropic) como asistente: generación de código base, diagramas,
revisión y redacción de documentación. Todo el código se ha revisado y validado con las pruebas unitarias y
funcionales descritas arriba y con las pruebas del RFTP.

## Licencia

MIT.
