// Reconocimiento facial en el navegador (face-api.js, modelos locales en assets/js/models)
// El navegador solo calcula el "descriptor" (128 números); el servidor decide si coincide.
window.Rostro = (() => {
  const opts = () => new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
  let listo = false;

  async function cargar(base = 'assets/js/models') {
    if (listo) return;
    // Motor de cálculo: WebGL (rápido, usa la tarjeta de video); si el equipo no lo tiene, CPU (más lento pero funciona)
    const tf = faceapi.tf;
    let ok = false;
    try { ok = await tf.setBackend('webgl'); } catch (e) { ok = false; }
    if (!ok) await tf.setBackend('cpu');
    await tf.ready();
    await Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri(base),
      faceapi.nets.faceLandmark68Net.loadFromUri(base),
      faceapi.nets.faceRecognitionNet.loadFromUri(base),
    ]);
    listo = true;
  }

  async function camara(video, trasera = false) {
    if (!navigator.mediaDevices?.getUserMedia) {
      throw new Error('Este navegador no permite usar la cámara. Abra el sistema con https:// o desde localhost.');
    }
    const s = await navigator.mediaDevices.getUserMedia({ video: { facingMode: trasera ? 'environment' : 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
    video.srcObject = s;
    await video.play();
    return s;
  }

  // Apertura del ojo (Eye Aspect Ratio): baja mucho cuando la persona parpadea
  function ear(pts) {
    const d = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
    const ojo = (o) => (d(o[1], o[5]) + d(o[2], o[4])) / (2 * d(o[0], o[3]));
    const p = pts.positions;
    return (ojo(p.slice(36, 42)) + ojo(p.slice(42, 48))) / 2;
  }

  // Lee un rostro. Devuelve null si no hay exactamente uno.
  async function leer(video) {
    const r = await faceapi.detectAllFaces(video, opts()).withFaceLandmarks().withFaceDescriptors();
    if (r.length !== 1) return r.length > 1 ? { varios: true } : null;
    const f = r[0];
    return { descriptor: Array.from(f.descriptor), ear: ear(f.landmarks), score: f.detection.score, box: f.detection.box };
  }

  // Prueba de vida: espera un parpadeo (el ojo se cierra y se vuelve a abrir) dentro del tiempo dado.
  // Devuelve la última lectura con ojos abiertos (para enviar ese descriptor) o null si no parpadeó.
  async function parpadeo(video, ms = 5000, alAvanzar = () => {}) {
    const fin = Date.now() + ms;
    let abierto = 0, cerro = false, ultima = null;
    while (Date.now() < fin) {
      const l = await leer(video);
      if (l && l.descriptor) {
        alAvanzar(l);
        abierto = Math.max(abierto * 0.98, l.ear);
        if (!cerro && abierto > 0.22 && l.ear < abierto * 0.68) cerro = true;
        else if (cerro && l.ear > abierto * 0.85) return ultima || l;
        if (!cerro) ultima = l;
      }
      await new Promise((r) => setTimeout(r, 60));
    }
    return null;
  }

  // Foto JPEG pequeña del momento (para auditar suplantaciones)
  function foto(video, ancho = 320) {
    const c = document.createElement('canvas');
    c.width = ancho; c.height = Math.round(ancho * video.videoHeight / video.videoWidth);
    c.getContext('2d').drawImage(video, 0, 0, c.width, c.height);
    return c.toDataURL('image/jpeg', 0.7);
  }

  function distancia(a, b) { let s = 0; for (let i = 0; i < 128; i++) { const d = a[i] - b[i]; s += d * d; } return Math.sqrt(s); }

  // Ubicación del celular (para la geocerca)
  function ubicacion() {
    return new Promise((ok, mal) => {
      if (!navigator.geolocation) return mal(new Error('El equipo no tiene GPS o el navegador no lo permite.'));
      navigator.geolocation.getCurrentPosition(
        (p) => ok({ lat: p.coords.latitude, lng: p.coords.longitude, precision: Math.round(p.coords.accuracy) }),
        (e) => mal(new Error(e.code === 1 ? 'Debe permitir el acceso a la ubicación.' : 'No se pudo obtener la ubicación. Active el GPS.')),
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });
  }

  async function post(url, datos) {
    const fd = new URLSearchParams();
    Object.entries(datos).forEach(([k, v]) => fd.append(k, typeof v === 'object' ? JSON.stringify(v) : v));
    const r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' });
    const t = await r.text();
    try { return JSON.parse(t); } catch { return { ok: false, mensaje: 'Respuesta inesperada del servidor (¿sesión vencida?).' }; }
  }

  return { cargar, camara, leer, parpadeo, foto, distancia, ubicacion, post };
})();
