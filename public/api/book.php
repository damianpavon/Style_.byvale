<?php
declare(strict_types=1);

/** Crea una cita desde el sitio público. La cita queda pendiente hasta que el equipo la confirme. */

require __DIR__ . '/_api.php';

use App\Core\Csrf;
use App\Services\BookingConflict;
use App\Services\BookingService;

require_method('POST');
Csrf::check(true);

// Campo trampa: las personas no lo ven; los bots suelen llenarlo.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    json_out(['ok' => true, 'code' => '--------', 'whatsapp_url' => '', 'message' => '']);
}

try {
    $booking = BookingService::create($_POST);
} catch (BookingConflict $e) {
    json_out(['ok' => false, 'conflict' => true, 'error' => $e->getMessage()], 409);
}

$name = trim((string) $_POST['name']);
$message = BookingService::whatsappMessage($booking, $name);

json_out([
    'ok' => true,
    'code' => $booking['code'],
    'service' => $booking['service'],
    'professional' => $booking['professional'],
    'date_label' => date_es($booking['starts_at']),
    'time' => substr($booking['starts_at'], 11, 5),
    'whatsapp_url' => BookingService::whatsappUrl($message),
]);
