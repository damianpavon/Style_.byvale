<?php
declare(strict_types=1);

/**
 * Pruebas de la lógica de agenda. No tocan tu base real: crean una base SQLite temporal.
 *
 *   php tests/run.php
 *
 * Usa los datos iniciales (profesional "Vale", lunes a sábado 10:00-19:00, colación 14:00-15:00).
 */

$db = sys_get_temp_dir() . '/stylebyvale-test-' . getmypid() . '.sqlite';
putenv('DB_DRIVER=sqlite');
putenv('DB_SQLITE_PATH=' . $db);
putenv('APP_ENV=local');

$root = dirname(__DIR__);
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/bin/install.php') . ' --seed 2>&1', $out, $code);
if ($code !== 0) {
    fwrite(STDERR, implode("\n", $out) . "\n");
    exit(1);
}

require $root . '/src/bootstrap.php';

use App\Core\Database;
use App\Core\ValidationException;
use App\Repositories\AppointmentRepository;
use App\Services\Availability;
use App\Services\BookingConflict;
use App\Services\BookingService;

$passed = 0;
$failed = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  ok   ' : '  FALLA ') . $name . ($ok || $detail === '' ? '' : "  → {$detail}") . "\n";
}

$vale = 1;
$masaje = 5;   // 60 min
$softgel = 3;  // 90 min
$monday = (new DateTimeImmutable('next monday', app_tz()))->format('Y-m-d');
$sunday = (new DateTimeImmutable('next sunday', app_tz()))->format('Y-m-d');

echo "Agenda\n";
$expected = ['10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '13:00', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00'];
$slots = Availability::slotsForDate($vale, $masaje, $monday);
check('lunes: horas de 60 min respetan la colación', $slots === $expected, implode(',', $slots));
check('domingo: sin horas', Availability::slotsForDate($vale, $masaje, $sunday) === []);

$booking = BookingService::create([
    'professional_id' => $vale, 'service_id' => $masaje, 'date' => $monday, 'time' => '11:00',
    'name' => 'Ana Pérez', 'phone' => '+56 9 1111 2222', 'email' => 'ana@example.com',
]);
$after = Availability::slotsForDate($vale, $masaje, $monday);
check('una cita a las 11:00 bloquea 10:30, 11:00 y 11:30', !array_intersect(['10:30', '11:00', '11:30'], $after) && in_array('10:00', $after, true) && in_array('12:00', $after, true), implode(',', $after));

try {
    BookingService::create([
        'professional_id' => $vale, 'service_id' => $masaje, 'date' => $monday, 'time' => '11:00',
        'name' => 'Bea Soto', 'phone' => '+56 9 3333 4444', 'email' => 'bea@example.com',
    ]);
    check('la misma hora no se puede reservar dos veces', false);
} catch (BookingConflict) {
    check('la misma hora no se puede reservar dos veces', true);
}

check('softgel (90 min) a las 13:00 cruzaría la colación', !Availability::isFree($vale, $softgel, $monday, '13:00'));
check('softgel (90 min) a las 12:30 termina justo en la colación', Availability::isFree($vale, $softgel, $monday, '12:30'));

try {
    BookingService::create(['professional_id' => $vale, 'service_id' => $masaje, 'date' => $monday, 'time' => '15:00', 'name' => 'B', 'phone' => '12', 'email' => 'mal']);
    check('datos inválidos se rechazan', false);
} catch (ValidationException $e) {
    check('datos inválidos se rechazan (nombre, teléfono y correo)', isset($e->errors['name'], $e->errors['phone'], $e->errors['email']), json_encode(array_keys($e->errors)));
}

$id = (int) $booking['id'];
AppointmentRepository::setStatus($id, 'cancelled');
check('al cancelar la cita, la hora vuelve a estar libre', in_array('11:00', Availability::slotsForDate($vale, $masaje, $monday), true));

Database::run('INSERT INTO professional_time_off (professional_id, date_from, date_to, reason) VALUES (?, ?, ?, ?)', [$vale, $monday, $monday, 'prueba']);
check('un día libre deja el día sin horas', Availability::slotsForDate($vale, $masaje, $monday) === []);

echo "\n{$passed} correctas, {$failed} con falla.\n";
@unlink($db);
exit($failed > 0 ? 1 : 0);
