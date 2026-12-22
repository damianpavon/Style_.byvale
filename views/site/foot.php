<?php
/** @var callable $setting */
$waFab = whatsapp_link($setting('whatsapp'), 'Hola, quisiera consultar por una hora.');
?>
</main>

<footer class="footer">
  <div class="wrap footer__inner">
    <p class="footer__brand"><?= e($setting('site_name', 'Style by Vale')) ?></p>
    <p class="footer__legal">© <?= date('Y') ?> <?= e($setting('site_name', 'Style by Vale')) ?>. Todos los derechos reservados.</p>
    <a class="footer__staff" href="/admin/login.php">Acceso del equipo</a>
  </div>
</footer>

<a class="wa-fab" href="<?= e($waFab) ?>" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp">WhatsApp</a>

<div class="lightbox" id="lightbox" hidden role="dialog" aria-modal="true" aria-label="Foto ampliada">
  <button class="lightbox__close" type="button" aria-label="Cerrar">×</button>
  <img class="lightbox__img" alt="">
</div>

<script src="<?= asset('js/main.js') ?>" defer></script>
<script src="<?= asset('js/reviews.js') ?>" defer></script>
<script src="<?= asset('js/booking.js') ?>" defer></script>
</body>
</html>
