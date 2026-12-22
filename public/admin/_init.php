<?php
declare(strict_types=1);

/** Arranque de las páginas del panel: exige sesión iniciada. */

require __DIR__ . '/../../src/bootstrap.php';
require_once ROOT_PATH . '/src/admin_ui.php';

\App\Core\Session::start();
\App\Core\Auth::requireLogin();

header('Cache-Control: no-store');
