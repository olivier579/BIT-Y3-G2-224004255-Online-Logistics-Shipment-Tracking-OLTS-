<?php
// Small shared functions used everywhere (plain functions, no class needed).
declare(strict_types=1);

// The only statuses a shipment may have. The database ENUM uses the same list.
const SHIPMENT_STATUSES = ['Pending', 'Picked Up', 'In Transit', 'At Delivery Hub', 'Delivered', 'Exception'];

// Escape text before printing it in HTML (protects against XSS).
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Read one section of config/config.php ('db' or 'app').
function config(string $section): array
{
    static $config = null;
    if ($config === null) {
        $file = BASE_PATH . '/config/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Configuration file missing. Copy config/config.example.php to config/config.php.');
        }
        $config = require $file;
    }
    return $config[$section] ?? [];
}

// Build a link to a page of the application, e.g. url('shipment_show', ['id' => 5]).
function url(string $page = 'home', array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

// Send the browser to another page and stop running this script.
function redirect(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// Show a friendly error page (403, 404, 405...) inside the normal layout and stop.
function abort(int $code, string $message): never
{
    $titles = [403 => 'Access denied', 404 => 'Page not found', 405 => 'Method not allowed', 500 => 'Something went wrong'];
    View::render('pages/error', [
        'title'   => $titles[$code] ?? 'Error',
        'code'    => $code,
        'message' => $message,
    ], $code);
    exit;
}

// CSS class for a status badge: "At Delivery Hub" becomes "status-at-delivery-hub".
function status_class(string $status): string
{
    return 'status-' . strtolower(str_replace(' ', '-', $status));
}

// One navigation item; marks the current page for screen readers and styling.
function nav_link(string $page, string $label, string $current): string
{
    $active = $page === $current ? ' aria-current="page"' : '';
    return '<li><a href="' . e(url($page)) . '"' . $active . '>' . e($label) . '</a></li>';
}

// Re-fill a form field after a validation error (already escaped).
function old(array $data, string $key): string
{
    $value = $data[$key] ?? '';
    return is_scalar($value) ? e((string) $value) : '';
}

// Build one labelled form field with its error message (used by every form).
// $attrs example: ['required' => true, 'maxlength' => 50, 'placeholder' => 'Your name']
// Password fields automatically get a "show / hide password" eye button.
function form_field(string $name, string $label, string $type, array $old, array $errors, array $attrs = [], string $hint = ''): string
{
    $error = (string) ($errors[$name] ?? '');
    $value = $type === 'password' ? '' : old($old, $name);   // never put a password back in the page

    $extra = '';
    foreach ($attrs as $key => $val) {
        $extra .= $val === true ? ' ' . e($key) : ' ' . e($key) . '="' . e((string) $val) . '"';
    }

    $describedBy = trim(($hint !== '' ? $name . '-hint ' : '') . ($error !== '' ? $name . '-error' : ''));
    $star = isset($attrs['required']) ? ' <span class="required-mark" aria-hidden="true">*</span>' : '';

    $input = '<input type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '" value="' . $value . '"'
           . ' data-label="' . e($label) . '"'
           . ($error !== '' ? ' aria-invalid="true"' : '')
           . ($describedBy !== '' ? ' aria-describedby="' . e($describedBy) . '"' : '')
           . $extra . '>';

    if ($type === 'password') {
        // Two icons (eye / crossed eye). CSS shows the right one depending on aria-pressed.
        $input = '<div class="password-wrap">' . $input
               . '<button type="button" class="password-toggle" data-toggle-password aria-label="Show password"'
               . ' aria-pressed="false" aria-controls="' . e($name) . '">'
               . '<svg class="icon-eye" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"'
               . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
               . '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
               . '<svg class="icon-eye-off" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"'
               . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
               . '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>'
               . '<line x1="1" y1="1" x2="23" y2="23"/></svg>'
               . '</button></div>';
    }

    $html  = '<div class="form-group">';
    $html .= '<label for="' . e($name) . '">' . e($label) . $star . '</label>';
    $html .= $input;
    if ($hint !== '') {
        $html .= '<p class="hint" id="' . e($name) . '-hint">' . e($hint) . '</p>';
    }
    $html .= '<p class="field-error" id="' . e($name) . '-error">' . e($error) . '</p>';
    $html .= '</div>';
    return $html;
}

// Show a database date like "2026-11-12 09:15:00" as "12 Nov 2026, 09:15".
function format_datetime(?string $value): string
{
    $time = $value ? strtotime($value) : false;
    return $time === false ? '' : date('d M Y, H:i', $time);
}

// Previous / Next links for long lists. $params are the other URL parameters to keep.
function pagination_html(string $page, array $params, int $current, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pagination">';
    if ($current > 1) {
        $html .= '<a class="btn btn-outline btn-small" href="' . e(url($page, $params + ['p' => $current - 1])) . '">Previous</a>';
    }
    $html .= '<span>Page ' . $current . ' of ' . $pages . '</span>';
    if ($current < $pages) {
        $html .= '<a class="btn btn-outline btn-small" href="' . e(url($page, $params + ['p' => $current + 1])) . '">Next</a>';
    }
    return $html . '</nav>';
}

// Escape the characters that have a special meaning inside a LIKE search (% and _),
// so a user typing "50%" searches for the text "50%" and not a wildcard.
function like_escape(string $value): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

// Round profile picture. Without a picture: a circle with the first letter of the username.
// The file name is checked against the exact pattern the upload code creates, so nothing else can be printed.
// The basic look (round, size, colours) is written inline so it is correct even if the browser still holds an old stylesheet.
function avatar_html(?string $file, string $username, string $size = 'sm'): string
{
    $large = ($size === 'lg');
    $class = 'avatar avatar-' . ($large ? 'lg' : 'sm');
    $box   = $large ? 'width:96px;height:96px;font-size:2.2rem;'
                    : 'width:36px;height:36px;font-size:1rem;border:2px solid rgba(255,255,255,.7);';
    $round = 'border-radius:50%;object-fit:cover;flex:none;box-sizing:border-box;';

    if ($file !== null && preg_match('/^u[0-9]+_[a-f0-9]{16}\.(jpg|png|webp)$/', $file) === 1) {
        $alt = $large ? 'Profile picture of ' . $username : '';
        return '<img class="' . $class . '" style="' . $round . $box . 'display:inline-block;" src="'
             . e('uploads/avatars/' . $file) . '" alt="' . e($alt) . '">';
    }
    $initial = mb_strtoupper(mb_substr($username, 0, 1));
    return '<span class="' . $class . ' avatar-initials" style="' . $round . $box
         . 'display:inline-flex;align-items:center;justify-content:center;font-weight:700;background:#F5A623;color:#142B4D;" aria-hidden="true">'
         . e($initial !== '' ? $initial : '?') . '</span>';
}
