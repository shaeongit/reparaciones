# Changelog

## 2026-11-17 · Pruebas de la segunda entrega

### Corregido
- `Config`: un comentario al final de una línea del `.env` (por ejemplo `MAIL_SECURE=   # vacío, tls o ssl`) se leía
  como parte del valor. Ahora se ignora lo que sigue a ` #` cuando el valor no va entre comillas. Detectado en las
  pruebas; cubierto por `tests/ConfigTest.php`. En `.env.example` el comentario pasa a su propia línea.
- Cola de correos: con el SMTP caído, un correo pasaba a "error" tras 2 intentos en lugar de 3, porque MySQL/MariaDB
  evalúan las asignaciones del `UPDATE` de izquierda a derecha y el estado se calculaba con `intentos` ya
  incrementado (`Notificacion::marcarIntentoFallido`). Detectado en la prueba R13F01T01P01.
- Zona horaria: con el servidor en UTC (habitual en servidores y en el contenedor de MariaDB de Docker), `NOW()` de
  MariaDB iba una hora por detrás de PHP (`APP_TIMEZONE`), así que el bloqueo por intentos fallidos caducaba antes de
  empezar y las horas guardadas con `NOW()` salían desfasadas. `Database` fija ahora la zona de la sesión de MariaDB
  a la de `APP_TIMEZONE`. Detectado en la prueba R01F01T03P01 al instalar en una máquina limpia en UTC. También fija la zona
  de PHP, para que los scripts de consola (`seed.php`, `datos_prueba.php`) guarden las fechas con la misma hora.
- Presupuestos: se podía enviar un presupuesto con la reparación en un estado distinto de "Pendiente de presupuesto"
  (p. ej. "En diagnóstico"). Al aprobarlo el cliente, el presupuesto quedaba aprobado pero la reparación no podía pasar
  a "En reparación" y la página pública mostraba "El enlace no es válido". Ahora solo se envía desde "Pendiente de
  presupuesto" (o "Pendiente de aprobación" para una nueva versión), la ficha explica por qué no se puede enviar, y la
  respuesta del cliente se comprueba antes de guardar nada: si la reparación no está pendiente de aprobación, no se
  registra, el enlace sigue sin usar y el cliente ve un aviso para contactar con el servicio técnico. Detectado al hacer
  las capturas de la página pública (prueba R07F03T01P01); el script funcional comprueba ahora el bloqueo del envío.

- Datos de prueba: no había ninguna reparación en "Pendiente de aprobación" ni en "Abandonado" (la reparación en
  garantía saltaba el presupuesto y acababa cerrada). Ahora la garantía es la 5ª y se añade una reparación abandonada:
  hay una reparación en cada uno de los 10 estados. Detectado al rellenar la prueba R16F04T01P01.

### Añadido
- `tests/funcional/recorrido_completo.sh`: pruebas funcionales del RFTP sobre la aplicación en marcha (recorrido
  completo de una reparación y restricciones por rol), con el código de prueba en cada línea del resultado.
- Hoja RFTP: columna "Referencia Git" rellenada desde el historial y pestaña "Pruebas" para registrar resultados.
- README: cómo lanzar las pruebas y uso de inteligencia artificial en el desarrollo.
- `.gitattributes`: los `.sh` se guardan siempre con saltos de línea de Linux.

## 2026-10-18 · Consolidación del historial y ajustes

### Corregido
- Al modificar un presupuesto en borrador ya no se añade una línea vacía (`app.js`).
- Administración tiene siempre todos los permisos, incluidos los añadidos después de ejecutar el seed
  (`Auth::tiene`); el botón "Enviar presupuesto" desaparecía si no se relanzaba el seed.
- Enlace "editar" junto a cada presupuesto en borrador en la ficha de la reparación.

### Cambiado
- Historial de Git: scripts `historial_1_nucleo` y `historial_2_resto` (`.bat` y `.sh`) con commits agrupados por
  tareas de la hoja RFTP, sin commits vacíos. `v0.1-nucleo` = código de la primera entrega.
- Hoja RFTP: horas reales del núcleo revisadas (74,5 h) y desviación calculada solo sobre tareas con horas reales.
  R02F03T01, R14F03T01, R14F03T02, R16F04T01 y R16F05T01 constan como hechas (estaban en el código del núcleo).

## 2026-10-08 · Ajustes tras las primeras pruebas en local

### Añadido
- **Presupuestos editables** (R07F01T05): mientras está en borrador, el técnico asignado o administración
  pueden modificar líneas y precios (`/presupuestos/{id}/editar`); el servidor recalcula los totales. Un
  presupuesto ya enviado es inmutable: el botón "Crear nueva versión" clona sus líneas en un borrador nuevo.
  El técnico puede ahora crear presupuestos (`presupuestos.editar`); enviarlos al cliente requiere el permiso
  nuevo `presupuestos.enviar`, que solo tiene administración. Hay que volver a ejecutar `seed.php`.
- **Garantía revisable tras el diagnóstico** (R05F05T02): desde la ficha, el técnico o administración
  pueden denegar la garantía si no procede (o concederla) indicando un motivo obligatorio. Queda en el
  historial con usuario y fecha, avisa a administración y se muestra junto a la etiqueta de garantía.
  Nueva columna `reparaciones.garantia_motivo` (migración `2026-10-08_garantia_motivo.sql`).
- **Corrección y borrado de intervenciones** (R06F01T02): solo el técnico que la registró o administración.
  Se guarda quién y cuándo la corrigió (`intervenciones.modificado_por`, `modificado_en`; migración
  `2026-10-08_intervenciones_edicion.sql`) y se anota en el registro de actividad. Nueva vista
  `intervenciones/editar.php` y rutas `/intervenciones/{id}/editar`, `/intervenciones/{id}`, `/intervenciones/{id}/borrar`.
- **Página de avisos** rediseñada: filtro Todos / No leídos, indicador de no leído, botón que alterna
  "Marcar leído" / "Marcar no leído" y "Marcar todos" desactivado cuando no hay pendientes.
  Nueva ruta `/avisos/{id}/noleido`.
- `database/migraciones/` para instalaciones ya existentes.

### Cambiado
- **Regla de entrada en taller** endurecida: pasar a En reparación o Pendiente de repuesto exige garantía
  vigente o presupuesto aprobado, se venga de donde se venga (`ReparacionService::puedeEntrarEnTaller`).
  Antes la transición Diagnóstico → En reparación no comprobaba el campo de garantía. La ficha solo ofrece
  los destinos que cumplen la regla; forzarlos por URL devuelve 403.
- **Campanita**: al abrirla, los avisos pendientes se marcan como leídos automáticamente (AJAX con token
  CSRF, que ahora va en `<meta name="csrf">`). La ruta `/avisos/todos/leer` responde JSON cuando se llama
  con la cabecera `X-Requested-With: fetch`.
- Máquina de estados: etiqueta "garantía vigente" y nota sobre la denegación de garantía.
- RFTP: 78 tareas y 292 horas estimadas (antes 76 y 286).
- Guía paso a paso y script de commits: dos commits nuevos (R05F05T02 y R06F01T02).

### Corregido
- `seed.php` y resto del núcleo: la etiqueta `v0.1-nucleo` ya no se distribuye como zip instalable
  (los ficheros se confirman en su versión final); la entrega 1 lleva el proyecto completo.
