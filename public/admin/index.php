<?php
declare(strict_types=1);

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Repositories\AppointmentRepository;
use App\Repositories\ReviewRepository;

$isAdmin = Auth::isAdmin();
$scope = $isAdmin ? null : (Auth::professionalId() ?? -1);

$stats = AppointmentRepository::stats($scope);
$upcoming = AppointmentRepository::upcoming(8, $scope);
$reviewCounts = $isAdmin ? ReviewRepository::counts() : null;

admin_header('Resumen', 'dashboard');
?>
<section class="cards">
  <a class="stat" href="/admin/appointments.php?date_from=<?= e(today_str()) ?>&amp;date_to=<?= e(today_str()) ?>">
    <span class="stat__num"><?= (int) $stats['today'] ?></span>
    <span class="stat__label">Citas hoy</span>
  </a>
  <a class="stat" href="/admin/appointments.php?status=pending&amp;date_from=<?= e(today_str()) ?>">
    <span class="stat__num"><?= (int) $stats['pending'] ?></span>
    <span class="stat__label">Por confirmar</span>
  </a>
  <a class="stat" href="/admin/appointments.php?date_from=<?= e(today_str()) ?>">
    <span class="stat__num"><?= (int) $stats['upcoming'] ?></span>
    <span class="stat__label">Próximas citas</span>
  </a>
  <?php if ($reviewCounts !== null): ?>
    <a class="stat" href="/admin/reviews.php?status=pending">
      <span class="stat__num"><?= (int) $reviewCounts['pending'] ?></span>
      <span class="stat__label">Opiniones por revisar</span>
    </a>
  <?php endif; ?>
</section>

<section class="panel">
  <h2 class="panel__title">Próximas citas</h2>
  <?php if (!$upcoming): ?>
    <p class="empty">No hay citas próximas. Cuando alguien reserve desde el sitio, aparecerá aquí.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Fecha</th><th>Cliente</th><th>Tratamiento</th><?php if ($isAdmin): ?><th>Profesional</th><?php endif; ?><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($upcoming as $a): ?>
          <tr>
            <td><strong><?= e(datetime_es($a['starts_at'])) ?></strong></td>
            <td><?= e($a['client_name']) ?><br><small><?= e($a['client_phone']) ?></small></td>
            <td><?= e($a['service_name']) ?></td>
            <?php if ($isAdmin): ?><td><?= e($a['professional_name']) ?></td><?php endif; ?>
            <td><?= status_badge($a['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="panel__more"><a class="link" href="/admin/appointments.php">Ver toda la agenda</a></p>
  <?php endif; ?>
</section>
<?php admin_footer(); ?>
