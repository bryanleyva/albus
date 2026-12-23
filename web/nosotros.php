<?php
$pagina = 'nosotros';
$navClaro = true;
$titulo = 'Nosotros | Albus – Lavado industrial desde 1992';
$descripcion = 'Lavandería Albus S.A.C.: desde 1992 dedicados solo al lavado industrial. Nuestra historia, misión, visión y lo que nos diferencia.';
$claseBody = 'pagina-sector pagina-nosotros';
include __DIR__ . '/inc/cabecera.php';

// Línea de tiempo: [año, color]. Para agregar el texto de cada hito, añadir un tercer valor.
$hitos = [
    ['1992', 'celeste'], ['2000', 'azul'], ['2007', 'naranja'],
    ['2014', 'celeste'], ['2020', 'azul'], ['2026', 'naranja'],
];
?>
<header class="cabeza">
<?php include __DIR__ . '/inc/nav.php'; ?>
</header>

<main>

<!-- DESDE 1992 -->
<section class="nos-hero">
  <img class="nos-hero__foto" src="<?= asset('img/nosotros/desde_1992.webp') ?>" alt="Operario cargando una lavadora industrial en la planta de Albus">
  <div class="wrap nos-hero__texto">
    <span class="pill">Nosotros</span>
    <h1>Desde <span class="naranja">1992</span>, <br>dedicados solo al <br>lavado industrial.</h1>
    <p>Lavandería <b>Albus S.A.C.</b> nació para atender una necesidad concreta: el cuidado especializado de las prendas de uso empresarial e industrial. En <b>más de tres décadas</b> hemos <b>perfeccionado procesos que garantizan un lavado eficaz y prolongan la vida útil de cada prenda.</b></p>
  </div>
</section>

<!-- LÍNEA DE TIEMPO -->
<section class="tiempo">
  <div class="wrap">
    <span class="pill">Línea de tiempo</span>
    <ol class="tiempo__lista">
<?php foreach ($hitos as [$anio, $color]): ?>
      <li class="hito hito--<?= $color ?>"><span><?= $anio ?></span></li>
<?php endforeach; ?>
      <li class="hito hito--foto"><img src="<?= asset('img/nosotros/lineadetiempo.webp') ?>" alt="Operario de Albus en el recojo de prendas" loading="lazy"></li>
    </ol>
  </div>
</section>

<!-- MISIÓN Y VISIÓN -->
<section class="mv">
  <div class="wrap mv__grid">
    <div>
      <h2>Misión</h2>
      <p>Brindar un servicio de lavandería industrial con <b>procesos automatizados y estándares de calidad</b>, con atención oportuna y personalizada, y <b>respeto por el medio ambiente.</b></p>
    </div>
    <div>
      <h2>Visión</h2>
      <p>Ser la empresa <b>líder del Perú</b> en lavandería industrial especializada, a la vanguardia en <b>tecnología y en el cuidado del medio ambiente.</b></p>
    </div>
  </div>
</section>

<!-- LO QUE NOS DIFERENCIA -->
<section class="diferencia">
  <div class="wrap">
    <h2 class="titulo-centro">Lo que <span class="naranja">nos diferencia</span></h2>
    <div class="carrusel" data-carrusel>
      <div class="carrusel__pista">
        <article class="tec tec--dif">
          <div class="tec__texto">
            <h3>Compromiso</h3>
            <p>Un compromiso permanente con la atención, la calidad, la puntualidad y un precio justo.</p>
          </div>
          <div class="tec__foto">
            <img class="tec__fondo" src="<?= asset('img/nosotros/compromiso_fondo.webp') ?>" alt="" loading="lazy">
            <img class="tec__equipo" src="<?= asset('img/nosotros/recorte_senora.webp') ?>" alt="Colaboradora de Albus" loading="lazy">
          </div>
        </article>
      </div>
      <div class="carrusel__flechas">
        <button class="flecha" data-prev aria-label="Anterior"><svg viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg></button>
        <button class="flecha" data-next aria-label="Siguiente"><svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg></button>
      </div>
    </div>
  </div>
</section>

<!-- TECNOLOGÍA DE VAPOR -->
<section class="eco eco--vapor">
  <img class="eco__foto" src="<?= asset('img/nosotros/tecnologia_de_vapor.webp') ?>" alt="Sala de generadores de vapor de la planta" loading="lazy">
  <div class="wrap">
    <h2><span class="naranja">Tecnología de vapor <br>de última generación:</span> <br>más calidad para tus <br>prendas, menor <br>impacto para el <br>planeta</h2>
  </div>
</section>

<!-- CTA -->
<?php $ctaFoto = 'img/sectores/cuentenos_que_prendas_cuantas_y_cada_cuanto.webp'; $ctaAlt = 'Uniformes industriales doblados sobre la mesa de acabado'; $ctaClase = 'cta--sector'; include __DIR__ . '/inc/cta.php'; ?>

</main>

<?php include __DIR__ . '/inc/pie.php'; ?>
