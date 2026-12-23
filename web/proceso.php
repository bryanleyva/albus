<?php
$pagina = 'proceso';
$navClaro = true;
$titulo = 'Proceso y tecnología | Albus – Lavado industrial';
$descripcion = 'Cada prenda pasa por un proceso controlado: recojo con flota propia, lavado según sector, acabado y entrega con guía. Conozca nuestra planta y tecnología.';
$claseBody = 'pagina-sector pagina-proceso';
include __DIR__ . '/inc/cabecera.php';
?>
<header class="cabeza">
<?php include __DIR__ . '/inc/nav.php'; ?>
</header>

<main>

<!-- PROCESO CONTROLADO -->
<section class="proceso apilado">
  <div class="wrap">
    <h1 class="titulo-centro proceso__titulo">Cada prenda pasa por un proceso <span class="naranja">controlado.</span></h1>
    <p class="sub-centro proceso__sub">Desde el recojo en su empresa hasta la entrega, cada etapa tiene un responsable, un control y un registro. <br>Así cumplimos plazos y devolvemos siempre la cantidad exacta.</p>

    <h2 class="titulo-centro proceso__h2 naranja">Nuestro proceso de lavado</h2>
    <div class="etapas">
      <article class="etapa">
        <div class="etapa__tarjeta"><img src="img/farmaceutica_y_laboratorio.webp" alt="" loading="lazy"><h3>Recojo</h3></div>
        <ul><li>Recojo con flota propia</li><li>Conteo de prendas</li></ul>
      </article>
      <article class="etapa">
        <div class="etapa__tarjeta"><img src="img/paso2.webp" alt="" loading="lazy"><h3>Lavado</h3></div>
        <ul><li>Clasificación</li><li>Lavado según sector</li><li>Secado</li></ul>
      </article>
      <article class="etapa">
        <div class="etapa__tarjeta"><img src="img/paso3.webp" alt="" loading="lazy"><h3>Acabado</h3></div>
        <ul><li>Túnel y planchado</li><li>Costura y reparación</li><li>Plegado y hermanado</li></ul>
      </article>
      <article class="etapa">
        <div class="etapa__tarjeta"><img src="img/paso4.webp" alt="" loading="lazy"><h3>Entrega</h3></div>
        <ul><li>Control de calidad</li><li>Empaque</li><li>Entrega con guía</li></ul>
      </article>
    </div>
  </div>
</section>

<!-- TRAZABILIDAD -->
<section class="traza">
  <img class="traza__foto" src="img/proceso/recibe_exactamente_lo_que_nos_entregas.webp" alt="Guía de entrega con las cantidades por tipo de prenda" loading="lazy">
  <div class="wrap traza__texto">
    <span class="pill">Trazabilidad</span>
    <h2>Recibe exactamente lo <br>que nos entregas</h2>
    <p><b>Contamos sus prendas al recogerlas y antes de devolverlas.</b><br>Cada entrega va acompañada de una guía con las cantidades por tipo de prenda, que su equipo puede verificar en el momento.</p>
  </div>
</section>

<!-- TECNOLOGÍA Y PLANTA -->
<section class="planta-eq">
  <div class="wrap">
    <div class="planta-eq__caja">
      <span class="pill">Tecnología y planta</span>
      <!-- Fichas de equipos: cuando lleguen las fotos, poner <img> dentro de cada .equipo -->
      <div class="equipos equipos--4">
        <figure class="equipo"><figcaption>Lavadora secadora</figcaption></figure>
        <figure class="equipo"><figcaption>Túnel secado planchado</figcaption></figure>
        <figure class="equipo"><figcaption>Plegado automatizado</figcaption></figure>
        <figure class="equipo"><figcaption>Lavadora pantalonera</figcaption></figure>
      </div>
      <div class="equipos equipos--6">
        <figure class="equipo"></figure><figure class="equipo"></figure><figure class="equipo"></figure>
        <figure class="equipo"></figure><figure class="equipo"></figure><figure class="equipo"></figure>
      </div>
    </div>
  </div>
</section>

<!-- CONOCE LA PLANTA -->
<section class="visita">
  <div class="wrap">
    <div class="visita__caja">
      <img class="visita__foto" src="img/proceso/conoce_la_planta.webp" alt="Planta de Lavandería Albus" loading="lazy">
      <div class="visita__texto">
        <h2>Conoce la planta</h2>
        <div class="cta__botones">
          <a href="#" class="btn btn--naranja btn--sm">Agenda una visita</a>
          <a href="<?= $WHATSAPP ?>" class="btn btn--linea-naranja btn--sm">Escribir por WhatsApp</a>
        </div>
      </div>
    </div>
  </div>
</section>

</main>

<?php include __DIR__ . '/inc/pie.php'; ?>
