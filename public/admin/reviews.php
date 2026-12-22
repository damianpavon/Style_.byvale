<?php
declare(strict_types=1);

/** Moderación de opiniones: aprobar, rechazar o eliminar reseñas y sus fotos/videos. */

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Repositories\ProfessionalRepository;
use App\Repositories\ReviewRepository;

Auth::requireAdmin();

if (is_post()) {
    Csrf::check();
    $action = post_str('action');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'approve' && $id) {
        ReviewRepository::setStatus($id, 'approved');
        flash('Opinión aprobada: ya se muestra en el sitio y suma a la calificación de la profesional.');
    } elseif ($action === 'reject' && $id) {
        ReviewRepository::setStatus($id, 'rejected');
        flash('Opinión rechazada. No se muestra en el sitio.');
    } elseif ($action === 'pending' && $id) {
        ReviewRepository::setStatus($id, 'pending');
        flash('Opinión devuelta a pendientes.');
    } elseif ($action === 'delete' && $id) {
        ReviewRepository::delete($id);
        flash('Opinión eliminada junto con sus archivos.');
    } elseif ($action === 'delete_media') {
        ReviewRepository::deleteMedia((int) ($_POST['media_id'] ?? 0));
        flash('Archivo eliminado de la opinión.');
    }
    redirect(self_url());
}

$status = isset(ReviewRepository::STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : 'pending';
$professionalId = (int) ($_GET['professional_id'] ?? 0) ?: null;
$reviews = ReviewRepository::adminList($status, $professionalId);
$counts = ReviewRepository::counts();
$professionals = ProfessionalRepository::all();

admin_header('Opiniones', 'reviews');
?>
<nav class="tabs" aria-label="Estado de las opiniones">
  <?php foreach (ReviewRepository::STATUSES as $key => $label): ?>
    <a class="tabs__tab<?= $status === $key ? ' is-active' : '' ?>" href="?status=<?= e($key) ?><?= $professionalId ? '&amp;professional_id=' . (int) $professionalId : '' ?>">
      <?= e($label) ?> <span class="count"><?= (int) $counts[$key] ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<form class="filters" method="get">
  <?= f_hidden('status', $status) ?>
  <?= f_select('professional_id', 'Profesional', ['' => 'Todas'] + array_column($professionals, 'name', 'id'), $professionalId ?: '') ?>
  <div class="filters__actions"><button class="btn" type="submit">Filtrar</button></div>
</form>

<?php if (!$reviews): ?>
  <p class="empty">No hay opiniones en esta lista.</p>
<?php endif; ?>

<?php foreach ($reviews as $r): ?>
  <article class="panel review">
    <header class="review__head">
      <div>
        <?= stars((float) $r['rating']) ?>
        <strong><?= e($r['author_name']) ?></strong>
        <small><?= e(datetime_es($r['created_at'])) ?></small>
      </div>
      <small>Atendida por <strong><?= e($r['professional_name']) ?></strong><?= $r['service_name'] ? ' · ' . e($r['service_name']) : '' ?></small>
    </header>

    <p class="review__body"><?= nl2br(e($r['body'])) ?></p>

    <?php if ($r['media']): ?>
      <ul class="media">
        <?php foreach ($r['media'] as $m): ?>
          <li class="media__item">
            <?php if ($m['type'] === 'video'): ?>
              <video controls preload="metadata" src="<?= e(media_url($m['path'])) ?>"></video>
            <?php else: ?>
              <a href="<?= e(media_url($m['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(media_url($m['path'])) ?>" alt="Foto de la opinión" loading="lazy"></a>
            <?php endif; ?>
            <form method="post" action="<?= e(self_url()) ?>" onsubmit="return confirm('¿Eliminar este archivo?');">
              <?= Csrf::field() ?><?= f_hidden('action', 'delete_media') ?><?= f_hidden('media_id', $m['id']) ?>
              <button class="btn btn--small btn--ghost" type="submit">Quitar <?= $m['type'] === 'video' ? 'video' : 'foto' ?></button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <footer class="review__actions">
      <?php foreach ([
          'approve' => ['Aprobar', 'btn', 'approved'],
          'reject' => ['Rechazar', 'btn btn--ghost', 'rejected'],
          'pending' => ['Volver a pendientes', 'btn btn--ghost', 'pending'],
      ] as $action => [$label, $class, $target]):
          if ($r['status'] === $target) { continue; } ?>
        <form method="post" action="<?= e(self_url()) ?>">
          <?= Csrf::field() ?><?= f_hidden('action', $action) ?><?= f_hidden('id', $r['id']) ?>
          <button class="<?= e($class) ?> btn--small" type="submit"><?= e($label) ?></button>
        </form>
      <?php endforeach; ?>
      <form method="post" action="<?= e(self_url()) ?>" onsubmit="return confirm('¿Eliminar esta opinión y sus archivos? No se puede deshacer.');">
        <?= Csrf::field() ?><?= f_hidden('action', 'delete') ?><?= f_hidden('id', $r['id']) ?>
        <button class="btn btn--small btn--danger" type="submit">Eliminar</button>
      </form>
    </footer>
  </article>
<?php endforeach; ?>
<?php admin_footer(); ?>
