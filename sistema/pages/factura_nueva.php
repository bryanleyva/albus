<?php
require_can('factura_nueva');
$title = 'Nueva factura';

$cli_id = (int)(post('cliente_id') ?? get('cliente_id', 0));
$cli = $cli_id ? row('SELECT * FROM clientes WHERE id=?', [$cli_id]) : null;
$sede_id = (int)(post('sede_id') ?? get('sede_id', 0)) ?: null;
$area_id = (int)(post('area_id') ?? get('area_id', 0)) ?: null;
$modalidad = (string)(post('modalidad') ?? get('modalidad', 'entrega'));
$desde = $hasta = null;
$volver = function (array $extra = []) use ($cli_id, $sede_id, &$area_id, $modalidad, &$desde, &$hasta) {
    return ['cliente_id' => $cli_id, 'sede_id' => $sede_id, 'area_id' => $area_id, 'modalidad' => $modalidad, 'desde' => $desde, 'hasta' => $hasta] + $extra;
};

if ($cli) {
    [$sd, $sh, $stxt] = periodo_sugerido($cli['corte']);
    $desde = post('desde') ?? get('desde') ?: $sd;
    $hasta = post('hasta') ?? get('hasta') ?: $sh;
    [, , $txt] = periodo_de($cli['corte'], $desde);
}

// ---------- Cargar precios que faltan, sin salir de la factura ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cli && post('accion') === 'precios' && can('maestros')) {
    $n = 0;
    foreach ((array)post('precio_grupo', []) as $gid => $v) {
        if (num($v) > 0) { q('INSERT INTO cliente_precios (cliente_id, grupo_id, precio) VALUES (?,?,?) ON DUPLICATE KEY UPDATE precio=VALUES(precio)', [$cli_id, (int)$gid, num($v)]); $n++; }
    }
    foreach ((array)post('precio_servicio', []) as $sid => $v) {
        if (num($v) > 0) { q('INSERT INTO cliente_servicios (cliente_id, servicio_id, precio) VALUES (?,?,?) ON DUPLICATE KEY UPDATE precio=VALUES(precio)', [$cli_id, (int)$sid, num($v)]); $n++; }
    }
    bitacora('precios', 'cliente', $cli_id, "$n precios desde factura");
    flash("$n precios guardados para " . $cli['razon_social'] . '.');
    redirect('factura_nueva', $volver(['ids' => array_map('intval', (array)post('ids', []))]));
}

// ---------- Emitir ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cli) {
    $ids = array_map('intval', (array)post('ids', []));
    if (!$ids) { flash('Seleccione al menos una guía.', 'err'); redirect('factura_nueva', ['cliente_id' => $cli_id]); }
    if ($cli['requiere_oc'] && !post('orden_compra')) {
        flash('Este cliente exige orden de compra.', 'err');
        redirect('factura_nueva', $volver(['ids' => $ids]));
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Bloquear guías y comprobar que sigan libres y sean del cliente
        $in = implode(',', $ids);
        $ok = rows("SELECT g.id FROM guias g LEFT JOIN factura_guias fg ON fg.guia_id=g.id
                    WHERE g.id IN ($in) AND g.cliente_id=? AND g.estado IN ('emitida','entregada') AND fg.guia_id IS NULL FOR UPDATE", [$cli_id]);
        if (count($ok) !== count($ids)) { throw new RuntimeException('Alguna guía ya fue facturada o no es válida. Recargue y vuelva a intentar.'); }
        $calc = calcular_factura($cli_id, $ids);
        if ($calc['faltan']) { throw new RuntimeException('Faltan precios: ' . implode(', ', $calc['faltan'])); }
        $t = $calc['totales'];
        $fecha = post('fecha_emision') ?: date('Y-m-d');
        $dias = (int)post('dias_credito');
        if (!array_key_exists($dias, CONDICIONES_PAGO)) { $dias = (int)$cli['dias_credito']; }
        $n = siguiente_numero('factura', 'F001');
        q('INSERT INTO facturas (serie, numero, cliente_id, sede_id, fecha_emision, fecha_vencimiento, condicion_pago, dias_credito, periodo_desde, periodo_hasta,
           orden_compra, observaciones, op_gravadas, igv, total, detraccion_pct, detraccion_monto, neto_pagar, creado_por)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            ['F001', $n, $cli_id, $sede_id, $fecha, date('Y-m-d', strtotime("$fecha +$dias days")), $dias ? 'credito' : 'contado', $dias, $desde, $hasta,
                post('orden_compra') ?: null, post('observaciones') ?: null, $t['op_gravadas'], $t['igv'], $t['total'],
                $t['detraccion_pct'], $t['detraccion_monto'], $t['neto_pagar'], uid()]);
        $fid = (int)$pdo->lastInsertId();
        foreach ($calc['lineas'] as $i => $l) {
            q('INSERT INTO factura_items (factura_id, orden, cantidad, unidad, descripcion, valor_unitario, igv, importe) VALUES (?,?,?,?,?,?,?,?)',
                [$fid, $i + 1, $l['cantidad'], $l['unidad'], $l['descripcion'], $l['valor_unitario'], $l['igv'], $l['importe']]);
        }
        foreach ($ids as $gid) { q('INSERT INTO factura_guias VALUES (?,?)', [$fid, $gid]); }
        $pdo->commit();
        bitacora('emitir', 'factura', $fid, nro_factura('F001', $n));
        flash('Factura ' . nro_factura('F001', $n) . ' emitida.');
        redirect('factura', ['id' => $fid]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash($e->getMessage(), 'err');
        redirect('factura_nueva', $volver());
    }
}

if ($cli) {
    $todas = guias_facturables($cli_id, $sede_id, $desde, $hasta, $area_id, $modalidad, true);
    $guias = array_values(array_filter($todas, fn($g) => !$g['factura_id']));   // solo las pendientes se pueden marcar
    $sel = get('ids') !== null ? array_map('intval', (array)get('ids')) : array_map(fn($g) => (int)$g['id'], array_filter($guias, fn($g) => $g['estado'] === 'entregada'));
    $sel = array_values(array_intersect($sel, array_map(fn($g) => (int)$g['id'], $guias)));
    $calc = calcular_factura($cli_id, $sel);
    $sinConf = count(array_filter($guias, fn($g) => $g['estado'] !== 'entregada'));
    $facturadas = count($todas) - count($guias);
    $obs = ($sede_id && $cli['factura_por_sede'] ? 'SUCURSAL: ' . mb_strtoupper((string)val('SELECT COALESCE(NULLIF(zona,""), nombre) FROM sedes WHERE id=?', [$sede_id])) . ' ' : '') . $txt;
    $pendCli = array_sum(array_column(pendientes_facturar($cli_id), 'n'));
}
$paso = !$cli ? 1 : (empty($calc['lineas']) ? 2 : 3);
$pc = fn($n) => $n < $paso ? 'ok' : ($n === $paso ? 'on' : '');
?>
<div class="actions" style="margin:0 0 6px"><a href="<?= url('facturas') ?>">← Facturas</a></div>
<h1>Nueva factura</h1>
<p class="lead">Elija cliente y periodo de corte. El sistema trae las guías emitidas del periodo que aún no se facturaron y agrupa las prendas como en la factura actual.</p>

<ol class="pasos">
  <li class="<?= $pc(1) ?>">Cliente y periodo</li>
  <li class="<?= $pc(2) ?>">Elegir guías</li>
  <li class="<?= $pc(3) ?>">Revisar y emitir</li>
  <?php if ($cli && can('guias')): ?><li class="pf-li"><a href="<?= url('guias', ['vista' => 'por_facturar', 'cliente_id' => $cli_id]) ?>">Ver <?= (int)$pendCli ?> guías por facturar de este cliente →</a></li><?php endif; ?>
</ol>

<form method="get" class="card filters">
  <input type="hidden" name="p" value="factura_nueva">
  <div><label>Cliente</label><select name="cliente_id" id="f-cli" onchange="this.form.desde.value='';this.form.hasta.value='';this.form.submit()"><?= opciones(lista_clientes(), $cli_id, 'Elegir…') ?></select></div>
  <?php if ($cli): ?>
  <div><label>Sede <?= $cli['factura_por_sede'] ? '(factura por sede)' : '' ?></label>
    <select name="sede_id"><?= opciones(array_column(rows('SELECT id, CONCAT(COALESCE(NULLIF(zona,""), nombre), IF(zona<>nombre, CONCAT(" · ", nombre), "")) n FROM sedes WHERE cliente_id=? ORDER BY n', [$cli_id]), 'n', 'id'), $sede_id, 'Todas las zonas') ?></select></div>
  <?php if ($areasCli = areas_cliente($cli_id, false)): ?>
  <div><label>Área</label><select name="area_id"><?= opciones($areasCli, $area_id, 'Todas') ?></select></div>
  <?php endif; ?>
  <div><label>Modalidad guías</label><select name="modalidad"><?= opciones(MODALIDADES + ['ambas' => 'Ambas'], $modalidad) ?></select></div>
  <div><label>Desde</label><input type="date" name="desde" value="<?= h($desde) ?>"></div>
  <div><label>Hasta</label><input type="date" name="hasta" value="<?= h($hasta) ?>"></div>
  <div><button class="btn ghost">Buscar guías</button></div>
  <?php else: ?><input type="hidden" name="desde"><input type="hidden" name="hasta"><?php endif; ?>
</form>

<?php if (!$cli) { echo tarjeta_por_facturar(pendientes_facturar(), 'Pendientes de facturar: elija uno o busque arriba'); return; }
if ($cli['factura_por_sede'] && !$sede_id) {
    echo '<div class="flash warn">Este cliente se factura por sede. Elija la sede.</div>';
}
?>

<form method="get">
<input type="hidden" name="p" value="factura_nueva"><input type="hidden" name="cliente_id" value="<?= $cli_id ?>">
<input type="hidden" name="sede_id" value="<?= h($sede_id) ?>"><input type="hidden" name="desde" value="<?= h($desde) ?>"><input type="hidden" name="hasta" value="<?= h($hasta) ?>">
<input type="hidden" name="area_id" value="<?= h($area_id) ?>"><input type="hidden" name="modalidad" value="<?= h($modalidad) ?>">
<div class="card">
  <h2 style="margin-top:0">Guías del periodo: <?= count($guias) ?> por facturar<?= $facturadas ? " · $facturadas ya facturadas" : '' ?></h2>
  <p class="muted">Amarillo: pendiente de facturar. Verde: ya está en una factura (si esa factura se anula, la guía vuelve a quedar pendiente).</p>
  <?php if ($sinConf): ?><div class="flash warn"><?= $sinConf ?> guías entregadas aún no tienen conformidad registrada. Solo entran si las marca.</div><?php endif; ?>
  <table class="t">
    <tr><th><input type="checkbox" data-checkall=".ck"></th><th>Guía</th><th>Fecha traslado</th><th>Sede</th><th>Área</th><th>Modalidad</th><th>Estado</th><th class="r">Prendas</th><th class="r">Peso kg</th><th class="r">Bultos</th><th>Factura</th></tr>
    <?php foreach ($todas as $g): $fact = (bool)$g['factura_id']; ?>
    <tr class="<?= $fact ? 'row-ok' : 'row-pend' ?>"><td><?php if (!$fact): ?><input type="checkbox" class="ck" name="ids[]" value="<?= $g['id'] ?>" <?= in_array((int)$g['id'], $sel, true) ? 'checked' : '' ?>><?php endif; ?></td>
      <td><a href="<?= url('guia', ['id' => $g['id']]) ?>" target="_blank"><?= h(nro_guia($g['serie'], $g['numero'])) ?></a></td>
      <td><?= fdate($g['fecha_traslado']) ?></td><td><?= h($g['zona'] ?: $g['sede_nombre']) ?></td><td><?= h($g['area_nombre'] ?: '—') ?></td>
      <td><?= h(MODALIDADES[$g['modalidad']]) ?></td><td><?= badge($g['estado']) ?></td>
      <td class="r"><?= n2($g['prendas']) ?></td><td class="r"><?= n2($g['peso_bruto_kg']) ?></td><td class="r"><?= (int)$g['total_bultos'] ?></td>
      <td><?= $fact ? '<a href="' . url('factura', ['id' => $g['factura_id']]) . '">' . h($g['factura']) . '</a>' : 'Pendiente' ?></td></tr>
    <?php endforeach; if (!$todas): ?><tr><td colspan="11" class="muted">No hay guías emitidas en este periodo con estos filtros.</td></tr><?php endif; ?>
  </table>
  <div class="actions"><button class="btn ghost">Recalcular con la selección</button></div>
</div>
</form>

<?php if ($calc['lineas']): $t = $calc['totales']; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="cliente_id" value="<?= $cli_id ?>"><input type="hidden" name="sede_id" value="<?= h($sede_id) ?>">
  <input type="hidden" name="desde" value="<?= h($desde) ?>"><input type="hidden" name="hasta" value="<?= h($hasta) ?>">
  <input type="hidden" name="area_id" value="<?= h($area_id) ?>"><input type="hidden" name="modalidad" value="<?= h($modalidad) ?>">
  <?php foreach ($sel as $gid): ?><input type="hidden" name="ids[]" value="<?= $gid ?>"><?php endforeach; ?>
  <h2 style="margin-top:0">Vista previa de la factura</h2>
  <?php if ($calc['faltan']): ?><div class="flash err">No se puede emitir. Faltan: <?= h(implode(', ', $calc['faltan'])) ?>.<?= can('maestros') ? ' Cárguelos abajo.' : ' Pida que los carguen en Maestros → Precios.' ?></div><?php endif; ?>
  <table class="t">
    <tr><th>#</th><th class="r">Cantidad</th><th>Unidad</th><th>Descripción</th><th class="r">Valor unit.</th><th class="r">IGV</th><th class="r">Importe</th></tr>
    <?php foreach ($calc['lineas'] as $i => $l): ?>
    <tr><td><?= sprintf('%03d', $i + 1) ?></td><td class="r"><?= n2($l['cantidad']) ?></td><td><?= h($l['unidad']) ?></td><td><?= h($l['descripcion']) ?></td>
      <td class="r"><?= n2($l['valor_unitario']) ?></td><td class="r"><?= n2($l['igv']) ?></td><td class="r"><?= n2($l['importe']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <div class="sum">
    <div>Op. gravadas<br><b>S/ <?= n2($t['op_gravadas']) ?></b></div><div>IGV<br><b>S/ <?= n2($t['igv']) ?></b></div>
    <div>Total<br><b>S/ <?= n2($t['total']) ?></b></div>
    <div>Detracción <?= n2($t['detraccion_pct']) ?> %<br><b>S/ <?= n2($t['detraccion_monto']) ?></b></div>
    <div>Neto a pagar<br><b>S/ <?= n2($t['neto_pagar']) ?></b></div>
  </div>
  <div class="grid g3">
    <div><label>Fecha de emisión</label><input type="date" name="fecha_emision" value="<?= date('Y-m-d') ?>"></div>
    <div><label>Condición de pago</label><select name="dias_credito"><?= opciones(CONDICIONES_PAGO, array_key_exists((int)$cli['dias_credito'], CONDICIONES_PAGO) ? (int)$cli['dias_credito'] : 30) ?></select></div>
    <div><label>Orden de compra <?= $cli['requiere_oc'] ? '(obligatoria)' : '' ?></label><input name="orden_compra" <?= $cli['requiere_oc'] ? 'required' : '' ?>></div>
    <div><label>Observaciones</label><input name="observaciones" value="<?= h($obs) ?>"></div>
  </div>
  <div class="actions"><button class="btn naranja big" <?= $calc['faltan'] ? 'disabled' : '' ?> data-confirm="¿Emitir la factura? Se asignará el siguiente número de la serie F001.">Emitir factura</button></div>
</form>
<?php endif; ?>

<?php if ($cli && !empty($calc['faltan']) && can('maestros')): ?>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="accion" value="precios">
  <input type="hidden" name="cliente_id" value="<?= $cli_id ?>"><input type="hidden" name="sede_id" value="<?= h($sede_id) ?>">
  <input type="hidden" name="desde" value="<?= h($desde) ?>"><input type="hidden" name="hasta" value="<?= h($hasta) ?>">
  <input type="hidden" name="area_id" value="<?= h($area_id) ?>"><input type="hidden" name="modalidad" value="<?= h($modalidad) ?>">
  <?php foreach ($sel as $gid): ?><input type="hidden" name="ids[]" value="<?= $gid ?>"><?php endforeach; ?>
  <h2 style="margin-top:0">Precios que faltan para <?= h($cli['razon_social']) ?></h2>
  <p class="muted">Precio sin IGV. Quedan guardados para las próximas facturas del cliente.</p>
  <table class="t">
    <?php foreach ($calc['faltan_grupos'] as $gid => $nom): ?>
    <tr><td><?= h($nom) ?></td><td class="r"><input name="precio_grupo[<?= $gid ?>]" inputmode="decimal" style="width:120px" required></td></tr>
    <?php endforeach; foreach ($calc['faltan_servicios'] as $sid => $nom): ?>
    <tr><td><?= h($nom) ?> <span class="muted">(servicio extra)</span></td><td class="r"><input name="precio_servicio[<?= $sid ?>]" inputmode="decimal" style="width:120px" required></td></tr>
    <?php endforeach; ?>
  </table>
  <div class="actions"><button class="btn">Guardar precios y recalcular</button></div>
</form>
<?php endif; ?>
