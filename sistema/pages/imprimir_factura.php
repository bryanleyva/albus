<?php
require_can('facturas');
$bare = true;
$id = (int)get('id');
$f = row('SELECT f.*, c.razon_social, c.ruc, c.direccion_fiscal, s.zona FROM facturas f JOIN clientes c ON c.id=f.cliente_id
          LEFT JOIN sedes s ON s.id=f.sede_id WHERE f.id=?', [$id]);
if (!$f) { exit('Factura no encontrada'); }
$items = rows('SELECT * FROM factura_items WHERE factura_id=? ORDER BY orden', [$id]);
$guias = rows('SELECT g.numero FROM factura_guias fg JOIN guias g ON g.id=fg.guia_id WHERE fg.factura_id=? ORDER BY g.numero', [$id]);
$E = cfg('empresa');
$nro = nro_factura($f['serie'], $f['numero']);
$qr = implode('|', [$E['ruc'], '01', $f['serie'], $f['numero'], n2($f['igv']), n2($f['total']), $f['fecha_emision'], '6', $f['ruc']]);
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><title><?= h($nro) ?></title>
<style>
@page{size:A4;margin:10mm}
*{box-sizing:border-box}
body{font:10px/1.35 Arial,Helvetica,sans-serif;margin:0;background:#888;color:#000}
.hoja{width:190mm;min-height:277mm;margin:10px auto;background:#fff;padding:6mm;position:relative}
.az{color:#0b3d91}
.cab{display:grid;grid-template-columns:62mm 1fr 62mm;gap:5mm;align-items:center}
.logo{border:1px solid #9bb;border-radius:6px;text-align:center;padding:6px;color:#0b3d91}
.logo b{display:block;font:italic 800 20px Georgia,serif} .logo small{font-size:8px}
.cab > div{min-width:0}
.emp{text-align:center;color:#0b3d91;font-size:10px}
.doc{text-align:center;font-weight:700;color:#0b3d91}
.doc .b{border:1.3px solid #0b3d91;border-radius:6px;padding:5px;margin-top:6px}
.rs{display:flex;justify-content:space-between;border-bottom:1.5px solid #0b3d91;margin-top:12px;padding-bottom:2px;font-weight:700;color:#0b3d91;font-size:11px}
.dat{display:grid;grid-template-columns:1fr 62mm;gap:4mm;margin-top:6px}
.kv{display:grid;grid-template-columns:24mm 1fr;gap:3px 6px} .kv.r{grid-template-columns:30mm 1fr}
.gr{font-size:8.5px;margin-top:4px;word-break:break-all}
table.it{width:100%;border-collapse:collapse;margin-top:14mm;border:1.3px solid #0b3d91}
table.it th{color:#0b3d91;border:1px solid #0b3d91;padding:4px;font-size:9px}
table.it td{border-left:1px solid #0b3d91;border-right:1px solid #0b3d91;padding:2px 4px;font-size:10px;border-bottom:1px solid #0b3d91}
.r{text-align:right}
.pie{display:grid;grid-template-columns:1fr 42mm 62mm;gap:4mm;margin-top:10mm;align-items:start}
.bank{font-size:9px} .bank .az{display:block}
.tot{border:1.3px solid #0b3d91;border-radius:4px}
.tot div{display:grid;grid-template-columns:1fr 8mm 22mm;padding:2px 6px;color:#0b3d91} .tot div b{color:#000;text-align:right;font-weight:400}
.tot .big{background:#0b3d91;color:#fff;font-weight:800;font-size:12px;padding:6px;white-space:nowrap;grid-template-columns:1fr 6mm 22mm} .tot .big b{color:#fff;font-weight:800}
.cred{border:1.3px solid #0b3d91;margin-top:6mm}
.cred div{padding:3px 6px;border-bottom:1px solid #0b3d91}
.ft{text-align:center;color:#0b3d91;font-size:8px;margin-top:4px}
.noprint{position:sticky;top:0;background:#222;color:#fff;padding:8px;text-align:center}
@media print{body{background:#fff}.hoja{margin:0;width:auto;padding:0;min-height:0}.noprint{display:none}}
</style></head><body>
<div class="noprint"><button onclick="print()">Imprimir</button></div>
<div class="hoja">
  <?php if ($f['estado'] === 'anulada'): ?><div style="position:absolute;top:110mm;left:30mm;font:900 60px Arial;color:rgba(200,0,0,.25);transform:rotate(-25deg)">ANULADA</div><?php endif; ?>
  <div class="cab">
    <div class="logo"><small>LAVANDERIA</small><b>ALBUS S.A.C.</b><small>LAVADO INDUSTRIAL ESPECIALIZADO · Desde 1992</small></div>
    <div class="emp"><?= nl2br(h($E['direccion_corta'] . "\nTLF: " . $E['telefono'] . "\n" . $E['email'] . "\n" . $E['web'])) ?></div>
    <div class="doc">FACTURA ELECTRONICA<div class="b">RUC: <?= h($E['ruc']) ?></div><div class="b"><?= h($nro) ?></div></div>
  </div>
  <div style="margin-top:8px;font-size:9px">RAZON SOCIAL</div>
  <div class="rs" style="margin-top:0"><span><?= h($f['razon_social']) ?></span><span>FECHA: &nbsp; <?= fdate($f['fecha_emision']) ?></span></div>
  <div class="dat">
    <div class="kv"><span>RUC:</span><span><?= h($f['ruc']) ?><?= $f['zona'] ? ' &nbsp; &nbsp; &nbsp; ZONA: ' . h($f['zona']) : '' ?></span>
      <span>DIRECCION:</span><span><?= h($f['direccion_fiscal']) ?></span>
      <span>CONDICION:</span><span><?= $f['condicion_pago'] === 'contado' ? 'CONTADO' : 'CREDITO ' . (int)$f['dias_credito'] . ' DIAS' ?></span></div>
    <div class="kv r"><span class="r">ORDEN COMPRA:</span><span><?= h($f['orden_compra']) ?></span>
      <span class="r">VENCIMIENTO:</span><span><?= fdate($f['fecha_vencimiento']) ?></span>
      <span class="r">MONEDA:</span><span>SOLES</span><span class="r">O. SERVICIO:</span><span></span></div>
  </div>
  <div style="margin-top:4px">GUIAS REMISION:</div>
  <div class="gr"><?php foreach ($guias as $g) { echo str_pad((string)$g['numero'], 7, '0', STR_PAD_LEFT) . '/'; } ?></div>

  <table class="it">
    <tr><th style="width:9mm">#</th><th style="width:20mm">CANTIDAD</th><th style="width:18mm">UNIDAD</th><th>DESCRIPCION</th><th style="width:20mm">VALOR UNIT.</th>
      <th style="width:14mm">% DCTO.</th><th style="width:10mm">ISC</th><th style="width:20mm">IGV</th><th style="width:24mm">IMPORTE</th></tr>
    <?php foreach ($items as $i): ?>
    <tr><td><?= sprintf('%03d', $i['orden']) ?></td><td class="r"><?= n2($i['cantidad']) ?></td><td><?= h($i['unidad']) ?></td><td><?= h($i['descripcion']) ?></td>
      <td class="r"><?= n2($i['valor_unitario']) ?></td><td class="r">0.00</td><td class="r">0.00</td><td class="r"><?= n2($i['igv']) ?></td><td class="r"><?= n2($i['importe']) ?></td></tr>
    <?php endforeach; ?>
  </table>

  <div class="pie">
    <div class="bank">
      <p>Observaciones: &nbsp; <?= h($f['observaciones']) ?></p>
      <p>Beneficiario: <span class="az" style="display:inline"><?= h($E['razon_social']) ?></span></p>
      <?php foreach ($E['cuentas'] as $c): ?><span class="az"><?= h($c['banco']) ?></span><?= h($c['cuenta']) ?><br><?= h($c['cci']) ?><br><?php endforeach; ?>
      <?php if ($f['detraccion_monto'] > 0): ?>
      <span class="az">Comentario Legales:</span>OPERACION SUJETA A SPOT (DETRACCION) CON EL GOBIERNO CENTRAL<br>
      CUENTA DETRACCION &nbsp; <?= h($E['cuenta_detraccion']) ?>
      <?php endif; ?>
    </div>
    <div style="text-align:center"><div id="qr" style="display:inline-block"></div>
      <?php if ($f['detraccion_monto'] > 0): ?><div style="margin-top:20px"><?= n2($f['detraccion_pct']) ?> % (<?= n2($f['detraccion_monto']) ?>)</div><?php endif; ?></div>
    <div class="tot">
      <div>OP Gravadas:<span>S/</span><b><?= n2($f['op_gravadas']) ?></b></div>
      <div>OP Inafecta:<span>S/</span><b>0.00</b></div><div>OP Exoneradas:<span>S/</span><b>0.00</b></div>
      <div>OP Gratuitas:<span>S/</span><b>0.00</b></div><div>Descuento:<span>S/</span><b>0.00</b></div>
      <div>ISC:<span>S/</span><b>0.00</b></div><div>Otros Tributos<span>S/</span><b>0.00</b></div>
      <div>IGV:<span>S/</span><b><?= n2($f['igv']) ?></b></div><div>I.C.B.P.E.R.:<span>S/</span><b>0.00</b></div>
      <div class="big">TOTAL IMPORTE:<span>S/</span><b><?= n2($f['total']) ?></b></div>
    </div>
  </div>
  <?php if ($f['condicion_pago'] === 'contado'): ?>
  <div class="cred">
    <div><b>Neto a Pagar &nbsp; <?= n2($f['neto_pagar']) ?></b> &nbsp; · &nbsp; Forma de pago: CONTADO</div>
    <div style="border:0"><b>SON:</b> &nbsp; <?= h(numero_letras((float)$f['total'])) ?></div>
  </div>
  <?php else: ?>
  <div class="cred">
    <div><b>Neto a Pagar &nbsp; <?= n2($f['neto_pagar']) ?></b> &nbsp; · &nbsp; Información del Crédito · Cuotas: 1 · Monto Pendiente de Pago <?= n2($f['neto_pagar']) ?> S/</div>
    <div>N° Cuota 1 · Fec. Vence <?= fdate($f['fecha_vencimiento']) ?> · Monto <?= n2($f['neto_pagar']) ?></div>
    <div style="border:0"><b>SON:</b> &nbsp; <?= h(numero_letras((float)$f['total'])) ?></div>
  </div>
  <?php endif; ?>
  <div class="ft">Representación impresa generada por el MVP ALBUS · Marcha paralela: el comprobante válido ante SUNAT es el emitido por el proveedor electrónico.</div>
</div>
<script src="assets/js/qrcode.min.js"></script>
<script>new QRCode(document.getElementById('qr'), {text: <?= json_encode($qr) ?>, width: 110, height: 110});</script>
</body></html>
