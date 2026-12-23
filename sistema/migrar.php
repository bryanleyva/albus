<?php
// Aplica los cambios de estructura sobre la base existente, sin borrar datos.
// Uso (solo consola):  C:\xampp\php\php.exe migrar.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Ejecutar desde la consola.'); }

$cfg = require __DIR__ . '/config.php';
$c = $cfg['db'];
$pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

foreach (['04_guias_v2.sql', '05_recojo.sql'] as $f) {
    $sql = file_get_contents(__DIR__ . "/sql/$f");
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r\n", "\n", $sql)))) as $stmt) {
        $pdo->exec($stmt);
    }
    echo "OK $f\n";
}
echo "Base actualizada.\n";
