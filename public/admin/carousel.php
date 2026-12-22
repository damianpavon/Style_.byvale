<?php
declare(strict_types=1);

/** Carrusel de redes: se sube la portada y se pega el enlace de la publicación de Instagram o TikTok. */

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\ValidationException;
use App\Repositories\CarouselRepository;

Auth::requireAdmin();

if (is_post()) {
    Csrf::check();
    $action = post_str('action');
    $id = (int) ($_POST['id'] ?? 0) ?: null;
    try {
        if ($action === 'save') {
            $link = post_str('link_url', 500);
            if (!preg_match('#^https?://#i', $link) || !filter_var($link, FILTER_VALIDATE_URL)) {
                throw new ValidationException(['link_url' => 'Pega el enlace completo de la publicación, empezando con https://']);
            }
            $image = post_image('image', 'social');
            if (!$id && $image === null) {
                throw new ValidationException(['image' => 'Sube la imagen de portada de la publicación.']);
            }
            CarouselRepository::save([
                'platform' => post_str('platform'),
                'title' => post_str('title', 150),
                'link_url' => $link,
                'sort_order' => (int) post_str('sort_order'),
                'active' => post_bool('active'),
                'image' => $image,
            ], $id);
            flash($id ? 'Publicación actualizada.' : 'Publicación agregada al carrusel.');
        } elseif ($action === 'delete' && $id) {
            CarouselRepository::delete($id);
            flash('Publicación eliminada del carrusel.');
        }
    } catch (ValidationException $e) {
        flash($e->getMessage(), 'error');
    }
    redirect('/admin/carousel.php');
}

$items = CarouselRepository::all();

$form = static function (?array $it): void {
    ?>
    <form method="post" enctype="multipart/form-data" class="form-grid">
      <?= Csrf::field() ?><?= f_hidden('action', 'save') ?><?= $it ? f_hidden('id', $it['id']) : '' ?>
      <?= f_select('platform', 'Red social', CarouselRepository::PLATFORMS, $it['platform'] ?? 'instagram') ?>
      <?= f_text('link_url', 'Enlace de la publicación', $it['link_url'] ?? '', ['type' => 'url', 'required' => true, 'maxlength' => 500, 'placeholder' => 'https://www.instagram.com/p/…']) ?>
      <?= f_text('title', 'Texto breve (opcional)', $it['title'] ?? '', ['maxlength' => 150]) ?>
      <?= f_text('sort_order', 'Orden', $it['sort_order'] ?? 0, ['type' => 'number']) ?>
      <?= f_check('active', 'Visible en el carrusel', $it ? (bool) $it['active'] : true) ?>
      <div class="form-grid__wide"><?= f_file('image', $it ? 'Cambiar portada' : 'Portada', $it['image'] ?? null, 'image/jpeg,image/png,image/webp', 'Mejor en vertical 4:5. JPG, PNG o WEBP, hasta 5 MB.') ?></div>
      <div class="form-grid__actions"><button class="btn" type="submit"><?= $it ? 'Guardar cambios' : 'Agregar al carrusel' ?></button></div>
    </form>
    <?php
};

admin_header('Carrusel de redes', 'carousel');
?>
<section class="panel">
  <p class="panel__lead">Las publicaciones se muestran en el sitio como tarjetas con su portada. Al tocar una, se abre el enlace en Instagram o TikTok.</p>
  <details class="panel--details inline-details">
    <summary class="btn btn--small">Nueva publicación</summary>
    <?php $form(null); ?>
  </details>

  <?php if (!$items): ?>
    <p class="empty">Aún no hay publicaciones. Mientras no agregues ninguna, el sitio muestra solo los enlaces a Instagram y TikTok.</p>
  <?php endif; ?>

  <ul class="rows">
    <?php foreach ($items as $it): ?>
      <li class="row">
        <div class="row__head">
          <div class="row__media">
            <img class="row__thumb" src="<?= e(media_url($it['image'])) ?>" alt="">
            <div>
              <strong><?= e($it['title'] ?: 'Sin texto') ?></strong>
              <?php if (!(int) $it['active']): ?><span class="badge badge--cancelled">Oculta</span><?php endif; ?>
              <br><small><?= e(CarouselRepository::PLATFORMS[$it['platform']] ?? $it['platform']) ?> · orden <?= (int) $it['sort_order'] ?></small>
            </div>
          </div>
          <details class="inline-details">
            <summary class="btn btn--small btn--ghost">Editar</summary>
            <?php $form($it); ?>
            <form method="post" onsubmit="return confirm('¿Quitar esta publicación del carrusel?');">
              <?= Csrf::field() ?><?= f_hidden('action', 'delete') ?><?= f_hidden('id', $it['id']) ?>
              <button class="btn btn--small btn--danger" type="submit">Eliminar publicación</button>
            </form>
          </details>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php admin_footer(); ?>
