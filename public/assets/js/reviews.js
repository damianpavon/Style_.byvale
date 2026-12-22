/* Style by Vale · formulario de opiniones (fotos y video incluidos). */
(() => {
  const form = document.getElementById('review-form');
  if (!form) return;

  const MAX_PHOTOS = 4;
  const MAX_PHOTO = 5 * 1024 * 1024;
  const MAX_VIDEO = 15 * 1024 * 1024;
  const msg = document.getElementById('rv-msg');
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const button = form.querySelector('button[type="submit"]');

  const say = (text, kind) => {
    msg.textContent = text;
    msg.className = 'form-msg' + (kind ? ' is-' + kind : '');
  };

  const clientError = () => {
    const data = new FormData(form);
    if (!String(data.get('author_name')).trim()) return 'Escribe tu nombre.';
    if (!data.get('professional_id')) return 'Indica qué profesional te atendió.';
    if (!data.get('rating')) return 'Elige una calificación de 1 a 5 estrellas.';
    if (String(data.get('body')).trim().length < 10) return 'Cuéntanos tu experiencia en al menos 10 caracteres.';
    const photos = data.getAll('photos[]').filter((f) => f.size > 0);
    if (photos.length > MAX_PHOTOS) return 'Puedes subir hasta ' + MAX_PHOTOS + ' fotos.';
    if (photos.some((f) => f.size > MAX_PHOTO)) return 'Cada foto puede pesar hasta 5 MB.';
    const video = data.get('video');
    if (video && video.size > MAX_VIDEO) return 'El video puede pesar hasta 15 MB.';
    return '';
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const problem = clientError();
    if (problem) return say(problem, 'error');

    button.disabled = true;
    say('Enviando tu opinión…');
    try {
      const res = await fetch('/api/review.php', {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
      });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.ok) throw new Error(json.error || 'No pudimos enviar tu opinión. Inténtalo de nuevo.');
      form.reset();
      say(json.message || '¡Gracias! Tu opinión se publicará cuando la revisemos.', 'ok');
    } catch (err) {
      say(err.message, 'error');
    } finally {
      button.disabled = false;
    }
  });
})();
