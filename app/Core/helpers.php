<?php

declare(strict_types=1);

// Small global helpers for views and controllers. Loaded by Composer ("files").

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;

/** Escapes any value for HTML output. Every view uses it for every value. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Builds an app URL, e.g. url('/cart') -> /printmo/cart under Apache. */
function url(string $path = '/'): string
{
    return Request::basePath() . $path;
}

/** Hidden CSRF input for every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** The value the user typed before a failed form submit (flashed by Controller::back). */
function old(string $key, string $default = ''): string
{
    $old = Session::flashed('old') ?? [];
    $value = $old[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

/** The validation error of one field from the last submit, or ''. */
function field_error(string $key): string
{
    return (string) ((Session::flashed('errors') ?? [])[$key] ?? '');
}

/** " is-invalid" when the field had an error (Bootstrap red border). */
function invalid(string $key): string
{
    return field_error($key) === '' ? '' : ' is-invalid';
}

/** The red error text under a field (empty when there is no error). */
function feedback(string $key): string
{
    $error = field_error($key);
    return $error === '' ? '' : '<div class="invalid-feedback">' . e($error) . '</div>';
}

/** Formats a DECIMAL(10,2) string from the database as pesos, e.g. ₱1,234.50. */
function peso(string $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/** A print option for people: "A4 · Bond 70 gsm · Black & white · Double-sided". */
function spec(array $row): string
{
    return implode(' · ', spec_parts($row));
}

/** The four parts of spec(), also used by the order form's separate Size, Paper type, Color and Sides pickers. */
function spec_parts(array $row): array
{
    return [
        'size'  => $row['size_name'],
        'type'  => $row['type_name'],
        'color' => $row['color_mode'] === 'bw' ? 'Black & white' : 'Color',
        'sides' => $row['sides'] === 'double' ? 'Double-sided' : 'Single-sided',
    ];
}

/** Formats a DATETIME string for people, e.g. "Dec 6, 2026 3:05 PM". */
function when(?string $datetime): string
{
    return $datetime === null ? '' : date('M j, Y g:i A', strtotime($datetime));
}

/** How an order was paid: "Cash", "GCash · ref 1234567890123", or '' while unpaid. */
function paid_by(array $order): string
{
    $method = App\Services\PaymentService::METHODS[$order['payment_method'] ?? ''] ?? '';
    $reference = $order['payment_reference'] ?? null;
    return $method . ($reference !== null ? ' · ref ' . $reference : '');
}

/** Turns an ENUM value such as ready_for_pickup into "Ready for pickup". */
function label(string $value): string
{
    return ucfirst(str_replace('_', ' ', $value));
}

/** Sends a redirect to an app path and stops. */
function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}
