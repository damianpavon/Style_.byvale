<?php
/** @var array $tree */

/** Una fila de la carta: nombre ····· precio, descripción, duración y botón de reserva. */
$renderDish = static function (array $sv): void {
    ?>
    <li class="dish">
      <?php if (!empty($sv['image'])): ?>
        <img class="dish__img" src="<?= e(media_url($sv['image'])) ?>" alt="" loading="lazy" width="64" height="80">
      <?php endif; ?>
      <div class="dish__main">
        <div class="dish__line">
          <h4 class="dish__name"><?= e($sv['name']) ?></h4>
          <span class="dish__lead" aria-hidden="true"></span>
          <span class="dish__price"><?= e(money($sv['price'])) ?></span>
        </div>
        <?php if (!empty($sv['description'])): ?>
          <p class="dish__desc"><?= e($sv['description']) ?></p>
        <?php endif; ?>
        <div class="dish__foot">
          <span class="dish__time"><?= e(duration_label((int) $sv['duration_min'])) ?></span>
          <button class="link" type="button" data-book-service="<?= (int) $sv['id'] ?>">Reservar</button>
        </div>
      </div>
    </li>
    <?php
};
?>
<div id="servicios" class="menu">
  <?php foreach ($tree as $c): ?>
    <section class="cat" id="<?= e($c['slug']) ?>" aria-labelledby="cat-<?= (int) $c['id'] ?>">
      <div class="cat__grid wrap">
        <header class="cat__side">
          <h2 class="cat__title" id="cat-<?= (int) $c['id'] ?>"><?= e($c['name']) ?></h2>
          <?php if (!empty($c['description'])): ?>
            <p class="cat__desc"><?= e($c['description']) ?></p>
          <?php endif; ?>
          <?php if (!empty($c['image'])): ?>
            <img class="cat__img" src="<?= e(media_url($c['image'])) ?>" alt="" loading="lazy">
          <?php endif; ?>
        </header>

        <div class="cat__body">
          <?php if ($c['loose']): ?>
            <ul class="dishes">
              <?php foreach ($c['loose'] as $sv) { $renderDish($sv); } ?>
            </ul>
          <?php endif; ?>

          <?php foreach ($c['groups'] as $g): ?>
            <div class="group">
              <h3 class="group__title"><?= e($g['name']) ?></h3>
              <?php if (!empty($g['description'])): ?>
                <p class="group__desc"><?= e($g['description']) ?></p>
              <?php endif; ?>
              <ul class="dishes">
                <?php foreach ($g['services'] as $sv) { $renderDish($sv); } ?>
              </ul>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endforeach; ?>
</div>
