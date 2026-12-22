<?php
declare(strict_types=1);

namespace App\Services;

/** La hora elegida ya no está libre. */
final class BookingConflict extends \RuntimeException
{
}
