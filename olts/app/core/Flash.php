<?php
declare(strict_types=1);

// One-time messages ("Shipment created") stored in the session and shown once after a redirect.
final class Flash
{
    public static function set(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; // success | error | info
    }

    // Return all waiting messages and clear them.
    public static function pull(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    // Ready-made HTML for the layout. Errors use role="alert" so screen readers announce them.
    public static function render(): string
    {
        $html = '';
        foreach (self::pull() as $m) {
            $role = $m['type'] === 'error' ? 'alert' : 'status';
            $html .= '<div class="flash flash-' . e($m['type']) . '" role="' . $role . '">'
                   . e($m['message']) . '</div>';
        }
        return $html;
    }
}
