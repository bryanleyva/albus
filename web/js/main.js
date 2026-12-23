// Albus · interacciones del landing
(() => {
  // Menú móvil
  const nav = document.querySelector('.nav');
  const toggle = nav.querySelector('.nav__toggle');
  toggle.addEventListener('click', () => {
    const abierto = nav.classList.toggle('abierto');
    toggle.setAttribute('aria-expanded', abierto);
  });
  nav.querySelectorAll('.nav__menu a').forEach(a => a.addEventListener('click', () => {
    nav.classList.remove('abierto'); toggle.setAttribute('aria-expanded', false);
  }));

  // Cuatro pasos: el paso activo cambia la foto
  const pasos = document.querySelectorAll('.paso');
  const fotos = document.querySelectorAll('[data-paso-img]');
  let auto;
  const activar = (n) => {
    pasos.forEach(p => p.classList.toggle('activo', p.dataset.paso == n));
    fotos.forEach(f => f.classList.toggle('activa', f.dataset.pasoImg == n));
  };
  pasos.forEach(p => {
    ['click', 'mouseenter', 'focus'].forEach(ev => p.addEventListener(ev, () => { clearInterval(auto); activar(p.dataset.paso); }));
  });
  // avance automático mientras el usuario no interactúe
  const lista = document.querySelector('.pasos__lista');
  if (lista && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const io = new IntersectionObserver(([e]) => {
      clearInterval(auto);
      if (e.isIntersecting) {
        auto = setInterval(() => {
          const act = +document.querySelector('.paso.activo').dataset.paso;
          activar(act % pasos.length + 1);
        }, 3500);
      }
    }, { threshold: .4 });
    io.observe(lista);
    lista.addEventListener('mouseenter', () => { io.disconnect(); clearInterval(auto); }, { once: true });
  }

  // Página de sectores: las pestañas cambian el contenido (#farmaceutica, #cosmetica…)
  if (window.SECTORES) {
    const $ = (k) => document.querySelector(`[data-s="${k}"]`);
    const tabs = document.querySelectorAll('.sh__tabs a');
    const mostrar = (slug, animar) => {
      const d = SECTORES[slug] || SECTORES.farmaceutica;
      slug = SECTORES[slug] ? slug : 'farmaceutica';
      tabs.forEach(t => t.classList.toggle('activo', t.hash === '#' + slug));
      const hero = document.querySelector('.sh');
      if (animar) { hero.classList.remove('sh--cambio'); void hero.offsetWidth; hero.classList.add('sh--cambio'); }
      $('nombre').textContent = d.nombre;
      $('titulo').textContent = d.titulo;
      $('intro').textContent = d.intro;
      $('foto').src = d.foto;
      $('bloque-prendas').hidden = !d.prendas.length;
      $('prendas').innerHTML = d.prendas.map(([t, img]) =>
        `<article class="prenda"><img src="${img}" alt="" loading="lazy"><h3>${t}</h3></article>`).join('');
      document.title = `${d.nombre} | Albus – Lavado industrial`;
    };
    tabs.forEach(t => t.addEventListener('click', (e) => {
      e.preventDefault(); history.replaceState(null, '', t.hash); mostrar(t.hash.slice(1), true);
    }));
    window.addEventListener('hashchange', () => mostrar(location.hash.slice(1), true));
    if (location.hash) mostrar(location.hash.slice(1), false);
  }

  // Carrusel de tecnología (listo para más diapositivas)
  document.querySelectorAll('[data-carrusel]').forEach(c => {
    const pista = c.querySelector('.carrusel__pista');
    const n = pista.children.length;
    let i = 0;
    const ir = (k) => { i = (k + n) % n; pista.style.transform = `translateX(-${i * 100}%)`; };
    c.querySelector('[data-prev]').addEventListener('click', () => ir(i - 1));
    c.querySelector('[data-next]').addEventListener('click', () => ir(i + 1));
  });
})();
