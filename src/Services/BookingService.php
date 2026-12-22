<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;
use App\Repositories\AppointmentRepository;
use App\Repositories\ProfessionalRepository;
use App\Repositories\SettingsRepository as Settings;
use DateTimeImmutable;

/** Crea citas validando datos y disponibilidad dentro de una transacción. */
final class BookingService
{
    private const MAX_PENDING_PER_CONTACT = 3;

    /**
     * @param array $in   professional_id, service_id, date, time, name, phone, email, notes
     * @param bool  $admin true cuando la crea el panel: email opcional, sin aviso mínimo, queda confirmada
     * @return array{id:int,code:string,starts_at:string,service:string,professional:string,status:string}
     */
    public static function create(array $in, bool $admin = false): array
    {
        $errors = [];
        $name = trim((string) ($in['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
        $phone = preg_replace('/[^\d+]/', '', (string) ($in['phone'] ?? '')) ?? '';
        $notes = trim((string) ($in['notes'] ?? ''));
        $professionalId = (int) ($in['professional_id'] ?? 0);
        $serviceId = (int) ($in['service_id'] ?? 0);
        $date = (string) ($in['date'] ?? '');
        $time = (string) ($in['time'] ?? '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Escribe tu nombre (entre 2 y 80 letras).';
        }
        $digits = strlen(preg_replace('/\D/', '', $phone) ?? '');
        if ($digits < 8 || $digits > 15) {
            $errors['phone'] = 'Ingresa un teléfono válido, por ejemplo +56 9 1234 5678.';
        }
        if ($email === '' && !$admin) {
            $errors['email'] = 'Ingresa tu correo.';
        } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
            $errors['email'] = 'El correo no parece válido.';
        }
        if (mb_strlen($notes) > 500) {
            $errors['notes'] = 'Las observaciones pueden tener hasta 500 caracteres.';
        }
        if (!$professionalId || !$serviceId || !valid_date($date) || !valid_time($time)) {
            $errors['slot'] = 'Elige servicio, profesional, fecha y hora.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        if (!$admin && AppointmentRepository::pendingFutureByContact($phone, $email ?: null) >= self::MAX_PENDING_PER_CONTACT) {
            throw new ValidationException(['phone' => 'Ya tienes varias reservas pendientes. Espera su confirmación o escríbenos por WhatsApp.']);
        }

        return Database::transaction(static function () use ($professionalId, $serviceId, $date, $time, $name, $email, $phone, $notes, $admin) {
            // Bloquea a la profesional para que dos reservas simultáneas no tomen la misma hora.
            Database::one('SELECT id FROM professionals WHERE id = ?' . Database::forUpdate(), [$professionalId]);

            $free = $admin
                ? Availability::isFree($professionalId, $serviceId, $date, $time)
                : in_array($time, Availability::slotsForDate($professionalId, $serviceId, $date), true);
            if (!$free) {
                throw new BookingConflict('Esa hora ya no está disponible. Elige otra, por favor.');
            }

            $service = Database::one('SELECT name, duration_min FROM services WHERE id = ?', [$serviceId]);
            $professional = ProfessionalRepository::find($professionalId);
            $start = new DateTimeImmutable("{$date} {$time}:00", app_tz());
            $end = $start->modify('+' . (int) $service['duration_min'] . ' minutes');
            $status = $admin ? 'confirmed' : 'pending';

            do {
                $code = strtoupper(bin2hex(random_bytes(4)));
            } while (AppointmentRepository::codeExists($code));

            $id = AppointmentRepository::create([
                'code' => $code,
                'professional_id' => $professionalId,
                'service_id' => $serviceId,
                'client_name' => $name,
                'client_email' => $email !== '' ? $email : null,
                'client_phone' => $phone,
                'notes' => $notes !== '' ? $notes : null,
                'starts_at' => $start->format('Y-m-d H:i:s'),
                'ends_at' => $end->format('Y-m-d H:i:s'),
                'status' => $status,
            ]);

            return [
                'id' => $id,
                'code' => $code,
                'starts_at' => $start->format('Y-m-d H:i:s'),
                'service' => $service['name'],
                'professional' => $professional['name'] ?? '',
                'status' => $status,
            ];
        });
    }

    /** Mensaje prearmado para que la clienta avise por WhatsApp. */
    public static function whatsappMessage(array $booking, string $clientName): string
    {
        return sprintf(
            'Hola, soy %s. Reservé %s con %s para el %s a las %s (código %s). ¿Me la pueden confirmar?',
            $clientName,
            $booking['service'],
            $booking['professional'],
            date_es($booking['starts_at']),
            substr($booking['starts_at'], 11, 5),
            $booking['code']
        );
    }

    public static function whatsappUrl(string $message): string
    {
        return whatsapp_link(Settings::get('whatsapp'), $message);
    }
}
