<?php
// Núcleo: conexión, sesión, seguridad y utilidades
declare(strict_types=1);

$GLOBALS['CFG'] = require __DIR__ . '/../config.php';
date_default_timezone_set($GLOBALS['CFG']['timezone']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('ALBUSMVP');
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
}

function cfg(string $key)
{
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $key) as $k) { $v = $v[$k] ?? null; }
    return $v;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = cfg('db');
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'], $c['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec("SET time_zone = '-05:00'");
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

function h($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(array_merge(['p' => $page], $params));
}
function redirect(string $page, array $params = []): void
{
    header('Location: ' . url($page, $params));
    exit;
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        exit('Sesión vencida o formulario inválido. Vuelva atrás y recargue la página.');
    }
}

// ---------- Autenticación y roles ----------
const ROLES = [
    'admin' => 'Administrador',
    'recepcion' => 'Recepción',
    'planta' => 'Planta',
    'facturacion' => 'Facturación',
    'contabilidad' => 'Contabilidad',
];

// Qué rol entra a qué módulo
const PERMISOS = [
    'inicio' => ['admin', 'recepcion', 'planta', 'facturacion', 'contabilidad'],
    'pesajes' => ['admin', 'recepcion', 'planta', 'facturacion'],
    'guias' => ['admin', 'planta', 'facturacion', 'recepcion'],
    'guia_editar' => ['admin', 'planta', 'facturacion'],
    'emitir' => ['admin', 'planta', 'facturacion'],
    'conformidad' => ['admin', 'facturacion', 'recepcion'],
    'retenidas' => ['admin', 'planta', 'facturacion'],
    'facturas' => ['admin', 'facturacion', 'contabilidad'],
    'factura_nueva' => ['admin', 'facturacion'],
    'reportes' => ['admin', 'facturacion', 'contabilidad'],
    'maestros' => ['admin', 'facturacion'],
    'usuarios' => ['admin'],
    'asistencia' => ['admin', 'recepcion', 'contabilidad'],
    'kiosko' => ['admin', 'recepcion', 'planta'],
    'personal' => ['admin', 'recepcion'],
];

function user(): ?array { return $_SESSION['user'] ?? null; }
function uid(): int { return (int)(user()['id'] ?? 0); }
function can(string $mod): bool
{
    $u = user();
    return $u && in_array($u['rol'], PERMISOS[$mod] ?? ['admin'], true);
}
function require_can(string $mod): void
{
    if (!user()) { redirect('login'); }
    if (!can($mod)) { http_response_code(403); flash('No tiene permiso para esa sección.', 'err'); redirect('inicio'); }
}

function bitacora(string $accion, ?string $entidad = null, ?int $id = null, ?string $detalle = null): void
{
    q('INSERT INTO bitacora (usuario_id, accion, entidad, entidad_id, detalle) VALUES (?,?,?,?,?)',
        [uid() ?: null, $accion, $entidad, $id, $detalle ? mb_substr($detalle, 0, 255) : null]);
}

// ---------- Formatos ----------
function n2($v): string { return number_format((float)$v, 2, '.', ','); }
function fdate(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }
function nro_guia(?string $serie, $numero): string
{
    return $numero ? $serie . '-' . str_pad((string)$numero, 7, '0', STR_PAD_LEFT) : 'BORRADOR';
}
function nro_factura(string $serie, $numero): string { return $serie . '-' . str_pad((string)$numero, 8, '0', STR_PAD_LEFT); }

function post(string $k, $def = null) { return isset($_POST[$k]) ? (is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k]) : $def; }
function get(string $k, $def = null) { return isset($_GET[$k]) ? (is_string($_GET[$k]) ? trim($_GET[$k]) : $_GET[$k]) : $def; }
function num($v): float { return (float)str_replace(',', '', (string)$v); }

/** Siguiente correlativo con bloqueo. Debe llamarse dentro de una transacción. */
function siguiente_numero(string $tipo, string $serie): int
{
    $r = row('SELECT id, ultimo_numero FROM series WHERE tipo=? AND serie=? FOR UPDATE', [$tipo, $serie]);
    if (!$r) { throw new RuntimeException("No existe la serie $serie para $tipo"); }
    $n = (int)$r['ultimo_numero'] + 1;
    q('UPDATE series SET ultimo_numero=? WHERE id=?', [$n, $r['id']]);
    return $n;
}

// ---------- Importe en letras (SON: ...) ----------
function numero_letras(float $monto, string $moneda = 'SOLES'): string
{
    $entero = (int)floor(round($monto, 2));
    $cent = (int)round(($monto - $entero) * 100);
    $txt = $entero === 0 ? 'CERO' : _letras($entero);
    return trim($txt) . ' CON ' . str_pad((string)$cent, 2, '0', STR_PAD_LEFT) . '/100 ' . $moneda;
}
function _letras(int $n): string
{
    $u = ['', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ', 'ONCE', 'DOCE', 'TRECE',
        'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE', 'VEINTIUNO', 'VEINTIDOS',
        'VEINTITRES', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISEIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE'];
    $d = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $c = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS',
        'OCHOCIENTOS', 'NOVECIENTOS'];
    if ($n >= 1000000) {
        $m = intdiv($n, 1000000); $r = $n % 1000000;
        return ($m === 1 ? 'UN MILLON' : _letras($m) . ' MILLONES') . ($r ? ' ' . _letras($r) : '');
    }
    if ($n >= 1000) {
        $m = intdiv($n, 1000); $r = $n % 1000;
        $pre = $m === 1 ? 'MIL' : preg_replace('/UNO$/', 'UN', _letras($m)) . ' MIL';
        return $pre . ($r ? ' ' . _letras($r) : '');
    }
    if ($n === 100) { return 'CIEN'; }
    if ($n > 100) { return $c[intdiv($n, 100)] . ($n % 100 ? ' ' . _letras($n % 100) : ''); }
    if ($n < 30) { return $u[$n]; }
    return $d[intdiv($n, 10)] . ($n % 10 ? ' Y ' . $u[$n % 10] : '');
}
