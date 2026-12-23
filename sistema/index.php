<?php
declare(strict_types=1);
require __DIR__ . '/lib/core.php';
require __DIR__ . '/lib/negocio.php';
require __DIR__ . '/lib/ui.php';
require __DIR__ . '/lib/asistencia.php';

$page = (string)get('p', 'inicio');
if (!preg_match('/^[a-z_]+$/', $page) || !is_file(__DIR__ . "/pages/$page.php")) {
    http_response_code(404);
    $page = 'inicio';
}
if (!in_array($page, ['login', 'marcar'], true) && !user()) { redirect('login'); }
csrf_check();

$title = '';
$bare = false;   // true = sin menú (impresión, login)
ob_start();
try {
    include __DIR__ . "/pages/$page.php";
} catch (Throwable $t) {
    ob_clean();
    error_log((string)$t);
    echo '<div class="flash err">Ocurrió un error: ' . h($t->getMessage()) . '</div>';
}
$content = ob_get_clean();

if ($bare) { echo $content; exit; }
include __DIR__ . '/lib/layout.php';
