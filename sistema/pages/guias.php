<?php
require_can('guias');
$title = 'Guías';

$vista = get('vista', 'abiertas');
$f = [
    'cliente_id' => (int)get('cliente_id', 0),
    'sede_id' => (int)get('sede_id', 0),
    'area_id' => (int)get('area_id', 0),
    'modalidad' => get('modalidad', ''),
    'chofer_id' => (int)get('chofer_id', 0),
    'vehiculo_id' => (int)get('vehiculo_id', 0),
    'fact' => get('fact', ''),            // '' todas | pendiente | facturada
    'desde' => get('desde') ?: date('Y-m-d', strtotime('-15 days')),
    'hasta' => get('hasta') ?: date('Y-m-d'),
];
if ($vista === 'por_facturar') { $f['fact'] = 'pendiente'; }

$where = []; $p = [];
if ($vista === 'abiertas') { $where[] = "g.estado IN ('borrador','lista')"; }
elseif ($vista === 'hoy') { $where[] = "g.estado IN ('emitida','entregada') AND g.fecha_emision=CURDATE()"; }
elseif ($vista === 'sin_conformidad') { $where[] = "g.estado='emitida'"; }
elseif ($vista === 'por_facturar') { $where[] = "g.estado IN ('emitida','entregada')"; }
else {
    $where[] = "COALESCE(g.fecha_emision, DATE(g.creado_en)) BETWEEN ? AND ?"; $p[] = $f['desde']; $p[] = $f['hasta'];
}
if ($f['cliente_id']) { $where[] = 'g.cliente_id=?'; $p[] = $f['cliente_id']; }
if ($f['sede_id']) { $where[] = 'g.sede_id=?'; $p[] = $f['sede_id']; }
if ($f['area_id']) { $where[] = 'g.area_id=?'; $p[] = $f['area_id']; }
if (isset(MODALIDADES[$f['modalidad']])) { $where[] = 'g.modalidad=?'; $p[] = $f['modalidad']; }
if ($f['chofer_id']) { $where[] = 'g.chofer_id=?'; $p[] = $f['chofer_id']; }
if ($f['vehiculo_id']) { $where[] = 'g.vehiculo_id=?'; $p[] = $f['vehiculo_id']; }
if ($f['fact'] === 'pendiente') { $where[] = "g.estado IN ('emitida','entregada') AND fg.guia_id IS NULL"; }
if ($f['fact'] === 'facturada') { $where[] = 'fg.guia_id IS NOT NULL'; }

$lista = rows('SELECT g.*, c.razon_social, s.nombre sede, fg.factura_id, ca.nombre area, CONCAT(ch.nombres," ",ch.apellidos) chofer, ve.placa,
  (SELECT SUM(cantidad) FROM guia_items WHERE guia_id=g.id) prendas,
  (SELECT SUM(gi.cantidad*pr.peso_promedio_kg) FROM guia_items gi JOIN prendas pr ON pr.id=gi.prenda_id WHERE gi.guia_id=g.id) kg_calc,
  (SELECT GROUP_CONCAT(u.nombre SEPARATOR ", ") FROM guia_armadores ga JOIN usuarios u ON u.id=ga.usuario_id WHERE ga.guia_id=g.id) armadores,
  (SELECT CONCAT(fa.serie,"-",LPAD(fa.numero,8,"0")) FROM facturas fa WHERE fa.id=fg.factura_id) factura
  FROM guias g JOIN clientes c ON c.id=g.cliente_id JOIN sedes s ON s.id=g.sede_id
  LEFT JOIN cliente_areas ca ON ca.id=g.area_id LEFT JOIN choferes ch ON ch.id=g.chofer_id LEFT JOIN vehiculos ve ON ve.id=g.vehiculo_id
  LEFT JOIN factura_guias fg ON fg.guia_id=g.id
  WHERE ' . implode(' AND ', $where) . ' ORDER BY g.estado="borrador" DESC, g.numero DESC, g.id DESC LIMIT 2000', $p);

// Estado de facturación de cada guía (como en la pre-factura de Enovus: verde facturada, amarillo pendiente)
$estadoFact = fn($g) => $g['factura'] ? 'facturada' : (in_array($g['estado'], ['emitida', 'entregada'], true) ? 'pendiente' : '');

// ---------- CSV ----------
if (get('csv')) {
    $bare = true;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="guias_' . $vista . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['guia', 'fecha_emision', 'modalidad', 'estado', 'cliente', 'local_zona', 'sede', 'area_columna', 'chofer', 'placa', 'prendas', 'peso_kg', 'bultos', 'facturacion', 'factura'], ';');
    foreach ($lista as $g) {
        fputcsv($out, [nro_guia($g['serie'], $g['numero']), $g['fecha_emision'], $g['modalidad'], ESTADOS_GUIA[$g['estado']], $g['razon_social'],
            $g['zona'], $g['sede'], $g['area'] ?: $g['columna'], $g['chofer'], $g['placa'], $g['prendas'], $g['peso_bruto_kg'], $g['total_bultos'],
            $estadoFact($g), $g['factura']], ';');
    }
    return;
}

$tabs = ['abiertas' => 'En armado', 'hoy' => 'Emitidas hoy', 'sin_conformidad' => 'Sin conformidad', 'por_facturar' => 'Por facturar', 'todas' => 'Reporte / buscar'];
$sedes = $f['cliente_id'] ? array_column(rows('SELECT id, nombre FROM sedes WHERE cliente_id=? ORDER BY nombre', [$f['cliente_id']]), 'nombre', 'id') : [];
$areas = $f['cliente_id'] ? areas_cliente($f['cliente_id'], false) : [];
$choferes = array_column(rows("SELECT id, CONCAT(nombres,' ',apellidos) n FROM choferes ORDER BY nombres"), 'n', 'id');
$placas = array_column(rows('SELECT id, placa FROM vehiculos ORDER BY placa'), 'placa', 'id');
$qs = array_filter(['vista' => $vista] + $f, fn($v) => $v !== '' && $v !== 0);

// Resumen por cliente y local
$resumen = [];
foreach ($lista as $g) {
    $k = $g['razon_social'] . '|' . ($g['zona'] ?: $g['sede']);
    $r = &$resumen[$k];
    $r ??= ['cliente' => $g['razon_social'], 'local' => $g['zona'] ?: $g['sede'], 'n' => 0, 'prendas' => 0, 'kg' => 0, 'bultos' => 0, 'pend' => 0, 'fact' => 0];
    $r['n']++; $r['prendas'] += (float)$g['prendas']; $r['kg'] += (float)$g['peso_bruto_kg']; $r['bultos'] += (int)$g['total_bultos'];
    $estadoFact($g) === 'pendiente' && $r['pend']++;
    $estadoFact($g) === 'facturada' && $r['fact']++;
    unset($r);
}
ksort($resumen);
?>
<h1>Guías de remisión</h1>
<p class="lead">Una guía por cliente, local y área. Ábrala cuando empiece el lote y vaya cargando cantidades durante el día.</p>

<div class="tabs">
  <?php foreach ($tabs as $k => $v): ?><a class="<?= $vista === $k ? 'on' : '' ?>" href="<?= url('guias', ['vista' => $k]) ?>"><?= h($v) ?></a><?php endforeach; ?>
  <?php if (can('facturas')): ?><a class="btn ghost" style="margin-left:auto" href="<?= url('facturas') ?>">Ir a Facturas</a><?php endif; ?>
  <?php if (can('guia_editar')): ?><a class="btn naranja" <?= can('facturas') ? '' : 'style="margin-left:auto"' ?> href="<?= url('guia') ?>">+ Nueva guía</a><?php endif; ?>
</div>

<form class="filters card" method="get">
  <input type="hidden" name="p" value="guias"><input type="hidden" name="vista" value="<?= h($vista) ?>">
  <div><label>Cliente</label><select name="cliente_id" onchange="this.form.sede_id.value='';this.form.area_id.value='';this.form.submit()"><?= opciones(lista_clientes(), $f['cliente_id'], 'Todos') ?></select></div>
  <div><label>Sede</label><select name="sede_id"><?= opciones($sedes, $f['sede_id'], $f['cliente_id'] ? 'Todos' : 'Elija cliente') ?></select></div>
  <div><label>Área</label><select name="area_id"><?= opciones($areas, $f['area_id'], $areas ? 'Todas' : '—') ?></select></div>
  <div><label>Modalidad</label><select name="modalidad"><?= opciones(MODALIDADES, $f['modalidad'], 'Ambas') ?></select></div>
  <div><label>Transportista</label><select name="chofer_id"><?= opciones($choferes, $f['chofer_id'], 'Todos') ?></select></div>
  <div><label>Placa</label><select name="vehiculo_id"><?= opciones($placas, $f['vehiculo_id'], 'Todas') ?></select></div>
  <?php if ($vista !== 'por_facturar'): ?>
  <div><label>Facturación</label><select name="fact"><?= opciones(['pendiente' => 'Por facturar', 'facturada' => 'Facturadas'], $f['fact'], 'Todas') ?></select></div>
  <?php endif; ?>
  <?php if ($vista === 'todas'): ?>
  <div><label>Desde</label><input type="date" name="desde" value="<?= h($f['desde']) ?>"></div>
  <div><label>Hasta</label><input type="date" name="hasta" value="<?= h($f['hasta']) ?>"></div>
  <?php endif; ?>
  <div style="align-self:end"><button class="btn">Consultar</button>
    <a class="btn ghost" href="<?= url('guias', $qs + ['csv' => 1]) ?>">CSV</a></div>
  <div class="find"><label>Buscar en la tabla</label><input data-filter="#tg" placeholder="número, cliente, local…"></div>
</form>

<?php $tot = ['n' => count($lista), 'prendas' => array_sum(array_column($lista, 'prendas')), 'kg' => array_sum(array_column($lista, 'peso_bruto_kg')),
    'bultos' => array_sum(array_column($lista, 'total_bultos'))]; ?>
<div class="sum card">
  <div>Guías<br><b><?= $tot['n'] ?></b></div><div>Prendas<br><b><?= n2($tot['prendas']) ?></b></div>
  <div>Peso kg<br><b><?= n2($tot['kg']) ?></b></div><div>Bultos<br><b><?= (int)$tot['bultos'] ?></b></div>
  <div>Por facturar<br><b><?= count(array_filter($lista, fn($g) => $estadoFact($g) === 'pendiente')) ?></b></div>
  <div>Facturadas<br><b><?= count(array_filter($lista, fn($g) => $estadoFact($g) === 'facturada')) ?></b></div>
</div>

<?php if ($vista === 'por_facturar' && can('facturas')): ?><?= tarjeta_por_facturar(pendientes_facturar($f['cliente_id'] ?: null), 'Facturar por cliente y periodo', false) ?><?php endif; ?>

<form method="get" action="index.php" target="_blank">
<input type="hidden" name="p" value="imprimir_guia">
<table class="t" id="tg">
  <thead><tr><th><input type="checkbox" data-checkall=".ck"></th><th>N.º</th><th>Fecha</th><th>Modalidad</th><th>Estado</th><th>Cliente</th><th>Sede</th><th>Área</th>
    <th>Transportista · placa</th><th class="r">Prendas</th><th class="r">Peso kg</th><th class="r">Bultos</th><th class="r">Dif. calc.</th><th>Factura</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $g): $dif = diferencia_peso((float)$g['kg_calc'], $g['peso_bruto_kg'] !== null ? (float)$g['peso_bruto_kg'] : null);
        $ef = $estadoFact($g); ?>
  <tr class="<?= $ef === 'facturada' ? 'row-ok' : ($ef === 'pendiente' ? 'row-pend' : '') ?>">
    <td><?php if ($g['numero']): ?><input type="checkbox" class="ck" name="ids[]" value="<?= $g['id'] ?>"><?php endif; ?></td>
    <td><a href="<?= url('guia', ['id' => $g['id']]) ?>"><b><?= h(nro_guia($g['serie'], $g['numero'])) ?></b></a></td>
    <td><?= fdate($g['fecha_emision'] ?: substr($g['creado_en'], 0, 10)) ?></td>
    <td><?= h(MODALIDADES[$g['modalidad']]) ?></td>
    <td><?= badge($g['estado']) ?></td>
    <td><?= h($g['razon_social']) ?></td><td><b><?= h($g['zona'] ?: '—') ?></b><?php if (mb_strtoupper($g['sede']) !== mb_strtoupper((string)$g['zona'])): ?><br><span class="muted"><?= h($g['sede']) ?></span><?php endif; ?></td>
    <td><?= h($g['area'] ?: ($g['columna'] !== '0' ? $g['columna'] : '—')) ?></td>
    <td class="muted"><?= h($g['chofer'] ?: '—') ?><?= $g['placa'] ? '<br><b>' . h($g['placa']) . '</b>' : '' ?></td>
    <td class="r"><?= n2($g['prendas']) ?></td><td class="r"><?= $g['peso_bruto_kg'] !== null ? n2($g['peso_bruto_kg']) : '<span class="warn">falta</span>' ?></td>
    <td class="r"><?= (int)$g['total_bultos'] ?></td>
    <td class="r"><?= alerta_peso($dif) ?></td>
    <td><?php if ($g['factura']): ?><?= can('facturas') ? '<a href="' . url('factura', ['id' => $g['factura_id']]) . '"><b>' . h($g['factura']) . '</b></a>' : h($g['factura']) ?>
      <?php elseif ($ef === 'pendiente'): ?><span class="warn">Pendiente</span><?php endif; ?></td>
    <td class="r"><a class="btn sm ghost" href="<?= url('guia', ['id' => $g['id']]) ?>"><?= in_array($g['estado'], ['borrador', 'lista']) && can('guia_editar') ? 'Armar' : 'Ver' ?></a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$lista): ?><p class="muted">No hay guías con estos filtros.</p><?php endif; ?>
<div class="actions"><button class="btn ghost">Imprimir seleccionadas</button></div>
</form>

<?php if (count($resumen) > 1 || $vista === 'todas' || $vista === 'por_facturar'): ?>
<div class="card" style="margin-top:16px">
  <h2 style="margin-top:0">Resumen por cliente y local</h2>
  <table class="t">
    <tr><th>Cliente</th><th>Sede</th><th class="r">Guías</th><th class="r">Prendas</th><th class="r">Peso kg</th><th class="r">Bultos</th><th class="r">Por facturar</th><th class="r">Facturadas</th></tr>
    <?php foreach ($resumen as $r): ?>
    <tr><td><?= h($r['cliente']) ?></td><td><?= h($r['local']) ?></td><td class="r"><?= $r['n'] ?></td><td class="r"><?= n2($r['prendas']) ?></td>
      <td class="r"><?= n2($r['kg']) ?></td><td class="r"><?= $r['bultos'] ?></td><td class="r <?= $r['pend'] ? 'warn' : '' ?>"><?= $r['pend'] ?></td><td class="r"><?= $r['fact'] ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
