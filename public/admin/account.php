<?php
declare(strict_types=1);

/** Mi cuenta: cambio de contraseña. */

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\ValidationException;
use App\Repositories\UserRepository;

$me = Auth::user();

if (is_post()) {
    Csrf::check();
    try {
        $user = UserRepository::find((int) $me['id']);
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $repeat = (string) ($_POST['repeat'] ?? '');

        if (!$user || !password_verify($current, $user['password_hash'])) {
            throw new ValidationException(['current' => 'La contraseña actual no es correcta.']);
        }
        if (mb_strlen($new) < 10) {
            throw new ValidationException(['new' => 'La contraseña nueva debe tener al menos 10 caracteres.']);
        }
        if ($new !== $repeat) {
            throw new ValidationException(['repeat' => 'Las contraseñas nuevas no coinciden.']);
        }
        UserRepository::update((int) $user['id'], ['password' => $new]);
        flash('Contraseña actualizada.');
    } catch (ValidationException $e) {
        flash($e->getMessage(), 'error');
    }
    redirect('/admin/account.php');
}

admin_header('Mi cuenta', '');
?>
<section class="panel">
  <p class="panel__lead">Sesión iniciada como <strong><?= e($me['email']) ?></strong>.</p>
  <h2 class="panel__title">Cambiar contraseña</h2>
  <form method="post" class="form-grid form-grid--narrow">
    <?= Csrf::field() ?>
    <?= f_text('current', 'Contraseña actual', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
    <?= f_text('new', 'Contraseña nueva', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'Mínimo 10 caracteres.']) ?>
    <?= f_text('repeat', 'Repite la contraseña nueva', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
    <div class="form-grid__actions"><button class="btn" type="submit">Cambiar contraseña</button></div>
  </form>
</section>
<?php admin_footer(); ?>
