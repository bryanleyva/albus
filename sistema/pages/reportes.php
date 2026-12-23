<?php
require_can('reportes');
$title = 'Reportes';
$desde = get('desde') ?: date('Y-m-01');
$hasta = get('hasta') ?: date('Y-m-d');

// Exportar detalle de guías a CSV (para cuadrar con el sistema actual en la marcha paralela)
if (get('csv') === 'guias') {
    $bare = true;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="guias_' . $desde . '_' . $hasta . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['guia', 'fecha_emision', 'estado', 'ruc', 'cliente', 'sede', 'zona', 'peso_bruto', 'codigo', 'descripcion', 'cantidad'], ';');
    $r = rows("SELECT g.serie, g.numero, g.fecha_emision, g.estado, c.ruc, c.razon_social, s.nombre sede, g.zona, g.peso_bruto_kg, p.codigo, p.descripcion, gi.cantidad
               FROM guias g JOIN clientes c ON c.id=g.cliente_id JOIN sedes s ON s.id=g.sede_id
               JOIN guia_items gi ON gi.guia_id=g.id JOIN prendas p ON p.id=gi.prenda_id
               WHERE g.numero IS NOT NULL AND g.fecha_emision BETWEEN ? AND ? ORDER BY g.numero, p.descripcion", [$desde, $hasta]);
    foreach ($r as $x) {
        fputcsv($out, [nro_guia($x['serie'], $x['numero']), $x['fecha_emision'], $x['estado'], $x['ruc'], $x['razon_social'], $x['sede'],
            $x['zona'], $x['peso_bruto_kg'], $x['codigo'], $x['descripcion'], $x['cantidad']], ';');
    }
    return;
}

// 0. Kg entregados por cliente (guías de entrega emitidas en el rango) frente a lo recogido
$kgCli = rows("SELECT c.id, c.razon_social, COUNT(*) guias, SUM(g.peso_bruto_kg) kg,
    SUM((SELECT SUM(gi.cantidad*p.peso_promedio_kg) FROM guia_items gi JOIN prendas p ON p.id=gi.prenda_id WHERE gi.guia_id=g.id)) kg_aprox,
    SUM((SELECT SUM(cantidad) FROM guia_items WHERE guia_id=g.id)) prendas,
    (SELECT SUM(pe.peso_kg) FROM pesajes pe WHERE pe.cliente_id=c.id AND pe.estado='activo' AND pe.fecha BETWEEN ? AND ?) kg_recojo
  FROM guias g JOIN clientes c ON c.id=g.cliente_id
  WHERE g.modalidad='entrega' AND g.estado IN ('emitida','entregada') AND g.fecha_emision BETWEEN ? AND ?
  GROUP BY c.id, c.razon_social ORDER BY kg DESC", [$desde, $hasta, $desde, $hasta]);
if (get('csv') === 'kg') {
    $bare = true;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kg_entregados_' . $desde . '_' . $hasta . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['cliente', 'guias', 'prendas', 'kg_entregados_balanza', 'kg_aproximados', 'kg_recogidos'], ';');
    foreach ($kgCli as $x) { fputcsv($out, [$x['razon_social'], $x['guias'], $x['prendas'], $x['kg'], round((float)$x['kg_aprox'], 2), $x['kg_recojo']], ';'); }
    return;
}

// 1. Por facturar por cliente (monto estimado)
$porFacturar = [];
foreach (rows("SELECT g.cliente_id, c.razon_social, COUNT(*) n, SUM(g.estado='entregada') conformes, GROUP_CONCAT(g.id) ids
               FROM guias g JOIN clientes c ON c.id=g.cliente_id LEFT JOIN factura_guias fg ON fg.guia_id=g.id
               WHERE g.estado IN ('emitida','entregada') AND fg.guia_id IS NULL GROUP BY g.cliente_id, c.razon_social ORDER BY c.razon_social") as $x) {
    $calc = calcular_factura((int)$x['cliente_id'], array_map('intval', explode(',', $x['ids'])));
    $x['total'] = $calc['totales']['total'];
    $x['faltan'] = $calc['faltan'];
    $porFacturar[] = $x;
}
// 2. Sin conformidad
$sinConf = rows("SELECT g.id, g.serie, g.numero, g.fecha_traslado, c.razon_social, s.nombre sede, DATEDIFF(CURDATE(), g.fecha_traslado) dias
                 FROM guias g JOIN clientes c ON c.id=g.cliente_id JOIN sedes s ON s.id=g.sede_id
                 WHERE g.estado='emitida' ORDER BY g.fecha_traslado LIMIT 200");
// 3. Productividad por armador
$arm = rows("SELECT u.nombre, COUNT(DISTINCT g.id) guias, SUM(x.prendas) prendas FROM guia_armadores ga JOIN usuarios u ON u.id=ga.usuario_id
             JOIN guias g ON g.id=ga.guia_id
             JOIN (SELECT guia_id, SUM(cantidad) prendas FROM guia_items GROUP BY guia_id) x ON x.guia_id=g.id
             WHERE g.estado IN ('emitida','entregada') AND g.fecha_emision BETWEEN ? AND ? GROUP BY u.nombre ORDER BY prendas DESC", [$desde, $hasta]);
// 4. Control de peso
$peso = rows("SELECT g.id, g.serie, g.numero, c.razon_social, g.peso_bruto_kg,
              (SELECT SUM(gi.cantidad*p.peso_promedio_kg) FROM guia_items gi JOIN prendas p ON p.id=gi.prenda_id WHERE gi.guia_id=g.id) calc
              FROM guias g JOIN clientes c ON c.id=g.cliente_id
              WHERE g.estado IN ('emitida','entregada') AND g.fecha_emision BETWEEN ? AND ? AND g.peso_bruto_kg > 0", [$desde, $hasta]);
$peso = array_filter($peso, fn($x) => abs((float)diferencia_peso((float)$x['calc'], (float)$x['peso_bruto_kg'])) > cfg('alerta_peso_pct'));
?>
<h1>Reportes</h1>
<form class="filters" method="get"><input type="hidden" name="p" value="reportes">
  <div><label>Desde</label><input type="date" name="desde" value="<?= h($desde) ?>"></div>
  <div><label>Hasta</label><input type="date" name="hasta" value="<?= h($hasta) ?>"></div>
  <div><button class="btn ghost">Aplicar</button></div>
  <div><a class="btn ghost" href="<?= url('reportes', ['csv' => 'guias', 'desde' => $desde, 'hasta' => $hasta]) ?>">Descargar guías (CSV)</a></div>
</form>

<div class="card"><div class="pf-cab"><h2>Kg entregados por cliente</h2><span class="muted">Guías de entrega emitidas del <?= fdate($desde) ?> al <?= fdate($hasta) ?></span>
  <a class="pf-ver" href="<?= url('reportes', ['csv' => 'kg', 'desde' => $desde, 'hasta' => $hasta]) ?>">Descargar CSV</a></div>
<table class="t"><tr><th>Cliente</th><th class="r">Guías</th><th class="r">Prendas</th><th class="r">Kg entregados (balanza)</th><th class="r">Kg aproximados</th><th class="r">Kg recogidos</th><th class="r">Entregado − recogido</th></tr>
<?php foreach ($kgCli as $x): $d = $x['kg_recojo'] !== null ? (float)$x['kg'] - (float)$x['kg_recojo'] : null; ?>
<tr><td><b><?= h($x['razon_social']) ?></b></td><td class="r"><?= $x['guias'] ?></td><td class="r"><?= n2($x['prendas']) ?></td>
  <td class="r"><b><?= n2($x['kg']) ?></b></td><td class="r muted"><?= n2($x['kg_aprox']) ?></td><td class="r"><?= $x['kg_recojo'] !== null ? n2($x['kg_recojo']) : '—' ?></td>
  <td class="r"><?= $d === null ? '—' : '<span class="' . (abs($d) > 0.1 * max((float)$x['kg_recojo'], 1) ? 'warn' : 'okc') . '">' . ($d > 0 ? '+' : '') . n2($d) . '</span>' ?></td></tr>
<?php endforeach; if (!$kgCli): ?><tr><td colspan="7" class="muted">Sin guías de entrega emitidas en el rango.</td></tr><?php endif; ?>
<?php if ($kgCli): ?><tr><th>Total</th><th class="r"><?= array_sum(array_column($kgCli, 'guias')) ?></th><th class="r"><?= n2(array_sum(array_column($kgCli, 'prendas'))) ?></th>
  <th class="r"><?= n2(array_sum(array_column($kgCli, 'kg'))) ?></th><th class="r"><?= n2(array_sum(array_column($kgCli, 'kg_aprox'))) ?></th><th class="r"><?= n2(array_sum(array_column($kgCli, 'kg_recojo'))) ?></th><th></th></tr><?php endif; ?>
</table></div>

<div class="card"><h2 style="margin-top:0">Guías por facturar</h2>
<table class="t"><tr><th>Cliente</th><th class="r">Guías</th><th class="r">Con conformidad</th><th class="r">Monto estimado S/</th><th></th></tr>
<?php foreach ($porFacturar as $x): ?><tr><td><?= h($x['razon_social']) ?></td><td class="r"><?= $x['n'] ?></td><td class="r"><?= $x['conformes'] ?></td>
  <td class="r"><?= n2($x['total']) ?><?= $x['faltan'] ? ' <span class="warn" title="' . h(implode(', ', $x['faltan'])) . '">faltan precios</span>' : '' ?></td>
  <td class="r"><?php if (can('factura_nueva')): ?><a class="btn sm ghost" href="<?= url('factura_nueva', ['cliente_id' => $x['cliente_id']]) ?>">Facturar</a><?php endif; ?></td></tr>
<?php endforeach; if (!$porFacturar): ?><tr><td colspan="5" class="muted">Todo facturado.</td></tr><?php endif; ?>
<tr><th>Total</th><th class="r"><?= array_sum(array_column($porFacturar, 'n')) ?></th><th></th><th class="r"><?= n2(array_sum(array_column($porFacturar, 'total'))) ?></th><th></th></tr>
</table></div>

<div class="grid g2">
<div class="card"><h2 style="margin-top:0">Entregadas sin conformidad</h2>
<table class="t"><tr><th>Guía</th><th>Cliente</th><th>Traslado</th><th class="r">Días</th></tr>
<?php foreach ($sinConf as $x): ?><tr><td><a href="<?= url('guia', ['id' => $x['id']]) ?>"><?= h(nro_guia($x['serie'], $x['numero'])) ?></a></td>
  <td><?= h($x['razon_social']) ?> · <?= h($x['sede']) ?></td><td><?= fdate($x['fecha_traslado']) ?></td><td class="r <?= $x['dias'] > 3 ? 'warn' : '' ?>"><?= (int)$x['dias'] ?></td></tr>
<?php endforeach; if (!$sinConf): ?><tr><td colspan="4" class="muted">Ninguna.</td></tr><?php endif; ?></table></div>

<div class="card"><h2 style="margin-top:0">Guías armadas por persona</h2>
<table class="t"><tr><th>Persona</th><th class="r">Guías</th><th class="r">Prendas</th></tr>
<?php foreach ($arm as $x): ?><tr><td><?= h($x['nombre']) ?></td><td class="r"><?= $x['guias'] ?></td><td class="r"><?= n2($x['prendas']) ?></td></tr><?php endforeach; ?>
<?php if (!$arm): ?><tr><td colspan="3" class="muted">Sin guías emitidas en el rango.</td></tr><?php endif; ?></table>

<h2>Peso fuera de rango (±<?= cfg('alerta_peso_pct') ?> %)</h2>
<table class="t"><tr><th>Guía</th><th>Cliente</th><th class="r">Balanza</th><th class="r">Calculado</th><th class="r">Dif.</th></tr>
<?php foreach ($peso as $x): ?><tr><td><a href="<?= url('guia', ['id' => $x['id']]) ?>"><?= h(nro_guia($x['serie'], $x['numero'])) ?></a></td><td><?= h($x['razon_social']) ?></td>
  <td class="r"><?= n2($x['peso_bruto_kg']) ?></td><td class="r"><?= n2($x['calc']) ?></td><td class="r"><?= alerta_peso(diferencia_peso((float)$x['calc'], (float)$x['peso_bruto_kg'])) ?></td></tr><?php endforeach; ?>
<?php if (!$peso): ?><tr><td colspan="5" class="muted">Ninguna.</td></tr><?php endif; ?></table>
</div>
</div>
