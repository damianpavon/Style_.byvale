<?php
/** @var callable $setting */
/** @var array $carousel */
$handle = static function (string $url): string {
    $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
    return '@' . ltrim($path, '@');
};
$platforms = [
    'instagram' => ['Instagram', $setting('instagram_url')],
    'tiktok' => ['TikTok', $setting('tiktok_url')],
];
?>
<section class="section social" id="redes" aria-labelledby="social-title">
  <div class="wrap">
    <header class="section__head social__head<?= $carousel ? '' : ' social__head--solo' ?>">
      <div>
        <h2 class="section__title" id="social-title">En redes</h2>
        <p class="section__lead">Trabajos recientes, antes y después, y novedades del centro.</p>
      </div>
      <ul class="social__links">
        <?php foreach ($platforms as [$label, $url]): if ($url === '') { continue; } ?>
          <li><a class="link" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($label) ?> <?= e($handle($url)) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </header>

    <?php if ($carousel): ?>
      <div class="carousel" data-carousel>
        <div class="carousel__track" tabindex="0" role="group" aria-label="Publicaciones destacadas">
          <?php foreach ($carousel as $item): ?>
            <a class="post" href="<?= e($item['link_url']) ?>" target="_blank" rel="noopener">
              <span class="post__frame">
                <img src="<?= e(media_url($item['image'])) ?>" alt="" loading="lazy">
                <span class="post__badge"><?= e(\App\Repositories\CarouselRepository::PLATFORMS[$item['platform']] ?? 'Redes') ?></span>
              </span>
              <?php if (!empty($item['title'])): ?><span class="post__title"><?= e($item['title']) ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
        <div class="carousel__nav">
          <button class="icon-btn" type="button" data-carousel-prev aria-label="Anterior">‹</button>
          <button class="icon-btn" type="button" data-carousel-next aria-label="Siguiente">›</button>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
