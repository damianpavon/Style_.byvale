/* Style by Vale · comportamiento general del sitio:
   menú, marcado de sección activa, carrusel, "ver más" de opiniones y visor de fotos. */
(() => {
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

  // ----- Menú -----
  const nav = $('.nav');
  const toggle = $('.nav__toggle');
  const setOpen = (open) => {
    nav.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.querySelector('.sr-only').textContent = open ? 'Cerrar menú' : 'Abrir menú';
  };
  toggle.addEventListener('click', () => setOpen(!nav.classList.contains('is-open')));
  $$('a[href^="#"]', nav).forEach((a) => a.addEventListener('click', () => setOpen(false)));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && nav.classList.contains('is-open')) {
      setOpen(false);
      toggle.focus();
    }
  });

  const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 8);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  // ----- Sección activa en el menú -----
  const linkById = new Map(
    $$('.nav__link').map((a) => [a.getAttribute('href').slice(1), a])
  );
  const targets = $$('main section[id]');
  if ('IntersectionObserver' in window && targets.length) {
    const spy = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        linkById.forEach((a) => a.removeAttribute('aria-current'));
        linkById.get(entry.target.id)?.setAttribute('aria-current', 'true');
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    targets.forEach((t) => spy.observe(t));
  }

  // ----- Carrusel de redes -----
  $$('[data-carousel]').forEach((carousel) => {
    const track = $('.carousel__track', carousel);
    const step = () => Math.max(track.clientWidth * 0.8, 200);
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const go = (dir) => track.scrollBy({ left: dir * step(), behavior: reduce ? 'auto' : 'smooth' });
    $('[data-carousel-prev]', carousel).addEventListener('click', () => go(-1));
    $('[data-carousel-next]', carousel).addEventListener('click', () => go(1));
  });

  // ----- Ver más opiniones -----
  const more = $('[data-more-reviews]');
  if (more) {
    more.addEventListener('click', () => {
      const hidden = $$('.rev.is-hidden');
      hidden.slice(0, 6).forEach((el) => el.classList.remove('is-hidden'));
      if (hidden.length <= 6) more.remove();
    });
  }

  // ----- Visor de fotos -----
  const box = $('#lightbox');
  const boxImg = $('.lightbox__img', box);
  let lastFocus = null;
  const closeBox = () => {
    box.hidden = true;
    boxImg.removeAttribute('src');
    lastFocus?.focus();
  };
  document.addEventListener('click', (e) => {
    const link = e.target.closest('[data-lightbox]');
    if (link) {
      e.preventDefault();
      lastFocus = link;
      boxImg.src = link.href;
      boxImg.alt = link.querySelector('img')?.alt || '';
      box.hidden = false;
      $('.lightbox__close', box).focus();
      return;
    }
    if (!box.hidden && (e.target === box || e.target.closest('.lightbox__close'))) closeBox();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !box.hidden) closeBox();
  });
})();
