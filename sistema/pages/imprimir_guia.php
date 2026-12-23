<?php
require_can('guias');
$bare = true;
$ids = array_map('intval', (array)get('ids', []));
$copias = max(1, min(3, (int)get('copias', 1)));
$E = cfg('empresa');
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Guías de remisión</title>
<style>
@page{size:A4;margin:10mm}
*{box-sizing:border-box}
body{font:10px/1.35 Arial,Helvetica,sans-serif;color:#000;margin:0;background:#888}
.hoja{width:190mm;min-height:277mm;margin:10px auto;background:#fff;padding:6mm;position:relative;page-break-after:always}
.hoja:last-child{page-break-after:auto}
.cab{display:grid;grid-template-columns:52mm 1fr 78mm;gap:6mm;align-items:center}
.logo{border:1px solid #9bb;border-radius:6px;text-align:center;padding:6px;color:#0b3d91}
.logo b{display:block;font:italic 800 20px Georgia,serif;letter-spacing:1px} .logo small{font-size:8px}
.emp{text-align:center;font-size:9px} .emp b{font-size:10px}
.doc{border:1.5px solid #000;border-radius:8px;text-align:center;overflow:hidden}
.doc div{padding:4px} .doc .t{color:#1678c2;font-weight:800;font-size:13px;border-bottom:1px solid #000}
.doc .r{font-weight:800;font-size:13px;border-bottom:1px solid #000} .doc .n{color:#1678c2;font-weight:800;font-size:13px}
.meta{display:grid;grid-template-columns:repeat(3,1fr);gap:3px 10px;margin:10px 0 8px}
.meta span{color:#333} .meta b{margin-left:6px}
.box{border:1px solid #000;border-radius:8px;overflow:hidden}
.box h4{margin:0;padding:4px;text-align:center;font-size:9px;border-bottom:1px solid #000}
.box .c{padding:5px 8px;min-height:13mm;font-weight:700}
.two{display:grid;grid-template-columns:1fr 1fr;gap:8mm;margin-bottom:7px}
.kv{display:grid;grid-template-columns:20mm 1fr;gap:2px 4px;font-weight:400} .kv b{font-weight:700}
table.items{width:100%;border-collapse:collapse;margin:6px 0 8px}
table.items th{border:1px solid #000;padding:3px;font-size:9px;text-align:left}
table.items td{padding:2px 3px;font-size:9.5px} td.r,th.r{text-align:right} td.c{text-align:center}
.obs{border:1px solid #000;border-radius:8px;min-height:24mm;padding:5px;white-space:pre-line}
.firma{border:1px solid #000;border-radius:8px;padding:8px;min-height:44mm}
.firma .l{display:flex;justify-content:space-around;margin-top:16mm;text-align:center}
.firma .l div{border-top:1px dotted #000;width:40%;padding-top:2px}
.qr{position:absolute;right:6mm;bottom:12mm;text-align:center;font-size:7px}
.pie{position:absolute;bottom:4mm;left:0;right:0;text-align:center;font-size:8px}
.copia{position:absolute;top:2mm;right:6mm;font-size:8px;color:#555}
.noprint{position:sticky;top:0;background:#222;color:#fff;padding:8px;text-align:center;font:13px Arial}
.noprint button{font:inherit;padding:5px 14px;margin:0 6px}
@media print{body{background:#fff}.hoja{margin:0;width:auto;min-height:0;height:277mm;padding:0}.noprint{display:none}}
</style></head><body>
<div class="noprint">
  <button onclick="print()">Imprimir</button>
  Copias por guía:
  <?php foreach ([1, 2, 3] as $c): ?><a style="color:#9cf;margin:0 4px" href="<?= h(url('imprimir_guia', ['ids' => $ids, 'copias' => $c])) ?>"><?= $c === $copias ? "<b>[$c]</b>" : $c ?></a><?php endforeach; ?>
</div>
<?php foreach ($ids as $id):
    $g = guia($id);
    if (!$g || !$g['numero']) { continue; }
    $items = guia_items($id); $extras = guia_extras($id);
    $nro = $E['ruc'] . '-09-' . nro_guia($g['serie'], $g['numero']);
    $obs = trim((string)$g['observaciones'] . "\n" . texto_retenidas($id));
    $recojo = $g['modalidad'] === 'recojo';
    $partida = $recojo ? $g['direccion_llegada'] : $E['direccion_partida'];   // en recojo la ropa sale del cliente hacia la planta
    $llegada = $recojo ? $E['direccion_partida'] : $g['direccion_llegada'];
    $qr = implode('|', [$E['ruc'], '09', $g['serie'], str_pad((string)$g['numero'], 7, '0', STR_PAD_LEFT), fdate($g['fecha_emision']), '6', $g['ruc']]);
    for ($cp = 1; $cp <= $copias; $cp++): ?>
<div class="hoja">
  <?php if ($copias > 1): ?><div class="copia"><?= $cp === 1 ? 'ORIGINAL · CLIENTE' : 'COPIA · LAVANDERÍA' ?></div><?php endif; ?>
  <?php if ($g['estado'] === 'anulada'): ?><div style="position:absolute;top:110mm;left:20mm;font:900 60px Arial;color:rgba(200,0,0,.25);transform:rotate(-25deg)">ANULADA</div><?php endif; ?>
  <div class="cab">
    <div class="logo"><small>LAVANDERIA</small><b>ALBUS S.A.C.</b><small>LAVADO INDUSTRIAL ESPECIALIZADO · Desde 1992</small></div>
    <div class="emp"><b><?= h($E['razon_social']) ?></b><br><?= h($E['direccion_partida']) ?></div>
    <div class="doc"><div class="t">GUIA ELECTRONICA REMISION</div><div class="r">RUC:<?= h($E['ruc']) ?></div><div class="n"><?= h($nro) ?></div></div>
  </div>
  <div class="meta">
    <div><span>Fecha Emision:</span><b><?= fdate($g['fecha_emision']) ?></b></div>
    <div><span>Hora Emision:</span><b><?= h(date('hiA', strtotime((string)$g['hora_emision']))) ?></b></div>
    <div><span>Fecha Inicio Traslado:</span><b><?= fdate($g['fecha_traslado']) ?></b></div>
    <div><span>Total Bultos:</span><b><?= h($g['total_bultos']) ?></b></div>
    <div><span>Peso Bruto de la Carga:</span><b><?= (float)$g['peso_bruto_kg'] > 0 ? n2($g['peso_bruto_kg']) : n2(peso_calculado($id)) . ' (APROX.)' ?></b></div>
    <div><span>Unidad de Medida Peso Bruto:</span><b>KILOGRAMOS</b></div>
    <div><span>Área:</span><b><?= h($g['area_nombre'] ?: $g['columna']) ?></b></div>
    <div><span>Sede:</span><b><?= h($g['zona'] ?: $g['sede_zona']) ?></b></div>
    <div><span>Modalidad:</span><b><?= $recojo ? 'RECOJO' : 'ENTREGA' ?></b></div>
  </div>
  <div class="two">
    <div class="box"><h4>DIRECCION PARTIDA</h4><div class="c"><?= h($partida) ?></div></div>
    <div class="box"><h4>DIRECCION LLEGADA</h4><div class="c"><?= h($llegada) ?></div></div>
  </div>
  <div class="two">
    <div class="box"><h4>DATOS CLIENTE</h4><div class="c kv"><span>RUC:</span><b><?= h($g['ruc']) ?></b><span>Cliente:</span><b><?= h($g['razon_social']) ?></b></div></div>
    <div class="box"><h4>UNIDAD TRANSPORTE / CONDUCTOR</h4><div class="c kv">
      <span>Nombres:</span><b><?= h($g['ch_nombres']) ?></b><span>Apellidos:</span><b><?= h($g['ch_apellidos']) ?></b>
      <span>DNI:</span><b><?= h($g['ch_dni']) ?></b><span>Licencia:</span><b><?= h($g['ch_licencia']) ?> &nbsp; Placa: <?= h($g['placa']) ?></b></div></div>
  </div>
  <table class="items">
    <tr><th style="width:9mm">Item</th><th style="width:18mm">Código</th><th>Descripción Producto</th><th style="width:22mm">Unidad Medida</th><th class="r" style="width:20mm">Cantidades</th></tr>
    <?php $n = 0; foreach ($items as $i): ?>
    <tr><td class="c"><?= ++$n ?></td><td class="c"><?= h($i['codigo']) ?></td><td><?= h($i['descripcion']) ?></td><td>NIU</td><td class="r"><?= n2($i['cantidad']) ?></td></tr>
    <?php endforeach; foreach ($extras as $e): ?>
    <tr><td class="c"><?= ++$n ?></td><td class="c"><?= h($e['codigo']) ?></td><td><?= h($e['descripcion']) ?></td><td>ZZ</td><td class="r"><?= n2($e['cantidad']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <div class="two">
    <div class="box"><h4>TRANSPORTISTA</h4><div class="c kv"><span>RUC:</span><b><?= h($E['ruc']) ?></b><span>Razón:</span><b><?= h($E['razon_social']) ?></b></div></div>
    <div class="box"><h4>MOTIVO TRASLADO</h4><div class="c">Motivo: &nbsp; <?= h($g['motivo_traslado']) ?> &nbsp; OTROS</div></div>
  </div>
  <div class="two">
    <div><div style="font-size:9px;margin-bottom:2px">Observaciones</div><div class="obs"><?= h($obs) ?></div></div>
    <div class="firma"><b>Revisar la mercadería al recibirla, una vez firmada esta guía no se acepta reclamos ni devoluciones.</b>
      <div class="l"><div>Recibí Conforme</div><div>Fecha</div></div>
      <p>Nombre: ..............................................................<br><br>DNI: ...................................................................</p></div>
  </div>
  <div class="qr"><div class="qrc" data-qr="<?= h($qr) ?>"></div></div>
  <div class="pie">Esta es una representación impresa de la Guía de Remisión Remitente Electrónica, generada desde el Sistema del Contribuyente.</div>
</div>
<?php endfor; endforeach; ?>
<script src="assets/js/qrcode.min.js"></script>
<script>document.querySelectorAll('.qrc').forEach(el => new QRCode(el, {text: el.dataset.qr, width: 78, height: 78, correctLevel: QRCode.CorrectLevel.M}));</script>
</body></html>
