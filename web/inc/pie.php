<?php
// Footer y scripts. Variable opcional: $scripts (lista de js extra que van antes de main.js)
?>
<footer class="pie">
  <div class="wrap pie__grid">
    <div class="pie__marca">
      <img src="<?= asset('img/logo.svg') ?>" alt="Albus" width="211" height="54">
      <p>Desde 1992, cuidamos cada prenda con experiencia, tecnología y compromiso.</p>
      <small>Síguenos en:</small>
      <div class="redes">
        <a href="<?= $FACEBOOK ?>" aria-label="Facebook"><svg viewBox="0 0 24 24"><path d="M14 8h2.5V4.5H14c-2.5 0-4 1.6-4 4V10H8v3.5h2V20h3.5v-6.5H16l.5-3.5h-3V8.7c0-.4.2-.7.5-.7z"/></svg></a>
        <a href="<?= $INSTAGRAM ?>" aria-label="Instagram"><svg viewBox="0 0 24 24"><rect x="4.5" y="4.5" width="15" height="15" rx="4.5" fill="none" stroke-width="2"/><circle cx="12" cy="12" r="3.5" fill="none" stroke-width="2"/><circle cx="16.6" cy="7.4" r="1.1"/></svg></a>
        <a href="<?= $WHATSAPP ?>" aria-label="WhatsApp"><svg viewBox="0 0 24 24"><path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5zm4.6 11.9c-.2.6-1.1 1.1-1.6 1.2-.4 0-.9.2-3-.6-2.5-1-4.1-3.6-4.2-3.7-.1-.2-1-1.3-1-2.5s.6-1.8.9-2c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.5.1.3.6 1.1 1.4 1.8 1 .9 1.8 1.1 2 1.2.3.1.4.1.6-.1l.8-1c.2-.2.3-.2.6-.1l1.8.9c.3.1.4.2.5.3 0 .2 0 .7-.2 1.3z"/></svg></a>
      </div>
    </div>
    <nav class="pie__col">
      <h4>Navegación</h4>
      <a href="index.php">Inicio</a><a href="nosotros.php">Nosotros</a><a href="sectores.php">Casos</a><a href="<?= $ctaEnlace ?? 'index.php#cotizar' ?>">Contáctanos</a>
    </nav>
    <div class="pie__col">
      <h4>Servicios</h4>
      <span>Diseño CAD</span><span>Fresado</span><span>Impresión 3D</span>
    </div>
    <div class="pie__col">
      <h4>Contacto</h4>
      <span>+51 986 476 253</span><span>tecadicam@gmail.com</span><span>Lima, Perú.</span>
    </div>
  </div>
  <div class="wrap"><p class="pie__copy">© <?= date('Y') ?> Albus. Todos los derechos reservados.</p></div>
</footer>

<?php foreach ($scripts ?? [] as $js): ?>
<script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
