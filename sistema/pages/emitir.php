<?php
require_can('emitir');
$title = 'Emitir lote';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = array_map('intval', (array)post('ids', []));
    $ch = (int)post('chofer_id'); $ve = (int)post('vehiculo_id');
    if (!$ids || !$ch || !$ve) {
        flash('Seleccione guías, chofer y vehículo.', 'err');
        redirect('emitir');
    }
    $r = emitir_lote($ids, $ch, $ve, post('fecha_traslado') ?: date('Y-m-d'));
    foreach ($r['errores'] as $gid => $e) { flash("Guía #$gid no se emitió: $e", 'err'); }
    if ($r['emitidas']) {
        flash(count($r['emitidas']) . ' guías emitidas.');
        $_SESSION['ultimo_lote'] = $r['emitidas'];
    }
    redirect('emitir');
}

if (get('limpiar')) { unset($_SESSION['ultimo_lote']); }
$lote = $_SESSION['ultimo_lote'] ?? [];
$guias = rows("SELECT g.*, c.razon_social, s.nombre sede, ca.nombre area,
  (SELECT SUM(cantidad) FROM guia_items WHERE guia_id=g.id) prendas,
  (SELECT SUM(gi.cantidad*p.peso_promedio_kg) FROM guia_items gi JOIN prendas p ON p.id=gi.prenda_id WHERE gi.guia_id=g.id) kg_calc
  FROM guias g JOIN clientes c ON c.id=g.cliente_id JOIN sedes s ON s.id=g.sede_id LEFT JOIN cliente_areas ca ON ca.id=g.area_id
  WHERE g.estado IN ('borrador','lista') ORDER BY g.estado='lista' DESC, g.zona, c.razon_social");
$choferes = array_column(rows("SELECT id, CONCAT(nombres,' ',apellidos) n FROM choferes WHERE activo=1 ORDER BY nombres"), 'n', 'id');
$vehiculos = array_column(rows('SELECT id, placa FROM vehiculos WHERE activo=1 ORDER BY placa'), 'placa', 'id');
?>
<h1>Emitir lote</h1>
<p class="lead">Las guías ya vienen armadas desde el día. Aquí solo se elige el camión, se numeran todas juntas y se imprimen. Haga un lote por cada camión.</p>

<?php if ($lote): ?>
<div class="flash">Último lote: <?= count($lote) ?> guías.
  <a class="btn sm" target="_blank" href="<?= url('imprimir_guia', ['ids' => $lote]) ?>">Imprimir lote (2 copias)</a>
  <a class="btn sm ghost" href="<?= url('emitir', ['limpiar' => 1]) ?>">Ocultar</a></div>
<?php endif; ?>

<form method="post">
<?= csrf_field() ?>
<div class="card grid g4" style="align-items:end">
  <div><label>Chofer</label><select name="chofer_id" required><?= opciones($choferes, null, 'Elegir…') ?></select></div>
  <div><label>Vehículo (placa)</label><select name="vehiculo_id" required><?= opciones($vehiculos, null, 'Elegir…') ?></select></div>
  <div><label>Fecha de traslado</label><input type="date" name="fecha_traslado" value="<?= date('Y-m-d') ?>"></div>
  <div><button class="btn ok big" data-confirm="¿Emitir las guías seleccionadas? Se asignará número correlativo.">Emitir seleccionadas</button></div>
</div>

<table class="t">
  <thead><tr><th><input type="checkbox" data-checkall=".ck"></th><th>Estado</th><th>Modalidad</th><th>Cliente</th><th>Sede</th><th>Área</th>
    <th class="r">Prendas</th><th class="r">Peso kg</th><th class="r">Dif.</th><th>Problemas</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($guias as $g): $err = validar_para_emitir($g);
        $dif = diferencia_peso((float)$g['kg_calc'], $g['peso_bruto_kg'] !== null ? (float)$g['peso_bruto_kg'] : null); ?>
  <tr>
    <td><input type="checkbox" class="ck" name="ids[]" value="<?= $g['id'] ?>" <?= !$err && $g['estado'] === 'lista' ? 'checked' : '' ?> <?= $err ? 'disabled' : '' ?>></td>
    <td><?= badge($g['estado']) ?></td><td><?= h(MODALIDADES[$g['modalidad']]) ?></td><td><?= h($g['razon_social']) ?></td><td><?= h($g['zona']) ?></td><td><?= h($g['area'] ?: '—') ?></td>
    <td class="r"><?= n2($g['prendas']) ?></td><td class="r"><?= $g['peso_bruto_kg'] !== null ? n2($g['peso_bruto_kg']) : '—' ?></td>
    <td class="r"><?= alerta_peso($dif) ?></td>
    <td><?= $err ? '<span class="warn">' . h(implode(', ', $err)) . '</span>' : '<span class="okc">OK</span>' ?></td>
    <td class="r"><a class="btn sm ghost" href="<?= url('guia', ['id' => $g['id']]) ?>">Abrir</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$guias): ?><p class="muted">No hay guías en armado.</p><?php endif; ?>
</form>
