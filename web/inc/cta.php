<?php
// Llamada final «Cuéntenos qué prendas…». Variables: $ctaFoto, $ctaAlt, $ctaClase (opcional)
?>
<section class="cta<?= !empty($ctaClase) ? ' ' . $ctaClase : '' ?>" id="cotizar">
  <img class="cta__foto" src="<?= asset($ctaFoto) ?>" alt="<?= e($ctaAlt) ?>" loading="lazy">
  <div class="wrap">
    <div class="cta__caja">
      <h2>Cuéntenos qué prendas, cuántas y cada cuánto.</h2>
      <p>Le enviamos una propuesta a medida en menos de 24 horas hábiles.</p>
      <div class="cta__botones">
        <a href="#" class="btn btn--naranja btn--sm">Solicitar Cotización</a>
        <a href="<?= $WHATSAPP ?>" class="btn btn--linea-naranja btn--sm">Escribir por WhatsApp</a>
      </div>
    </div>
  </div>
</section>
