<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

Session::start();

if (is_post()) {
    Csrf::check();
    Auth::logout();
}
redirect('/admin/login.php');
