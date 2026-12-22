<?php
declare(strict_types=1);

/** Agenda: ver, confirmar, reagendar, cancelar y registrar citas manuales. */

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\ValidationException;
use App\Repositories\AppointmentRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\ProfessionalRepository;
use App\Services\Availability;
use App\Services\BookingConflict;
use App\Services\BookingService;

$isAdmin = Auth::isAdmin();
$scopePid = $isAdmin ? null : (Auth::professionalId() ?? -1);

/** La cita debe existir y, si es profesional, ser suya. */
$ownAppointment = static function (int $id) use ($scopePid): ?array {
    $a = AppointmentRepository::find($id);
    if (!$a || ($scopePid !== null && (int) $a['professional_id'] !== $scopePid)) {
        return null;
    }
    return $a;
};

if (is_post()) {
    Csrf::check();
    $action = post_str('action');
    try {
        if ($action === 'status') {
            $a = $ownAppointment((int) ($_POST['id'] ?? 0));
            if (!$a) {
                throw new ValidationException(['id' => 'No encontramos esa cita.']);
            }
            $status = post_str('status');
            if ($status === 'confirmed' && $a['starts_at'] >= now_str()) {
                // Reconfirmar una cancelada exige que la hora siga libre.
                $date = substr($a['starts_at'], 0, 10);
                if ($a['status'] === 'cancelled' && !Availability::isFree((int) $a['professional_id'], (int) $a['service_id'], $date, substr($a['starts_at'], 11, 5), (int) $a['id'])) {
                    throw new ValidationException(['id' => 'Esa hora ya está ocupada; reagenda la cita.']);
                }
            }
            AppointmentRepository::setStatus((int) $a['id'], $status);
            flash('Estado actualizado: ' . strtolower(AppointmentRepository::STATUSES[$status] ?? $status) . '.');
        } elseif ($action === 'reschedule') {
            $a = $ownAppointment((int) ($_POST['id'] ?? 0));
            if (!$a) {
                throw new ValidationException(['id' => 'No encontramos esa cita.']);
            }
            $date = post_str('date');
            $time = post_str('time');
            if (!valid_date($date) || !valid_time($time)) {
                throw new ValidationException(['date' => 'Indica una fecha y una hora válidas.']);
            }
            if (!Availability::isFree((int) $a['professional_id'], (int) $a['service_id'], $date, $time, (int) $a['id'])) {
                throw new ValidationException(['time' => 'Esa hora no está libre en la agenda de ' . $a['professional_name'] . ' (horario, colación, día libre u otra cita).']);
            }
            $start = new DateTimeImmutable("{$date} {$time}:00", app_tz());
            $end = $start->modify('+' . (int) $a['duration_min'] . ' minutes');
            AppointmentRepository::reschedule((int) $a['id'], $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'));
            flash('Cita reagendada para el ' . date_es($date) . ' a las ' . $time . '.');
        } elseif ($action === 'create') {
            $in = $_POST;
            if ($scopePid !== null) {
                $in['professional_id'] = $scopePid; // una profesional solo agenda en su propia agenda
            }
            $booking = BookingService::create($in, true);
            flash('Cita registrada y confirmada (código ' . $booking['code'] . ').');
        }
    } catch (ValidationException | BookingConflict $e) {
        flash($e->getMessage(), 'error');
    }
    redirect(self_url());
}

// ----- Filtros -----
$filters = [
    'professional_id' => $isAdmin ? (int) ($_GET['professional_id'] ?? 0) : $scopePid,
    'date_from' => valid_date((string) ($_GET['date_from'] ?? '')) ? $_GET['date_from'] : (isset($_GET['date_from']) ? '' : today_str()),
    'date_to' => valid_date((string) ($_GET['date_to'] ?? '')) ? $_GET['date_to'] : '',
    'status' => (string) ($_GET['status'] ?? ''),
];
$appointments = AppointmentRepository::search($filters);

$professionals = $isAdmin ? ProfessionalRepository::all() : [];
$statusOptions = ['' => 'Todos los estados'] + AppointmentRepository::STATUSES;

// Para registrar citas manuales: servicios y profesionales activos.
$serviceOptions = [];
foreach (CatalogRepository::services() as $s) {
    if ((int) $s['active']) {
        $serviceOptions[$s['id']] = $s['category_name'] . ' · ' . $s['name'] . ' (' . duration_label((int) $s['duration_min']) . ')';
    }
}
$proOptions = [];
foreach (ProfessionalRepository::all() as $p) {
    if ((int) $p['active']) {
        $proOptions[$p['id']] = $p['name'];
    }
}

admin_header($isAdmin ? 'Agenda' : 'Mi agenda', 'appointments');
?>
<form class="filters" method="get">
  <?php if ($isAdmin): ?>
    <?= f_select('professional_id', 'Profesional', ['' => 'Todas'] + array_column($professionals, 'name', 'id'), $filters['professional_id'] ?: '') ?>
  <?php endif; ?>
  <?= f_text('date_from', 'Desde', $filters['date_from'], ['type' => 'date']) ?>
  <?= f_text('date_to', 'Hasta', $filters['date_to'], ['type' => 'date']) ?>
  <?= f_select('status', 'Estado', $statusOptions, $filters['status']) ?>
  <div class="filters__actions">
    <button class="btn" type="submit">Filtrar</button>
    <a class="btn btn--ghost" href="/admin/appointments.php?date_from=">Ver todas</a>
  </div>
</form>

<details class="panel panel--details">
  <summary>Registrar una cita manual (por teléfono o WhatsApp)</summary>
  <form method="post" action="<?= e(self_url()) ?>" class="form-grid">
    <?= Csrf::field() ?><?= f_hidden('action', 'create') ?>
    <?= f_select('service_id', 'Tratamiento', ['' => 'Elige un tratamiento'] + $serviceOptions, '', ['required' => true]) ?>
    <?php if ($isAdmin): ?>
      <?= f_select('professional_id', 'Profesional', ['' => 'Elige una profesional'] + $proOptions, '', ['required' => true]) ?>
    <?php endif; ?>
    <?= f_text('date', 'Fecha', '', ['type' => 'date', 'required' => true, 'min' => today_str()]) ?>
    <?= f_text('time', 'Hora', '', ['type' => 'time', 'required' => true, 'step' => 300]) ?>
    <?= f_text('name', 'Nombre de la clienta', '', ['required' => true, 'maxlength' => 80]) ?>
    <?= f_text('phone', 'Teléfono', '', ['type' => 'tel', 'required' => true, 'placeholder' => '+56 9 1234 5678']) ?>
    <?= f_text('email', 'Correo (opcional)', '', ['type' => 'email']) ?>
    <?= f_text('notes', 'Observaciones (opcional)', '', ['maxlength' => 500]) ?>
    <div class="form-grid__actions"><button class="btn" type="submit">Registrar cita</button></div>
  </form>
</details>

<section class="panel">
  <?php if (!$appointments): ?>
    <p class="empty">No hay citas con estos filtros.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Fecha y hora</th><th>Cliente</th><th>Tratamiento</th><?php if ($isAdmin): ?><th>Profesional</th><?php endif; ?><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
        <?php foreach ($appointments as $a):
            $waText = sprintf('Hola %s, te escribimos de Style by Vale por tu hora de %s el %s a las %s.', $a['client_name'], $a['service_name'], date_es($a['starts_at']), substr($a['starts_at'], 11, 5));
            $closed = in_array($a['status'], ['cancelled', 'completed', 'no_show'], true);
        ?>
          <tr>
            <td>
              <strong><?= e(date_es($a['starts_at'])) ?></strong><br>
              <?= e(substr($a['starts_at'], 11, 5)) ?> a <?= e(substr($a['ends_at'], 11, 5)) ?>
              <br><small>Código <?= e($a['code']) ?></small>
            </td>
            <td>
              <?= e($a['client_name']) ?><br>
              <a class="link" href="<?= e(whatsapp_link($a['client_phone'], $waText)) ?>" target="_blank" rel="noopener"><?= e($a['client_phone']) ?></a>
              <?php if ($a['client_email']): ?><br><small><?= e($a['client_email']) ?></small><?php endif; ?>
              <?php if ($a['notes']): ?><br><small class="note">“<?= e($a['notes']) ?>”</small><?php endif; ?>
            </td>
            <td><?= e($a['service_name']) ?><br><small><?= e(duration_label((int) $a['duration_min'])) ?></small></td>
            <?php if ($isAdmin): ?><td><?= e($a['professional_name']) ?></td><?php endif; ?>
            <td><?= status_badge($a['status']) ?></td>
            <td class="actions">
              <?php foreach ([
                  'pending' => ['confirmed', 'Confirmar', 'btn--small'],
                  'cancelled' => ['confirmed', 'Reactivar', 'btn--small btn--ghost'],
              ] as $from => [$to, $label, $class]):
                  if ($a['status'] !== $from) { continue; } ?>
                <form method="post" action="<?= e(self_url()) ?>">
                  <?= Csrf::field() ?><?= f_hidden('action', 'status') ?><?= f_hidden('id', $a['id']) ?><?= f_hidden('status', $to) ?>
                  <button class="btn <?= e($class) ?>" type="submit"><?= e($label) ?></button>
                </form>
              <?php endforeach; ?>

              <?php if ($a['status'] === 'confirmed'): ?>
                <form method="post" action="<?= e(self_url()) ?>">
                  <?= Csrf::field() ?><?= f_hidden('action', 'status') ?><?= f_hidden('id', $a['id']) ?><?= f_hidden('status', 'completed') ?>
                  <button class="btn btn--small btn--ghost" type="submit">Marcar realizada</button>
                </form>
                <form method="post" action="<?= e(self_url()) ?>">
                  <?= Csrf::field() ?><?= f_hidden('action', 'status') ?><?= f_hidden('id', $a['id']) ?><?= f_hidden('status', 'no_show') ?>
                  <button class="btn btn--small btn--ghost" type="submit">No asistió</button>
                </form>
              <?php endif; ?>

              <?php if (!$closed || $a['status'] === 'cancelled'): ?>
                <details class="inline-details">
                  <summary class="btn btn--small btn--ghost">Reagendar</summary>
                  <form method="post" action="<?= e(self_url()) ?>" class="inline-form">
                    <?= Csrf::field() ?><?= f_hidden('action', 'reschedule') ?><?= f_hidden('id', $a['id']) ?>
                    <?= f_text('date', 'Nueva fecha', substr($a['starts_at'], 0, 10), ['type' => 'date', 'required' => true, 'min' => today_str()]) ?>
                    <?= f_text('time', 'Nueva hora', substr($a['starts_at'], 11, 5), ['type' => 'time', 'required' => true, 'step' => 300]) ?>
                    <button class="btn btn--small" type="submit">Guardar</button>
                  </form>
                </details>
              <?php endif; ?>

              <?php if (!$closed): ?>
                <form method="post" action="<?= e(self_url()) ?>" onsubmit="return confirm('¿Cancelar esta cita?');">
                  <?= Csrf::field() ?><?= f_hidden('action', 'status') ?><?= f_hidden('id', $a['id']) ?><?= f_hidden('status', 'cancelled') ?>
                  <button class="btn btn--small btn--danger" type="submit">Cancelar</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php admin_footer(); ?>
