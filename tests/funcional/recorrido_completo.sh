#!/usr/bin/env bash
# =============================================================================
# Pruebas funcionales del RFTP sobre la aplicación en marcha (sin navegador).
# Recorre el flujo completo: login -> cliente/equipo/reparación -> documentos ->
# diagnóstico e intervenciones -> imágenes -> presupuesto, envío y aprobación ->
# listo (correo y aviso) -> entrega -> cierre, y comprueba restricciones por rol.
#
# Uso (desde la raíz del proyecto, con la aplicación arrancada):
#     bash tests/funcional/recorrido_completo.sh | tee storage/logs/pruebas_funcionales.txt
# Requisitos: bash, curl, cliente mysql y los datos de prueba (database/datos_prueba.php).
# ¡Solo en una base de datos de pruebas! Crea datos y cambia temporalmente algunos valores.
# =============================================================================
set -u
cd "$(dirname "$0")/../.."
env_get() { grep -E "^$1=" .env | head -1 | cut -d= -f2- | sed 's/[[:space:]]#.*//; s/^[\"'\'']//; s/[\"'\'']$//'; }
U=$(env_get APP_URL); U=${U%/}
DBN=$(env_get DB_NAME); DBU=$(env_get DB_USER); DBP=$(env_get DB_PASS); DBH=$(env_get DB_HOST)
T=$(mktemp -d)
q() { MYSQL_PWD="$DBP" mysql -N --default-character-set=utf8mb4 -h "$DBH" -u "$DBU" "$DBN" -e "$1" 2>/dev/null; }
ok=0; ko=0
chk() { if [ "$2" = "$3" ]; then printf 'OK     %s\n' "$1"; ok=$((ok+1)); else printf 'FALLO  %s  (esperado "%s", obtenido "%s")\n' "$1" "$3" "$2"; ko=$((ko+1)); fi; }
tok() { grep -o 'name="_csrf" value="[a-f0-9]*"' "$1" | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$1"; curl -s -o $T/l.html -c "$1" -b "$1" "$U/login"; local K; K=$(tok $T/l.html); curl -s -o /dev/null -w "%{http_code}" -c "$1" -b "$1" -d "_csrf=$K&email=$2&password=$3" "$U/login"; }
csrf() { curl -s -b "$1" -c "$1" "$U$2" -o $T/p.html; tok $T/p.html; }
code() { curl -s -o $T/o.html -w "%{http_code}" -b "$1" -c "$1" "${@:2}"; }
destino() { curl -s -o /dev/null -w '%{redirect_url}' "$@" | sed 's#.*/##'; }
estado() { q "SELECT e.codigo FROM reparaciones r JOIN estados e ON e.id=r.estado_id WHERE r.id=$1"; }
opciones() { grep -o '<option value="[A-Z_]*"' "$1" | sed 's/.*="//;s/"//' | grep -v '^$' | tr '\n' ' '; }
SUF=$(date +%s)
# Teléfono de prueba siempre de 9 dígitos (con 600$((SUF % 1000000)) salían 8 cuando el resto era menor que 100000)
TEL=$(printf '6%08d' $((SUF % 100000000)))
echo "Pruebas funcionales · $(date '+%Y-%m-%d %H:%M:%S') · $U"
echo

A=$T/a; C=$T/c; T1=$T/t1; T2=$T/t2; X=$T/x
# --- R00 / R01: base y acceso --------------------------------------------------
chk "R00F02T01P01 ruta inexistente devuelve 404" "$(curl -s -o /dev/null -w '%{http_code}' "$U/no-existe-$SUF")" "404"
chk "R01F01T01P01 contraseñas guardadas con bcrypt" "$(q "SELECT MIN(password_hash LIKE '\$2y\$%') FROM usuarios")" "1"
chk "R01F02T01P01 login sin token CSRF -> 403" "$(curl -s -o /dev/null -w '%{http_code}' -d 'email=a&password=b' "$U/login")" "403"
rm -f $X; curl -s -o $T/l.html -c $X -b $X "$U/login"; KX=$(tok $T/l.html)
for i in 1 2 3 4 5; do curl -s -o /dev/null -c $X -b $X -d "_csrf=$KX&email=tecnico2@reparaciones.local&password=incorrecta" "$U/login"; done
curl -s -L -o $T/o.html -c $X -b $X -d "_csrf=$KX&email=tecnico2@reparaciones.local&password=demo1234" "$U/login"
chk "R01F01T03P01 cuenta bloqueada tras 5 intentos" "$(q "SELECT bloqueado_hasta > NOW() FROM usuarios WHERE email='tecnico2@reparaciones.local'")$(grep -c 'bloqueada temporalmente' $T/o.html | sed 's/[1-9][0-9]*/+mensaje/')" "1+mensaje"
q "UPDATE usuarios SET intentos_fallidos=0, bloqueado_hasta=NULL WHERE email='tecnico2@reparaciones.local'"
chk "R01F05T01P01 login fallido en el registro de actividad" "$( [ "$(q "SELECT COUNT(*) FROM log_actividad WHERE tipo LIKE 'login.%'")" -gt 0 ] && echo si)" "si"
q "UPDATE usuarios SET activo=0 WHERE email='tecnico2@reparaciones.local'"
chk "R01F04T01P01 usuario desactivado no inicia sesión" "$(login $X tecnico2@reparaciones.local demo1234; curl -s -o /dev/null -w '%{redirect_url}' -b $X "$U/" | sed 's#.*/##')" "303login"
q "UPDATE usuarios SET activo=1 WHERE email='tecnico2@reparaciones.local'"
chk "R01F01T02P01 login administración" "$(login $A sofia@reparaciones.local demo1234)" "303"
chk "R01F01T02P01 login comercial" "$(login $C comercial@reparaciones.local demo1234)" "303"
chk "R01F01T02P01 login técnico" "$(login $T1 tecnico@reparaciones.local demo1234)" "303"
login $T2 tecnico2@reparaciones.local demo1234 >/dev/null
chk "R01F03T01P01 técnico en /usuarios -> 403" "$(code $T1 "$U/usuarios")" "403"
chk "R01F03T01P01 técnico en /configuracion -> 403" "$(code $T1 "$U/configuracion")" "403"
# Un día de margen: la sesión de mysql puede ir en UTC y la aplicación compara con la hora de APP_TIMEZONE
q "UPDATE usuarios SET bloqueado_hasta=DATE_ADD(NOW(), INTERVAL 1 DAY) WHERE email='tecnico2@reparaciones.local'"
UB=$(q "SELECT id FROM usuarios WHERE email='tecnico2@reparaciones.local'")
code $A "$U/usuarios" >/dev/null; KA=$(tok $T/o.html)
chk "R01F01T03P02 administración ve la cuenta bloqueada con el botón Desbloquear" "$(grep -c "usuarios/$UB/desbloquear" $T/o.html)" "1"
chk "R01F01T03P02 un técnico no puede desbloquear -> 403" "$(code $T1 -d "_csrf=$KA" "$U/usuarios/$UB/desbloquear")" "403"
chk "R01F01T03P02 administración desbloquea la cuenta" "$(code $A -d "_csrf=$KA" "$U/usuarios/$UB/desbloquear")/$(q "SELECT bloqueado_hasta IS NULL FROM usuarios WHERE id=$UB")/$(q "SELECT COUNT(*) FROM log_actividad WHERE tipo='usuario.desbloqueado'" | sed 's/[1-9][0-9]*/log/')" "303/1/log"
chk "R01F05T01P01 acceso denegado en el registro" "$( [ "$(q "SELECT COUNT(*) FROM log_actividad WHERE tipo='acceso.denegado'")" -gt 0 ] && echo si)" "si"
AJ=$(q "SELECT r.id FROM reparaciones r JOIN usuarios u ON u.id=r.tecnico_id WHERE u.email<>'tecnico@reparaciones.local' LIMIT 1")
chk "R14F01T01P01 técnico no abre una reparación ajena (403)" "$(code $T1 "$U/reparaciones/$AJ")" "403"
code $T1 "$U/reparaciones" >/dev/null
TEC=$(q "SELECT id FROM usuarios WHERE email='tecnico@reparaciones.local'")
chk "R14F01T01P01 el listado del técnico solo tiene las suyas" "$(grep -o 'href="[^"]*/reparaciones/[0-9]*"' $T/o.html | sed 's#.*/##;s/"//' | sort -u | while read i; do q "SELECT tecnico_id FROM reparaciones WHERE id=$i"; done | sort -u | tr '\n' ' ')" "$TEC "

# --- R02 / R03 / R04: clientes, equipos y reparación --------------------------
KC=$(csrf $C /clientes/nuevo)
code $C -d "_csrf=$KC&nombre=Cliente Prueba $SUF&telefono=$TEL&email=no-es-un-email" "$U/clientes" >/dev/null
chk "R02F01T01P01 email inválido rechazado" "$(grep -c 'formato válido' $T/o.html | sed 's/[1-9][0-9]*/si/')" "si"
code $C -d "_csrf=$KC&nombre=Cliente Prueba $SUF&telefono=$TEL&email=prueba$SUF@example.com&direccion=Calle Uno 1" "$U/clientes" >/dev/null
CID=$(q "SELECT id FROM clientes WHERE email='prueba$SUF@example.com'")
chk "R02F01T01P01 alta de cliente" "$([ -n "$CID" ] && echo si)" "si"
code $C "$U/clientes?q=${TEL:3}" >/dev/null
chk "R02F02T01P01 búsqueda por fragmento del teléfono" "$(grep -c "Cliente Prueba $SUF" $T/o.html | sed 's/[1-9][0-9]*/si/')" "si"
code $C -d "_csrf=$KC&tipo=Portátil&marca=HP&modelo=ProBook 450&num_serie=SN$SUF" "$U/clientes/$CID/equipos" >/dev/null
EID=$(q "SELECT id FROM equipos WHERE num_serie='SN$SUF'")
chk "R03F01T01P01 alta de equipo" "$([ -n "$EID" ] && echo si)" "si"
code $C -d "_csrf=$KC&tipo=Portátil&marca=HP&modelo=Otro&num_serie=SN$SUF" "$U/clientes/$CID/equipos" >/dev/null
chk "R03F01T01P01 número de serie duplicado avisado" "$(grep -c 'Ya existe un equipo con ese número de serie' $T/o.html | sed 's/[1-9][0-9]*/si/')" "si"
code $C -d "_csrf=$KC&problema=No enciende tras actualizar&accesorios=Cargador&tecnico_id=$TEC" "$U/equipos/$EID/reparaciones" >/dev/null
RID=$(q "SELECT MAX(id) FROM reparaciones WHERE equipo_id=$EID")
chk "R04F01T01P01 la reparación nace en Recibido" "$(estado $RID)" "RECIBIDO"
chk "R04F01T02P01 código REP-AAAA-NNNNN" "$(q "SELECT codigo REGEXP '^REP-[0-9]{4}-[0-9]{5}\$' FROM reparaciones WHERE id=$RID")" "1"
code $C -d "_csrf=$KC&problema=Segunda entrada&tecnico_id=$TEC" "$U/equipos/$EID/reparaciones" >/dev/null
RID2=$(q "SELECT MAX(id) FROM reparaciones WHERE equipo_id=$EID")
chk "R04F01T02P01 dos altas seguidas son correlativas" "$(q "SELECT CAST(SUBSTRING((SELECT codigo FROM reparaciones WHERE id=$RID2),10) AS UNSIGNED) - CAST(SUBSTRING((SELECT codigo FROM reparaciones WHERE id=$RID),10) AS UNSIGNED)")" "1"
code $C "$U/equipos/$EID" >/dev/null
chk "R03F02T01P01 la ficha del equipo muestra sus 2 reparaciones" "$(grep -o 'REP-[0-9]*-[0-9]*' $T/o.html | sort -u | wc -l | tr -d ' ')" "2"
TEC2=$(q "SELECT id FROM usuarios WHERE email='tecnico2@reparaciones.local'")
KA=$(csrf $A /reparaciones/$RID2)
code $A -d "_csrf=$KA&tecnico_id=$TEC2" "$U/reparaciones/$RID2/tecnico" >/dev/null
chk "R04F02T01P01 reasignación en el historial" "$(q "SELECT COUNT(*) FROM historial_estados WHERE reparacion_id=$RID2 AND observaciones LIKE '%cnico%'" | sed 's/[1-9][0-9]*/si/')" "si"
chk "R12F01T01P01 la asignación genera aviso al técnico" "$(q "SELECT COUNT(*) FROM avisos WHERE usuario_id=$TEC2 AND reparacion_id=$RID2" | sed 's/[1-9][0-9]*/si/')" "si"
code $C "$U/reparaciones/$RID" >/dev/null
chk "R04F03T01P01 la ficha muestra todas las secciones" "$(for s in Historial Intervenciones Presupuestos 'Imágenes'; do grep -q "$s" $T/o.html && printf x; done)" "xxxx"

# --- R08 / R09: documentos y QR ------------------------------------------------
chk "R08F01T01P01 hoja de consentimiento en PDF" "$(code $C "$U/reparaciones/$RID/pdf/consentimiento"; head -c4 $T/o.html)" "200%PDF"
chk "R09F02T01P01 etiqueta con QR" "$(code $C "$U/reparaciones/$RID/etiqueta"; grep -c '<svg' $T/o.html)" "2001"
chk "R09F01T01P01 la etiqueta no lleva datos del cliente" "$(grep -c "prueba$SUF@example.com\|Cliente Prueba $SUF" $T/o.html)" "0"
CP=$(q "SELECT codigo_publico FROM reparaciones WHERE id=$RID")
chk "R09F01T01P01 el código del QR no es el id" "$([ "$CP" != "$RID" ] && [ ${#CP} -ge 20 ] && echo si)" "si"
chk "R09F02T01P01 QR sin sesión -> login" "$(destino "$U/r/$CP")" "login"
chk "R09F02T01P01 QR con sesión -> ficha" "$(destino -b $C "$U/r/$CP")" "$RID"

# --- R05 / R06: estados, intervenciones ----------------------------------------
code $T1 "$U/reparaciones/$RID" >/dev/null; KT=$(tok $T/o.html)
chk "R05F01T01P01 desde Recibido el técnico solo ve 'En diagnóstico'" "$(opciones $T/o.html)" "DIAGNOSTICO "
chk "R05F02T01P01 transición no permitida por petición directa -> 403" "$(code $T1 -d "_csrf=$KT&estado=ENTREGADO" "$U/reparaciones/$RID/estado")" "403"
chk "R05F02T01P01 ... y la BD no cambia" "$(estado $RID)" "RECIBIDO"
code $T1 -d "_csrf=$KT&estado=DIAGNOSTICO" "$U/reparaciones/$RID/estado" >/dev/null
code $T1 -d "_csrf=$KT&diagnostico=Fallo en el circuito de carga" "$U/reparaciones/$RID/diagnostico" >/dev/null
chk "R05F03T01P01 cambio de estado registrado en el historial" "$(q "SELECT COUNT(*) FROM historial_estados WHERE reparacion_id=$RID")" "2"
code $T1 -d "_csrf=$KT&inicio=2026-11-10T10:00&fin=2026-11-10T09:00&descripcion=Intervalo al revés" "$U/reparaciones/$RID/intervenciones" >/dev/null
chk "R06F01T01P01 intervención con fin anterior al inicio rechazada" "$(q "SELECT COUNT(*) FROM intervenciones WHERE reparacion_id=$RID")" "0"
code $T1 -d "_csrf=$KT&inicio=2026-11-10T10:00&fin=2026-11-10T10:30&descripcion=Desmontaje y diagnóstico" "$U/reparaciones/$RID/intervenciones" >/dev/null
code $T1 -d "_csrf=$KT&inicio=2026-11-10T11:00&fin=2026-11-10T11:45&descripcion=Pruebas de carga" "$U/reparaciones/$RID/intervenciones" >/dev/null
chk "R06F02T01P01 30 + 45 min = 1 h 15 min" "$(code $T1 "$U/reparaciones/$RID" >/dev/null; grep -c '1 h 15 min' $T/o.html | sed 's/[1-9][0-9]*/si/')" "si"
IID=$(q "SELECT MAX(id) FROM intervenciones WHERE reparacion_id=$RID")
chk "R06F01T02P01 otro técnico no puede corregirla (403)" "$(code $T2 "$U/intervenciones/$IID/editar")" "403"
code $T1 -d "_csrf=$KT&inicio=2026-11-10T11:00&fin=2026-11-10T11:50&descripcion=Pruebas de carga (corregida)" "$U/intervenciones/$IID" >/dev/null
chk "R06F01T02P01 el autor la corrige y consta 'corregida por'" "$(code $T1 "$U/reparaciones/$RID" >/dev/null; grep -c 'corregida por' $T/o.html | sed 's/[1-9][0-9]*/si/')" "si"

# --- R10: imágenes --------------------------------------------------------------
printf '<?php echo 1;' > $T/falsa.jpg
echo 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==' | base64 -d > $T/ok.png
code $T1 -F "_csrf=$KT" -F "imagen=@$T/falsa.jpg" "$U/reparaciones/$RID/imagenes" >/dev/null
chk "R10F01T01P01 .php renombrado a .jpg rechazado" "$(q "SELECT COUNT(*) FROM imagenes WHERE reparacion_id=$RID")" "0"
for i in 1 2 3; do code $T1 -F "_csrf=$KT" -F "imagen=@$T/ok.png" "$U/reparaciones/$RID/imagenes" >/dev/null; done
chk "R10F03T01P01 tres imágenes en la ficha" "$(code $T1 "$U/reparaciones/$RID" >/dev/null; grep -o 'src="[^"]*/imagenes/[0-9]*"' $T/o.html | sort -u | wc -l | tr -d ' ')" "3"
IMG=$(q "SELECT MAX(id) FROM imagenes WHERE reparacion_id=$RID")
chk "R10F02T01P01 imagen sin sesión -> login" "$(destino "$U/imagenes/$IMG")" "login"

# --- R05F05: presupuesto obligatorio y garantía --------------------------------
chk "R05F05T01P01 sin presupuesto no se ofrece 'En reparación'" "$(code $T1 "$U/reparaciones/$RID" >/dev/null; grep -c '<option value="REPARACION"' $T/o.html)" "0"
chk "R05F05T01P01 forzarlo por URL -> 403" "$(code $T1 -d "_csrf=$KT&estado=REPARACION" "$U/reparaciones/$RID/estado")" "403"
q "UPDATE reparaciones SET garantia=1 WHERE id=$RID"
code $T1 -d "_csrf=$KT&garantia=0&motivo=Daño por líquidos" "$U/reparaciones/$RID/garantia" >/dev/null
chk "R05F05T02P01 garantía denegada con motivo en el historial" "$(q "SELECT CONCAT(garantia,'/',(SELECT COUNT(*) FROM historial_estados WHERE reparacion_id=$RID AND observaciones LIKE '%Daño por líquidos%')) FROM reparaciones WHERE id=$RID")" "0/1"
chk "R05F05T02P01 tras denegarla no se ofrece 'En reparación'" "$(code $T1 "$U/reparaciones/$RID" >/dev/null; grep -c '<option value="REPARACION"' $T/o.html)" "0"
code $T1 -d "_csrf=$KT&estado=PTE_PRESUP" "$U/reparaciones/$RID/estado" >/dev/null

# --- R07: presupuestos ----------------------------------------------------------
code $T1 -d "_csrf=$KT&lineas[0][tipo]=pieza&lineas[0][concepto]=Conector de carga&lineas[0][cantidad]=1&lineas[0][precio_unitario]=40" "$U/reparaciones/$RID/presupuestos" >/dev/null
PID=$(q "SELECT MAX(id) FROM presupuestos WHERE reparacion_id=$RID")
IVA=$(q "SELECT valor FROM parametros WHERE clave='iva_pct'")
chk "R07F01T01P01 número, base, IVA y total" "$(q "SELECT CONCAT(numero REGEXP '^PRE-[0-9]{4}-[0-9]{5}\$','/',base,'/',ROUND(iva_pct),'/',total) FROM presupuestos WHERE id=$PID")" "1/40.00/$IVA/$(awk "BEGIN{printf \"%.2f\", 40*(1+$IVA/100)}")"
code $T1 -d "_csrf=$KT&total=1&lineas[0][tipo]=pieza&lineas[0][concepto]=Conector de carga&lineas[0][cantidad]=1&lineas[0][precio_unitario]=40&lineas[0][importe]=1&lineas[1][tipo]=mano_obra&lineas[1][concepto]=Soldadura&lineas[1][cantidad]=1&lineas[1][precio_unitario]=35" "$U/presupuestos/$PID/actualizar" >/dev/null
chk "R07F01T05P01 el técnico modifica el borrador (2 líneas)" "$(q "SELECT COUNT(*) FROM presupuesto_lineas WHERE presupuesto_id=$PID")" "2"
chk "R07F01T02P01 el servidor recalcula el total (se ignora el enviado)" "$(q "SELECT total FROM presupuestos WHERE id=$PID")" "$(awk "BEGIN{printf \"%.2f\", 75*(1+$IVA/100)}")"
chk "R08F02T01P01 presupuesto en PDF" "$(code $T1 "$U/presupuestos/$PID/pdf"; head -c4 $T/o.html)" "200%PDF"
chk "R07F01T05P01 el técnico no puede enviarlo (403)" "$(code $T1 -d "_csrf=$KT" "$U/presupuestos/$PID/enviar")" "403"
KA=$(csrf $A /presupuestos/$PID)
code $A -d "_csrf=$KA" "$U/presupuestos/$PID/enviar" >/dev/null
chk "R07F02T01P01 enviado, reparación en Pendiente de aprobación" "$(q "SELECT CONCAT(p.estado,'/',LENGTH(p.token_hash)) FROM presupuestos p WHERE p.id=$PID")/$(estado $RID)" "enviado/64/PTE_APROB"
code $A -d "_csrf=$KA&lineas[0][tipo]=pieza&lineas[0][concepto]=X&lineas[0][cantidad]=1&lineas[0][precio_unitario]=1" "$U/presupuestos/$PID/actualizar" >/dev/null
chk "R07F01T05P01 tras enviarlo no se puede modificar" "$(q "SELECT CONCAT(COUNT(*),'/',(SELECT total FROM presupuestos WHERE id=$PID)) FROM presupuesto_lineas WHERE presupuesto_id=$PID")" "2/$(awk "BEGIN{printf \"%.2f\", 75*(1+$IVA/100)}")"
code $A "$U/presupuestos/$PID" >/dev/null; LINK=$(grep -o "$U/p/[A-Za-z0-9_-]*" $T/o.html | head -1)
chk "R07F02T01P01 enlace alterado rechazado" "$(curl -s "${LINK}x" | grep -c 'no es válido' | sed 's/[1-9][0-9]*/si/')" "si"
P=$T/pub; curl -s -o $T/pub.html -c $P -b $P "$LINK"; KP=$(tok $T/pub.html)
curl -s -o /dev/null -c $P -b $P -d "_csrf=$KP&respuesta=aprobar" "$LINK"
chk "R07F03T01P01 aprobado por el cliente -> En reparación" "$(q "SELECT CONCAT(estado,'/',respuesta_medio) FROM presupuestos WHERE id=$PID")/$(estado $RID)" "aprobado/enlace/REPARACION"
chk "R07F02T01P01 enlace ya usado rechazado" "$(curl -s -L -c $P -b $P -d "_csrf=$KP&respuesta=aprobar" "$LINK" | grep -c 'ya tiene una respuesta' | sed 's/[1-9][0-9]*/si/')" "si"
chk "R12F01T01P01 respuesta del cliente avisa a administración" "$(q "SELECT COUNT(*) FROM avisos WHERE reparacion_id=$RID AND mensaje LIKE '%aprobado el presupuesto%'" | sed 's/[1-9][0-9]*/si/')" "si"
R2=$(q "SELECT r.id FROM reparaciones r JOIN estados e ON e.id=r.estado_id WHERE e.codigo='PTE_PRESUP' AND r.id<>$RID LIMIT 1")
if [ -n "$R2" ]; then
  code $A -d "_csrf=$KA&lineas[0][tipo]=pieza&lineas[0][concepto]=Teclado&lineas[0][cantidad]=1&lineas[0][precio_unitario]=30" "$U/reparaciones/$R2/presupuestos" >/dev/null
  P2=$(q "SELECT MAX(id) FROM presupuestos WHERE reparacion_id=$R2")
  # Fallo a mitad del envío: un disparador hace fallar el historial. Con la transacción no debe quedar nada a medias.
  q "CREATE TRIGGER prueba_fallo_historial BEFORE INSERT ON historial_estados FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fallo simulado'"
  NC=$(q "SELECT COUNT(*) FROM cola_correos")
  code $A -d "_csrf=$KA" "$U/presupuestos/$P2/enviar" >/dev/null
  q "DROP TRIGGER IF EXISTS prueba_fallo_historial"
  chk "R07F02T01P02 si falla el envío no queda nada a medias" "$(q "SELECT CONCAT(estado,'/',token_hash IS NULL) FROM presupuestos WHERE id=$P2")/$(( $(q "SELECT COUNT(*) FROM cola_correos") - NC ))/$(estado $R2)" "borrador/1/0/PTE_PRESUP"
  code $A -d "_csrf=$KA" "$U/presupuestos/$P2/enviar" >/dev/null
  code $A -d "_csrf=$KA&respuesta=aprobar&medio=telefono&observaciones=Llamada del cliente" "$U/presupuestos/$P2/respuesta-manual" >/dev/null
  chk "R07F04T01P01 aprobación manual: presupuesto aprobado por teléfono" "$(q "SELECT CONCAT(estado,'/',respuesta_medio) FROM presupuestos WHERE id=$P2")" "aprobado/telefono"
  chk "R07F04T01P01 ... historial con usuario, fecha y medio" "$(q "SELECT COUNT(*) FROM historial_estados WHERE reparacion_id=$R2 AND medio='telefono' AND usuario_id IS NOT NULL AND fecha IS NOT NULL" | sed 's/[1-9][0-9]*/si/')" "si"
else
  echo "AVISO  R07F04T01P01 sin reparación en Pendiente de presupuesto: vuelve a cargar los datos de prueba"
fi

# Caducidad: un presupuesto enviado cuya validez ha vencido pasa a "caducado" al consultarlo
R3=$(q "SELECT r.id FROM reparaciones r JOIN estados e ON e.id=r.estado_id WHERE e.codigo IN ('DIAGNOSTICO','PTE_PRESUP') AND r.id NOT IN ($RID,${R2:-0}) LIMIT 1")
if [ -n "$R3" ]; then
  code $A -d "_csrf=$KA&lineas[0][tipo]=pieza&lineas[0][concepto]=Batería&lineas[0][cantidad]=1&lineas[0][precio_unitario]=50" "$U/reparaciones/$R3/presupuestos" >/dev/null
  P3=$(q "SELECT MAX(id) FROM presupuestos WHERE reparacion_id=$R3")
  if [ "$(q "SELECT e.codigo FROM reparaciones r JOIN estados e ON e.id=r.estado_id WHERE r.id=$R3")" = "DIAGNOSTICO" ]; then
    code $A -d "_csrf=$KA" "$U/presupuestos/$P3/enviar" >/dev/null
    chk "R07F02T01P01 no se envía si la reparación no está en Pendiente de presupuesto" "$(q "SELECT estado FROM presupuestos WHERE id=$P3")" "borrador"
    code $A -d "_csrf=$KA&estado=PTE_PRESUP" "$U/reparaciones/$R3/estado" >/dev/null
  fi
  code $A -d "_csrf=$KA" "$U/presupuestos/$P3/enviar" >/dev/null
  q "UPDATE presupuestos SET valido_hasta=DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id=$P3"
  code $A "$U/presupuestos/$P3" >/dev/null
  chk "R07F01T03P01 presupuesto vencido pasa a caducado" "$(q "SELECT estado FROM presupuestos WHERE id=$P3")" "caducado"
else
  echo "AVISO  R07F01T03P01 sin reparación disponible: vuelve a cargar los datos de prueba"
fi

# --- Respuesta pública: CSRF, fallo a mitad y respuestas simultáneas -----------------
R4=$(q "SELECT r.id FROM reparaciones r JOIN estados e ON e.id=r.estado_id JOIN presupuestos p ON p.reparacion_id=r.id AND p.estado='enviado' WHERE e.codigo='PTE_APROB' AND r.id NOT IN ($RID,${R2:-0},${R3:-0}) LIMIT 1")
if [ -n "$R4" ]; then
  # El enlace real solo existe en el correo; para la prueba se fija un token conocido en ese presupuesto
  P4=$(q "SELECT MAX(id) FROM presupuestos WHERE reparacion_id=$R4 AND estado='enviado'")
  TK4=$(head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n'); L4="$U/p/$TK4"
  q "UPDATE presupuestos SET token_hash=SHA2('$TK4',256), token_expira=DATE_ADD(NOW(), INTERVAL 1 DAY), token_usado_en=NULL, valido_hasta=DATE_ADD(CURDATE(), INTERVAL 7 DAY) WHERE id=$P4"
  curl -s -o /dev/null -c $T/c4 -b $T/c4 "$L4"
  curl -s -o $T/c4.html -c $T/c4 -b $T/c4 -d "respuesta=aprobar" "$L4"
  chk "R07F03T01P02 respuesta sin token CSRF rechazada" "$(grep -c 'La página ha caducado' $T/c4.html | sed 's/[1-9][0-9]*/si/')/$(q "SELECT CONCAT(estado,'/',token_usado_en IS NULL) FROM presupuestos WHERE id=$P4")" "si/enviado/1"
  q "CREATE TRIGGER prueba_fallo_historial BEFORE INSERT ON historial_estados FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fallo simulado'"
  curl -s -o $T/c4b.html -c $T/c4 -b $T/c4 -d "_csrf=$(tok $T/c4.html)&respuesta=aprobar" "$L4"
  q "DROP TRIGGER IF EXISTS prueba_fallo_historial"
  chk "R07F03T01P03 si falla el cambio de estado no se guarda la respuesta" "$(grep -c 'No se ha podido registrar' $T/c4b.html | sed 's/[1-9][0-9]*/si/')/$(q "SELECT CONCAT(estado,'/',token_usado_en IS NULL) FROM presupuestos WHERE id=$P4")/$(estado $R4)" "si/enviado/1/PTE_APROB"
  # Cuatro clientes (sesiones distintas) responden a la vez: solo una respuesta debe registrarse
  for i in 1 2 3 4; do curl -s -o $T/s$i.html -c $T/k$i -b $T/k$i "$L4"; done
  for i in 1 2 3 4; do curl -s -o $T/r$i.html -c $T/k$i -b $T/k$i -d "_csrf=$(tok $T/s$i.html)&respuesta=aprobar" "$L4" & done; wait
  chk "R07F03T01P04 cuatro respuestas simultáneas: solo se registra una" "$(cat $T/r1.html $T/r2.html $T/r3.html $T/r4.html | grep -c 'Presupuesto aprobado.</strong>')/$(cat $T/r1.html $T/r2.html $T/r3.html $T/r4.html | grep -c 'ya tiene una respuesta')/$(q "SELECT COUNT(*) FROM historial_estados WHERE reparacion_id=$R4 AND observaciones LIKE 'Presupuesto aprobado%'")/$(estado $R4)" "1/3/1/REPARACION"
else
  echo "AVISO  R07F03T01P02 sin reparación en Pendiente de aprobación: vuelve a cargar los datos de prueba"
fi

# --- R11 / R12 / R13: listo, correo, avisos y cron --------------------------------
code $T1 -d "_csrf=$KT&estado=LISTO" "$U/reparaciones/$RID/estado" >/dev/null
chk "R11F01T01P01 Listo para recoger encola el correo al cliente" "$(q "SELECT COUNT(*) FROM cola_correos WHERE reparacion_id=$RID AND destinatario='prueba$SUF@example.com' AND estado='pendiente'" | sed 's/[1-9][0-9]*/si/')" "si"
chk "R11F02T01P01 variables sustituidas en el correo" "$(q "SELECT COUNT(*) FROM cola_correos WHERE reparacion_id=$RID AND (cuerpo LIKE '%{%' OR asunto LIKE '%{%')")" "0"
chk "R12F02T01P01 aviso pendiente en la campanita" "$(code $A "$U/avisos/json" >/dev/null; grep -o '"pendientes":[0-9]*' $T/o.html | sed 's/.*://;s/^[1-9][0-9]*$/si/')" "si"
ANTES=$(code $A "$U/avisos/json" >/dev/null; grep -o '"pendientes":[0-9]*' $T/o.html | sed 's/.*://')
AV=$(q "SELECT MAX(id) FROM avisos WHERE usuario_id=(SELECT id FROM usuarios WHERE email='sofia@reparaciones.local') AND leido=0")
KA=$(csrf $A /avisos); code $A -d "_csrf=$KA" "$U/avisos/$AV/leer" >/dev/null
DESPUES=$(code $A "$U/avisos/json" >/dev/null; grep -o '"pendientes":[0-9]*' $T/o.html | sed 's/.*://')
chk "R12F02T01P01 el contador baja al marcar leído" "$((ANTES - DESPUES))" "1"
chk "R13F04T01P01 los scripts de cron no son accesibles por web" "$(curl -s -o /dev/null -w '%{http_code}' "$U/scripts/cron/backup.php")" "404"

# --- Entrega y cierre ---------------------------------------------------------------
code $C "$U/reparaciones/$RID" >/dev/null; KC=$(tok $T/o.html)
chk "R05F04T01P01 en Listo, el comercial solo ve 'Entregado'" "$(opciones $T/o.html)" "ENTREGADO "
code $C -d "_csrf=$KC&estado=ENTREGADO" "$U/reparaciones/$RID/estado" >/dev/null
chk "R08F03T01P01 entregado con fecha y justificante PDF" "$(estado $RID)/$(q "SELECT fecha_entrega IS NOT NULL FROM reparaciones WHERE id=$RID")/$(code $C "$U/reparaciones/$RID/pdf/justificante" >/dev/null; head -c4 $T/o.html)" "ENTREGADO/1/%PDF"
chk "R08F04T01P01 reimprimir la hoja de consentimiento" "$(code $C "$U/reparaciones/$RID/pdf/consentimiento"; head -c4 $T/o.html)" "200%PDF"
KA=$(csrf $A /reparaciones/$RID)
code $A -d "_csrf=$KA&estado=CERRADO" "$U/reparaciones/$RID/estado" >/dev/null
chk "Recorrido completo: reparación cerrada" "$(estado $RID)" "CERRADO"
chk "Recorrido completo: historial con alta + 7 cambios + garantía" "$(q "SELECT COUNT(*) FROM historial_estados WHERE reparacion_id=$RID")" "9"

# --- R14 / R15 / R17: listados, informes, configuración --------------------------
code $A "$U/reparaciones?estado=CERRADO&tecnico_id=$TEC&desde=2026-01-01&hasta=2099-12-31" >/dev/null
chk "R14F03T01P01 filtro combinado estado + técnico + fechas" "$(grep -c "$(q "SELECT codigo FROM reparaciones WHERE id=$RID")" $T/o.html | sed 's/[1-9][0-9]*/si/')" "si"
code $A "$U/reparaciones" >/dev/null
chk "R14F03T02P01 los filtros se mantienen al volver" "$(grep -c 'value="CERRADO" selected' $T/o.html | sed 's/[1-9][0-9]*/si/')" "si"
code $A "$U/reparaciones?limpiar=1" >/dev/null
chk "R15F01T02P01 informes por periodo" "$(code $A "$U/informes?desde=2026-01-01&hasta=2099-12-31")" "200"
chk "R15F02T01P01 CSV con BOM UTF-8 y separador ;" "$(code $A "$U/informes/csv/reparaciones?desde=2026-01-01&hasta=2099-12-31" >/dev/null; head -c3 $T/o.html | od -An -tx1 | tr -d ' \n')/$(sed -n 1p $T/o.html | grep -c ';')" "efbbbf/1"
VAL=$(q "SELECT valor FROM parametros WHERE clave='imagen_max_kb'"); q "DELETE FROM parametros WHERE clave='imagen_max_kb'"
chk "R17F01T01P01 parámetro borrado -> valor por defecto" "$(code $A "$U/reparaciones/$RID" >/dev/null; grep -o 'máximo [0-9]* KB' $T/o.html | head -1)" "máximo 4096 KB"
q "INSERT INTO parametros (clave, valor) VALUES ('imagen_max_kb', '$VAL')"
for p in / /reparaciones /clientes /usuarios /actividad /notificaciones /avisos /configuracion /informes; do
  chk "Pantalla $p (administración)" "$(code $A "$U$p")" "200"
done
rm -rf "$T"
echo
echo "Resultado: $ok correctas, $ko fallos"
[ "$ko" -eq 0 ]
