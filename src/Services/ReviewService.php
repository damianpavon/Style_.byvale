<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Upload;
use App\Core\ValidationException;
use App\Repositories\ProfessionalRepository;
use App\Repositories\ReviewRepository;
use App\Core\Database;

/** Recibe una opinión de la web: valida, guarda fotos/video y la deja pendiente de moderación. */
final class ReviewService
{
    private const MAX_PER_HOUR = 3;

    /**
     * @param array $post  author_name, professional_id, service_id, rating, body
     * @param array $files $_FILES completo (photos[] y video)
     */
    public static function submit(array $post, array $files): int
    {
        $errors = [];
        $author = trim((string) ($post['author_name'] ?? ''));
        $body = trim((string) ($post['body'] ?? ''));
        $rating = (int) ($post['rating'] ?? 0);
        $professionalId = (int) ($post['professional_id'] ?? 0);
        $serviceId = (int) ($post['service_id'] ?? 0);

        if (mb_strlen($author) < 2 || mb_strlen($author) > 80) {
            $errors['author_name'] = 'Escribe tu nombre (entre 2 y 80 letras).';
        }
        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Elige una calificación de 1 a 5 estrellas.';
        }
        if (mb_strlen($body) < 10 || mb_strlen($body) > 1000) {
            $errors['body'] = 'Cuéntanos tu experiencia en al menos 10 caracteres (máximo 1000).';
        }
        $professional = $professionalId ? ProfessionalRepository::find($professionalId) : null;
        if (!$professional || !(int) $professional['active']) {
            $errors['professional_id'] = 'Indica qué profesional te atendió.';
        }
        if ($serviceId && !Database::value('SELECT id FROM services WHERE id = ?', [$serviceId])) {
            $serviceId = 0;
        }

        $photos = Upload::normalize($files['photos'] ?? null);
        $videos = Upload::normalize($files['video'] ?? null);
        if (count($photos) > MAX_REVIEW_PHOTOS) {
            $errors['photos'] = 'Puedes subir hasta ' . MAX_REVIEW_PHOTOS . ' fotos.';
        }
        if (count($videos) > MAX_REVIEW_VIDEOS) {
            $errors['video'] = 'Solo puedes subir un video.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $ipHash = ip_hash();
        $since = now_dt()->modify('-1 hour')->format('Y-m-d H:i:s');
        if (ReviewRepository::countRecentByIp($ipHash, $since) >= self::MAX_PER_HOUR) {
            throw new ValidationException(['body' => 'Enviaste varias opiniones seguidas. Inténtalo de nuevo en un rato.']);
        }

        // Archivos primero; si algo falla, se borran los ya guardados.
        $saved = [];
        try {
            foreach ($photos as $file) {
                $saved[] = Upload::media($file, 'reviews', 'image');
            }
            foreach ($videos as $file) {
                $saved[] = Upload::media($file, 'reviews', 'video');
            }
            return ReviewRepository::create([
                'professional_id' => $professionalId,
                'service_id' => $serviceId ?: null,
                'author_name' => $author,
                'rating' => $rating,
                'body' => $body,
                'status' => 'pending',
                'ip_hash' => $ipHash,
            ], $saved);
        } catch (\Throwable $e) {
            foreach ($saved as $m) {
                Upload::delete($m['path']);
            }
            throw $e;
        }
    }
}
