<?php
declare(strict_types=1);

/**
 * Profesionales: perfil, servicios que realizan, horario semanal, días libres y acceso al panel.
 * La administradora gestiona a todas; una profesional solo ve y edita su propio perfil.
 */

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\ValidationException;
use App\Repositories\CatalogRepository;
use App\Repositories\ProfessionalRepository;
use App\Repositories\UserRepository;

$isAdmin = Auth::isAdmin();
$myPid = Auth::professionalId();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$isAdmin) {
    if (!$myPid) {
        admin_header('Mi perfil', 'professionals');
        echo '<p class="empty">Tu cuenta aún no está vinculada a un perfil. Pídele a la administradora que lo haga.</p>';
        admin_footer();
        exit;
    }
    $id = $myPid; // una profesional nunca puede salir de su propio perfil
}

if (is_post()) {
    Csrf::check();
    $action = post_str('action');
    $target = $id ? ProfessionalRepository::find($id) : null;
    try {
        if ($action === 'create' && $isAdmin) {
            $name = post_str('name', 100);
            if ($name === '') {
                throw new ValidationException(['name' => 'Escribe el nombre de la profesional.']);
            }
            $newId = ProfessionalRepository::save([
                'name' => $name, 'headline' => '', 'bio' => '', 'experience_years' => '', 'certifications' => '',
                'sort_order' => 99, 'active' => 1,
            ]);
            flash('Perfil creado. Completa sus datos, servicios y horario.');
            redirect('/admin/professionals.php?id=' . $newId);
        }

        if (!$target) {
            throw new ValidationException(['id' => 'No encontramos a esa profesional.']);
        }

        if ($action === 'save_profile') {
            $name = post_str('name', 100);
            if ($name === '') {
                throw new ValidationException(['name' => 'El nombre no puede quedar vacío.']);
            }
            $years = post_str('experience_years');
            if ($years !== '' && (!ctype_digit($years) || (int) $years > 80)) {
                throw new ValidationException(['experience_years' => 'Los años de experiencia deben ser un número entre 0 y 80.']);
            }
            $data = [
                'name' => $name,
                'headline' => post_str('headline', 150),
                'bio' => post_str('bio'),
                'experience_years' => $years,
                'certifications' => post_str('certifications'),
                'photo' => post_image('photo', 'team'),
            ];
            if ($isAdmin) {
                $data['sort_order'] = (int) post_str('sort_order');
                $data['active'] = post_bool('active');
            }
            ProfessionalRepository::save($data, $id);
            flash('Perfil guardado.');
        } elseif ($action === 'save_services' && $isAdmin) {
            ProfessionalRepository::setServices($id, (array) ($_POST['services'] ?? []));
            flash('Servicios actualizados.');
        } elseif ($action === 'save_schedule') {
            $days = [];
            for ($wd = 1; $wd <= 7; $wd++) {
                $days[$wd] = [
                    'active' => !empty($_POST['day'][$wd]['active']),
                    'start' => (string) ($_POST['day'][$wd]['start'] ?? ''),
                    'end' => (string) ($_POST['day'][$wd]['end'] ?? ''),
                    'break_start' => (string) ($_POST['day'][$wd]['break_start'] ?? ''),
                    'break_end' => (string) ($_POST['day'][$wd]['break_end'] ?? ''),
                ];
                // Un día marcado con datos incompletos no se guarda en silencio: se avisa.
                $d = $days[$wd];
                if (!$d['active']) {
                    continue;
                }
                $dia = ucfirst(DIAS_ES[$wd]);
                $start = time_hms($d['start']);
                $end = time_hms($d['end']);
                if (!$start || !$end || $start >= $end) {
                    throw new ValidationException(['day' => "{$dia}: la hora de salida debe ser posterior a la de entrada."]);
                }
                $bs = time_hms($d['break_start']);
                $be = time_hms($d['break_end']);
                if (($d['break_start'] !== '' || $d['break_end'] !== '')) {
                    if (!$bs || !$be || $bs >= $be) {
                        throw new ValidationException(['day' => "{$dia}: indica el inicio y el fin de la colación (el fin después del inicio), o deja ambos vacíos."]);
                    }
                    if ($bs < $start || $be > $end) {
                        throw new ValidationException(['day' => "{$dia}: la colación debe quedar dentro del horario de atención."]);
                    }
                }
            }
            ProfessionalRepository::saveSchedule($id, $days);
            flash('Horario semanal guardado. Los cambios se reflejan de inmediato en las horas disponibles.');
        } elseif ($action === 'add_timeoff') {
            $from = post_str('date_from');
            $to = post_str('date_to') ?: $from;
            if (!valid_date($from) || !valid_date($to) || $to < $from) {
                throw new ValidationException(['date_from' => 'Indica un rango de fechas válido.']);
            }
            ProfessionalRepository::addTimeOff($id, $from, $to, post_str('reason', 150));
            flash('Día libre agregado. Esas fechas ya no mostrarán horas disponibles.');
        } elseif ($action === 'delete_timeoff') {
            ProfessionalRepository::deleteTimeOff((int) ($_POST['timeoff_id'] ?? 0), $id);
            flash('Día libre eliminado.');
        } elseif ($action === 'save_account' && $isAdmin) {
            $email = mb_strtolower(post_str('email', 150));
            $password = (string) ($_POST['password'] ?? '');
            $existing = UserRepository::forProfessional($id);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new ValidationException(['email' => 'Ingresa un correo válido para su acceso.']);
            }
            if (UserRepository::emailTaken($email, $existing ? (int) $existing['id'] : null)) {
                throw new ValidationException(['email' => 'Ese correo ya está en uso por otra cuenta.']);
            }
            if (!$existing && mb_strlen($password) < 10) {
                throw new ValidationException(['password' => 'La clave inicial debe tener al menos 10 caracteres.']);
            }
            if ($password !== '' && mb_strlen($password) < 10) {
                throw new ValidationException(['password' => 'La clave nueva debe tener al menos 10 caracteres.']);
            }
            if ($existing) {
                $fields = ['email' => $email, 'name' => $target['name'], 'active' => post_bool('active')];
                if ($password !== '') {
                    $fields['password'] = $password;
                }
                UserRepository::update((int) $existing['id'], $fields);
                flash('Acceso actualizado.');
            } else {
                UserRepository::create($target['name'], $email, $password, 'professional', $id);
                flash('Acceso creado. Ya puede ingresar al panel con ese correo y clave.');
            }
        } elseif ($action === 'delete' && $isAdmin) {
            ProfessionalRepository::delete($id);
            flash('Profesional eliminada.');
            redirect('/admin/professionals.php');
        }
    } catch (ValidationException $e) {
        flash($e->getMessage(), 'error');
    } catch (PDOException $e) {
        flash(delete_blocked_message('a esta profesional'), 'error');
    }
    redirect(self_url());
}

// ================= Listado (solo administradora) =================
if ($isAdmin && !$id) {
    $all = ProfessionalRepository::all();
    admin_header('Profesionales', 'professionals');
    ?>
    <section class="panel">
      <details class="panel--details inline-details">
        <summary class="btn btn--small">Nueva profesional</summary>
        <form method="post" class="form-grid">
          <?= Csrf::field() ?><?= f_hidden('action', 'create') ?>
          <?= f_text('name', 'Nombre', '', ['required' => true, 'maxlength' => 100]) ?>
          <div class="form-grid__actions"><button class="btn" type="submit">Crear y completar perfil</button></div>
        </form>
      </details>

      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Profesional</th><th>Calificación</th><th>Estado</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($all as $p): ?>
            <tr>
              <td><strong><?= e($p['name']) ?></strong><?php if ($p['headline']): ?><br><small><?= e($p['headline']) ?></small><?php endif; ?></td>
              <td><?= $p['count'] > 0 ? e(rating_label((float) $p['avg'])) . ' ★ (' . (int) $p['count'] . ')' : '<small>Sin opiniones</small>' ?></td>
              <td><?= (int) $p['active'] ? '<span class="badge badge--confirmed">Activa</span>' : '<span class="badge badge--cancelled">Oculta</span>' ?></td>
              <td class="actions"><a class="btn btn--small btn--ghost" href="/admin/professionals.php?id=<?= (int) $p['id'] ?>">Editar perfil y agenda</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php
    admin_footer();
    exit;
}

// ================= Edición de una profesional =================
$p = ProfessionalRepository::find($id);
if (!$p) {
    http_response_code(404);
    admin_header('Profesional no encontrada', 'professionals');
    echo '<p class="empty">No encontramos a esa profesional. <a class="link" href="/admin/professionals.php">Volver al listado</a></p>';
    admin_footer();
    exit;
}

$schedule = ProfessionalRepository::schedule($id);
$timeOff = ProfessionalRepository::timeOff($id);
$serviceIds = ProfessionalRepository::serviceIds($id);
$account = $isAdmin ? UserRepository::forProfessional($id) : null;

$services = CatalogRepository::services();
$byCategory = [];
foreach ($services as $s) {
    $byCategory[$s['category_name']][] = $s;
}

admin_header($isAdmin ? 'Perfil de ' . $p['name'] : 'Mi perfil', 'professionals');
?>
<?php if ($isAdmin): ?>
  <p class="crumb"><a class="link" href="/admin/professionals.php">← Todas las profesionales</a></p>
<?php endif; ?>

<section class="panel">
  <h2 class="panel__title">Perfil</h2>
  <form method="post" enctype="multipart/form-data" class="form-grid" action="<?= e(self_url()) ?>">
    <?= Csrf::field() ?><?= f_hidden('action', 'save_profile') ?><?= f_hidden('id', $id) ?>
    <?= f_text('name', 'Nombre', $p['name'], ['required' => true, 'maxlength' => 100]) ?>
    <?= f_text('headline', 'Título o especialidad', $p['headline'], ['maxlength' => 150, 'placeholder' => 'Ej. Esteticista · Técnica en uñas']) ?>
    <?= f_text('experience_years', 'Años de experiencia', $p['experience_years'], ['type' => 'number', 'min' => 0, 'max' => 80]) ?>
    <?php if ($isAdmin): ?>
      <?= f_text('sort_order', 'Orden en el sitio', $p['sort_order'], ['type' => 'number']) ?>
      <?= f_check('active', 'Visible y con agenda abierta', (bool) $p['active']) ?>
    <?php endif; ?>
    <div class="form-grid__wide"><?= f_area('bio', 'Presentación', $p['bio'], ['rows' => 3, 'help' => 'Un párrafo breve sobre ella y su forma de trabajar.']) ?></div>
    <div class="form-grid__wide"><?= f_area('certifications', 'Títulos y certificaciones', $p['certifications'], ['rows' => 4, 'help' => 'Una por línea. Se muestran como lista en el sitio.']) ?></div>
    <div class="form-grid__wide"><?= f_file('photo', 'Foto', $p['photo'], 'image/jpeg,image/png,image/webp', 'Vertical funciona mejor. JPG, PNG o WEBP, hasta 5 MB.') ?></div>
    <div class="form-grid__actions"><button class="btn" type="submit">Guardar perfil</button></div>
  </form>
</section>

<?php if ($isAdmin): ?>
<section class="panel">
  <h2 class="panel__title">Servicios que realiza</h2>
  <p class="panel__lead">Solo estos servicios aparecen al reservar con ella.</p>
  <form method="post" action="<?= e(self_url()) ?>">
    <?= Csrf::field() ?><?= f_hidden('action', 'save_services') ?><?= f_hidden('id', $id) ?>
    <?php foreach ($byCategory as $category => $list): ?>
      <fieldset class="checks">
        <legend><?= e($category) ?></legend>
        <?php foreach ($list as $s): ?>
          <?= f_check('services[]', $s['name'] . ($s['subcategory_name'] ? ' (' . $s['subcategory_name'] . ')' : ''), in_array((int) $s['id'], $serviceIds, true), (string) $s['id']) ?>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
    <button class="btn" type="submit">Guardar servicios</button>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <h2 class="panel__title">Horario semanal</h2>
  <p class="panel__lead">Marca los días que atiende. La colación es opcional y no se ofrecen horas en ese tramo.</p>
  <form method="post" action="<?= e(self_url()) ?>">
    <?= Csrf::field() ?><?= f_hidden('action', 'save_schedule') ?><?= f_hidden('id', $id) ?>
    <div class="table-wrap">
      <table class="table table--schedule">
        <thead><tr><th>Día</th><th>Atiende</th><th>Entrada</th><th>Salida</th><th>Colación desde</th><th>hasta</th></tr></thead>
        <tbody>
        <?php for ($wd = 1; $wd <= 7; $wd++):
            $row = $schedule[$wd] ?? null;
            $v = static fn (string $key, string $default) => $row ? substr((string) $row[$key], 0, 5) : $default;
        ?>
          <tr>
            <td><strong><?= e(ucfirst(DIAS_ES[$wd])) ?></strong></td>
            <td><input type="checkbox" name="day[<?= $wd ?>][active]" value="1" aria-label="Atiende el <?= e(DIAS_ES[$wd]) ?>"<?= $row ? ' checked' : '' ?>></td>
            <td><input type="time" name="day[<?= $wd ?>][start]" value="<?= e($v('start_time', '10:00')) ?>" aria-label="Entrada <?= e(DIAS_ES[$wd]) ?>"></td>
            <td><input type="time" name="day[<?= $wd ?>][end]" value="<?= e($v('end_time', '19:00')) ?>" aria-label="Salida <?= e(DIAS_ES[$wd]) ?>"></td>
            <td><input type="time" name="day[<?= $wd ?>][break_start]" value="<?= e($row && $row['break_start'] ? substr((string) $row['break_start'], 0, 5) : '') ?>" aria-label="Inicio colación <?= e(DIAS_ES[$wd]) ?>"></td>
            <td><input type="time" name="day[<?= $wd ?>][break_end]" value="<?= e($row && $row['break_end'] ? substr((string) $row['break_end'], 0, 5) : '') ?>" aria-label="Fin colación <?= e(DIAS_ES[$wd]) ?>"></td>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table>
    </div>
    <button class="btn" type="submit">Guardar horario</button>
  </form>
</section>

<section class="panel">
  <h2 class="panel__title">Días libres y vacaciones</h2>
  <form method="post" action="<?= e(self_url()) ?>" class="form-grid">
    <?= Csrf::field() ?><?= f_hidden('action', 'add_timeoff') ?><?= f_hidden('id', $id) ?>
    <?= f_text('date_from', 'Desde', '', ['type' => 'date', 'required' => true, 'min' => today_str()]) ?>
    <?= f_text('date_to', 'Hasta (opcional)', '', ['type' => 'date', 'min' => today_str(), 'help' => 'Si lo dejas vacío es un solo día.']) ?>
    <?= f_text('reason', 'Motivo (opcional)', '', ['maxlength' => 150]) ?>
    <div class="form-grid__actions"><button class="btn" type="submit">Agregar día libre</button></div>
  </form>
  <?php if ($timeOff): ?>
    <ul class="rows">
      <?php foreach ($timeOff as $t): ?>
        <li class="row">
          <div class="row__head">
            <div>
              <strong><?= $t['date_from'] === $t['date_to'] ? e(date_es($t['date_from'], true)) : e(date_es($t['date_from'])) . ' al ' . e(date_es($t['date_to'], true)) ?></strong>
              <?php if ($t['reason']): ?><br><small><?= e($t['reason']) ?></small><?php endif; ?>
            </div>
            <form method="post" action="<?= e(self_url()) ?>">
              <?= Csrf::field() ?><?= f_hidden('action', 'delete_timeoff') ?><?= f_hidden('id', $id) ?><?= f_hidden('timeoff_id', $t['id']) ?>
              <button class="btn btn--small btn--ghost" type="submit">Quitar</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php if ($isAdmin): ?>
<section class="panel">
  <h2 class="panel__title">Acceso al panel</h2>
  <p class="panel__lead">Con su propia cuenta, ella ve solo su agenda y edita su perfil. <?= $account ? 'Ya tiene acceso: ' . e($account['email']) . '.' : 'Aún no tiene acceso.' ?></p>
  <form method="post" action="<?= e(self_url()) ?>" class="form-grid">
    <?= Csrf::field() ?><?= f_hidden('action', 'save_account') ?><?= f_hidden('id', $id) ?>
    <?= f_text('email', 'Correo de ingreso', $account['email'] ?? '', ['type' => 'email', 'required' => true, 'autocomplete' => 'off']) ?>
    <?= f_text('password', $account ? 'Clave nueva (opcional)' : 'Clave inicial', '', ['type' => 'password', 'autocomplete' => 'new-password', 'help' => 'Mínimo 10 caracteres.']) ?>
    <?php if ($account): ?><?= f_check('active', 'Acceso activo', (bool) $account['active']) ?><?php endif; ?>
    <div class="form-grid__actions"><button class="btn" type="submit"><?= $account ? 'Actualizar acceso' : 'Crear acceso' ?></button></div>
  </form>
</section>

<section class="panel panel--danger">
  <h2 class="panel__title">Eliminar profesional</h2>
  <p class="panel__lead">Se borran su perfil, horario y opiniones. Si tiene citas registradas no se podrá eliminar: en ese caso desmarca “Visible y con agenda abierta”.</p>
  <form method="post" action="<?= e(self_url()) ?>" onsubmit="return confirm('¿Eliminar a esta profesional con su horario y sus opiniones?');">
    <?= Csrf::field() ?><?= f_hidden('action', 'delete') ?><?= f_hidden('id', $id) ?>
    <button class="btn btn--danger" type="submit">Eliminar profesional</button>
  </form>
</section>
<?php endif; ?>
<?php admin_footer(); ?>
