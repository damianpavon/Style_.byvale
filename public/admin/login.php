<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

Session::start();
header('Cache-Control: no-store');

if (Auth::check()) {
    redirect('/admin/index.php');
}

$error = null;
$email = '';
if (is_post()) {
    Csrf::check();
    $email = trim((string) ($_POST['email'] ?? ''));
    $error = Auth::attempt($email, (string) ($_POST['password'] ?? ''));
    if ($error === null) {
        redirect('/admin/index.php');
    }
}
?>
<!doctype html>
<html lang="es-CL">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Ingresar · Panel Style by Vale</title>
  <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="login">
  <main class="login__card">
    <h1 class="login__title">Style by Vale</h1>
    <p class="login__lead">Panel del equipo</p>

    <?php if ($error): ?>
      <div class="flash flash--error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
      <?= Csrf::field() ?>
      <?= f_text_login('email', 'Correo', $email, 'email', 'username') ?>
      <?= f_text_login('password', 'Contraseña', '', 'password', 'current-password') ?>
      <button class="btn" type="submit">Ingresar</button>
    </form>
    <p class="login__back"><a href="/">Volver al sitio</a></p>
  </main>
</body>
</html>
<?php
function f_text_login(string $name, string $label, string $value, string $type, string $autocomplete): string
{
    return '<div class="field"><label for="l_' . $name . '">' . e($label) . '</label>'
        . '<input id="l_' . $name . '" name="' . $name . '" type="' . $type . '" value="' . e($value) . '" autocomplete="' . $autocomplete . '" required></div>';
}
