<?php
require_can('pesajes');
$title = 'Recojo y pesaje';

// ================= Acciones =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    $id = (int)post('id');
    $volver = ['fecha' => post('fecha_lista') ?: post('fecha')];

    if ($acc === 'anular') {
        $p = row("SELECT * FROM pesajes WHERE id=? AND estado='activo'", [$id]);
        if (!$p) { redirect('pesajes', $volver); }
        if ((float)val('SELECT COALESCE(SUM(kg),0) FROM guia_pesajes WHERE pesaje_id=?', [$id]) > 0) {
            flash('No se puede anular: su peso ya está asignado a una guía de entrega. Quítelo primero de esa guía.', 'err');
        } else {
            q("UPDATE pesajes SET estado='anulado', motivo_anulacion=? WHERE id=?", [post('motivo') ?: null, $id]);
            bitacora('anular', 'pesaje', $id, post('motivo'));
            flash('Guía de recojo ' . nro_recojo($p) . ' anulada. Sus datos se conservan: puede volver a crearla con «Volver a crear».', 'warn');
        }
        redirect('pesajes', $volver);
    }

    if ($acc === 'peso') {   // completar el peso de balanza después
        $kg = post('peso_kg') !== '' ? num(post('peso_kg')) : null;
        $asig = (float)val('SELECT COALESCE(SUM(kg),0) FROM guia_pesajes WHERE pesaje_id=?', [$id]);
        if ($kg !== null && $kg < $asig) { flash('El peso no puede ser menor que lo ya asignado a guías (' . n2($asig) . ' kg).', 'err'); }
        else { q("UPDATE pesajes SET peso_kg=? WHERE id=? AND estado='activo'", [$kg, $id]); flash('Peso de balanza guardado.'); }
        redirect('pesajes', $volver);
    }

    // ---- Guardar (nueva o edición) ----
    $cli = (int)post('cliente_id');
    $qty = array_filter(array_map('num', (array)post('qty', [])), fn($v) => $v > 0);
    $peso = post('peso_kg') !== '' && post('peso_kg') !== null ? num(post('peso_kg')) : null;
    if ($cli <= 0) { flash('Elija el cliente.', 'err'); redirect('pesajes'); }
    $aprox = peso_aprox($qty) ?: null;
    $decl = post('prendas_declaradas') !== '' ? (int)post('prendas_declaradas') : ($qty ? (int)array_sum($qty) : null);
    $datos = [post('fecha') ?: date('Y-m-d'), $cli, post('sede_id') ?: null, (int)post('chofer_id') ?: null, (int)post('vehiculo_id') ?: null,
        $peso, $aprox, $decl, trim((string)post('observaciones')) ?: null];
    $pdo = db(); $pdo->beginTransaction();
    try {
        if ($id) {
            $asig = (float)val('SELECT COALESCE(SUM(kg),0) FROM guia_pesajes WHERE pesaje_id=?', [$id]);
            if ($peso !== null && $peso < $asig) { throw new RuntimeException('El peso no puede ser menor que lo ya asignado a guías (' . n2($asig) . ' kg).'); }
            q("UPDATE pesajes SET fecha=?, cliente_id=?, sede_id=?, chofer_id=?, vehiculo_id=?, peso_kg=?, peso_aprox_kg=?, prendas_declaradas=?, observaciones=?
               WHERE id=? AND estado='activo'", array_merge($datos, [$id]));
            q('DELETE FROM pesaje_items WHERE pesaje_id=?', [$id]);
            $msg = 'Guía de recojo actualizada.';
        } else {
            $n = siguiente_numero('recojo', 'R001');
            q('INSERT INTO pesajes (serie, numero, fecha, cliente_id, sede_id, chofer_id, vehiculo_id, peso_kg, peso_aprox_kg, prendas_declaradas, observaciones, recupera_id, usuario_id)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge(['R001', $n], $datos, [(int)post('recupera_id') ?: null, uid()]));
            $id = (int)$pdo->lastInsertId();
            $msg = 'Guía de recojo ' . nro_recojo(['serie' => 'R001', 'numero' => $n]) . ' registrada' . ($peso === null ? ' (falta el peso de balanza: complételo cuando pese).' : ': ' . n2($peso) . ' kg.');
        }
        foreach ($qty as $pid => $v) { q('INSERT INTO pesaje_items (pesaje_id, prenda_id, cantidad) VALUES (?,?,?)', [$id, (int)$pid, $v]); }
        $pdo->commit();
        bitacora('guardar', 'pesaje', $id, $peso !== null ? "$peso kg" : 'sin peso');
        flash($msg);
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash($e->getMessage(), 'err');
        redirect('pesajes', ['editar' => $id ?: null, 'cliente_id' => $cli]);
    }
    redirect('pesajes', ['fecha' => post('fecha')]);
}

// ================= Datos del formulario =================
$editar = (int)get('editar', 0); $desde = (int)get('desde', 0);
$base = $editar ? row("SELECT * FROM pesajes WHERE id=? AND estado='activo'", [$editar]) : ($desde ? row('SELECT * FROM pesajes WHERE id=?', [$desde]) : null);
if (!$base) { $editar = $desde = 0; }
$baseItems = $base ? array_column(rows('SELECT prenda_id, cantidad FROM pesaje_items WHERE pesaje_id=?', [$base['id']]), 'cantidad', 'prenda_id') : [];
$cliId = (int)get('cliente_id', 0) ?: (int)($base['cliente_id'] ?? 0);
$cli = $cliId ? row('SELECT * FROM clientes WHERE id=?', [$cliId]) : null;
$v = fn($k, $def = '') => $base[$k] ?? $def;
$prendasCli = $cli ? rows('SELECT p.* FROM prendas p JOIN cliente_prendas cp ON cp.prenda_id=p.id AND cp.cliente_id=? WHERE p.activo=1
    UNION SELECT p.* FROM prendas p JOIN pesaje_items pi ON pi.prenda_id=p.id AND pi.pesaje_id=? ORDER BY descripcion', [$cliId, (int)($base['id'] ?? 0)]) : [];
$sedes = $cli ? array_column(rows('SELECT id, CONCAT(nombre, IF(zona<>"" AND zona<>nombre, CONCAT(" · ", zona), "")) n FROM sedes WHERE cliente_id=? AND activo=1 ORDER BY nombre', [$cliId]), 'n', 'id') : [];
$choferes = array_column(rows("SELECT id, CONCAT(nombres,' ',apellidos) n FROM choferes WHERE activo=1 ORDER BY nombres"), 'n', 'id');
$vehiculos = array_column(rows('SELECT id, placa FROM vehiculos WHERE activo=1 ORDER BY placa'), 'placa', 'id');
$proximo = nro_recojo(['serie' => 'R001', 'numero' => (int)val("SELECT ultimo_numero FROM series WHERE tipo='recojo' AND serie='R001'") + 1]);
// Anuladas recientes del cliente: para retomar lo avanzado
$anuladas = ($cli && !$editar && !$desde) ? rows("SELECT p.*, (SELECT SUM(cantidad) FROM pesaje_items WHERE pesaje_id=p.id) det FROM pesajes p
    WHERE p.cliente_id=? AND p.estado='anulado' AND p.fecha >= CURDATE() - INTERVAL 30 DAY
      AND NOT EXISTS (SELECT 1 FROM pesajes x WHERE x.recupera_id=p.id) ORDER BY p.id DESC LIMIT 5", [$cliId]) : [];

// ================= Lista =================
$fecha = get('fecha') ?: date('Y-m-d');
$veh = (int)get('vehiculo_id', 0);
$lista = rows('SELECT p.*, c.razon_social, s.nombre sede, u.nombre usuario, v.placa, CONCAT(ch.nombres," ",ch.apellidos) chofer,
               (SELECT COALESCE(SUM(kg),0) FROM guia_pesajes WHERE pesaje_id=p.id) asignado,
               (SELECT COUNT(*) FROM pesaje_items WHERE pesaje_id=p.id) ntipos,
               (SELECT CONCAT(x.serie,"-",LPAD(x.numero,6,"0")) FROM pesajes x WHERE x.recupera_id=p.id LIMIT 1) recreada
               FROM pesajes p JOIN clientes c ON c.id=p.cliente_id LEFT JOIN sedes s ON s.id=p.sede_id
               LEFT JOIN vehiculos v ON v.id=p.vehiculo_id LEFT JOIN choferes ch ON ch.id=p.chofer_id
               JOIN usuarios u ON u.id=p.usuario_id WHERE p.fecha=?' . ($veh ? ' AND p.vehiculo_id=' . $veh : '') . '
               ORDER BY p.estado, p.id DESC', [$fecha]);
$act = array_filter($lista, fn($p) => $p['estado'] === 'activo');
$titulo = $editar ? 'Editar guía de recojo ' . nro_recojo($base) : ($desde ? 'Volver a crear la guía de recojo ' . nro_recojo($base) : 'Nueva guía de recojo');
?>
<h1>Recojo y pesaje</h1>
<p class="lead"><b>Recojo</b>: el chofer recoge la ropa sucia en la planta del cliente. Cada recojo tiene su guía con <b>número automático</b>.
  El peso de la balanza de planta es el que vale; si aún no se pesó, se deja vacío y se completa después.</p>

<div class="card">
  <div class="pf-cab"><h2><?= h($titulo) ?></h2>
    <?php if (!$editar): ?><span class="muted">Número que se asignará: <b><?= h($proximo) ?></b></span><?php endif; ?>
    <?php if ($editar || $desde): ?><a class="pf-ver" href="<?= url('pesajes') ?>">Cancelar</a><?php endif; ?></div>
  <?php if ($desde): ?><div class="flash warn">Se cargaron los datos de la guía anulada <?= h(nro_recojo($base)) ?>. Revise y guarde: se crea una guía de recojo nueva con número propio.</div><?php endif; ?>

  <form method="get" class="grid g4" id="f-cli">
    <input type="hidden" name="p" value="pesajes">
    <?php if ($editar): ?><input type="hidden" name="editar" value="<?= $editar ?>"><?php endif; ?>
    <?php if ($desde): ?><input type="hidden" name="desde" value="<?= $desde ?>"><?php endif; ?>
    <div><label>Cliente</label><select name="cliente_id" onchange="this.form.submit()" <?= $editar ? 'disabled' : '' ?>><?= opciones(lista_clientes(), $cliId, 'Elegir…') ?></select></div>
  </form>

  <?php foreach ($anuladas as $a): ?>
  <div class="flash warn" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin-top:14px">
    <span>Este cliente tiene la guía de recojo <b><?= h(nro_recojo($a)) ?></b> anulada el <?= fdate($a['fecha']) ?>
      (<?= $a['det'] ? n2($a['det']) . ' prendas cargadas' : 'sin detalle' ?><?= $a['peso_kg'] ? ', ' . n2($a['peso_kg']) . ' kg' : '' ?>).</span>
    <a class="btn sm" href="<?= url('pesajes', ['desde' => $a['id']]) ?>">Volver a crear con sus datos</a></div>
  <?php endforeach; ?>

  <?php if ($cli): ?>
  <form method="post" style="margin-top:14px">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $editar ?>"><input type="hidden" name="cliente_id" value="<?= $cliId ?>">
    <input type="hidden" name="recupera_id" value="<?= $desde ?>">
    <div class="grid g4">
      <div><label>Fecha</label><input type="date" name="fecha" value="<?= h($editar ? $v('fecha') : date('Y-m-d')) ?>"></div>
      <div><label>Sede</label><select name="sede_id"><?= opciones($sedes, $v('sede_id'), count($sedes) > 1 ? 'Varias sedes (se reparte)' : '—') ?></select></div>
      <div><label>Chofer</label><select name="chofer_id"><?= opciones($choferes, $v('chofer_id'), '—') ?></select></div>
      <div><label>Placa</label><select name="vehiculo_id"><?= opciones($vehiculos, $v('vehiculo_id'), '—') ?></select></div>
      <div><label>Peso balanza kg <span class="muted">(opcional)</span></label><input name="peso_kg" inputmode="decimal" value="<?= h($v('peso_kg')) ?>" placeholder="Pendiente"></div>
      <div><label>Prendas según el chofer <span class="muted">(opcional)</span></label><input name="prendas_declaradas" type="number" min="0" value="<?= h($v('prendas_declaradas')) ?>" placeholder="Suma del detalle"></div>
      <div style="grid-column:span 2"><label>Observaciones</label><textarea name="observaciones" rows="2" placeholder="Ej.: coche 3, faltan 2 polos respecto al conteo del chofer"><?= h($v('observaciones')) ?></textarea></div>
    </div>

    <h3 style="margin:20px 0 8px">Detalle de prendas <span class="muted" style="font-weight:400">(opcional: si el chofer contó prenda por prenda)</span></h3>
    <div class="sum" style="box-shadow:none;background:var(--celeste-2);padding:10px 20px">
      <div>Prendas<br><b id="tot-prendas">0</b></div><div>Peso aproximado kg<br><b id="tot-kg">0.00</b></div>
      <div class="muted" style="align-self:center">Cantidad × peso promedio de cada prenda (Maestros → Prendas)</div></div>
    <input class="find" data-filter="#tr" placeholder="Buscar prenda…" style="margin-bottom:8px">
    <table class="t" id="tr"><thead><tr><th>Código</th><th>Prenda</th><th class="r">Peso prom. kg</th><th class="r">Cantidad</th><th class="r">Kg aprox.</th></tr></thead><tbody>
      <?php foreach ($prendasCli as $p): ?>
      <tr><td class="muted"><?= h($p['codigo']) ?></td><td><?= h($p['descripcion']) ?></td><td class="r muted"><?= n2($p['peso_promedio_kg']) ?></td>
        <td class="r"><input class="qty" name="qty[<?= $p['id'] ?>]" inputmode="numeric" data-peso="<?= h($p['peso_promedio_kg']) ?>"
          value="<?= isset($baseItems[$p['id']]) ? h(rtrim(rtrim($baseItems[$p['id']], '0'), '.')) : '' ?>"></td><td class="r kg-fila">—</td></tr>
      <?php endforeach; if (!$prendasCli): ?><tr><td colspan="5" class="muted">El cliente no tiene prendas asignadas (Maestros → Prendas por cliente).</td></tr><?php endif; ?>
    </tbody></table>
    <div class="actions"><button class="btn naranja big"><?= $editar ? 'Guardar cambios' : 'Registrar guía de recojo' ?></button></div>
  </form>
  <?php else: ?><p class="muted" style="margin:10px 0 0">Elija el cliente para registrar el recojo.</p><?php endif; ?>
</div>

<form class="filters card" method="get"><input type="hidden" name="p" value="pesajes">
  <div><label>Ver fecha</label><input type="date" name="fecha" value="<?= h($fecha) ?>" onchange="this.form.submit()"></div>
  <div><label>Placa</label><select name="vehiculo_id" onchange="this.form.submit()"><?= opciones($vehiculos, $veh, 'Todas') ?></select></div>
</form>

<div class="sum card">
  <div>Guías de recojo<br><b><?= count($act) ?></b></div>
  <div>Peso balanza kg<br><b><?= n2(array_sum(array_column($act, 'peso_kg'))) ?></b></div>
  <div>Peso aproximado kg<br><b><?= n2(array_sum(array_column($act, 'peso_aprox_kg'))) ?></b></div>
  <div>Sin pesar<br><b class="<?= count(array_filter($act, fn($p) => $p['peso_kg'] === null)) ? 'warn' : '' ?>"><?= count(array_filter($act, fn($p) => $p['peso_kg'] === null)) ?></b></div>
</div>

<table class="t">
  <tr><th>Guía de recojo</th><th>Cliente</th><th>Sede</th><th>Chofer · placa</th><th class="r">Prendas</th><th class="r">Kg aprox.</th><th class="r">Kg balanza</th><th class="r">Asignado a guías</th><th>Obs.</th><th></th></tr>
  <?php foreach ($lista as $p): $anul = $p['estado'] === 'anulado'; ?>
  <tr class="<?= $anul ? 'row-anulada' : '' ?>">
    <td><b><?= h(nro_recojo($p)) ?></b> <?= $anul ? badge('anulada') : '' ?></td>
    <td><?= h($p['razon_social']) ?></td><td><?= h($p['sede'] ?? 'Varias sedes') ?></td>
    <td class="muted"><?= h(trim(($p['chofer'] ?? '') . ($p['placa'] ? ' · ' . $p['placa'] : '')) ?: '—') ?></td>
    <td class="r"><?= $p['prendas_declaradas'] !== null ? n2($p['prendas_declaradas']) : '—' ?><?= $p['ntipos'] ? '<br><span class="muted">' . $p['ntipos'] . ' tipos</span>' : '' ?></td>
    <td class="r"><?= $p['peso_aprox_kg'] !== null ? n2($p['peso_aprox_kg']) : '—' ?></td>
    <td class="r"><?php if ($p['peso_kg'] !== null): ?><b><?= n2($p['peso_kg']) ?></b>
      <?php elseif (!$anul): ?><form method="post" style="display:inline-flex;gap:6px"><?= csrf_field() ?><input type="hidden" name="accion" value="peso">
        <input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="fecha_lista" value="<?= h($fecha) ?>">
        <input name="peso_kg" inputmode="decimal" placeholder="kg" style="width:80px;padding:5px 8px" required><button class="btn sm">OK</button></form>
      <?php else: ?>—<?php endif; ?></td>
    <td class="r"><?= $p['peso_kg'] !== null && (float)$p['asignado'] >= (float)$p['peso_kg'] ? '<span class="okc">completo</span>' : n2($p['asignado']) ?></td>
    <td style="max-width:240px;white-space:pre-line"><?= h($anul ? 'ANULADA: ' . ($p['motivo_anulacion'] ?: '—') : $p['observaciones']) ?></td>
    <td class="r" style="white-space:nowrap">
      <?php if ($anul && $p['recreada']): ?><span class="muted">Se volvió a crear<br>como <b><?= h($p['recreada']) ?></b></span>
      <?php elseif ($anul): ?><a class="btn sm" href="<?= url('pesajes', ['desde' => $p['id']]) ?>">Volver a crear</a>
      <?php else: ?><a class="btn sm ghost" href="<?= url('pesajes', ['editar' => $p['id']]) ?>">Editar</a>
        <?php if ((float)$p['asignado'] == 0): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="accion" value="anular">
          <input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="fecha_lista" value="<?= h($fecha) ?>"><input type="hidden" name="motivo" value="">
          <button class="btn sm ghost" data-anular>Anular</button></form><?php endif; ?>
      <?php endif; ?></td>
  </tr>
  <?php endforeach; if (!$lista): ?><tr><td colspan="10" class="muted">Sin guías de recojo en esta fecha.</td></tr><?php endif; ?>
  <tr><th colspan="5">Total (sin anuladas)</th><th class="r"><?= n2(array_sum(array_column($act, 'peso_aprox_kg'))) ?></th><th class="r"><?= n2(array_sum(array_column($act, 'peso_kg'))) ?></th><th colspan="3"></th></tr>
</table>
<script>
// Anular pide el motivo; los datos no se borran
document.querySelectorAll('[data-anular]').forEach(b => b.addEventListener('click', e => {
  const m = prompt('Motivo de la anulación (los datos se conservan para volver a crearla):');
  if (m === null) { e.preventDefault(); return; }
  b.form.motivo.value = m;
}));
</script>
