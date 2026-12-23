<?php
require_can('facturas');
$id = (int)get('id');
$f = row('SELECT f.*, c.razon_social, c.ruc FROM facturas f JOIN clientes c ON c.id=f.cliente_id WHERE f.id=?', [$id]);
if (!$f) { flash('Factura no encontrada.', 'err'); redirect('facturas'); }
$title = nro_factura($f['serie'], $f['numero']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && can('factura_nueva')) {
    if (post('accion') === 'sunat') {
        q('UPDATE facturas SET sunat_estado=? WHERE id=?', [in_array(post('sunat_estado'), ['por_enviar', 'aceptada', 'rechazada'], true) ? post('sunat_estado') : 'por_enviar', $id]);
    }
    if (post('accion') === 'anular' && $f['estado'] === 'emitida') {
        // En el MVP (marcha paralela) se anula y las guías quedan libres. En producción esto será una nota de crédito.
        q("UPDATE facturas SET estado='anulada', observaciones=CONCAT(COALESCE(observaciones,''), ' | ANULADA: ', ?) WHERE id=?", [post('motivo'), $id]);
        q('DELETE FROM factura_guias WHERE factura_id=?', [$id]);
        bitacora('anular', 'factura', $id, post('motivo'));
        flash('Factura anulada; sus guías quedan libres para facturarse de nuevo.', 'warn');
    }
    redirect('factura', ['id' => $id]);
}

$items = rows('SELECT * FROM factura_items WHERE factura_id=? ORDER BY orden', [$id]);
$guias = rows('SELECT g.id, g.serie, g.numero, g.fecha_traslado, g.fecha_emision, g.estado, g.modalidad, g.peso_bruto_kg, g.total_bultos,
    COALESCE(NULLIF(g.zona,""), s.nombre) local, ca.nombre area, (SELECT SUM(cantidad) FROM guia_items WHERE guia_id=g.id) prendas
  FROM factura_guias fg JOIN guias g ON g.id=fg.guia_id JOIN sedes s ON s.id=g.sede_id LEFT JOIN cliente_areas ca ON ca.id=g.area_id
  WHERE fg.factura_id=? ORDER BY g.numero', [$id]);
$sede = $f['sede_id'] ? val('SELECT COALESCE(NULLIF(zona,""), nombre) FROM sedes WHERE id=?', [$f['sede_id']]) : null;
$anulada = $f['estado'] === 'anulada';
?>
<div class="actions" style="margin:0 0 6px"><a href="<?= url('facturas') ?>">← Facturas</a></div>
<h1><?= h($title) ?> <?= $anulada ? badge('anulada') : badge($f['sunat_estado']) ?></h1>
<p class="lead"><b><?= h($f['razon_social']) ?></b> · RUC <?= h($f['ruc']) ?><?= $sede ? ' · Sede ' . h($sede) : '' ?>
  · Periodo <?= fdate($f['periodo_desde']) ?> al <?= fdate($f['periodo_hasta']) ?></p>

<div class="tabs">
  <a class="btn" target="_blank" href="<?= url('imprimir_factura', ['id' => $id]) ?>">Imprimir factura</a>
  <?php if ($guias && can('guias')): ?>
  <button form="f-guias" class="btn ghost">Imprimir sus guías</button>
  <?php endif; ?>
  <?php if (can('factura_nueva')): ?><a class="btn naranja" style="margin-left:auto" href="<?= url('factura_nueva', ['cliente_id' => $f['cliente_id']]) ?>">+ Otra factura para este cliente</a><?php endif; ?>
</div>

<div class="sum card">
  <div>Emisión<br><b><?= fdate($f['fecha_emision']) ?></b></div>
  <div>Op. gravadas<br><b>S/ <?= n2($f['op_gravadas']) ?></b></div><div>IGV<br><b>S/ <?= n2($f['igv']) ?></b></div>
  <div>Total<br><b>S/ <?= n2($f['total']) ?></b></div>
  <div>Detracción <?= n2($f['detraccion_pct']) ?> %<br><b>S/ <?= n2($f['detraccion_monto']) ?></b></div>
  <div>Neto a pagar<br><b>S/ <?= n2($f['neto_pagar']) ?></b></div>
  <div>Condición<br><b><?= $f['condicion_pago'] === 'contado' ? 'Contado' : 'Crédito ' . (int)$f['dias_credito'] . ' días' ?></b></div>
  <div>Vence<br><b class="<?= !$anulada && $f['fecha_vencimiento'] < date('Y-m-d') ? 'warn' : '' ?>"><?= fdate($f['fecha_vencimiento']) ?></b></div>
  <?php if ($f['orden_compra']): ?><div>Orden de compra<br><b><?= h($f['orden_compra']) ?></b></div><?php endif; ?>
</div>

<?php if ($f['observaciones']): ?><p class="muted" style="margin:-6px 0 16px"><?= h($f['observaciones']) ?></p><?php endif; ?>

<div class="grid g2">
  <div class="card">
    <h2 style="margin-top:0">Detalle</h2>
    <table class="t">
      <tr><th>#</th><th class="r">Cant.</th><th>Unidad</th><th>Descripción</th><th class="r">V. unit.</th><th class="r">Importe</th></tr>
      <?php foreach ($items as $i): ?><tr><td><?= sprintf('%03d', $i['orden']) ?></td><td class="r"><?= n2($i['cantidad']) ?></td><td><?= h($i['unidad']) ?></td>
        <td><?= h($i['descripcion']) ?></td><td class="r"><?= n2($i['valor_unitario']) ?></td><td class="r"><?= n2($i['importe']) ?></td></tr><?php endforeach; ?>
      <tr><th colspan="5">Total</th><th class="r"><?= n2($f['total']) ?></th></tr>
    </table>
  </div>
  <div>
    <div class="card guias-fact" id="guias">
      <h2 style="margin-top:0">Guías incluidas (<?= count($guias) ?>)</h2>
      <?php if ($anulada): ?><p class="muted">Factura anulada: sus guías se liberaron y pueden facturarse de nuevo.</p><?php endif; ?>
      <?php if ($guias): ?>
      <form id="f-guias" method="get" action="index.php" target="_blank"><input type="hidden" name="p" value="imprimir_guia">
        <?php foreach ($guias as $g): ?><input type="hidden" name="ids[]" value="<?= $g['id'] ?>"><?php endforeach; ?></form>
      <table class="t">
        <tr><th>Guía</th><th>Traslado</th><th>Sede</th><th class="r">Prendas</th><th class="r">Kg</th><th>Estado</th></tr>
        <?php foreach ($guias as $g): ?>
        <tr><td><?= can('guias') ? '<a href="' . url('guia', ['id' => $g['id']]) . '">' . h(nro_guia($g['serie'], $g['numero'])) . '</a>' : h(nro_guia($g['serie'], $g['numero'])) ?></td>
          <td><?= fdate($g['fecha_traslado'] ?: $g['fecha_emision']) ?></td><td><?= h($g['local']) ?><?= $g['area'] ? ' · ' . h($g['area']) : '' ?></td>
          <td class="r"><?= n2($g['prendas']) ?></td><td class="r"><?= $g['peso_bruto_kg'] !== null ? n2($g['peso_bruto_kg']) : '—' ?></td><td><?= badge($g['estado']) ?></td></tr>
        <?php endforeach; ?>
        <tr><th colspan="3">Total</th><th class="r"><?= n2(array_sum(array_column($guias, 'prendas'))) ?></th><th class="r"><?= n2(array_sum(array_column($guias, 'peso_bruto_kg'))) ?></th><th></th></tr>
      </table>
      <?php endif; ?>
    </div>
    <?php if (can('factura_nueva') && !$anulada): ?>
    <div class="card"><h2 style="margin-top:0">Estado SUNAT</h2>
      <form method="post" class="actions" style="margin-top:0"><?= csrf_field() ?><input type="hidden" name="accion" value="sunat">
        <select name="sunat_estado" style="width:auto"><?= opciones(['por_enviar' => 'Por enviar', 'aceptada' => 'Aceptada', 'rechazada' => 'Rechazada'], $f['sunat_estado']) ?></select>
        <button class="btn sm">Actualizar</button></form>
      <p class="muted">En la fase 2 este estado lo actualiza el proveedor electrónico automáticamente.</p></div>
    <div class="card"><h2 style="margin-top:0">Anular</h2>
      <form method="post" class="grid"><?= csrf_field() ?><input type="hidden" name="accion" value="anular">
        <div><label>Motivo</label><input name="motivo" required></div>
        <div><button class="btn danger sm" data-confirm="¿Anular la factura? Sus <?= count($guias) ?> guías quedarán libres para facturarse de nuevo.">Anular factura</button></div></form></div>
    <?php endif; ?>
  </div>
</div>
