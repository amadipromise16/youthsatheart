<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/main'): void
    {
        $viewFile = APP_ROOT . '/app/Views/' . $template . '.php';
        $layoutFile = APP_ROOT . '/app/Views/' . $layout . '.php';

        if (!is_file($viewFile)) {
            http_response_code(500);
            echo 'Template not found.';
            return;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string)ob_get_clean();

        if ($layout !== '' && is_file($layoutFile)) {
            require $layoutFile;
            return;
        }

        echo $content;
    }

    public static function json(array $payload, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
        }
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
