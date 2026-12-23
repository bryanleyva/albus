<?php
$pagina = 'sectores';
$navClaro = true;
$titulo = 'Sectores | Albus – Lavado industrial';
$descripcion = 'Lavado industrial por sector: farmacéutica y laboratorios, cosmética, instituciones e industria. Protocolos de higiene, separación y trazabilidad.';
$claseBody = 'pagina-sector';
$scripts = ['js/sectores-datos.js'];
include __DIR__ . '/inc/cabecera.php';
?>
<header class="cabeza">
<?php include __DIR__ . '/inc/nav.php'; ?>

  <!-- HERO DEL SECTOR -->
  <section class="sh">
    <img class="sh__foto" src="img/sectores/uniformes_de_areas.webp" alt="" data-s="foto">
    <div class="sh__tabs" role="tablist" aria-label="Sectores">
      <a href="#farmaceutica" role="tab" class="activo">Farmacéutica y laboratorios</a>
      <a href="#cosmetica" role="tab">Cosmética</a>
      <a href="#instituciones" role="tab">Instituciones</a>
      <a href="#industria" role="tab">Industria</a>
    </div>
    <div class="sh__texto">
      <p class="sh__tag" data-s="nombre">Farmacéutica y laboratorios</p>
      <h1 data-s="titulo">Uniformes de áreas controladas, lavados con bajo particulado.</h1>
      <p data-s="intro">En la industria farmacéutica, una prenda mal lavada es una no conformidad. Procesamos su vestuario con protocolos de higiene, separación y control que responden a ese nivel de exigencia.</p>
      <div class="sh__botones">
        <a href="#cotizar" class="btn btn--naranja btn--sm">Solicitar Cotización</a>
        <a href="<?= $WHATSAPP ?>" class="btn btn--linea btn--sm">Escribir por WhatsApp</a>
      </div>
    </div>
  </section>
</header>

<main>

<!-- PRENDAS -->
<section class="prendas apilado" data-s="bloque-prendas">
  <div class="wrap">
    <h2 class="titulo-centro">Prendas que procesamos</h2>
    <div class="prendas__grid" data-s="prendas">
      <article class="prenda"><img src="img/farmaceutica_y_laboratorio.webp" alt="" loading="lazy"><h3>Mandiles y batas de laboratorio</h3></article>
      <article class="prenda"><img src="img/cosmetica.webp" alt="" loading="lazy"><h3>Mamelucos y uniformes de área limpia</h3></article>
      <article class="prenda"><img src="img/instituciones.webp" alt="" loading="lazy"><h3>Cofias y cubrecalzado textil</h3></article>
      <article class="prenda"><img src="img/farmaceutica_y_laboratorio.webp" alt="" loading="lazy"><h3>Paños y textiles de limpieza</h3></article>
      <article class="prenda"><img src="img/industria.webp" alt="" loading="lazy"><h3>Uniformes de producción y almacén</h3></article>
    </div>
  </div>
</section>

<!-- LO QUE SU ÁREA DE CALIDAD NECESITA VER -->
<section class="garantias">
  <div class="wrap">
    <h2 class="titulo-centro">Lo que su área de calidad <br>necesita ver</h2>
    <p class="sub-centro">Cada punto se documenta para que pueda incluir a Albus en su registro de proveedores sin fricción.</p>
    <div class="garantias__grid">
      <div class="garantia">
        <img src="img/sectores/lavado.webp" alt="" width="162" height="153" loading="lazy">
        <h3>Lavado de bajo particulado</h3>
        <p>Insumos y ciclos que reducen la liberación de fibras y partículas.</p>
      </div>
      <div class="garantia">
        <img src="img/sectores/proceso_separado_por_cliente.webp" alt="" width="202" height="126" loading="lazy">
        <h3>Proceso separado por cliente</h3>
        <p>Sus prendas no se mezclan con las de otros sectores.</p>
      </div>
      <div class="garantia">
        <img src="img/sectores/trazable.webp" alt="" width="153" height="153" loading="lazy">
        <h3>Trazabilidad del lote</h3>
        <p>Conteo al recoger y al entregar, con guía de cada servicio.</p>
      </div>
      <div class="garantia">
        <img src="img/sectores/iso_9001.webp" alt="" width="114" height="145" loading="lazy">
        <h3>ISO 9001:2015</h3>
        <p>Sistema de gestión de calidad certificado. Certificado disponible para auditoría.</p>
      </div>
    </div>
  </div>
</section>

<!-- CÓMO TRABAJAMOS -->
<section class="trabajo">
  <div class="wrap">
    <div class="trabajo__caja">
      <h2>Cómo trabajamos con su empresa</h2>
      <div class="trabajo__grid">
        <div><h3>Frecuencia</h3><p>Recojo programado [diario / interdiario / semanal]</p></div>
        <div><h3>Tiempo de entrega</h3><p>[XX] horas desde el recojo</p></div>
        <div><h3>Reporte</h3><p>Guía de entrega con cantidades por tipo de prenda</p></div>
        <div><h3>Facturación</h3><p>Factura electrónica [mensual / por servicio]</p></div>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<?php $ctaFoto = 'img/sectores/cuentenos_que_prendas_cuantas_y_cada_cuanto.webp'; $ctaAlt = 'Uniformes industriales doblados sobre la mesa de acabado'; $ctaClase = 'cta--sector'; include __DIR__ . '/inc/cta.php'; ?>

</main>

<?php include __DIR__ . '/inc/pie.php'; ?>
