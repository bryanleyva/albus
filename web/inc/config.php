<?php
// Configuración común del sitio web de Albus.
// Cada página define $pagina, $titulo y $descripcion antes de incluir cabecera.php.

// Devuelve la ruta de un archivo de /css, /js o /img con su versión (fecha de modificación),
// para que el navegador descargue el archivo nuevo cada vez que cambia.
function asset(string $ruta): string {
    $archivo = __DIR__ . '/../' . $ruta;
    return $ruta . (is_file($archivo) ? '?v=' . filemtime($archivo) : '');
}

function e(string $t): string { return htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); }

// Menú principal: clave => [texto, enlace]
$MENU = [
    'sectores' => ['Sectores', 'sectores.php'],
    'proceso'  => ['Proceso y tecnología', 'proceso.php'],
    'calidad'  => ['Calidad', 'calidad.php'],
    'nosotros' => ['Nosotros', 'nosotros.php'],
];

// Datos de contacto (pendientes: aún son los del Figma)
$WHATSAPP = '#';
$FACEBOOK = '#';
$INSTAGRAM = '#';
