<?php
declare(strict_types=1);

/** Ajustes: contacto, redes, mapa, textos y reglas de la agenda. */

require __DIR__ . '/_init.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\ValidationException;
use App\Repositories\SettingsRepository;

Auth::requireAdmin();

if (is_post()) {
    Csrf::check();
    try {
        $v = [
            'site_name' => post_str('site_name', 80),
            'tagline' => post_str('tagline', 80),
            'hero_text' => post_str('hero_text', 300),
            'whatsapp_display' => post_str('whatsapp_display', 30),
            'whatsapp' => preg_replace('/\D+/', '', post_str('whatsapp')) ?? '',
            'instagram_url' => post_str('instagram_url', 300),
            'tiktok_url' => post_str('tiktok_url', 300),
            'map_lat' => post_str('map_lat'),
            'map_lng' => post_str('map_lng'),
            'address' => post_str('address', 300),
            'opening_hours' => post_str('opening_hours', 300),
            'booking_note' => post_str('booking_note', 400),
            'slot_interval' => post_str('slot_interval'),
            'min_notice_hours' => post_str('min_notice_hours'),
            'max_days_ahead' => post_str('max_days_ahead'),
        ];

        if ($v['site_name'] === '') {
            throw new ValidationException(['site_name' => 'El nombre del centro no puede quedar vacío.']);
        }
        if (strlen($v['whatsapp']) < 8 || strlen($v['whatsapp']) > 15) {
            throw new ValidationException(['whatsapp' => 'El WhatsApp debe llevar código de país y número, por ejemplo 56968541944.']);
        }
        foreach (['instagram_url', 'tiktok_url'] as $k) {
            if ($v[$k] !== '' && !preg_match('#^https?://#i', $v[$k])) {
                throw new ValidationException([$k => 'Los enlaces de redes deben empezar con https://']);
            }
        }
        if (!is_numeric($v['map_lat']) || abs((float) $v['map_lat']) > 90 || !is_numeric($v['map_lng']) || abs((float) $v['map_lng']) > 180) {
            throw new ValidationException(['map_lat' => 'Las coordenadas del mapa no son válidas.']);
        }
        if (!in_array((int) $v['slot_interval'], [10, 15, 20, 30, 45, 60], true)) {
            throw new ValidationException(['slot_interval' => 'Elige un intervalo entre horas de la lista.']);
        }
        if (!ctype_digit($v['min_notice_hours']) || (int) $v['min_notice_hours'] > 168) {
            throw new ValidationException(['min_notice_hours' => 'El aviso mínimo debe estar entre 0 y 168 horas.']);
        }
        if (!ctype_digit($v['max_days_ahead']) || (int) $v['max_days_ahead'] < 1 || (int) $v['max_days_ahead'] > 365) {
            throw new ValidationException(['max_days_ahead' => 'Los días de anticipación deben estar entre 1 y 365.']);
        }

        SettingsRepository::saveMany($v);
        flash('Ajustes guardados.');
    } catch (ValidationException $e) {
        flash($e->getMessage(), 'error');
    }
    redirect('/admin/settings.php');
}

$s = SettingsRepository::all();
$g = static fn (string $k, string $d = ''): string => $s[$k] ?? $d;

admin_header('Ajustes', 'settings');
?>
<form method="post" class="settings">
  <?= Csrf::field() ?>

  <section class="panel">
    <h2 class="panel__title">El centro</h2>
    <div class="form-grid">
      <?= f_text('site_name', 'Nombre', $g('site_name'), ['required' => true, 'maxlength' => 80]) ?>
      <?= f_text('tagline', 'Descriptor', $g('tagline'), ['maxlength' => 80]) ?>
      <div class="form-grid__wide"><?= f_area('hero_text', 'Texto de la portada', $g('hero_text'), ['rows' => 2, 'maxlength' => 300]) ?></div>
    </div>
  </section>

  <section class="panel">
    <h2 class="panel__title">Contacto y ubicación</h2>
    <div class="form-grid">
      <?= f_text('whatsapp', 'WhatsApp (solo números)', $g('whatsapp'), ['required' => true, 'inputmode' => 'numeric', 'help' => 'Con código de país, sin + ni espacios. Ej. 56968541944.']) ?>
      <?= f_text('whatsapp_display', 'WhatsApp como se muestra', $g('whatsapp_display'), ['placeholder' => '+56 9 6854 1944']) ?>
      <?= f_text('instagram_url', 'Instagram', $g('instagram_url'), ['type' => 'url']) ?>
      <?= f_text('tiktok_url', 'TikTok', $g('tiktok_url'), ['type' => 'url']) ?>
      <div class="form-grid__wide"><?= f_area('address', 'Dirección', $g('address'), ['rows' => 2, 'help' => 'Calle, número y comuna. Aparece en la sección Contacto; si la dejas vacía no se muestra.']) ?></div>
      <div class="form-grid__wide"><?= f_area('opening_hours', 'Horario de atención', $g('opening_hours'), ['rows' => 2, 'help' => 'Es solo el texto informativo del sitio. Las horas reservables salen del horario de cada profesional.']) ?></div>
      <?= f_text('map_lat', 'Latitud del mapa', $g('map_lat'), ['required' => true, 'inputmode' => 'decimal']) ?>
      <?= f_text('map_lng', 'Longitud del mapa', $g('map_lng'), ['required' => true, 'inputmode' => 'decimal']) ?>
    </div>
  </section>

  <section class="panel">
    <h2 class="panel__title">Reservas</h2>
    <div class="form-grid">
      <?= f_select('slot_interval', 'Intervalo entre horas', [10 => 'Cada 10 minutos', 15 => 'Cada 15 minutos', 20 => 'Cada 20 minutos', 30 => 'Cada 30 minutos', 45 => 'Cada 45 minutos', 60 => 'Cada 60 minutos'], $g('slot_interval', '30')) ?>
      <?= f_text('min_notice_hours', 'Aviso mínimo (horas)', $g('min_notice_hours', '3'), ['type' => 'number', 'min' => 0, 'max' => 168, 'help' => 'No se puede reservar con menos anticipación que esto.']) ?>
      <?= f_text('max_days_ahead', 'Reservas hasta (días hacia adelante)', $g('max_days_ahead', '45'), ['type' => 'number', 'min' => 1, 'max' => 365]) ?>
      <div class="form-grid__wide"><?= f_area('booking_note', 'Texto sobre las reservas', $g('booking_note'), ['rows' => 3, 'maxlength' => 400, 'help' => 'Se muestra arriba del formulario de reserva. Aquí puedes explicar cómo se confirma y cómo se paga.']) ?></div>
    </div>
  </section>

  <button class="btn" type="submit">Guardar ajustes</button>
</form>
<?php admin_footer(); ?>
