<?php
declare(strict_types=1);

/** Funciones de ayuda globales (vistas, fechas, respuestas HTTP). */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_tz(): DateTimeZone
{
    static $tz = null;
    return $tz ??= new DateTimeZone(date_default_timezone_get());
}

function now_dt(): DateTimeImmutable
{
    return new DateTimeImmutable('now', app_tz());
}

function now_str(): string
{
    return now_dt()->format('Y-m-d H:i:s');
}

function today_str(): string
{
    return now_dt()->format('Y-m-d');
}

function valid_date(string $value): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value, app_tz());
    return $d !== false && $d->format('Y-m-d') === $value;
}

function valid_time(string $value): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value);
}

/** "10:30" o "10:30:00" -> minutos desde medianoche. */
function time_to_min(?string $time): ?int
{
    if ($time === null || $time === '') {
        return null;
    }
    $parts = explode(':', $time);
    return ((int) $parts[0]) * 60 + (int) ($parts[1] ?? 0);
}

function min_to_time(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
}

/** Normaliza una hora del formulario a HH:MM:SS (o null si está vacía o es inválida). */
function time_hms(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '' || !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
        return null;
    }
    return strlen($value) === 5 ? $value . ':00' : $value;
}

function money(mixed $value): string
{
    if ($value === null || $value === '') {
        return 'Consultar';
    }
    return '$' . number_format((int) $value, 0, ',', '.');
}

function duration_label(int $minutes): string
{
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    if ($h && $m) {
        return "{$h} h {$m} min";
    }
    return $h ? "{$h} h" : "{$m} min";
}

const DIAS_ES = ['', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
const MESES_ES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

/** "viernes 19 de diciembre" */
function date_es(string $ymd, bool $withYear = false): string
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($ymd, 0, 10), app_tz());
    if (!$d) {
        return $ymd;
    }
    $out = DIAS_ES[(int) $d->format('N')] . ' ' . $d->format('j') . ' de ' . MESES_ES[(int) $d->format('n')];
    return $withYear ? $out . ' de ' . $d->format('Y') : $out;
}

function datetime_es(string $datetime): string
{
    return date_es($datetime) . ', ' . substr($datetime, 11, 5);
}

function asset(string $path): string
{
    $file = PUBLIC_PATH . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 1;
    return '/assets/' . $path . '?v=' . $v;
}

function media_url(?string $relative): ?string
{
    return $relative ? '/' . ltrim($relative, '/') : null;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function flash(string $message, string $type = 'ok'): void
{
    \App\Core\Session::start();
    $_SESSION['_flash'][] = [$type, $message];
}

function flashes(): array
{
    \App\Core\Session::start();
    $list = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $list;
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $out ?: '?';
}

function rating_label(float $avg): string
{
    return number_format($avg, 1, ',', '.');
}

/** Estrellas con relleno parcial; el color sale del CSS (.stars). */
function stars(float $avg): string
{
    $avg = max(0.0, min(5.0, $avg));
    return '<span class="stars" style="--rating:' . number_format($avg, 2, '.', '') . '" role="img" aria-label="'
        . e(rating_label($avg)) . ' de 5"></span>';
}

function client_ip(): string
{
    if (\App\Core\Env::get('TRUST_PROXY', '0') === '1' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function ip_hash(): string
{
    return hash('sha256', client_ip() . '|' . \App\Core\Env::get('APP_KEY', 'style-by-vale'));
}

/** Enlace de WhatsApp con mensaje prearmado. $phone solo dígitos con código de país. */
function whatsapp_link(string $phone, string $message = ''): string
{
    $phone = preg_replace('/\D+/', '', $phone) ?? '';
    return 'https://wa.me/' . $phone . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}
