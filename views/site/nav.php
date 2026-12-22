<?php
/** @var callable $setting */
/** @var array $tree */
?>
<header class="nav" id="top">
  <div class="nav__inner">
    <a class="nav__brand" href="#inicio" aria-label="<?= e($setting('site_name')) ?>, ir al inicio">
      <?= e($setting('site_name', 'Style by Vale')) ?>
    </a>

    <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="nav-links">
      <span class="sr-only">Abrir menú</span>
      <span class="nav__bars" aria-hidden="true"></span>
    </button>

    <nav class="nav__panel" id="nav-links" aria-label="Principal">
      <ul class="nav__list">
        <?php foreach ($tree as $c): ?>
          <li><a class="nav__link" href="#<?= e($c['slug']) ?>"><?= e($c['nav_label'] ?: $c['name']) ?></a></li>
        <?php endforeach; ?>
        <li><a class="nav__link" href="#opiniones">Opiniones</a></li>
        <li><a class="nav__link" href="#equipo">Equipo</a></li>
        <li><a class="nav__link" href="#contacto">Contacto</a></li>
      </ul>
      <a class="btn btn--small nav__cta" href="#agenda">Reservar hora</a>
    </nav>
  </div>
</header>

<main id="contenido">
