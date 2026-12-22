<?php
/** @var callable $setting */
/** @var string $csrf */
$siteName = $setting('site_name', 'Style by Vale');
$description = $setting('hero_text', 'Centro de estética');
$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'BeautySalon',
    'name' => $siteName,
    'telephone' => $setting('whatsapp_display'),
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => (float) $setting('map_lat'), 'longitude' => (float) $setting('map_lng')],
    'sameAs' => array_values(array_filter([$setting('instagram_url'), $setting('tiktok_url')])),
];
if ($setting('address') !== '') {
    $ld['address'] = $setting('address');
}
?>
<!doctype html>
<html lang="es-CL">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($siteName) ?> · <?= e($setting('tagline', 'Centro de estética')) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <meta name="theme-color" content="#F6F3EE">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <meta property="og:title" content="<?= e($siteName) ?>">
  <meta property="og:description" content="<?= e($description) ?>">
  <meta property="og:type" content="website">
  <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@300;400;500;600&family=Fraunces:opsz,wght,SOFT@9..144,300..500,0..100&display=swap">
  <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
