<?php

declare(strict_types=1);

namespace App\Http;

final class View
{
    public function __construct(private readonly string $root)
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = $this->capture($this->root . '/templates/' . $template . '.php', $data);

        if ($layout === null) {
            return $content;
        }

        return $this->capture($this->root . '/templates/' . $layout . '.php', array_merge($data, [
            'content' => $content,
        ]));
    }

    /** @param array<string, mixed> $data */
    private function capture(string $path, array $data): string
    {
        if (!is_file($path)) {
            throw new \RuntimeException('Template not found: ' . $path);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $path;
        return (string) ob_get_clean();
    }
}
