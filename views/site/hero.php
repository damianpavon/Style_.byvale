<?php
/** @var callable $setting */
?>
<section class="hero" id="inicio" aria-labelledby="hero-title">
  <div class="hero__grid wrap">
    <div class="hero__copy">
      <p class="hero__tagline"><?= e($setting('tagline', 'Centro de estética')) ?></p>
      <h1 class="hero__title" id="hero-title"><?= e($setting('site_name', 'Style by Vale')) ?></h1>
      <p class="hero__text"><?= e($setting('hero_text')) ?></p>
      <div class="hero__actions">
        <a class="btn" href="#agenda">Reservar hora</a>
        <a class="btn btn--ghost" href="#servicios">Ver tratamientos</a>
      </div>
    </div>

    <div class="hero__art" aria-hidden="true">
      <svg viewBox="0 0 400 520" class="arches" focusable="false">
        <path class="arches__a arches__a--1" d="M20 520V200a180 180 0 0 1 360 0v320Z"/>
        <path class="arches__a arches__a--2" d="M70 520V220a130 130 0 0 1 260 0v300Z"/>
        <path class="arches__a arches__a--3" d="M120 520V250a80 80 0 0 1 160 0v270Z"/>
      </svg>
    </div>
  </div>
</section>
