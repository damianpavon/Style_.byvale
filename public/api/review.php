<?php
declare(strict_types=1);

/** Recibe una opinión (con fotos y/o video). Queda pendiente de moderación en el panel. */

require __DIR__ . '/_api.php';

use App\Core\Csrf;
use App\Services\ReviewService;

require_method('POST');

// Si el envío supera post_max_size, PHP descarta todo el cuerpo: se avisa con claridad.
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    json_out(['ok' => false, 'error' => 'Los archivos pesan demasiado. Sube fotos de hasta 5 MB y un video de hasta 15 MB.'], 413);
}

Csrf::check(true);

if (trim((string) ($_POST['website'] ?? '')) !== '') {
    json_out(['ok' => true]); // bot: se ignora en silencio
}

ReviewService::submit($_POST, $_FILES);

json_out(['ok' => true, 'message' => '¡Gracias! Tu opinión se publicará cuando la revisemos.']);
