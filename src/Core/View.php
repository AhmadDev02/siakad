<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function render(string $template, array $data = [], string $layout = 'public'): string
    {
        $viewPath = Config::basePath('src/Views/' . $template . '.php');
        if (!is_file($viewPath)) {
            return 'View tidak ditemukan: ' . self::e($template);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        $layoutPath = Config::basePath('src/Views/layouts/' . $layout . '.php');
        if (!is_file($layoutPath)) {
            return $content;
        }

        ob_start();
        require $layoutPath;
        return (string) ob_get_clean();
    }
}
