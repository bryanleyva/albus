<?php
require_can('maestros');
$title = 'Maestros';

$fkClientes = fn() => lista_clientes();
$fkGrupos = fn() => array_column(rows('SELECT id, nombre FROM grupos_factura ORDER BY nombre'), 'nombre', 'id');
$fkServ = fn() => array_column(rows('SELECT id, descripcion FROM servicios ORDER BY descripcion'), 'descripcion', 'id');
$sino = [1 => 'Sí', 0 => 'No'];

// Definición de cada maestro: tabla, campos [col => [etiqueta, tipo, opciones]], columnas visibles en la lista
$M = [
    'clientes' => ['Clientes', 'clientes', [
        'ruc' => ['RUC', 'text'], 'razon_social' => ['Razón social', 'text'], 'direccion_fiscal' => ['Dirección fiscal', 'text'],
        'dias_credito' => ['Días de crédito', 'int'],
        'corte' => ['Corte', 'enum', ['quincenal' => 'Quincenal (15 y fin de mes)', 'dia20' => 'Al día 20', 'mensual' => 'Mensual']],
        'modalidad_cobro' => ['Se cobra por', 'enum', ['prenda' => 'Prenda', 'kilo' => 'Kilo']],
        'precio_kilo' => ['Precio por kg sin IGV (si cobra por kilo)', 'dec'],
        'requiere_oc' => ['Exige orden de compra', 'enum', $sino], 'factura_por_sede' => ['Una factura por sede', 'enum', $sino],
        'activo' => ['Activo', 'enum', $sino]], ['ruc', 'razon_social', 'corte', 'modalidad_cobro', 'requiere_oc', 'factura_por_sede']],
    'sedes' => ['Sedes / plantas', 'sedes', [
        'cliente_id' => ['Cliente', 'fk', $fkClientes], 'nombre' => ['Nombre del local', 'text'],
        'direccion_llegada' => ['Dirección del local (llegada en entrega, partida en recojo)', 'text'],
        'zona' => ['Nombre de la sede en la guía (se imprime y filtra la factura)', 'text'], 'activo' => ['Activo', 'enum', $sino]], ['cliente_id', 'zona', 'nombre', 'direccion_llegada']],
    'areas' => ['Áreas', 'cliente_areas', [
        'cliente_id' => ['Cliente', 'fk', $fkClientes], 'nombre' => ['Área (se imprime en la guía)', 'text'], 'activo' => ['Activo', 'enum', $sino]],
        ['cliente_id', 'nombre', 'activo']],
    'prendas' => ['Prendas', 'prendas', [
        'codigo' => ['Código', 'text'], 'descripcion' => ['Descripción', 'text'], 'grupo_id' => ['Bloque de facturación', 'fk', $fkGrupos],
        'peso_promedio_kg' => ['Peso promedio (kg)', 'dec'], 'activo' => ['Activo', 'enum', $sino]], ['codigo', 'descripcion', 'grupo_id', 'peso_promedio_kg']],
    'grupos' => ['Bloques de facturación', 'grupos_factura', ['nombre' => ['Nombre del bloque (sale en la factura)', 'text']], ['nombre']],
    'precios' => ['Precios por cliente', 'cliente_precios', [
        'cliente_id' => ['Cliente', 'fk', $fkClientes], 'grupo_id' => ['Bloque de facturación', 'fk', $fkGrupos], 'precio' => ['Precio sin IGV', 'dec'],
        'descripcion_factura' => ['Nombre distinto en la factura (opcional)', 'text']], ['cliente_id', 'grupo_id', 'precio', 'descripcion_factura']],
    'servicios' => ['Servicios extra', 'servicios', [
        'codigo' => ['Código', 'text'], 'descripcion' => ['Descripción', 'text'], 'unidad' => ['Unidad', 'enum', ['UNIDAD' => 'UNIDAD', 'SERVICIO' => 'SERVICIO']],
        'activo' => ['Activo', 'enum', $sino]], ['codigo', 'descripcion', 'unidad']],
    'precios_servicio' => ['Precios de extras', 'cliente_servicios', [
        'cliente_id' => ['Cliente', 'fk', $fkClientes], 'servicio_id' => ['Servicio', 'fk', $fkServ], 'precio' => ['Precio sin IGV', 'dec']],
        ['cliente_id', 'servicio_id', 'precio']],
    'choferes' => ['Choferes', 'choferes', [
        'nombres' => ['Nombres', 'text'], 'apellidos' => ['Apellidos', 'text'], 'dni' => ['DNI', 'text'], 'licencia' => ['Licencia', 'text'],
        'activo' => ['Activo', 'enum', $sino]], ['nombres', 'apellidos', 'dni', 'licencia']],
    'vehiculos' => ['Vehículos', 'vehiculos', ['placa' => ['Placa', 'text'], 'descripcion' => ['Descripción', 'text'], 'activo' => ['Activo', 'enum', $sino]], ['placa', 'descripcion']],
    'series' => ['Series', 'series', ['tipo' => ['Tipo', 'enum', ['guia' => 'Guía', 'factura' => 'Factura', 'recojo' => 'Guía de recojo']], 'serie' => ['Serie', 'text'],
        'ultimo_numero' => ['Último número usado', 'int']], ['tipo', 'serie', 'ultimo_numero']],
];
if (can('usuarios')) {
    $M['usuarios'] = ['Usuarios', 'usuarios', ['nombre' => ['Nombre', 'text'], 'usuario' => ['Usuario', 'text'],
        'rol' => ['Rol', 'enum', ROLES], 'pin' => ['PIN nuevo (4 a 6 dígitos; vacío = no cambiar)', 'pin'], 'activo' => ['Activo', 'enum', $sino]],
        ['nombre', 'usuario', 'rol', 'activo']];
}
$M['cliente_prendas'] = ['Prendas por cliente', null, [], []];
$M['lista_precios'] = ['Lista de precios del cliente', null, [], []];
$M['comparar_precios'] = ['Comparar precios', null, [], []];

$t = get('t', 'clientes');
if (!isset($M[$t])) { $t = 'clientes'; }
[$lbl, $tabla, $campos, $cols] = $M[$t];

// ---------- Prendas por cliente (especial) ----------
if ($t === 'cliente_prendas') {
    $cid = (int)get('cliente_id', 0);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cid) {
        q('DELETE FROM cliente_prendas WHERE cliente_id=?', [$cid]);
        foreach ((array)post('prendas', []) as $pid) { q('INSERT INTO cliente_prendas VALUES (?,?)', [$cid, (int)$pid]); }
        flash('Prendas del cliente actualizadas.');
        redirect('maestros', ['t' => $t, 'cliente_id' => $cid]);
    }
}

// ---------- Lista de precios del cliente (especial): todos los grupos que usa, con o sin precio ----------
if ($t === 'lista_precios') {
    $cid = (int)get('cliente_id', 0);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cid) {
        $n = 0;
        foreach ((array)post('precio', []) as $gid => $v) {
            $desc = trim((string)(post('desc')[$gid] ?? '')) ?: null;
            if ($v === '' || $v === null) { continue; }
            q('INSERT INTO cliente_precios (cliente_id, grupo_id, precio, descripcion_factura) VALUES (?,?,?,?)
               ON DUPLICATE KEY UPDATE precio=VALUES(precio), descripcion_factura=VALUES(descripcion_factura)', [$cid, (int)$gid, num($v), $desc]);
            $n++;
        }
        bitacora('precios', 'cliente', $cid, "$n precios");
        flash("$n precios guardados.");
        redirect('maestros', ['t' => $t, 'cliente_id' => $cid]);
    }
}

// ---------- Guardar / eliminar ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tabla) {
    $id = (int)post('id');
    if (post('accion') === 'eliminar') {
        try { q("DELETE FROM `$tabla` WHERE id=?", [$id]); flash('Registro eliminado.'); }
        catch (PDOException $e) { flash('No se puede eliminar porque está en uso. Márquelo como inactivo.', 'err'); }
        redirect('maestros', ['t' => $t]);
    }
    $set = []; $vals = [];
    foreach ($campos as $col => [$l, $tipo]) {
        $v = post($col);
        if ($tipo === 'pin') {
            if ($v === '' || $v === null) { if ($id) { continue; } flash('El PIN es obligatorio para un usuario nuevo.', 'err'); redirect('maestros', ['t' => $t]); }
            if (!preg_match('/^\d{4,6}$/', $v)) { flash('El PIN debe tener de 4 a 6 dígitos.', 'err'); redirect('maestros', ['t' => $t, 'id' => $id]); }
            $set[] = 'pin_hash'; $vals[] = password_hash($v, PASSWORD_DEFAULT); continue;
        }
        if (in_array($tipo, ['int', 'dec'], true)) { $v = ($v === '' || $v === null) ? null : ($tipo === 'int' ? (int)$v : num($v)); }
        elseif ($v === '') { $v = null; }
        $set[] = $col; $vals[] = $v;
    }
    try {
        if ($id) {
            q("UPDATE `$tabla` SET " . implode(',', array_map(fn($c) => "`$c`=?", $set)) . ' WHERE id=?', array_merge($vals, [$id]));
        } else {
            q("INSERT INTO `$tabla` (" . implode(',', array_map(fn($c) => "`$c`", $set)) . ') VALUES (' . implode(',', array_fill(0, count($set), '?')) . ')', $vals);
        }
        bitacora($id ? 'editar' : 'crear', $tabla, $id ?: (int)db()->lastInsertId());
        flash('Guardado.');
    } catch (PDOException $e) {
        flash(str_contains($e->getMessage(), 'Duplicate') ? 'Ya existe un registro con esos datos.' : 'No se pudo guardar: falta algún dato obligatorio.', 'err');
    }
    redirect('maestros', ['t' => $t]);
}
?>
<h1>Maestros</h1>
<div class="tabs">
  <?php foreach ($M as $k => $m): ?><a class="<?= $k === $t ? 'on' : '' ?>" href="<?= url('maestros', ['t' => $k]) ?>"><?= h($m[0]) ?></a><?php endforeach; ?>
</div>

<?php if ($t === 'cliente_prendas'):
    $cid = (int)get('cliente_id', 0); ?>
  <form class="filters" method="get"><input type="hidden" name="p" value="maestros"><input type="hidden" name="t" value="cliente_prendas">
    <div><label>Cliente</label><select name="cliente_id" onchange="this.form.submit()"><?= opciones(lista_clientes(), $cid, 'Elegir…') ?></select></div>
    <?php if ($cid): ?><div style="align-self:end"><button type="button" class="btn ghost" onclick="window.print()">Imprimir lista</button></div><?php endif; ?></form>
  <?php if ($cid):
    $sel = array_map('intval', array_column(rows('SELECT prenda_id FROM cliente_prendas WHERE cliente_id=?', [$cid]), 'prenda_id'));
    $todas = rows('SELECT p.*, g.nombre grupo FROM prendas p JOIN grupos_factura g ON g.id=p.grupo_id WHERE p.activo=1 ORDER BY p.descripcion'); ?>
  <p class="lead">Las prendas marcadas aparecen al armar la guía de este cliente.</p>
  <form method="post"><?= csrf_field() ?>
    <input class="find" data-filter="#tcp" placeholder="Buscar…" style="margin-bottom:8px">
    <table class="t" id="tcp"><thead><tr><th><input type="checkbox" data-checkall=".ck"></th><th>Código</th><th>Descripción</th><th>Grupo</th></tr></thead><tbody>
    <?php foreach ($todas as $p): ?><tr><td><input type="checkbox" class="ck" name="prendas[]" value="<?= $p['id'] ?>" <?= in_array((int)$p['id'], $sel, true) ? 'checked' : '' ?>></td>
      <td><?= h($p['codigo']) ?></td><td><?= h($p['descripcion']) ?></td><td><?= h($p['grupo']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <div class="actions"><button class="btn">Guardar</button></div></form>
  <?php endif; return; endif; ?>

<?php if ($t === 'comparar_precios'):
    $modo = get('modo') === 'prenda' ? 'prenda' : 'bloque';
    $clis = rows('SELECT id, razon_social FROM clientes WHERE activo=1 ORDER BY razon_social');
    $pr = [];   // [grupo_id][cliente_id] = precio
    foreach (rows('SELECT cliente_id, grupo_id, precio FROM cliente_precios') as $x) { $pr[$x['grupo_id']][$x['cliente_id']] = (float)$x['precio']; }
    $usa = [];  // [prenda_id][cliente_id] = true si es prenda habitual del cliente
    foreach (rows('SELECT cliente_id, prenda_id FROM cliente_prendas') as $x) { $usa[$x['prenda_id']][$x['cliente_id']] = true; }
    $filas = $modo === 'bloque'
        ? rows('SELECT g.id grupo_id, g.nombre, NULL codigo, (SELECT GROUP_CONCAT(descripcion ORDER BY descripcion SEPARATOR ", ") FROM prendas WHERE grupo_id=g.id AND activo=1) detalle
                FROM grupos_factura g WHERE g.id IN (SELECT grupo_id FROM cliente_precios) ORDER BY g.nombre')
        : rows('SELECT p.id prenda_id, p.grupo_id, p.descripcion nombre, p.codigo, g.nombre detalle FROM prendas p JOIN grupos_factura g ON g.id=p.grupo_id
                WHERE p.activo=1 AND p.grupo_id IN (SELECT grupo_id FROM cliente_precios) ORDER BY p.descripcion'); ?>
  <p class="lead">Precio sin IGV que paga cada cliente. <span class="okc">Verde</span>: el más bajo de la fila · <span class="warn">naranja</span>: el más alto.
    <?= $modo === 'prenda' ? 'Cada prenda cobra el precio de su bloque de facturación; en gris, prendas que el cliente no suele enviar.' : '' ?></p>
  <div class="tabs" style="margin-bottom:14px">
    <a class="<?= $modo === 'bloque' ? 'on' : '' ?>" href="<?= url('maestros', ['t' => $t, 'modo' => 'bloque']) ?>">Por bloque de facturación</a>
    <a class="<?= $modo === 'prenda' ? 'on' : '' ?>" href="<?= url('maestros', ['t' => $t, 'modo' => 'prenda']) ?>">Por prenda</a>
    <button class="btn ghost" style="margin-left:auto" onclick="window.print()">Imprimir</button>
  </div>
  <input class="find" data-filter="#tc" placeholder="Buscar <?= $modo === 'prenda' ? 'prenda' : 'bloque' ?>…" style="margin-bottom:8px">
  <div style="overflow-x:auto"><table class="t comparar" id="tc">
    <thead><tr><th><?= $modo === 'prenda' ? 'Prenda' : 'Bloque de facturación' ?></th><th><?= $modo === 'prenda' ? 'Bloque' : 'Prendas del bloque' ?></th>
      <?php foreach ($clis as $c): ?><th class="r"><?= h($c['razon_social']) ?></th><?php endforeach; ?><th class="r">Diferencia</th></tr></thead><tbody>
    <?php foreach ($filas as $f): $vals = array_filter(array_map(fn($c) => $pr[$f['grupo_id']][$c['id']] ?? null, $clis), fn($x) => $x !== null);
          $min = $vals ? min($vals) : null; $max = $vals ? max($vals) : null; ?>
    <tr><td><b><?= h($f['nombre']) ?></b><?= $f['codigo'] ? ' <span class="muted">' . h($f['codigo']) . '</span>' : '' ?></td><td class="muted" style="max-width:260px"><?= h($f['detalle']) ?></td>
      <?php foreach ($clis as $c): $x = $pr[$f['grupo_id']][$c['id']] ?? null;
            $gris = $modo === 'prenda' && empty($usa[$f['prenda_id']][$c['id']]);
            $cls = $x === null ? 'muted' : (count($vals) > 1 && $x == $min && $min != $max ? 'okc' : (count($vals) > 1 && $x == $max && $min != $max ? 'warn' : '')); ?>
        <td class="r <?= $cls ?><?= $gris && $x !== null ? ' nousa' : '' ?>" <?= $gris && $x !== null ? 'title="El cliente no suele enviar esta prenda"' : '' ?>><?= $x === null ? '—' : n2($x) ?></td>
      <?php endforeach; ?>
      <td class="r"><?= count($vals) > 1 ? n2($max - $min) : '—' ?></td></tr>
    <?php endforeach; if (!$filas): ?><tr><td colspan="<?= count($clis) + 3 ?>" class="muted">Aún no hay precios cargados.</td></tr><?php endif; ?>
    </tbody></table></div>
<?php return; endif; ?>

<?php if ($t === 'lista_precios'):
    $cid = (int)get('cliente_id', 0); ?>
  <form class="filters" method="get"><input type="hidden" name="p" value="maestros"><input type="hidden" name="t" value="lista_precios">
    <div><label>Cliente</label><select name="cliente_id" onchange="this.form.submit()"><?= opciones(lista_clientes(), $cid, 'Elegir…') ?></select></div></form>
  <?php if ($cid):
    // Grupos que el cliente usa: por sus prendas habituales, por lo que ya salió en sus guías o porque ya tienen precio
    $grupos = rows('SELECT g.id, g.nombre, cp.precio, cp.descripcion_factura,
        (SELECT GROUP_CONCAT(p.descripcion ORDER BY p.descripcion SEPARATOR ", ") FROM prendas p JOIN cliente_prendas x ON x.prenda_id=p.id AND x.cliente_id=? WHERE p.grupo_id=g.id) prendas
      FROM grupos_factura g LEFT JOIN cliente_precios cp ON cp.grupo_id=g.id AND cp.cliente_id=?
      WHERE cp.id IS NOT NULL
         OR g.id IN (SELECT p.grupo_id FROM prendas p JOIN cliente_prendas x ON x.prenda_id=p.id WHERE x.cliente_id=?)
         OR g.id IN (SELECT p.grupo_id FROM guia_items gi JOIN guias gu ON gu.id=gi.guia_id JOIN prendas p ON p.id=gi.prenda_id WHERE gu.cliente_id=?)
      ORDER BY cp.precio IS NOT NULL, g.nombre', [$cid, $cid, $cid, $cid]);
    $sinPrecio = count(array_filter($grupos, fn($g) => $g['precio'] === null)); ?>
  <p class="lead">Lista de precios de <b><?= h(val('SELECT razon_social FROM clientes WHERE id=?', [$cid])) ?></b> · precio por <b>bloque de facturación</b>: todas las prendas de un bloque se cobran al mismo precio. <?= $sinPrecio ? "<b class=\"warn\">$sinPrecio sin precio</b> (arriba): mientras falten, la factura no se emite." : 'Todos tienen precio.' ?> Precio sin IGV.</p>
  <form method="post"><?= csrf_field() ?>
    <table class="t"><thead><tr><th>Bloque (sale en la factura)</th><th>Prendas del bloque</th><th class="r">Precio sin IGV</th><th>Nombre distinto en la factura</th></tr></thead><tbody>
    <?php foreach ($grupos as $g): ?><tr class="<?= $g['precio'] === null ? 'row-pend' : '' ?>"><td><b><?= h($g['nombre']) ?></b></td><td class="muted"><?= h($g['prendas']) ?></td>
      <td class="r"><input name="precio[<?= $g['id'] ?>]" value="<?= h($g['precio']) ?>" inputmode="decimal" style="width:110px"></td>
      <td><input name="desc[<?= $g['id'] ?>]" value="<?= h($g['descripcion_factura']) ?>" placeholder="(igual)"></td></tr><?php endforeach; ?>
    <?php if (!$grupos): ?><tr><td colspan="4" class="muted">El cliente aún no tiene prendas asignadas. Asígnelas en «Prendas por cliente».</td></tr><?php endif; ?>
    </tbody></table>
    <div class="actions"><button class="btn">Guardar precios</button></div></form>
  <?php endif; return; endif; ?>

<?php
$editId = (int)get('id', 0);
$reg = $editId ? row("SELECT * FROM `$tabla` WHERE id=?", [$editId]) : null;
$orden = ['prendas' => 'descripcion', 'grupos' => 'nombre', 'servicios' => 'descripcion', 'areas' => 'cliente_id, nombre', 'sedes' => 'cliente_id, zona'][$t] ?? 'id DESC';
$lista = rows("SELECT * FROM `$tabla` ORDER BY $orden LIMIT 2000");
$fkCache = [];
foreach ($campos as $col => $def) { if ($def[1] === 'fk') { $fkCache[$col] = ($def[2])(); } }
$show = function ($col, $v) use ($campos, $fkCache) {
    $d = $campos[$col];
    if ($d[1] === 'fk') { return $fkCache[$col][$v] ?? $v; }
    if ($d[1] === 'enum') { return $d[2][$v] ?? $v; }
    return $v;
};
?>
<div class="card">
  <h2 style="margin-top:0"><?= $reg ? 'Editar' : 'Agregar' ?> · <?= h($lbl) ?></h2>
  <form method="post" class="grid g3">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $editId ?>">
    <?php foreach ($campos as $col => $def): [$l, $tipo] = $def; $v = $reg[$col] ?? ($col === 'activo' ? 1 : ''); ?>
      <div><label><?= h($l) ?></label>
      <?php if ($tipo === 'enum'): ?><select name="<?= $col ?>"><?= opciones($def[2], $v) ?></select>
      <?php elseif ($tipo === 'fk'): ?><select name="<?= $col ?>" required><?= opciones($fkCache[$col], $v, 'Elegir…') ?></select>
      <?php elseif ($tipo === 'pin'): ?><input name="pin" inputmode="numeric" autocomplete="off" pattern="\d{4,6}">
      <?php else: ?><input name="<?= $col ?>" value="<?= h($v) ?>" <?= in_array($tipo, ['int', 'dec'], true) ? 'inputmode="decimal"' : '' ?>><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <div style="align-self:end"><button class="btn">Guardar</button> <?php if ($reg): ?><a class="btn ghost" href="<?= url('maestros', ['t' => $t]) ?>">Cancelar</a><?php endif; ?></div>
  </form>
</div>

<input class="find" data-filter="#tm" placeholder="Buscar…" style="margin-bottom:8px">
<table class="t" id="tm">
  <thead><tr><?php foreach ($cols as $c): ?><th><?= h($campos[$c][0]) ?></th><?php endforeach; ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $r): ?>
  <tr><?php foreach ($cols as $c): ?><td><?= h($show($c, $r[$c])) ?></td><?php endforeach; ?>
    <td class="r" style="white-space:nowrap"><a class="btn sm ghost" href="<?= url('maestros', ['t' => $t, 'id' => $r['id']]) ?>">Editar</a>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
        <button class="btn sm ghost" name="accion" value="eliminar" data-confirm="¿Eliminar?">Eliminar</button></form></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
