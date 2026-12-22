<?php
declare(strict_types=1);

/** Ayudas de interfaz del panel: estructura de página, campos de formulario y subida de imágenes. */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Upload;
use App\Repositories\AppointmentRepository;
use App\Repositories\ReviewRepository;

function admin_header(string $title, string $active = ''): void
{
    $user = Auth::user() ?? [];
    $isAdmin = ($user['role'] ?? '') === 'admin';
    $myPid = (int) ($user['professional_id'] ?? 0);

    $pendingAppts = AppointmentRepository::stats($isAdmin ? null : ($myPid ?: -1))['pending'];
    $pendingReviews = $isAdmin ? ReviewRepository::counts()['pending'] : 0;

    $items = $isAdmin
        ? [
            'dashboard' => ['/admin/index.php', 'Resumen', 0],
            'appointments' => ['/admin/appointments.php', 'Agenda', $pendingAppts],
            'catalog' => ['/admin/catalog.php', 'Categorías', 0],
            'services' => ['/admin/services.php', 'Servicios', 0],
            'professionals' => ['/admin/professionals.php', 'Profesionales', 0],
            'reviews' => ['/admin/reviews.php', 'Opiniones', $pendingReviews],
            'carousel' => ['/admin/carousel.php', 'Carrusel de redes', 0],
            'settings' => ['/admin/settings.php', 'Ajustes', 0],
        ]
        : [
            'dashboard' => ['/admin/index.php', 'Resumen', 0],
            'appointments' => ['/admin/appointments.php', 'Mi agenda', $pendingAppts],
            'professionals' => ['/admin/professionals.php', 'Mi perfil', 0],
        ];
    ?>
<!doctype html>
<html lang="es-CL">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · Panel Style by Vale</title>
  <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin">
<aside class="side">
  <a class="side__brand" href="/admin/index.php">Style by Vale <span>Panel</span></a>
  <nav class="side__nav" aria-label="Panel">
    <?php foreach ($items as $key => [$href, $label, $count]): ?>
      <a class="side__link<?= $active === $key ? ' is-active' : '' ?>" href="<?= e($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
        <?= e($label) ?><?php if ($count > 0): ?> <span class="count"><?= (int) $count ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="side__foot">
    <p class="side__user"><?= e($user['name'] ?? '') ?><small><?= $isAdmin ? 'Administradora' : 'Profesional' ?></small></p>
    <a class="side__link side__link--small" href="/admin/account.php">Mi cuenta</a>
    <a class="side__link side__link--small" href="/" target="_blank" rel="noopener">Ver sitio</a>
    <form method="post" action="/admin/logout.php">
      <?= Csrf::field() ?>
      <button class="side__link side__link--small side__logout" type="submit">Cerrar sesión</button>
    </form>
  </div>
</aside>
<main class="admin__main">
  <header class="admin__head"><h1><?= e($title) ?></h1></header>
  <?php foreach (flashes() as [$type, $message]): ?>
    <div class="flash flash--<?= e($type) ?>" role="status"><?= e($message) ?></div>
  <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
</main>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
<?php
}

/** URL de la página actual (ruta del script + filtros), segura para redirigir tras un POST. */
function self_url(): string
{
    $path = (string) strtok($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php', '?');
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return $path . ($query !== '' ? '?' . $query : '');
}

/** Texto de un campo POST, recortado. */
function post_str(string $key, int $max = 0): string
{
    $v = trim((string) ($_POST[$key] ?? ''));
    return $max > 0 ? mb_substr($v, 0, $max) : $v;
}

function post_bool(string $key): int
{
    return !empty($_POST[$key]) ? 1 : 0;
}

/** Sube la imagen del campo si se envió una; devuelve la ruta o null. Lanza ValidationException si es inválida. */
function post_image(string $field, string $subdir): ?string
{
    $file = $_FILES[$field] ?? null;
    return Upload::hasFile($file) ? Upload::image($file, $subdir) : null;
}

function field_id(): string
{
    static $n = 0;
    return 'f' . ++$n;
}

function f_text(string $name, string $label, mixed $value = '', array $o = []): string
{
    $id = field_id();
    $attrs = '';
    foreach (['required', 'maxlength', 'min', 'max', 'step', 'placeholder', 'autocomplete', 'inputmode'] as $k) {
        if (isset($o[$k])) {
            $attrs .= $o[$k] === true ? ' ' . $k : ' ' . $k . '="' . e($o[$k]) . '"';
        }
    }
    $help = isset($o['help']) ? '<small class="field__help">' . e($o['help']) . '</small>' : '';
    return '<div class="field"><label for="' . $id . '">' . e($label) . '</label>'
        . '<input id="' . $id . '" name="' . e($name) . '" type="' . e($o['type'] ?? 'text') . '" value="' . e($value) . '"' . $attrs . '>'
        . $help . '</div>';
}

function f_area(string $name, string $label, mixed $value = '', array $o = []): string
{
    $id = field_id();
    $help = isset($o['help']) ? '<small class="field__help">' . e($o['help']) . '</small>' : '';
    $max = isset($o['maxlength']) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '';
    return '<div class="field"><label for="' . $id . '">' . e($label) . '</label>'
        . '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . (int) ($o['rows'] ?? 3) . '"' . $max . '>' . e($value) . '</textarea>'
        . $help . '</div>';
}

/** @param array<string|int,string|array{label:string,data?:array}> $options valor => etiqueta */
function f_select(string $name, string $label, array $options, mixed $selected = '', array $o = []): string
{
    $id = field_id();
    $html = '<div class="field"><label for="' . $id . '">' . e($label) . '</label><select id="' . $id . '" name="' . e($name) . '"'
        . (!empty($o['required']) ? ' required' : '') . '>';
    foreach ($options as $value => $opt) {
        $text = is_array($opt) ? $opt['label'] : $opt;
        $data = '';
        foreach (is_array($opt) ? ($opt['data'] ?? []) : [] as $k => $v) {
            $data .= ' data-' . e($k) . '="' . e($v) . '"';
        }
        $html .= '<option value="' . e($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . $data . '>' . e($text) . '</option>';
    }
    return $html . '</select></div>';
}

function f_check(string $name, string $label, bool $checked, string $value = '1'): string
{
    $id = field_id();
    return '<div class="field field--check"><input id="' . $id . '" type="checkbox" name="' . e($name) . '" value="' . e($value) . '"'
        . ($checked ? ' checked' : '') . '><label for="' . $id . '">' . e($label) . '</label></div>';
}

function f_file(string $name, string $label, ?string $current = null, string $accept = 'image/jpeg,image/png,image/webp', string $help = 'JPG, PNG o WEBP, hasta 5 MB.'): string
{
    $id = field_id();
    $preview = $current ? '<img class="field__thumb" src="' . e(media_url($current)) . '" alt="">' : '';
    return '<div class="field"><label for="' . $id . '">' . e($label) . '</label>' . $preview
        . '<input id="' . $id . '" type="file" name="' . e($name) . '" accept="' . e($accept) . '">'
        . '<small class="field__help">' . e($help) . '</small></div>';
}

function f_hidden(string $name, mixed $value): string
{
    return '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
}

function status_badge(string $status): string
{
    $label = AppointmentRepository::STATUSES[$status] ?? $status;
    return '<span class="badge badge--' . e($status) . '">' . e($label) . '</span>';
}

/** Mensaje de error amable para borrados bloqueados por la base de datos. */
function delete_blocked_message(string $what): string
{
    return "No se puede eliminar {$what} porque tiene citas asociadas. Desactívalo para que deje de mostrarse en el sitio.";
}
