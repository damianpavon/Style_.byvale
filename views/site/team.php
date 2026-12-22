<?php
/** @var array $professionals */
?>
<section class="section team" id="equipo" aria-labelledby="team-title">
  <div class="wrap">
    <header class="section__head">
      <h2 class="section__title" id="team-title">Equipo</h2>
      <p class="section__lead">Cada profesional tiene su propia agenda y sus propias opiniones.</p>
    </header>

    <div class="team__grid">
      <?php foreach ($professionals as $p):
          $certs = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $p['certifications']) ?: [])));
      ?>
        <article class="pro">
          <div class="pro__photo">
            <?php if (!empty($p['photo'])): ?>
              <img src="<?= e(media_url($p['photo'])) ?>" alt="Foto de <?= e($p['name']) ?>" loading="lazy">
            <?php else: ?>
              <span class="pro__initials" aria-hidden="true"><?= e(initials($p['name'])) ?></span>
            <?php endif; ?>
          </div>
          <h3 class="pro__name"><?= e($p['name']) ?></h3>
          <?php if (!empty($p['headline'])): ?>
            <p class="pro__headline"><?= e($p['headline']) ?></p>
          <?php endif; ?>

          <p class="pro__rating">
            <?php if ($p['count'] > 0): ?>
              <?= stars((float) $p['avg']) ?>
              <span><?= e(rating_label((float) $p['avg'])) ?> (<?= (int) $p['count'] ?>)</span>
            <?php else: ?>
              <span class="pro__rating-empty">Aún sin opiniones</span>
            <?php endif; ?>
          </p>

          <?php if ($p['experience_years'] !== null && (int) $p['experience_years'] > 0): ?>
            <p class="pro__exp"><?= (int) $p['experience_years'] ?> <?= (int) $p['experience_years'] === 1 ? 'año' : 'años' ?> de experiencia</p>
          <?php endif; ?>
          <?php if (!empty($p['bio'])): ?>
            <p class="pro__bio"><?= e($p['bio']) ?></p>
          <?php endif; ?>
          <?php if ($certs): ?>
            <ul class="pro__certs">
              <?php foreach ($certs as $cert): ?><li><?= e($cert) ?></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <button class="btn btn--small btn--ghost" type="button" data-book-pro="<?= (int) $p['id'] ?>">Reservar con <?= e($p['name']) ?></button>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
