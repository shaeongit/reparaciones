<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Etiqueta <?= e($rep['codigo']) ?></title>
<style>
  body { font-family: Arial, sans-serif; margin: 0; padding: 10mm; }
  .etiqueta { width: 62mm; height: 38mm; border: 1px dashed #999; padding: 3mm; box-sizing: border-box; display: flex; gap: 3mm; align-items: center; }
  .txt { flex: 1; font-size: 10pt; line-height: 1.35; }
  .cod { font-size: 13pt; font-weight: bold; letter-spacing: .5px; }
  svg { width: 28mm; height: 28mm; }
  .ayuda { margin-top: 8mm; color: #666; font-size: 9pt; }
  @media print { .ayuda, .boton { display: none; } body { padding: 0; } .etiqueta { border: none; } }
</style></head>
<body>
<div class="etiqueta">
  <div><?= $qr ?></div>
  <div class="txt">
    <div class="cod"><?= e($rep['codigo']) ?></div>
    <div><?= e($rep['equipo_tipo']) ?></div>
    <div><?= fecha($rep['fecha_entrada'], false) ?></div>
    <div style="font-size:8pt;color:#555">Escanea para abrir la ficha</div>
  </div>
</div>
<p class="ayuda">Formato 62 × 38 mm (etiquetadora de rollo o papel adhesivo). La etiqueta no contiene datos personales: el QR enlaza a la ficha mediante un código aleatorio y requiere iniciar sesión.</p>
<button class="boton" onclick="window.print()">Imprimir</button>
</body></html>
