<?php
require_can('facturas');
$title = 'Facturas';

$vista = get('vista', 'vigentes');
$cli = (int)get('cliente_id', 0);
$desde = get('desde') ?: date('Y-m-01', strtotime('-2 months'));
$hasta = get('hasta') ?: date('Y-m-d');

$p = [$desde, $hasta]; $w = '';
if ($vista === 'vigentes') { $w .= " AND f.estado='emitida'"; }
elseif ($vista === 'sunat') { $w .= " AND f.estado='emitida' AND f.sunat_estado<>'aceptada'"; }
elseif ($vista === 'anuladas') { $w .= " AND f.estado='anulada'"; }
if ($cli) { $w .= ' AND f.cliente_id=?'; $p[] = $cli; }
$lista = rows("SELECT f.*, c.razon_social, COALESCE(NULLIF(s.zona,''), s.nombre) sede,
                 (SELECT COUNT(*) FROM factura_guias WHERE factura_id=f.id) nguias
               FROM facturas f JOIN clientes c ON c.id=f.cliente_id LEFT JOIN sedes s ON s.id=f.sede_id
               WHERE f.fecha_emision BETWEEN ? AND ? $w ORDER BY f.numero DESC", $p);
$vig = array_filter($lista, fn($f) => $f['estado'] === 'emitida');

// Lo que falta facturar (puente con Guías)
$pend = pendientes_facturar($cli ?: null);
$nPend = array_sum(array_column($pend, 'n'));
$porEnviar = (int)val("SELECT COUNT(*) FROM facturas WHERE estado='emitida' AND sunat_estado<>'aceptada'");

// CSV
if (get('csv')) {
    $bare = true;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="facturas_' . $vista . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['factura', 'fecha', 'cliente', 'local', 'periodo', 'guias', 'gravadas', 'igv', 'total', 'detraccion', 'neto', 'vence', 'estado', 'sunat'], ';');
    foreach ($lista as $f) {
        fputcsv($out, [nro_factura($f['serie'], $f['numero']), $f['fecha_emision'], $f['razon_social'], $f['sede'], $f['observaciones'], $f['nguias'],
            $f['op_gravadas'], $f['igv'], $f['total'], $f['detraccion_monto'], $f['neto_pagar'], $f['fecha_vencimiento'], $f['estado'], $f['sunat_estado']], ';');
    }
    return;
}

$tabs = ['vigentes' => 'Vigentes', 'sunat' => 'Por enviar a SUNAT' . ($porEnviar ? " ($porEnviar)" : ''), 'anuladas' => 'Anuladas', 'todas' => 'Todas'];
$qs = array_filter(['vista' => $vista, 'cliente_id' => $cli, 'desde' => get('desde'), 'hasta' => get('hasta')]);
?>
<h1>Facturas</h1>
<p class="lead">Cada factura agrupa las guías de un cliente en su periodo de corte. Si una factura se anula, sus guías vuelven a quedar por facturar.</p>

<div class="tabs">
  <?php foreach ($tabs as $k => $v): ?><a class="<?= $vista === $k ? 'on' : '' ?>" href="<?= url('facturas', ['vista' => $k] + array_filter(['cliente_id' => $cli])) ?>"><?= h($v) ?></a><?php endforeach; ?>
  <?php if (can('guias')): ?><a class="btn ghost" style="margin-left:auto" href="<?= url('guias', ['vista' => 'por_facturar']) ?>">Guías por facturar (<?= $nPend ?>)</a><?php endif; ?>
  <?php if (can('factura_nueva')): ?><a class="btn naranja" <?= can('guias') ? '' : 'style="margin-left:auto"' ?> href="<?= url('factura_nueva') ?>">+ Nueva factura</a><?php endif; ?>
</div>

<?php if ($pend && can('factura_nueva')): ?><?= tarjeta_por_facturar($pend) ?><?php endif; ?>

<form class="filters card" method="get"><input type="hidden" name="p" value="facturas"><input type="hidden" name="vista" value="<?= h($vista) ?>">
  <div><label>Cliente</label><select name="cliente_id"><?= opciones(lista_clientes(), $cli, 'Todos') ?></select></div>
  <div><label>Emitidas desde</label><input type="date" name="desde" value="<?= h($desde) ?>"></div>
  <div><label>Hasta</label><input type="date" name="hasta" value="<?= h($hasta) ?>"></div>
  <div style="align-self:end"><button class="btn">Consultar</button>
    <a class="btn ghost" href="<?= url('facturas', $qs + ['csv' => 1]) ?>">CSV</a></div>
  <div class="find"><label>Buscar en la tabla</label><input data-filter="#tf" placeholder="número, cliente, periodo…"></div>
</form>

<div class="sum card">
  <div>Facturas<br><b><?= count($lista) ?></b></div>
  <div>Guías facturadas<br><b><?= array_sum(array_column($vig, 'nguias')) ?></b></div>
  <div>Total vigente S/<br><b><?= n2(array_sum(array_column($vig, 'total'))) ?></b></div>
  <div>Detracción S/<br><b><?= n2(array_sum(array_column($vig, 'detraccion_monto'))) ?></b></div>
  <div>Neto a cobrar S/<br><b><?= n2(array_sum(array_column($vig, 'neto_pagar'))) ?></b></div>
  <div>Por enviar a SUNAT<br><b class="<?= $porEnviar ? 'warn' : '' ?>"><?= $porEnviar ?></b></div>
</div>

<table class="t" id="tf">
  <thead><tr><th>Número</th><th>Emisión</th><th>Cliente</th><th>Sede</th><th>Periodo</th><th class="r">Guías</th><th class="r">Total S/</th><th class="r">Detracción</th><th class="r">Neto S/</th><th>Vence</th><th>SUNAT</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $f): $anul = $f['estado'] === 'anulada';
        $vencida = !$anul && $f['fecha_vencimiento'] && $f['fecha_vencimiento'] < date('Y-m-d'); ?>
  <tr class="<?= $anul ? 'row-anulada' : '' ?>">
    <td><a href="<?= url('factura', ['id' => $f['id']]) ?>"><b><?= h(nro_factura($f['serie'], $f['numero'])) ?></b></a></td>
    <td><?= fdate($f['fecha_emision']) ?></td><td><?= h($f['razon_social']) ?></td><td><?= h($f['sede'] ?: 'Todas') ?></td>
    <td class="muted"><?= h($f['observaciones']) ?></td><td class="r"><a href="<?= url('factura', ['id' => $f['id']]) ?>#guias"><?= $f['nguias'] ?></a></td>
    <td class="r"><?= n2($f['total']) ?></td><td class="r"><?= n2($f['detraccion_monto']) ?></td><td class="r"><b><?= n2($f['neto_pagar']) ?></b></td>
    <td class="<?= $vencida ? 'warn' : '' ?>"><?= fdate($f['fecha_vencimiento']) ?></td><td><?= $anul ? badge('anulada') : badge($f['sunat_estado']) ?></td>
    <td class="r" style="white-space:nowrap"><a class="btn sm ghost" href="<?= url('factura', ['id' => $f['id']]) ?>">Ver</a>
      <a class="btn sm ghost" target="_blank" href="<?= url('imprimir_factura', ['id' => $f['id']]) ?>">Imprimir</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
  <?php if ($lista): ?>
  <tfoot><tr><th colspan="6">Total vigente (<?= count($vig) ?>)</th><th class="r"><?= n2(array_sum(array_column($vig, 'total'))) ?></th>
    <th class="r"><?= n2(array_sum(array_column($vig, 'detraccion_monto'))) ?></th><th class="r"><?= n2(array_sum(array_column($vig, 'neto_pagar'))) ?></th><th colspan="3"></th></tr></tfoot>
  <?php endif; ?>
</table>
<?php if (!$lista): ?><p class="muted">No hay facturas con estos filtros.</p><?php endif; ?>
