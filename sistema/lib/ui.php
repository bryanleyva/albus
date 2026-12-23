<?php
// Pequeños ayudantes de interfaz
function opciones(array $items, $sel = null, string $vacio = ''): string
{
    $o = $vacio !== '' ? '<option value="">' . h($vacio) . '</option>' : '';
    foreach ($items as $k => $v) {
        $o .= '<option value="' . h($k) . '"' . ((string)$k === (string)$sel ? ' selected' : '') . '>' . h($v) . '</option>';
    }
    return $o;
}

function lista_clientes(): array
{
    return array_column(rows('SELECT id, razon_social FROM clientes WHERE activo=1 ORDER BY razon_social'), 'razon_social', 'id');
}

function lista_sedes(?int $cliente_id = null): array
{
    $r = $cliente_id
        ? rows('SELECT s.id, s.nombre, c.razon_social FROM sedes s JOIN clientes c ON c.id=s.cliente_id WHERE s.activo=1 AND s.cliente_id=? ORDER BY s.nombre', [$cliente_id])
        : rows('SELECT s.id, s.nombre, c.razon_social FROM sedes s JOIN clientes c ON c.id=s.cliente_id WHERE s.activo=1 ORDER BY c.razon_social, s.nombre');
    $o = [];
    foreach ($r as $x) { $o[$x['id']] = $x['razon_social'] . ' · ' . $x['nombre']; }
    return $o;
}

/** Sedes en JSON para filtrar el select de sede según el cliente */
function sedes_json(): string
{
    $r = rows('SELECT id, cliente_id, nombre FROM sedes WHERE activo=1 ORDER BY nombre');
    return h(json_encode($r, JSON_UNESCAPED_UNICODE));
}

function badge(string $estado): string
{
    $txt = ESTADOS_GUIA[$estado] ?? ucfirst(str_replace('_', ' ', $estado));
    return '<span class="badge b-' . h($estado) . '">' . h($txt) . '</span>';
}

function alerta_peso(?float $dif): string
{
    if ($dif === null) { return '<span class="muted">—</span>'; }
    $cls = abs($dif) > cfg('alerta_peso_pct') ? 'warn' : 'okc';
    return '<span class="' . $cls . '">' . ($dif > 0 ? '+' : '') . $dif . ' %</span>';
}

/** Íconos de línea (trazo = color del texto). Uso: icono('guias') */
function icono(string $n, string $cls = 'ico'): string
{
    static $p = [
        'inicio'        => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'pesajes'       => '<path d="M5 20h14l-1.6-10.2a2 2 0 0 0-2-1.8H8.6a2 2 0 0 0-2 1.8z"/><path d="M9 8a3 3 0 1 1 6 0"/>',
        'guias'         => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6M9 9h2"/>',
        'emitir'        => '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/>',
        'retenidas'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'facturas'      => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'factura_nueva' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M12 11v6M9 14h6"/>',
        'reportes'      => '<path d="M3 21h18"/><path d="M6 17v-4M10 17V9M14 17v-6M18 17V6"/><path d="M5 10l5-5 4 3 6-5"/>',
        'maestros'      => '<ellipse cx="12" cy="5.5" rx="7.5" ry="2.5"/><path d="M4.5 5.5v6c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5v-6"/><path d="M4.5 11.5v6c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5v-6"/>',
        'asistencia'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"/>',
        'personal'      => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18.5 20a6.5 6.5 0 0 0-3-5.5"/>',
        'kiosko'        => '<path d="M12 11v3a6 6 0 0 1-1.5 4M8.5 8.5A4.5 4.5 0 0 1 16.5 11v2M7 12a5 5 0 0 0 .3 1.8M16.5 16.5a9 9 0 0 1-1 3M4 8a9 9 0 0 1 15.5-2.5M3 13v-1.5M20 11.5a9 9 0 0 1-.4 3"/>',
        'camion'        => '<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8z"/><circle cx="6.5" cy="17.5" r="2"/><circle cx="17.5" cy="17.5" r="2"/>',
        'portapapeles'  => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.5h6V4M9 13l2 2 4-4"/>',
        'pantallas'     => '<rect x="3" y="5" width="14" height="11" rx="2"/><path d="M7 19h10a2 2 0 0 0 2-2V9"/><rect x="7" y="10" width="6" height="3" rx="1"/>',
        'sunat'         => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/><path d="M14 3v5h5v3"/><path d="M14 18l2 2 4-4"/>',
        'flecha'        => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'abajo'         => '<path d="M6 9l6 6 6-6"/>',
        'salir'         => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3"/>',
    ];
    return '<svg class="' . h($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

/** Tarjeta "Listo para facturar": grupos de pendientes_facturar() con su botón Facturar */
function tarjeta_por_facturar(array $grupos, string $titulo = 'Guías listas para facturar', bool $enlaceGuias = true): string
{
    $o = '<div class="card por-facturar"><div class="pf-cab"><h2>' . h($titulo) . '</h2>';
    $total = array_sum(array_column($grupos, 'n'));
    $o .= '<span class="muted">' . $total . ' guía' . ($total === 1 ? '' : 's') . ' sin factura</span>';
    if ($enlaceGuias && can('guias')) { $o .= '<a class="pf-ver" href="' . url('guias', ['vista' => 'por_facturar']) . '">Ver en Guías →</a>'; }
    $o .= '</div>';
    if (!$grupos) { return $o . '<p class="muted" style="margin:0">Todas las guías emitidas ya están facturadas.</p></div>'; }
    $o .= '<table class="t"><tr><th>Cliente</th><th>Sede</th><th>Corte</th><th>Periodo a facturar</th><th class="r">Guías</th><th class="r">Con conformidad</th><th>Desde</th><th></th></tr>';
    foreach ($grupos as $r) {
        $sinConf = (int)$r['n'] - (int)$r['conformes'];
        $o .= '<tr><td><b>' . h($r['razon_social']) . '</b></td><td>' . h($r['local'] ?: 'Todas') . '</td>'
            . '<td>' . h(['quincenal' => 'Quincenal', 'dia20' => 'Al día 20', 'mensual' => 'Mensual'][$r['corte']] ?? 'Mensual') . '</td><td>' . h($r['periodo']) . '</td>'
            . '<td class="r"><b>' . (int)$r['n'] . '</b></td>'
            . '<td class="r">' . (int)$r['conformes'] . ($sinConf ? ' <span class="warn" title="Sin conformidad">(' . $sinConf . ' sin)</span>' : '') . '</td>'
            . '<td>' . fdate($r['primera']) . '</td>'
            . '<td class="r">' . (can('factura_nueva') ? '<a class="btn sm naranja" href="' . h($r['url']) . '">Facturar</a>' : '') . '</td></tr>';
    }
    return $o . '</table></div>';
}
