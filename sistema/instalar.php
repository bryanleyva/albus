<?php
// Instalador: crea la base de datos, carga datos iniciales y usuarios de prueba.
// Uso (solo consola):  C:\xampp\php\php.exe instalar.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Ejecutar desde la consola.'); }

$cfg = require __DIR__ . '/config.php';
$c = $cfg['db'];
$pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

foreach (['01_schema.sql', '02_seed.sql', '03_asistencia.sql', '04_guias_v2.sql', '05_recojo.sql'] as $f) {
    $sql = file_get_contents(__DIR__ . "/sql/$f");
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r\n", "\n", $sql)))) as $stmt) {
        $pdo->exec($stmt);
    }
    echo "OK $f\n";
}

$pdo->exec('USE `' . $c['name'] . '`');
$usuarios = [
    ['Administrador', 'admin', 'admin', '1234'],
    ['Recepción', 'recepcion', 'recepcion', '2222'],
    ['Armadora 1', 'planta1', 'planta', '3333'],
    ['Armadora 2', 'planta2', 'planta', '4444'],
    ['Facturación', 'facturacion', 'facturacion', '5555'],
    ['Contabilidad', 'contabilidad', 'contabilidad', '6666'],
];
$st = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, rol, pin_hash) VALUES (?,?,?,?)');
foreach ($usuarios as [$n, $u, $r, $pin]) {
    $st->execute([$n, $u, $r, password_hash($pin, PASSWORD_DEFAULT)]);
    echo "Usuario $n ($r) PIN $pin\n";
}
echo "Listo. Cambie los PIN en Maestros → Usuarios.\n";
