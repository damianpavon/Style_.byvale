<?php
/** @var callable $setting */
$lat = (float) $setting('map_lat');
$lng = (float) $setting('map_lng');
$coords = $lat . ',' . $lng;
$mapSrc = 'https://maps.google.com/maps?q=' . rawurlencode($coords) . '&z=17&output=embed';
$directions = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($coords);
$waText = 'Hola, quisiera consultar por una hora en ' . $setting('site_name', 'Style by Vale') . '.';
?>
<section class="section contact" id="contacto" aria-labelledby="contact-title">
  <div class="wrap contact__grid">
    <div class="contact__info">
      <h2 class="section__title" id="contact-title">Contacto</h2>

      <dl class="contact__list">
        <?php if ($setting('address') !== ''): ?>
          <div>
            <dt>Dirección</dt>
            <dd><?= nl2br(e($setting('address'))) ?></dd>
          </div>
        <?php endif; ?>
        <?php if ($setting('opening_hours') !== ''): ?>
          <div>
            <dt>Horario</dt>
            <dd><?= nl2br(e($setting('opening_hours'))) ?></dd>
          </div>
        <?php endif; ?>
        <div>
          <dt>WhatsApp</dt>
          <dd><a class="link" href="<?= e(whatsapp_link($setting('whatsapp'), $waText)) ?>" target="_blank" rel="noopener"><?= e($setting('whatsapp_display')) ?></a></dd>
        </div>
        <div>
          <dt>Redes</dt>
          <dd>
            <a class="link" href="<?= e($setting('instagram_url')) ?>" target="_blank" rel="noopener">Instagram</a>
            <span class="contact__sep" aria-hidden="true"></span>
            <a class="link" href="<?= e($setting('tiktok_url')) ?>" target="_blank" rel="noopener">TikTok</a>
          </dd>
        </div>
      </dl>

      <div class="contact__actions">
        <a class="btn" href="<?= e(whatsapp_link($setting('whatsapp'), $waText)) ?>" target="_blank" rel="noopener">Escribir por WhatsApp</a>
        <a class="btn btn--ghost" href="<?= e($directions) ?>" target="_blank" rel="noopener">Cómo llegar</a>
      </div>
    </div>

    <div class="map">
      <iframe
        title="Mapa con la ubicación de <?= e($setting('site_name')) ?>"
        src="<?= e($mapSrc) ?>"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        allowfullscreen></iframe>
    </div>
  </div>
</section>
