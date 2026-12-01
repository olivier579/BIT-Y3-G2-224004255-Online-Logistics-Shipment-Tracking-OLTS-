<?php
declare(strict_types=1);

// Loads a view file wrapped in the shared header and footer.
final class View
{
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        extract($data, EXTR_SKIP);   // turns ['title' => 'Home'] into a $title variable for the view
        $base = BASE_PATH . '/app/views/';

        // Build the whole page in memory first (output buffering). If anything fails halfway,
        // the half-built page is thrown away, so the user never sees two pages stacked together.
        ob_start();
        try {
            require $base . 'layout/header.php';
            require $base . $view . '.php';
            require $base . 'layout/footer.php';
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        http_response_code($status);
        echo ob_get_clean();
    }
}