<?php
$pagina = 'calidad';
$navClaro = true;
$titulo = 'Calidad | Albus – Lavado industrial';
$descripcion = 'Calidad que se puede auditar: sistema de gestión certificado ISO 9001:2015, política de calidad, indicadores por servicio y documentación para su registro de proveedores.';
$claseBody = 'pagina-sector pagina-calidad';
include __DIR__ . '/inc/cabecera.php';
?>
<header class="cabeza">
<?php include __DIR__ . '/inc/nav.php'; ?>
</header>

<main>

<!-- CALIDAD QUE SE PUEDE AUDITAR -->
<section class="auditar apilado">
  <div class="wrap auditar__grid">
    <div class="auditar__texto">
      <h1>Calidad que se <br>puede <span class="naranja">auditar.</span></h1>
      <p>Nuestro sistema de gestión de calidad está <b>certificado</b> bajo la norma <b>ISO 9001:2015</b>. Medimos, registramos y mejoramos cada proceso para que su <b>área de calidad tenga respaldo documentado</b></p>
      <a href="#" class="btn btn--naranja btn--sm">Descargar certificado PDF</a>
    </div>
    <div class="auditar__sello"><img src="img/iso_9001.webp" alt="Certificación ISO 9001 – SGS" width="371" height="371"></div>
  </div>
</section>

<!-- POLÍTICA DE CALIDAD -->
<section class="politica">
  <div class="wrap">
    <h2>Nuestra política de calidad</h2>
    <ul class="politica__grid">
      <li><img src="img/calidad/satisfaccion.svg" alt="" width="150" height="179">Lograr la satisfacción de nuestros clientes.</li>
      <li><img src="img/calidad/estandares.svg" alt="" width="142" height="134">Ofrecer servicios con estándares de calidad y procesos automatizados.</li>
      <li><img src="img/calidad/puntualidad.svg" alt="" width="135" height="143">Trabajar con puntualidad, responsabilidad y trato personalizado.</li>
      <li><img src="img/calidad/respuesta.svg" alt="" width="146" height="143">Responder a tiempo a las necesidades cambiantes de cada cliente.</li>
      <li><img src="img/calidad/equipo.svg" alt="" width="127" height="147">Fomentar la cooperación, la comunicación y la motivación del equipo.</li>
    </ul>
  </div>
</section>

<!-- LO QUE MEDIMOS -->
<section class="medimos">
  <div class="wrap">
    <h2 class="titulo-centro">Lo que medimos en cada servicio</h2>
    <p class="sub-centro">Nuestros objetivos de calidad se traducen en compromisos concretos con su empresa.</p>
    <!-- Indicadores: reemplazar ?% por el valor real cuando lo pasen -->
    <div class="medimos__grid">
      <div class="indicador"><strong>?%</strong><span>Entregas a tiempo</span></div>
      <div class="indicador"><strong>?%</strong><span>Prendas devueltas completas</span></div>
      <div class="indicador"><strong>%</strong><span>Arreglos cumplidos</span></div>
      <div class="indicador"><strong>%</strong><span>Capacitaciones al año</span></div>
    </div>
  </div>
</section>

<!-- LAVAMOS MÁS, IMPACTAMOS MENOS -->
<section class="eco">
  <img class="eco__foto" src="img/calidad/lavamos_mas_impactamos_menos.webp" alt="Agua cayendo sobre prendas blancas en la planta" loading="lazy">
  <div class="wrap">
    <span class="pill">Tecnología y sostenibilidad</span>
    <h2>Lavamos más, <br>impactamos menos</h2>
    <p>Químicos 100 % biodegradables</p>
  </div>
</section>

<!-- DESCARGABLES -->
<section class="descargas">
  <div class="wrap">
    <span class="pill">Descargables</span>
    <div class="descargas__grid">
      <a href="#" class="descarga"><h3>Certificado ISO</h3><span>PDF</span></a>
      <a href="#" class="descarga"><h3>Ficha técnica del servicio</h3><span>PDF</span></a>
      <a href="#" class="descarga"><h3>Formato de guía de entrega</h3><span>PDF</span></a>
    </div>
    <div class="descargas__accion"><a href="index.php#cotizar" class="btn btn--naranja btn--sm">Solicitar documentación de proveedor</a></div>
  </div>
</section>

</main>

<?php include __DIR__ . '/inc/pie.php'; ?>
