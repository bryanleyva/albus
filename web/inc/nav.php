<?php
// Barra de navegación. Variables: $pagina (clave del menú activo), $navClaro (true = fondo blanco, logo azul)
$navClaro = $navClaro ?? true;
// las páginas sin sección de cotización mandan a la de la portada
$ctaEnlace = in_array($pagina ?? '', ['', 'sectores', 'nosotros'], true) ? '#cotizar' : 'index.php#cotizar';
?>
  <nav class="nav<?= $navClaro ? ' nav--claro' : '' ?>">
    <a href="index.php" class="nav__logo"><img src="<?= asset($navClaro ? 'img/logo-azul.svg' : 'img/logo.svg') ?>" alt="Albus" width="211" height="54"></a>
    <button class="nav__toggle" aria-label="Abrir menú" aria-expanded="false"><span></span><span></span><span></span></button>
    <ul class="nav__menu">
<?php foreach ($MENU as $clave => [$texto, $enlace]): $activo = ($pagina ?? '') === $clave; ?>
      <li><a href="<?= $enlace ?>"<?= $activo ? ' class="activo" aria-current="page"' : '' ?>><?= e($texto) ?></a></li>
<?php endforeach; ?>
    </ul>
    <div class="nav__cta"><a href="<?= $ctaEnlace ?>" class="btn btn--naranja btn--sm">Solicitar cotización</a></div>
  </nav>
