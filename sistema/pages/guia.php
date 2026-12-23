<?php
require_can('guias');
$id = (int)get('id', 0);

// ================= Crear guía(s) =================
if (!$id) {
    require_can('guia_editar');
    $title = 'Nueva guía';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $cli = (int)post('cliente_id');
        $sedes = post('sede_id') === 'todas'
            ? rows('SELECT * FROM sedes WHERE cliente_id=? AND activo=1', [$cli])
            : rows('SELECT * FROM sedes WHERE id=? AND cliente_id=?', [(int)post('sede_id'), $cli]);
        if (!$sedes) { flash('Elija cliente y sede.', 'err'); redirect('guia'); }
        $creadas = [];
        foreach ($sedes as $s) {
            $abierta = val("SELECT id FROM guias WHERE sede_id=? AND estado IN ('borrador','lista') AND modalidad=? AND COALESCE(area_id,0)=?",
                [$s['id'], post('modalidad') === 'recojo' ? 'recojo' : 'entrega', (int)post('area_id')]);
            if ($abierta) { $creadas[] = (int)$abierta; continue; } // no duplicar: se sigue la que ya está abierta
            $area = (int)post('area_id') ? row('SELECT id, nombre FROM cliente_areas WHERE id=? AND cliente_id=?', [(int)post('area_id'), $cli]) : null;
            q('INSERT INTO guias (cliente_id, sede_id, area_id, modalidad, zona, columna, creado_por) VALUES (?,?,?,?,?,?,?)',
                [$cli, $s['id'], $area['id'] ?? null, post('modalidad') === 'recojo' ? 'recojo' : 'entrega',
                    trim((string)$s['zona']) !== '' ? $s['zona'] : mb_strtoupper($s['nombre']), $area['nombre'] ?? '0', uid()]);
            $nid = (int)db()->lastInsertId();
            q('INSERT IGNORE INTO guia_armadores VALUES (?,?)', [$nid, uid()]);
            bitacora('crear', 'guia', $nid);
            $creadas[] = $nid;
        }
        if (count($creadas) === 1) { redirect('guia', ['id' => $creadas[0]]); }
        flash(count($creadas) . ' guías abiertas, una por sede.');
        redirect('guias', ['cliente_id' => $cli]);
    }
    $sedesCli = rows('SELECT id, cliente_id, nombre FROM sedes WHERE activo=1 ORDER BY nombre');
    $areasCli = rows('SELECT id, cliente_id, nombre FROM cliente_areas WHERE activo=1 ORDER BY nombre');
    ?>
    <h1>Nueva guía</h1>
    <p class="lead">Si el cliente tiene varias plantas, elija «Todas las sedes» y se abre una guía por cada una. Si ya hay una guía abierta para esa sede, área y modalidad, se continúa la misma.</p>
    <div class="card" style="max-width:820px">
      <form method="post" class="grid g2">
        <?= csrf_field() ?>
        <div><label>Cliente</label><select name="cliente_id" id="n-cli" required><?= opciones(lista_clientes(), get('cliente_id'), 'Elegir…') ?></select></div>
        <div><label>Sede</label><select name="sede_id" id="n-sede" required></select></div>
        <div><label>Área</label><select name="area_id" id="n-area"></select></div>
        <div><label>Modalidad</label><select name="modalidad"><?= opciones(['entrega' => 'Entrega · ropa limpia al cliente', 'recojo' => 'Recojo · el chofer recoge la ropa sucia en la planta del cliente'], get('modalidad') === 'recojo' ? 'recojo' : 'entrega') ?></select></div>
        <div><button class="btn">Abrir guía</button></div>
      </form>
    </div>
    <script>
    (() => { const s = <?= json_encode($sedesCli, JSON_UNESCAPED_UNICODE) ?>, a = <?= json_encode($areasCli, JSON_UNESCAPED_UNICODE) ?>,
        c = document.getElementById('n-cli'), d = document.getElementById('n-sede'), ar = document.getElementById('n-area');
      const f = () => { d.innerHTML = ''; const l = s.filter(x => String(x.cliente_id) === c.value);
        if (l.length > 1) d.add(new Option('Todas las sedes (' + l.length + ' guías)', 'todas'));
        l.forEach(x => d.add(new Option(x.nombre, x.id)));
        ar.innerHTML = ''; const la = a.filter(x => String(x.cliente_id) === c.value);
        ar.add(new Option(la.length ? 'Elegir…' : 'El cliente no usa áreas', ''));
        la.forEach(x => ar.add(new Option(x.nombre, x.id))); ar.required = la.length > 0; };
      c.addEventListener('change', f); f(); })();
    </script>
    <?php
    return;
}

// ================= Guía existente =================
$g = guia($id);
if (!$g) { flash('Guía no encontrada.', 'err'); redirect('guias'); }
$editable = in_array($g['estado'], ['borrador', 'lista'], true) && can('guia_editar');
$title = nro_guia($g['serie'], $g['numero']) . ' · ' . $g['razon_social'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acc = post('accion');
    $pdo = db();

    if (in_array($acc, ['guardar', 'lista'], true) && $editable) {
        $pdo->beginTransaction();
        foreach ((array)post('qty', []) as $pid => $v) {
            $v = num($v);
            if ($v > 0) {
                q('INSERT INTO guia_items (guia_id, prenda_id, cantidad) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cantidad=VALUES(cantidad)', [$id, (int)$pid, $v]);
            } else {
                q('DELETE FROM guia_items WHERE guia_id=? AND prenda_id=?', [$id, (int)$pid]);
            }
        }
        if ((int)post('nueva_prenda_id') && num(post('nueva_qty')) > 0) {
            q('INSERT INTO guia_items (guia_id, prenda_id, cantidad) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cantidad=cantidad+VALUES(cantidad)',
                [$id, (int)post('nueva_prenda_id'), num(post('nueva_qty'))]);
            q('INSERT IGNORE INTO cliente_prendas VALUES (?,?)', [$g['cliente_id'], (int)post('nueva_prenda_id')]);
        }
        foreach ((array)post('extra', []) as $sid => $v) {
            $v = num($v);
            if ($v > 0) {
                q('INSERT INTO guia_extras (guia_id, servicio_id, cantidad) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cantidad=VALUES(cantidad)', [$id, (int)$sid, $v]);
            } else {
                q('DELETE FROM guia_extras WHERE guia_id=? AND servicio_id=?', [$id, (int)$sid]);
            }
        }
        q('DELETE FROM guia_armadores WHERE guia_id=?', [$id]);
        $arm = array_map('intval', (array)post('armadores', []));
        $arm[] = uid();
        foreach (array_unique($arm) as $a) { q('INSERT IGNORE INTO guia_armadores VALUES (?,?)', [$id, $a]); }

        $tienePesajes = (int)val('SELECT COUNT(*) FROM guia_pesajes WHERE guia_id=?', [$id]) > 0;
        $area = (int)post('area_id') ? row('SELECT id, nombre FROM cliente_areas WHERE id=? AND cliente_id=?', [(int)post('area_id'), $g['cliente_id']]) : null;
        $columna = $area['nombre'] ?? (trim((string)post('columna')) ?: '0');
        q('UPDATE guias SET zona=?, area_id=?, columna=?, modalidad=?, total_bultos=?, observaciones=?' . ($tienePesajes ? '' : ', peso_bruto_kg=?') . ' WHERE id=?',
            array_merge([mb_strtoupper(trim((string)post('zona'))), $area['id'] ?? null, $columna, post('modalidad') === 'recojo' ? 'recojo' : 'entrega',
                (int)post('total_bultos'), post('observaciones')],
                $tienePesajes ? [] : [post('peso_bruto_kg') !== '' ? num(post('peso_bruto_kg')) : null], [$id]));
        $pdo->commit();

        if ($acc === 'lista') {
            $e = validar_para_emitir(guia($id));
            if ($e) {
                q("UPDATE guias SET estado='borrador' WHERE id=?", [$id]);
                flash('Guardada, pero aún no está lista: ' . implode(', ', $e) . '.', 'warn');
            } else {
                q("UPDATE guias SET estado='lista' WHERE id=?", [$id]);
                flash('Guía lista para emitir en el lote de las 6 pm.');
                redirect('guias');
            }
        } else {
            flash('Guía guardada.');
        }
        bitacora('guardar', 'guia', $id);
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'nueva_prenda' && $editable) {
        // Alta rápida de una prenda desde la guía: queda en el catálogo, asociada al cliente y cargada en esta guía
        $desc = mb_strtoupper(trim((string)post('np_descripcion')));
        $cod = trim((string)post('np_codigo'));
        $grupo = (int)post('np_grupo_id');
        if ($desc === '' || (!$grupo && trim((string)post('np_grupo_nuevo')) === '')) {
            flash('Escriba la descripción y elija el bloque de facturación de la prenda.', 'err');
            redirect('guia', ['id' => $id]);
        }
        if (!$grupo) {
            $gn = mb_strtoupper(trim((string)post('np_grupo_nuevo')));
            $grupo = (int)(val('SELECT id FROM grupos_factura WHERE nombre=?', [$gn]) ?: 0);
            if (!$grupo) { q('INSERT INTO grupos_factura (nombre) VALUES (?)', [$gn]); $grupo = (int)db()->lastInsertId(); }
        }
        if ($cod === '') { $cod = (string)((int)val("SELECT COALESCE(MAX(CAST(codigo AS UNSIGNED)),0) FROM prendas WHERE codigo REGEXP '^[0-9]+$'") + 1); }
        if (val('SELECT id FROM prendas WHERE codigo=?', [$cod])) { flash("Ya existe una prenda con el código $cod.", 'err'); redirect('guia', ['id' => $id]); }
        q('INSERT INTO prendas (codigo, descripcion, grupo_id, peso_promedio_kg) VALUES (?,?,?,?)', [$cod, $desc, $grupo, num(post('np_peso')) ?: 0]);
        $pid = (int)db()->lastInsertId();
        q('INSERT IGNORE INTO cliente_prendas VALUES (?,?)', [$g['cliente_id'], $pid]);
        if (num(post('np_qty')) > 0) { q('INSERT INTO guia_items (guia_id, prenda_id, cantidad) VALUES (?,?,?)', [$id, $pid, num(post('np_qty'))]); }
        bitacora('crear', 'prendas', $pid, "$cod $desc");
        $sinPrecio = !val('SELECT 1 FROM cliente_precios WHERE cliente_id=? AND grupo_id=?', [$g['cliente_id'], $grupo]);
        flash("Prenda $cod · $desc creada y agregada." . ($sinPrecio ? ' Ojo: el cliente aún no tiene precio para su grupo; cárguelo en Maestros → Precios.' : ''), $sinPrecio ? 'warn' : 'ok');
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'recuperar' && $editable) {
        // Retomar lo avanzado en una guía anulada del mismo cliente y sede: prendas, extras, bultos y observaciones
        $de = row("SELECT * FROM guias WHERE id=? AND estado='anulada' AND cliente_id=? AND sede_id=?", [(int)post('de'), $g['cliente_id'], $g['sede_id']]);
        if ($de) {
            foreach (rows('SELECT prenda_id, cantidad FROM guia_items WHERE guia_id=?', [$de['id']]) as $x) {
                q('INSERT INTO guia_items (guia_id, prenda_id, cantidad) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cantidad=VALUES(cantidad)', [$id, $x['prenda_id'], $x['cantidad']]);
            }
            foreach (rows('SELECT servicio_id, cantidad FROM guia_extras WHERE guia_id=?', [$de['id']]) as $x) {
                q('INSERT INTO guia_extras (guia_id, servicio_id, cantidad) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cantidad=VALUES(cantidad)', [$id, $x['servicio_id'], $x['cantidad']]);
            }
            $obs = trim(preg_replace('/\s*ANULADA:.*$/s', '', (string)$de['observaciones']));
            q('UPDATE guias SET total_bultos=IF(total_bultos=0, ?, total_bultos), observaciones=COALESCE(NULLIF(observaciones,""), ?) WHERE id=?', [(int)$de['total_bultos'], $obs ?: null, $id]);
            bitacora('recuperar', 'guia', $id, 'de guía ' . $de['id']);
            flash('Se cargó lo avanzado de la guía anulada ' . ($de['numero'] ? nro_guia($de['serie'], $de['numero']) : 'borrador n.º ' . $de['id']) . '. Revise y guarde.');
        }
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'reabrir' && $g['estado'] === 'lista' && can('guia_editar')) {
        q("UPDATE guias SET estado='borrador' WHERE id=?", [$id]);
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'asignar_pesaje' && $editable) {
        $pid = (int)post('pesaje_id');
        $kg = min(num(post('kg')), pesaje_saldo($pid));
        if ($kg > 0) {
            q('INSERT INTO guia_pesajes (guia_id, pesaje_id, kg) VALUES (?,?,?) ON DUPLICATE KEY UPDATE kg=kg+VALUES(kg)', [$id, $pid, $kg]);
            recalcular_peso($id);
            flash('Pesaje asignado: ' . n2($kg) . ' kg.');
        }
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'repartir_pesaje' && $editable) {
        // Reparte el saldo de un pesaje de varias sedes entre las guías abiertas del cliente, según peso calculado
        $pid = (int)post('pesaje_id');
        $saldo = pesaje_saldo($pid);
        $abiertas = rows("SELECT id FROM guias WHERE cliente_id=? AND estado IN ('borrador','lista')", [$g['cliente_id']]);
        $pesos = [];
        foreach ($abiertas as $a) { $pesos[(int)$a['id']] = peso_calculado((int)$a['id']); }
        $tot = array_sum($pesos);
        if ($saldo <= 0 || $tot <= 0) {
            flash('Para repartir, primero cargue las prendas en las guías abiertas del cliente.', 'err');
        } else {
            $pesos = array_filter($pesos);
            $resto = $saldo; $i = 0;
            foreach ($pesos as $gid => $w) {
                $kg = ++$i === count($pesos) ? round($resto, 2) : round($saldo * $w / $tot, 2);
                $resto -= $kg;
                q('INSERT INTO guia_pesajes (guia_id, pesaje_id, kg) VALUES (?,?,?) ON DUPLICATE KEY UPDATE kg=kg+VALUES(kg)', [$gid, $pid, $kg]);
                recalcular_peso($gid);
            }
            flash('Se repartieron ' . n2($saldo) . ' kg entre ' . count($pesos) . ' guías según su peso calculado.');
        }
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'quitar_pesaje' && $editable) {
        q('DELETE FROM guia_pesajes WHERE guia_id=? AND pesaje_id=?', [$id, (int)post('pesaje_id')]);
        if (!(int)val('SELECT COUNT(*) FROM guia_pesajes WHERE guia_id=?', [$id])) { q('UPDATE guias SET peso_bruto_kg=NULL WHERE id=?', [$id]); }
        recalcular_peso($id);
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'retener' && $editable && can('retenidas')) {
        $pid = (int)post('prenda_id'); $cant = num(post('cantidad'));
        if ($pid && $cant > 0 && post('motivo')) {
            q('INSERT INTO retenciones (cliente_id, sede_id, prenda_id, cantidad, motivo, guia_origen_id, usuario_id) VALUES (?,?,?,?,?,?,?)',
                [$g['cliente_id'], $g['sede_id'], $pid, $cant, mb_strtoupper(post('motivo')), $id, uid()]);
            flash('Retención registrada; saldrá en observaciones de esta guía.');
        }
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'liberar' && $editable) {
        // Incluir prendas retenidas antes en esta guía
        foreach ((array)post('ret', []) as $rid) {
            $r = row("SELECT * FROM retenciones WHERE id=? AND estado='pendiente' AND cliente_id=?", [(int)$rid, $g['cliente_id']]);
            if (!$r) { continue; }
            q('INSERT INTO guia_items (guia_id, prenda_id, cantidad) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cantidad=cantidad+VALUES(cantidad)', [$id, $r['prenda_id'], $r['cantidad']]);
            q("UPDATE retenciones SET estado='liberada', guia_salida_id=? WHERE id=?", [$id, $r['id']]);
        }
        flash('Prendas retenidas incluidas en esta guía.');
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'eliminar_retencion' && $editable) {
        q("DELETE FROM retenciones WHERE id=? AND guia_origen_id=? AND estado='pendiente'", [(int)post('rid'), $id]);
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'conformidad' && $g['estado'] === 'emitida' && can('conformidad')) {
        $archivo = null;
        if (!empty($_FILES['archivo']['tmp_name']) && is_uploaded_file($_FILES['archivo']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true) || $_FILES['archivo']['size'] > 10 * 1024 * 1024) {
                flash('El archivo debe ser PDF, JPG o PNG de hasta 10 MB.', 'err');
                redirect('guia', ['id' => $id]);
            }
            $archivo = 'uploads/conformidad/' . nro_guia($g['serie'], $g['numero']) . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            move_uploaded_file($_FILES['archivo']['tmp_name'], __DIR__ . '/../' . $archivo);
        }
        q("UPDATE guias SET estado='entregada', conforme_fecha=?, conforme_nombre=?, conforme_dni=?, conforme_archivo=COALESCE(?, conforme_archivo) WHERE id=?",
            [post('conforme_fecha') ?: date('Y-m-d'), post('conforme_nombre'), post('conforme_dni'), $archivo, $id]);
        bitacora('conformidad', 'guia', $id);
        flash('Conformidad registrada.');
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'sunat' && can('emitir') && in_array($g['estado'], ['emitida', 'entregada'], true)) {
        q('UPDATE guias SET sunat_estado=? WHERE id=?', [post('sunat_estado') === 'aceptada' ? 'aceptada' : 'por_enviar', $id]);
        redirect('guia', ['id' => $id]);
    }

    if ($acc === 'anular' && can('emitir')) {
        if (val('SELECT factura_id FROM factura_guias WHERE guia_id=?', [$id])) {
            flash('No se puede anular: la guía ya está en una factura.', 'err');
        } else {
            q("UPDATE guias SET estado='anulada', observaciones=CONCAT(COALESCE(observaciones,''), ?) WHERE id=?", ["\nANULADA: " . post('motivo'), $id]);
            q("DELETE FROM retenciones WHERE guia_origen_id=? AND estado='pendiente'", [$id]);
            q("UPDATE retenciones SET estado='pendiente', guia_salida_id=NULL WHERE guia_salida_id=?", [$id]);
            q('DELETE FROM guia_pesajes WHERE guia_id=?', [$id]);
            bitacora('anular', 'guia', $id, post('motivo'));
            flash('Guía anulada.', 'warn');
        }
        redirect('guia', ['id' => $id]);
    }
    redirect('guia', ['id' => $id]);
}

// ----------- Datos para la vista -----------
$items = guia_items($id);
$qtyBy = array_column($items, 'cantidad', 'prenda_id');
$extras = guia_extras($id);
$kgCalc = peso_calculado($id);
$dif = diferencia_peso($kgCalc, $g['peso_bruto_kg'] !== null ? (float)$g['peso_bruto_kg'] : null);
$asignados = rows('SELECT gp.*, p.fecha, p.peso_kg, p.guia_recojo, p.serie, p.numero FROM guia_pesajes gp JOIN pesajes p ON p.id=gp.pesaje_id WHERE gp.guia_id=?', [$id]);
$armIds = array_map('intval', array_column(rows('SELECT usuario_id FROM guia_armadores WHERE guia_id=?', [$id]), 'usuario_id'));
$retOrigen = rows('SELECT r.*, p.descripcion FROM retenciones r JOIN prendas p ON p.id=r.prenda_id WHERE r.guia_origen_id=?', [$id]);
$factura = row('SELECT f.* FROM factura_guias fg JOIN facturas f ON f.id=fg.factura_id WHERE fg.guia_id=?', [$id]);
?>
<div class="actions" style="margin:0 0 6px"><a href="<?= url('guias') ?>">← Guías</a></div>
<h1><?= h(nro_guia($g['serie'], $g['numero'])) ?> <?= badge($g['estado']) ?>
  <?php if ($g['numero']): ?><?= badge($g['sunat_estado']) ?><?php endif; ?></h1>
<p class="lead"><b><?= h($g['razon_social']) ?></b> · <?= h(MODALIDADES[$g['modalidad']]) ?> · Sede <?= h($g['zona'] ?: $g['sede_nombre']) ?><?= $g['area_nombre'] ? ' · Área ' . h($g['area_nombre']) : '' ?>
  · <?= h($g['direccion_llegada']) ?><?php if (can('maestros') && !$g['direccion_cliente']): ?> <a href="<?= url('maestros', ['t' => 'sedes', 'id' => $g['sede_id']]) ?>">Corregir dirección</a><?php endif; ?></p>

<div class="sum card">
  <div>Prendas<br><b id="tot-prendas"><?= n2(array_sum(array_column($items, 'cantidad'))) ?></b></div>
  <div>Peso calculado kg<br><b id="tot-kg"><?= n2($kgCalc) ?></b></div>
  <div>Peso bruto (balanza) kg<br><b><?= $g['peso_bruto_kg'] !== null ? n2($g['peso_bruto_kg']) : '<span class="warn">falta</span>' ?></b></div>
  <div>Diferencia<br><b><?= alerta_peso($dif) ?></b></div>
  <?php if ($factura): ?><div>Factura<br><b><?= can('facturas') ? '<a href="' . url('factura', ['id' => $factura['id']]) . '">' . h(nro_factura($factura['serie'], $factura['numero'])) . '</a>' : h(nro_factura($factura['serie'], $factura['numero'])) ?></b></div>
  <?php elseif (in_array($g['estado'], ['emitida', 'entregada'], true)):
    $cf = row('SELECT corte, factura_por_sede FROM clientes WHERE id=?', [$g['cliente_id']]); ?>
  <div>Facturación<br><b><span class="warn">Pendiente</span><?php if (can('factura_nueva')): ?>
    · <a href="<?= h(url_facturar((int)$g['cliente_id'], (string)$cf['corte'], $cf['factura_por_sede'] ? (int)$g['sede_id'] : null, $g['modalidad'], $g['fecha_traslado'] ?: $g['fecha_emision'])) ?>">Facturar periodo →</a><?php endif; ?></b></div>
  <?php endif; ?>
</div>

<?php if ($editable): ?>
<?php
  $prendas = rows('SELECT p.* FROM prendas p JOIN cliente_prendas cp ON cp.prenda_id=p.id AND cp.cliente_id=? WHERE p.activo=1
                   UNION SELECT p.* FROM prendas p JOIN guia_items gi ON gi.prenda_id=p.id AND gi.guia_id=? ORDER BY descripcion', [$g['cliente_id'], $id]);
  $otras = array_column(rows('SELECT id, CONCAT(codigo," · ",descripcion) d FROM prendas WHERE activo=1 AND id NOT IN (SELECT prenda_id FROM cliente_prendas WHERE cliente_id=?) ORDER BY descripcion', [$g['cliente_id']]), 'd', 'id');
  $servicios = rows('SELECT s.*, cs.precio FROM servicios s LEFT JOIN cliente_servicios cs ON cs.servicio_id=s.id AND cs.cliente_id=? WHERE s.activo=1 ORDER BY cs.precio IS NULL, s.descripcion', [$g['cliente_id']]);
  $extraBy = array_column($extras, 'cantidad', 'servicio_id');
  $areas = areas_cliente((int)$g['cliente_id']);
  if ($g['area_id'] && !isset($areas[$g['area_id']])) { $areas[$g['area_id']] = $g['area_nombre'] . ' (inactiva)'; }
  $grupos = array_column(rows('SELECT id, nombre FROM grupos_factura ORDER BY nombre'), 'nombre', 'id');
  $faltaPeso = (float)$g['peso_bruto_kg'] <= 0 && $g['modalidad'] !== 'recojo';   // en recojo se emite con el peso aproximado
  $usuarios = array_column(rows("SELECT id, nombre FROM usuarios WHERE activo=1 AND rol IN ('planta','admin','facturacion') ORDER BY nombre"), 'nombre', 'id');
  $disp = rows('SELECT p.*, s.nombre sede, p.peso_kg - COALESCE((SELECT SUM(kg) FROM guia_pesajes WHERE pesaje_id=p.id),0) saldo
                FROM pesajes p LEFT JOIN sedes s ON s.id=p.sede_id
                WHERE p.cliente_id=? AND (p.sede_id=? OR p.sede_id IS NULL) AND p.estado="activo" AND p.peso_kg IS NOT NULL AND p.fecha >= CURDATE() - INTERVAL 10 DAY
                HAVING saldo > 0 ORDER BY p.fecha DESC', [$g['cliente_id'], $g['sede_id']]);
  $pend = rows("SELECT r.*, p.descripcion FROM retenciones r JOIN prendas p ON p.id=r.prenda_id
                WHERE r.cliente_id=? AND r.sede_id=? AND r.estado='pendiente' AND (r.guia_origen_id IS NULL OR r.guia_origen_id<>?)", [$g['cliente_id'], $g['sede_id'], $id]);
?>
<?php if ($g['estado'] === 'lista'): ?>
  <div class="flash warn">Esta guía está marcada como lista. Si la modifica, vuelva a marcarla como lista.</div>
<?php endif; ?>
<?php
  // Guías anuladas del mismo cliente y sede (últimos 30 días) con prendas: se pueden retomar
  $anuladas = $items ? [] : rows("SELECT a.id, a.serie, a.numero, a.creado_en, (SELECT SUM(cantidad) FROM guia_items WHERE guia_id=a.id) prendas
                    FROM guias a WHERE a.estado='anulada' AND a.cliente_id=? AND a.sede_id=? AND a.modalidad=? AND a.creado_en >= NOW() - INTERVAL 30 DAY
                    HAVING prendas > 0 ORDER BY a.id DESC LIMIT 3", [$g['cliente_id'], $g['sede_id'], $g['modalidad']]);
  foreach ($anuladas as $a): ?>
  <form method="post" class="flash warn" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap"><?= csrf_field() ?>
    <input type="hidden" name="accion" value="recuperar"><input type="hidden" name="de" value="<?= $a['id'] ?>">
    <span>Hay una guía anulada de esta sede: <b><?= h($a['numero'] ? nro_guia($a['serie'], $a['numero']) : 'borrador n.º ' . $a['id']) ?></b> del <?= fdate(substr($a['creado_en'], 0, 10)) ?> con <?= n2($a['prendas']) ?> prendas.</span>
    <button class="btn sm">Cargar lo avanzado en esta guía</button></form>
<?php endforeach; ?>
<?php if ($faltaPeso): ?>
  <div class="flash warn">Falta el peso. Puede guardar el avance, pero la guía no se marca lista ni se emite sin peso: asigne un pesaje de balanza o digite el peso bruto.</div>
<?php endif; ?>

<form method="post">
<?= csrf_field() ?>
<div class="grid g2">
  <div class="card">
    <h2 style="margin-top:0">Prendas</h2>
    <input class="find" data-filter="#tp" placeholder="Buscar prenda o código…" style="margin-bottom:8px">
    <table class="t" id="tp">
      <thead><tr><th>Código</th><th>Descripción</th><th class="r">Peso prom.</th><th class="r">Cantidad</th><th class="r">Kg aprox.</th></tr></thead>
      <tbody>
      <?php foreach ($prendas as $p): ?>
        <tr><td class="muted"><?= h($p['codigo']) ?></td><td><?= h($p['descripcion']) ?></td><td class="r muted"><?= n2($p['peso_promedio_kg']) ?></td>
          <td class="r"><input class="qty" name="qty[<?= $p['id'] ?>]" inputmode="numeric" data-peso="<?= h($p['peso_promedio_kg']) ?>"
            value="<?= isset($qtyBy[$p['id']]) ? h(rtrim(rtrim($qtyBy[$p['id']], '0'), '.')) : '' ?>"></td><td class="r kg-fila">—</td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p class="muted" style="margin:6px 0 0">Peso aproximado = cantidad × peso promedio de la prenda. El total va arriba en «Peso calculado kg».</p>
    <div class="grid g2" style="margin-top:10px">
      <div><label>Otra prenda (no habitual del cliente)</label><select name="nueva_prenda_id"><?= opciones($otras, null, '—') ?></select></div>
      <div><label>Cantidad</label><input name="nueva_qty" inputmode="numeric"></div>
    </div>
  </div>

  <div>
    <div class="card">
      <h2 style="margin-top:0">Datos de la guía</h2>
      <div class="grid g2">
        <div><label>Sede</label><input name="zona" value="<?= h($g['zona']) ?>" required></div>
        <?php if ($areas): ?>
        <div><label>Área</label><select name="area_id" required><?= opciones($areas, $g['area_id'], 'Elegir…') ?></select></div>
        <?php else: ?>
        <div><label>Área</label><input name="columna" value="<?= h($g['columna']) ?>"></div>
        <?php endif; ?>
        <div><label>Modalidad</label><select name="modalidad"><?= opciones(MODALIDADES, $g['modalidad']) ?></select></div>
        <div><label>Total bultos</label><input name="total_bultos" type="number" min="0" value="<?= h($g['total_bultos']) ?>"></div>
        <div><label>Peso bruto kg <?= $asignados ? '(de pesajes)' : '(manual)' ?></label>
          <input name="peso_bruto_kg" inputmode="decimal" value="<?= h($g['peso_bruto_kg']) ?>" <?= $asignados ? 'readonly' : '' ?>></div>
      </div>
      <div style="margin-top:10px"><label>Observaciones</label><textarea name="observaciones" rows="6" class="obs-grande" placeholder="Se imprimen en la guía. Puede escribir varias líneas."><?= h($g['observaciones']) ?></textarea></div>
      <?php if ($t = texto_retenidas($id)): ?><p class="muted" style="white-space:pre-line">Se imprimirá además:<br><?= h($t) ?></p><?php endif; ?>
    </div>

    <div class="card">
      <h2 style="margin-top:0">Servicios extra</h2>
      <table class="t">
        <?php foreach ($servicios as $s): ?>
        <tr><td><?= h($s['descripcion']) ?> <?= $s['precio'] === null ? '<span class="muted">(sin precio para este cliente)</span>' : '' ?></td>
          <td class="r"><input class="qty" name="extra[<?= $s['id'] ?>]" inputmode="numeric" value="<?= isset($extraBy[$s['id']]) ? h(rtrim(rtrim($extraBy[$s['id']], '0'), '.')) : '' ?>"></td></tr>
        <?php endforeach; ?>
      </table>
    </div>

    <div class="card">
      <h2 style="margin-top:0">Quiénes armaron</h2>
      <?php foreach ($usuarios as $uid => $nom): ?>
        <label style="display:inline-flex;gap:6px;margin:0 14px 6px 0;font-weight:400;color:var(--ink)">
          <input type="checkbox" name="armadores[]" value="<?= $uid ?>" <?= in_array($uid, $armIds, true) ? 'checked' : '' ?>> <?= h($nom) ?></label>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<div class="actions">
  <button class="btn" name="accion" value="guardar">Guardar avance</button>
  <button class="btn ok" name="accion" value="lista">Guardar y marcar lista</button>
</div>
</form>

<div class="grid g2" style="margin-top:16px">
  <div class="card">
    <h2 style="margin-top:0">Peso de balanza</h2>
    <?php if ($asignados): ?>
    <table class="t"><tr><th>Fecha</th><th>Guía de recojo</th><th class="r">kg asignados</th><th></th></tr>
      <?php foreach ($asignados as $a): ?>
      <tr><td><?= fdate($a['fecha']) ?></td><td><?= h(nro_recojo($a)) ?></td><td class="r"><?= n2($a['kg']) ?> <span class="muted">de <?= n2($a['peso_kg']) ?></span></td>
        <td class="r"><form method="post"><?= csrf_field() ?><input type="hidden" name="pesaje_id" value="<?= $a['pesaje_id'] ?>">
          <button class="btn sm ghost" name="accion" value="quitar_pesaje">Quitar</button></form></td></tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
    <h3>Pesajes disponibles del cliente</h3>
    <?php if (!$disp): ?><p class="muted">No hay pesajes con saldo para esta sede en los últimos 10 días. Puede digitar el peso bruto a mano.</p><?php endif; ?>
    <?php foreach ($disp as $d): ?>
      <form method="post" class="grid g3" style="align-items:end;margin-bottom:8px"><?= csrf_field() ?>
        <input type="hidden" name="pesaje_id" value="<?= $d['id'] ?>">
        <div><b><?= h(nro_recojo($d)) ?></b> · <?= fdate($d['fecha']) ?> · <?= h($d['sede'] ?? 'Varias sedes') ?><br><span class="muted">saldo <?= n2($d['saldo']) ?> kg de <?= n2($d['peso_kg']) ?></span></div>
        <div><input name="kg" value="<?= h($d['saldo']) ?>" inputmode="decimal"></div>
        <div><button class="btn sm" name="accion" value="asignar_pesaje">Asignar</button>
          <?php if (!$d['sede_id']): ?><button class="btn sm ghost" name="accion" value="repartir_pesaje" title="Reparte el saldo entre todas las guías abiertas del cliente según su peso calculado">Repartir</button><?php endif; ?></div>
      </form>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Retenidas</h2>
    <?php if ($pend): ?>
      <h3>Pendientes de esta sede (de guías anteriores)</h3>
      <form method="post"><?= csrf_field() ?>
        <?php foreach ($pend as $r): ?>
          <label style="font-weight:400;color:var(--ink)"><input type="checkbox" name="ret[]" value="<?= $r['id'] ?>"> <?= n2($r['cantidad']) ?> <?= h($r['descripcion']) ?> · <?= h($r['motivo']) ?> · desde <?= fdate($r['creado_en']) ?></label>
        <?php endforeach; ?>
        <button class="btn sm" name="accion" value="liberar">Incluir en esta guía</button>
      </form>
    <?php endif; ?>
    <h3>Prendas que se quedan en planta</h3>
    <?php foreach ($retOrigen as $r): ?>
      <form method="post" style="margin-bottom:4px"><?= csrf_field() ?><input type="hidden" name="rid" value="<?= $r['id'] ?>">
        <?= n2($r['cantidad']) ?> <?= h($r['descripcion']) ?> · <?= h($r['motivo']) ?> <?= badge($r['estado']) ?>
        <?php if ($r['estado'] === 'pendiente'): ?><button class="btn sm ghost" name="accion" value="eliminar_retencion">Quitar</button><?php endif; ?>
      </form>
    <?php endforeach; ?>
    <form method="post" class="grid g3" style="align-items:end"><?= csrf_field() ?>
      <div><label>Prenda</label><select name="prenda_id"><?= opciones(array_column($prendas, 'descripcion', 'id'), null, 'Elegir…') ?></select></div>
      <div><label>Cantidad</label><input name="cantidad" inputmode="numeric"></div>
      <div><label>Motivo</label><select name="motivo"><?= opciones(['COSTURA' => 'Costura', 'CEPILLO' => 'Cepillo', 'DESMANCHE' => 'Desmanche', 'CEPILLO Y COSTURA' => 'Cepillo y costura'], null) ?></select></div>
      <div><button class="btn sm" name="accion" value="retener">Registrar retenida</button></div>
    </form>
  </div>
</div>

<div class="grid g2" style="margin-top:16px">
  <div class="card">
    <h2 style="margin-top:0">Prenda nueva</h2>
    <p class="muted">Si llega una prenda que no está en el catálogo, créela aquí: queda registrada para el cliente y se carga en esta guía.</p>
    <form method="post" class="grid g3" style="align-items:end"><?= csrf_field() ?>
      <div style="grid-column:span 2"><label>Descripción</label><input name="np_descripcion" required placeholder="Ej.: CHAQUETA AZUL"></div>
      <div><label>Código (vacío = automático)</label><input name="np_codigo"></div>
      <div><label>Bloque de facturación</label><select name="np_grupo_id"><?= opciones($grupos, null, 'Nuevo bloque →') ?></select></div>
      <div><label>…o nuevo bloque</label><input name="np_grupo_nuevo" placeholder="Ej.: CHAQUETA"></div>
      <div><label>Peso promedio kg</label><input name="np_peso" inputmode="decimal" placeholder="0.30"></div>
      <div><label>Cantidad en esta guía</label><input name="np_qty" inputmode="numeric"></div>
      <div><button class="btn sm" name="accion" value="nueva_prenda">Crear y agregar</button></div>
    </form>
  </div>
  <?php if (can('emitir')): ?>
  <div class="card">
    <h2 style="margin-top:0">Anular</h2>
    <p class="muted">Use esto si la guía ya no va a salir. El número no se reutiliza (en borrador todavía no tiene número).</p>
    <form method="post" class="grid"><?= csrf_field() ?>
      <div><label>Motivo</label><input name="motivo" required></div>
      <div><button class="btn danger sm" name="accion" value="anular" data-confirm="¿Anular esta guía?">Anular guía</button></div>
    </form>
  </div>
  <?php endif; ?>
</div>

<?php else: // ======== solo lectura ======== ?>
<div class="actions" style="margin-bottom:14px">
  <?php if ($g['numero']): ?><a class="btn" target="_blank" href="<?= url('imprimir_guia', ['ids' => [$id]]) ?>">Imprimir guía</a><?php endif; ?>
  <?php if ($g['estado'] === 'lista' && can('guia_editar')): ?>
    <form method="post"><?= csrf_field() ?><button class="btn ghost" name="accion" value="reabrir">Volver a borrador</button></form>
  <?php endif; ?>
</div>
<div class="grid g2">
  <div class="card">
    <h2 style="margin-top:0">Detalle</h2>
    <table class="t"><tr><th>Código</th><th>Descripción</th><th class="r">Cantidad</th></tr>
      <?php foreach ($items as $i): ?><tr><td class="muted"><?= h($i['codigo']) ?></td><td><?= h($i['descripcion']) ?></td><td class="r"><?= n2($i['cantidad']) ?></td></tr><?php endforeach; ?>
      <?php foreach ($extras as $e): ?><tr><td class="muted"><?= h($e['codigo']) ?></td><td><?= h($e['descripcion']) ?></td><td class="r"><?= n2($e['cantidad']) ?></td></tr><?php endforeach; ?>
    </table>
    <p class="muted" style="white-space:pre-line"><?= h(trim($g['observaciones'] . "\n" . texto_retenidas($id))) ?></p>
  </div>
  <div>
    <div class="card">
      <h2 style="margin-top:0">Traslado</h2>
      <p>Emitida <?= fdate($g['fecha_emision']) ?> <?= h(substr((string)$g['hora_emision'], 0, 5)) ?> · Traslado <?= fdate($g['fecha_traslado']) ?><br>
        Chofer: <?= h($g['ch_nombres'] . ' ' . $g['ch_apellidos']) ?> · Placa <?= h($g['placa']) ?><br>
        Bultos: <?= h($g['total_bultos']) ?> · Peso: <?= n2($g['peso_bruto_kg']) ?> kg · Sede: <?= h($g['zona']) ?> · Área: <?= h($g['area_nombre'] ?: $g['columna']) ?></p>
      <?php if (can('emitir') && $g['numero'] && $g['estado'] !== 'anulada'): ?>
      <form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="accion" value="sunat">
        <label style="margin:0">SUNAT</label>
        <select name="sunat_estado" style="width:auto"><?= opciones(['por_enviar' => 'Por enviar', 'aceptada' => 'Aceptada'], $g['sunat_estado']) ?></select>
        <button class="btn sm ghost">Actualizar</button></form>
      <?php endif; ?>
    </div>
    <?php if (in_array($g['estado'], ['emitida', 'entregada'], true)): ?>
    <div class="card">
      <h2 style="margin-top:0">Conformidad del cliente</h2>
      <?php if ($g['estado'] === 'entregada'): ?>
        <p class="okc">Recibido conforme el <?= fdate($g['conforme_fecha']) ?> por <?= h($g['conforme_nombre']) ?> (DNI <?= h($g['conforme_dni']) ?>).</p>
        <?php if ($g['conforme_archivo']): ?><p><a target="_blank" href="<?= h($g['conforme_archivo']) ?>">Ver guía firmada</a></p><?php endif; ?>
      <?php elseif (can('conformidad')): ?>
        <form method="post" enctype="multipart/form-data" class="grid g2"><?= csrf_field() ?>
          <div><label>Fecha recibido</label><input type="date" name="conforme_fecha" value="<?= h($g['fecha_traslado']) ?>"></div>
          <div><label>Nombre</label><input name="conforme_nombre"></div>
          <div><label>DNI</label><input name="conforme_dni"></div>
          <div><label>Guía firmada (PDF/foto)</label><input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png"></div>
          <div><button class="btn ok" name="accion" value="conformidad">Registrar conformidad</button></div>
        </form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if (can('emitir') && in_array($g['estado'], ['emitida', 'entregada', 'lista'], true) && !$factura): ?>
    <div class="card">
      <h2 style="margin-top:0">Anular</h2>
      <form method="post" class="grid"><?= csrf_field() ?>
        <div><label>Motivo</label><input name="motivo" required></div>
        <div><button class="btn danger sm" name="accion" value="anular" data-confirm="¿Anular esta guía? El número no se reutiliza.">Anular guía</button></div>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
