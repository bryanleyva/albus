<?php
require_can('retenidas');
$title = 'Retenidas';
$estado = get('estado', 'pendiente') === 'liberada' ? 'liberada' : 'pendiente';
$lista = rows('SELECT r.*, c.razon_social, s.nombre sede, p.descripcion, p.codigo, DATEDIFF(CURDATE(), DATE(r.creado_en)) dias,
               go.serie os, go.numero onum, gs.serie ss, gs.numero snum, gs.id sid
               FROM retenciones r JOIN clientes c ON c.id=r.cliente_id JOIN sedes s ON s.id=r.sede_id JOIN prendas p ON p.id=r.prenda_id
               LEFT JOIN guias go ON go.id=r.guia_origen_id LEFT JOIN guias gs ON gs.id=r.guia_salida_id
               WHERE r.estado=? ORDER BY r.creado_en ' . ($estado === 'pendiente' ? 'ASC' : 'DESC') . ' LIMIT 300', [$estado]);
?>
<h1>Prendas retenidas</h1>
<p class="lead">Prendas que se quedaron en costura, cepillo o desmanche. Se cobran en la guía con la que salen: al armar la siguiente guía de esa sede aparecen para incluirlas.</p>
<div class="tabs">
  <a class="<?= $estado === 'pendiente' ? 'on' : '' ?>" href="<?= url('retenidas') ?>">Pendientes</a>
  <a class="<?= $estado === 'liberada' ? 'on' : '' ?>" href="<?= url('retenidas', ['estado' => 'liberada']) ?>">Ya salieron</a>
</div>
<table class="t">
  <tr><th>Cliente</th><th>Sede</th><th>Prenda</th><th class="r">Cant.</th><th>Motivo</th><th>Guía de origen</th>
    <?= $estado === 'pendiente' ? '<th class="r">Días en planta</th>' : '<th>Salió en</th>' ?></tr>
  <?php foreach ($lista as $r): ?>
  <tr><td><?= h($r['razon_social']) ?></td><td><?= h($r['sede']) ?></td><td><?= h($r['codigo'] . ' ' . $r['descripcion']) ?></td>
    <td class="r"><?= n2($r['cantidad']) ?></td><td><?= h($r['motivo']) ?></td>
    <td><?= $r['guia_origen_id'] ? '<a href="' . url('guia', ['id' => $r['guia_origen_id']]) . '">' . h(nro_guia($r['os'], $r['onum'])) . '</a>' : '' ?></td>
    <?php if ($estado === 'pendiente'): ?><td class="r <?= $r['dias'] > 3 ? 'warn' : '' ?>"><?= (int)$r['dias'] ?></td>
    <?php else: ?><td><a href="<?= url('guia', ['id' => $r['sid']]) ?>"><?= h(nro_guia($r['ss'], $r['snum'])) ?></a></td><?php endif; ?>
  </tr>
  <?php endforeach; if (!$lista): ?><tr><td colspan="7" class="muted">Nada por aquí.</td></tr><?php endif; ?>
</table>
