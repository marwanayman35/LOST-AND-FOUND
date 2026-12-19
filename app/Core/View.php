<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Shows a page: the view file (app/Views/...) is rendered first,
 * then placed inside the layout (header, menu, footer) as $content.
 */
final class View
{
    /** @param array<string, mixed> $data the variables the view can use */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $content = self::capture($view, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        echo self::capture($layout, $data + ['content' => $content]);
    }

    /** @param array<string, mixed> $data */
    public static function capture(string $view, array $data = []): string
    {
        $file = self::path($view);

        if (!is_file($file)) {
            throw new RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    private static function path(string $view): string
    {
        return __DIR__ . '/../Views/' . $view . '.php';
    }
}
