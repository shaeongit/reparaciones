<?php /** Layout común de los PDF: $empresa, $titulo, $contenido */ ?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8">
<style>
  @page { margin: 18mm 16mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5pt; color: #222; }
  h1 { font-size: 16pt; margin: 0 0 2mm; }
  h2 { font-size: 11.5pt; margin: 6mm 0 2mm; border-bottom: 1px solid #999; padding-bottom: 1mm; }
  .cab { width: 100%; border-bottom: 2px solid #1F3864; padding-bottom: 3mm; margin-bottom: 5mm; }
  .cab td { vertical-align: top; }
  .empresa { font-size: 9pt; color: #444; text-align: right; }
  table.datos { width: 100%; border-collapse: collapse; }
  table.datos td { padding: 1.2mm 2mm; vertical-align: top; }
  table.datos td.k { width: 32%; color: #555; }
  table.lineas { width: 100%; border-collapse: collapse; margin-top: 2mm; }
  table.lineas th, table.lineas td { border: 1px solid #bbb; padding: 1.5mm 2mm; }
  table.lineas th { background: #e9edf5; text-align: left; }
  .num { text-align: right; }
  .peq { font-size: 8.5pt; color: #444; }
  .firma { margin-top: 14mm; width: 100%; }
  .firma td { width: 50%; padding-top: 12mm; border-top: 1px solid #666; text-align: center; font-size: 9pt; }
  .pie { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 8pt; color: #777; text-align: center; }
</style></head>
<body>
<table class="cab"><tr>
  <td><h1><?= e($titulo) ?></h1><div class="peq"><?= e($subtitulo ?? '') ?></div></td>
  <td class="empresa"><strong><?= e($empresa['nombre']) ?></strong><br><?= e($empresa['nif']) ?><br><?= e($empresa['direccion']) ?><br><?= e($empresa['telefono']) ?> · <?= e($empresa['email']) ?></td>
</tr></table>
<?= $contenido ?>
<div class="pie"><?= e($empresa['nombre']) ?> · Documento generado el <?= date('d/m/Y H:i') ?></div>
</body></html>
