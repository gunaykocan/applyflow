<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $viewPath = self::path($view);

        if (! is_file($viewPath)) {
            throw new RuntimeException(sprintf('View not found: %s', $view));
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutPath = self::path($layout);

        if (! is_file($layoutPath)) {
            throw new RuntimeException(sprintf('Layout not found: %s', $layout));
        }

        require $layoutPath;
    }

    private static function path(string $view): string
    {
        $view = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $view);

        return base_path('app' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . $view . '.php');
    }
}
