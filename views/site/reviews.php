<?php
/** @var array $reviews */
/** @var array $reviewSummary */
/** @var array $professionals */
/** @var array $reviewServices */
$visibleAtStart = 6;
?>
<section class="section reviews" id="opiniones" aria-labelledby="rev-title">
  <div class="wrap">
    <header class="section__head">
      <h2 class="section__title" id="rev-title">Opiniones</h2>
      <?php if ($reviewSummary['count'] > 0): ?>
        <p class="rev-summary">
          <span class="rev-summary__num"><?= e(rating_label($reviewSummary['avg'])) ?></span>
          <?= stars($reviewSummary['avg']) ?>
          <span class="rev-summary__count"><?= (int) $reviewSummary['count'] ?> <?= $reviewSummary['count'] === 1 ? 'opinión' : 'opiniones' ?></span>
        </p>
      <?php endif; ?>
    </header>

    <div class="reviews__grid">
      <div class="reviews__list" id="reviews-list">
        <?php if (!$reviews): ?>
          <p class="reviews__empty">Aún no hay opiniones publicadas. Si ya te atendiste con nosotras, cuéntanos cómo te fue.</p>
        <?php endif; ?>
        <?php foreach ($reviews as $i => $r):
            $when = MESES_ES[(int) substr($r['created_at'], 5, 2)] . ' de ' . substr($r['created_at'], 0, 4);
        ?>
          <article class="rev<?= $i >= $visibleAtStart ? ' is-hidden' : '' ?>">
            <header class="rev__head">
              <?= stars((float) $r['rating']) ?>
              <span class="rev__author"><?= e($r['author_name']) ?></span>
              <time class="rev__date" datetime="<?= e(substr($r['created_at'], 0, 10)) ?>"><?= e($when) ?></time>
            </header>
            <p class="rev__meta">
              Atendida por <strong><?= e($r['professional_name']) ?></strong><?php if (!empty($r['service_name'])): ?>, <?= e($r['service_name']) ?><?php endif; ?>
            </p>
            <p class="rev__body"><?= nl2br(e($r['body'])) ?></p>
            <?php if (!empty($r['media'])): ?>
              <div class="rev__media">
                <?php foreach ($r['media'] as $m): ?>
                  <?php if ($m['type'] === 'video'): ?>
                    <video class="rev__video" controls preload="metadata" playsinline src="<?= e(media_url($m['path'])) ?>"></video>
                  <?php else: ?>
                    <a class="rev__photo" href="<?= e(media_url($m['path'])) ?>" data-lightbox>
                      <img src="<?= e(media_url($m['path'])) ?>" alt="Foto compartida por <?= e($r['author_name']) ?>" loading="lazy">
                    </a>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>

        <?php if (count($reviews) > $visibleAtStart): ?>
          <button class="btn btn--ghost" type="button" data-more-reviews>Ver más opiniones</button>
        <?php endif; ?>
      </div>

      <form class="review-form" id="review-form" enctype="multipart/form-data" novalidate>
        <h3 class="review-form__title">Deja tu opinión</h3>
        <p class="review-form__note">Se publica después de una revisión del equipo.</p>

        <div class="field">
          <label for="rv-name">Tu nombre</label>
          <input id="rv-name" name="author_name" type="text" maxlength="80" autocomplete="name" required>
        </div>

        <div class="field">
          <label for="rv-pro">¿Quién te atendió?</label>
          <select id="rv-pro" name="professional_id" required>
            <option value="">Elige una profesional</option>
            <?php foreach ($professionals as $p): ?>
              <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="rv-service">Servicio <span class="field__opt">(opcional)</span></label>
          <select id="rv-service" name="service_id">
            <option value="">Sin especificar</option>
            <?php foreach ($reviewServices as $cat): ?>
              <optgroup label="<?= e($cat['name']) ?>">
                <?php foreach ($cat['services'] as $sv): ?>
                  <option value="<?= (int) $sv['id'] ?>"><?= e($sv['name']) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </div>

        <fieldset class="field rating-input">
          <legend>Calificación</legend>
          <div class="rating-input__stars">
            <?php for ($n = 5; $n >= 1; $n--): ?>
              <input type="radio" name="rating" id="rv-star-<?= $n ?>" value="<?= $n ?>" required>
              <label for="rv-star-<?= $n ?>"><span class="sr-only"><?= $n ?> <?= $n === 1 ? 'estrella' : 'estrellas' ?></span><span aria-hidden="true">★</span></label>
            <?php endfor; ?>
          </div>
        </fieldset>

        <div class="field">
          <label for="rv-body">Tu experiencia</label>
          <textarea id="rv-body" name="body" rows="5" minlength="10" maxlength="1000" required></textarea>
        </div>

        <div class="field">
          <label for="rv-photos">Fotos <span class="field__opt">(hasta 4, de 5 MB)</span></label>
          <input id="rv-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
        </div>

        <div class="field">
          <label for="rv-video">Video <span class="field__opt">(uno, hasta 15 MB)</span></label>
          <input id="rv-video" name="video" type="file" accept="video/mp4,video/webm,video/quicktime">
        </div>

        <div class="hp" aria-hidden="true">
          <label>No llenar este campo <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <p class="form-msg" role="status" aria-live="polite" id="rv-msg"></p>
        <button class="btn" type="submit">Publicar opinión</button>
      </form>
    </div>
  </div>
</section>
