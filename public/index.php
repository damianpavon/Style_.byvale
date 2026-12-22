<?php
declare(strict_types=1);

/** Página principal: catálogo, opiniones, equipo, redes, reservas y contacto. */

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Csrf;
use App\Repositories\CarouselRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\ProfessionalRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\SettingsRepository;
use App\Services\BookingCatalog;

$s = SettingsRepository::all();
$csrf = Csrf::token();

$tree = CatalogRepository::publicTree();
$professionals = ProfessionalRepository::listActive();
$reviewSummary = ReviewRepository::summary();
$reviews = ReviewRepository::approved(30);
$carousel = CarouselRepository::active();
$bookingData = BookingCatalog::payload($tree, $professionals);

$setting = static fn (string $key, string $default = ''): string => $s[$key] ?? $default;

// Servicios agrupados para el selector del formulario de opiniones.
$reviewServices = $bookingData['categories'];

header('Cache-Control: no-cache');

foreach (['head', 'nav', 'hero', 'services', 'reviews', 'team', 'social', 'booking', 'contact', 'foot'] as $part) {
    require VIEW_PATH . '/site/' . $part . '.php';
}
