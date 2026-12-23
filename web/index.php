<?php
$pagina = '';
$navClaro = false;
$titulo = 'Albus | Lavado industrial para empresas que no pueden fallar';
$descripcion = 'Lavandería industrial en Lima desde 1992. Lavado especializado para farmacéuticas, laboratorios, cosmética, instituciones e industria. ISO 9001:2015, flota propia y planta de tratamiento de agua.';
$claseBody = '';
include __DIR__ . '/inc/cabecera.php';
?>
<!-- ============ HERO ============ -->
<header class="hero" id="inicio">
  <img class="hero__fondo" src="img/fondo_primera_parte.webp" alt="" aria-hidden="true">
<?php include __DIR__ . '/inc/nav.php'; ?>

  <div class="hero__contenido">
    <p class="hero__tag">Lavandería industrial · Lima, <b>desde 1992</b></p>
    <h1>Lavado industrial para <br>empresas que <span class="naranja">no pueden fallar.</span></h1>
    <p class="hero__texto">Brindamos soluciones especializadas de lavado industrial para empresas e instituciones. <b>Desde 1992</b>, integramos experiencia, tecnología y procesos de control de calidad para garantizar un tratamiento textil <b>eficiente, confiable y adaptado a las exigencias de cada sector.</b></p>
    <div class="hero__botones">
      <a href="#cotizar" class="btn btn--naranja">Solicitar Cotización</a>
      <a href="<?= $WHATSAPP ?>" class="btn btn--linea">Escribir por WhatsApp</a>
    </div>
  </div>

  <ul class="cifras">
    <li><strong>34 años</strong><span>Lavando para la industria peruana</span></li>
    <li><strong>ISO 9001:2015</strong><span>Sistema de gestión de calidad certificado</span></li>
    <li><strong>Flota propia</strong><span>Recojo y entrega con puntualidad</span></li>
    <li><strong>Gestión del agua</strong><span>Planta de tratamiento propia</span></li>
  </ul>
</header>

<main>

<!-- ============ SECTORES ============ -->
<section class="sectores apilado" id="sectores">
  <div class="wrap">
    <div class="cabecera cabecera--centro">
      <span class="pill">Sectores</span>
      <h2>Un protocolo de lavado distinto para cada industria</h2>
      <p>Cada prenda se clasifica y se procesa según las exigencias de su sector, no con un lavado genérico.</p>
    </div>

    <div class="sectores__grid">
      <a class="sector" href="sectores.php#farmaceutica">
        <img src="img/farmaceutica_y_laboratorio.webp" alt="Operaria revisando uniformes de laboratorio" loading="lazy">
        <div class="sector__cuerpo">
          <h3>Farmacéutica y laboratorios</h3>
          <p>Lavado de bajo particulado para uniformes de áreas controladas.</p>
        </div>
      </a>
      <a class="sector" href="sectores.php#cosmetica">
        <img src="img/cosmetica.webp" alt="Operaria con guantes revisando batas blancas" loading="lazy">
        <div class="sector__cuerpo">
          <h3>cosmética</h3>
          <p>Tratamiento con insumos específicos que cuidan la prenda y la higiene del proceso.</p>
        </div>
      </a>
      <a class="sector" href="sectores.php#instituciones">
        <img src="img/instituciones.webp" alt="Uniformes institucionales colgados y etiquetados" loading="lazy">
        <div class="sector__cuerpo">
          <h3>Instituciones</h3>
          <p>Gestión integral del vestuario: identificación, recojo, entrega y reparación.</p>
        </div>
      </a>
      <a class="sector" href="sectores.php#industria">
        <img src="img/industria.webp" alt="Operaria doblando uniformes industriales con cinta reflectiva" loading="lazy">
        <div class="sector__cuerpo">
          <h3>Industria</h3>
          <p>Uniformes de trabajo revisados prenda por prenda y devueltos listos para usar.</p>
        </div>
      </a>
    </div>

    <a href="sectores.php" class="enlace-naranja">ver sectores <span aria-hidden="true">→</span></a>
  </div>
</section>

<!-- ============ TECNOLOGÍA ============ -->
<section class="tecnologia" id="proceso">
  <div class="wrap">
    <div class="cabecera">
      <span class="pill">Tecnología y sostenibilidad</span>
      <h2>Cuidamos tus prendas, <br><span class="naranja">cuidamos el futuro.</span></h2>
      <p><b>Invertimos en tecnología e infraestructura</b> para ofrecer un lavado industrial <b>eficiente, seguro y ambientalmente responsable.</b></p>
    </div>

    <div class="carrusel" data-carrusel>
      <div class="carrusel__pista">
        <article class="tec">
          <div class="tec__texto">
            <h3>Tecnología <br>que <span class="naranja">protege</span></h3>
            <p>Utilizamos generadores de vapor Clayton, diseñados para favorecer la seguridad operativa y la eficiencia energética.</p>
          </div>
          <div class="tec__foto">
            <img class="tec__fondo" src="img/fondo_tecnologia_que_protege.webp" alt="" loading="lazy">
            <img class="tec__equipo" src="img/tecnologiaqueprotegetodo.webp" alt="Generador de vapor Clayton SigmaFire" loading="lazy">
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

<!-- ============ CUATRO PASOS ============ -->
<section class="pasos" id="como-funciona">
  <div class="pasos__aro" aria-hidden="true"></div>
  <div class="wrap">
    <div class="cabecera">
      <span class="pill">Cómo funciona</span>
      <h2>Cuatro pasos, <span class="naranja">un solo responsable</span></h2>
    </div>
  </div>

  <div class="pasos__grid">
    <div class="pasos__foto apilado apilado--foto">
      <img src="img/paso1.webp" alt="Operario de Albus cargando prendas en la furgoneta" data-paso-img="1" class="activa">
      <img src="img/paso2.webp" alt="Operaria cargando una lavadora industrial" data-paso-img="2" loading="lazy">
      <img src="img/paso3.webp" alt="Operaria revisando prendas planchadas" data-paso-img="3" loading="lazy">
      <img src="img/paso4.webp" alt="Entrega de prendas empaquetadas al cliente" data-paso-img="4" loading="lazy">
    </div>

    <ol class="pasos__lista">
      <li class="paso activo" data-paso="1" tabindex="0">
        <span class="paso__icono"><svg viewBox="0 0 48 48"><path d="M4 14h24v20H4zM28 20h8l6 7v7h-14z"/><circle cx="12" cy="36" r="4"/><circle cx="34" cy="36" r="4"/><path d="M1 20h7M1 25h9M3 30h5"/></svg></span>
        <div><h3>1. Recojo</h3><p>Cada prenda se clasifica y se procesa según las exigencias de su sector, no con un lavado genérico.</p></div>
      </li>
      <li class="paso" data-paso="2" tabindex="0">
        <span class="paso__icono"><svg viewBox="0 0 48 48"><rect x="8" y="5" width="32" height="38" rx="3"/><path d="M8 13h32"/><circle cx="14" cy="9" r="1"/><circle cx="19" cy="9" r="1"/><circle cx="24" cy="28" r="10"/><path d="M15 29c3-2 6 2 9 0s6-2 9 0"/></svg></span>
        <div><h3>2. Lavado especializado</h3><p>Clasificamos por tipo de prenda y aplicamos el protocolo de su sector.</p></div>
      </li>
      <li class="paso" data-paso="3" tabindex="0">
        <span class="paso__icono"><svg viewBox="0 0 48 48"><path d="M6 26h24v6H6zM8 32h22v6H8zM8 20h20v6"/><circle cx="35" cy="35" r="7"/><path d="M32 35l2 2 4-4M36 6l1.5 4 4 1.5-4 1.5L36 17l-1.5-4-4-1.5 4-1.5zM26 4l.8 2 2 .8-2 .8L26 10l-.8-2.4-2-.8 2-.8z"/></svg></span>
        <div><h3>3. Acabado y control</h3><p>Planchado, reparación, plegado, hermanado y revisión de calidad.</p></div>
      </li>
      <li class="paso" data-paso="4" tabindex="0">
        <span class="paso__icono"><svg viewBox="0 0 48 48"><path d="M6 14l16-8 16 8v18l-16 8-16-8z"/><path d="M6 14l16 8 16-8M22 22v18M14 10l16 8"/><circle cx="36" cy="36" r="7"/><path d="M33 36l2 2 4-4"/></svg></span>
        <div><h3>4. Entrega</h3><p>Devolvemos las prendas empaquetadas, completas y a tiempo.</p></div>
      </li>
    </ol>
  </div>
</section>

<!-- ============ CLIENTES ============ -->
<section class="clientes" id="nosotros">
  <div class="wrap">
    <div class="clientes__caja">
      <div class="cabecera cabecera--centro cabecera--blanca">
        <span class="pill">Clientes + testimonios</span>
        <h2>Empresas que confían en Albus</h2>
      </div>

      <ul class="logos">
        <li>LOGO</li><li>LOGO</li><li>LOGO</li><li>LOGO</li><li>LOGO</li>
      </ul>

      <div class="testimonios">
        <figure class="testimonio">
          <blockquote>“Albus nos brinda la tranquilidad de contar con un proveedor que comprende las exigencias de nuestra industria y cumple con los estándares de calidad que necesitamos.”</blockquote>
          <figcaption><span class="avatar"></span><span><b>Jefe de calidad</b>Sector farmacéutico</span></figcaption>
        </figure>
        <figure class="testimonio testimonio--destacado">
          <blockquote>“Valoramos su puntualidad, la atención personalizada y el compromiso con el cuidado de nuestras prendas. Son un aliado importante para nuestras operaciones.”</blockquote>
          <figcaption><span class="avatar"></span><span><b>Jefe de calidad</b>Sector farmacéutico</span></figcaption>
        </figure>
        <figure class="testimonio">
          <blockquote>“Albus nos brinda la tranquilidad de contar con un proveedor que comprende las exigencias de nuestra industria y cumple con los estándares de calidad que necesitamos.”</blockquote>
          <figcaption><span class="avatar"></span><span><b>Jefe de calidad</b>Sector farmacéutico</span></figcaption>
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- ============ CALIDAD ISO ============ -->
<section class="calidad" id="calidad">
  <div class="wrap calidad__grid">
    <img src="img/iso_9001.webp" alt="Certificación ISO 9001 – SGS" width="371" height="371" loading="lazy">
    <div>
      <h2>Calidad certificada y verificable</h2>
      <p>Nuestro sistema de gestión de calidad está certificado bajo la norma ISO 9001:2015. Su área de calidad puede revisar el certificado vigente.</p>
      <a href="calidad.php" class="btn btn--naranja btn--sm">Ver Certificado</a>
    </div>
  </div>
</section>

<!-- CTA -->
<?php $ctaFoto = 'img/cuentenos_que_prendas_cuantas_y_cada_cuanto.webp'; $ctaAlt = 'Furgoneta de Lavandería Albus frente a la planta'; $ctaClase = ''; include __DIR__ . '/inc/cta.php'; ?>

</main>

<!-- ============ FOOTER ============ -->

<?php include __DIR__ . '/inc/pie.php'; ?>
