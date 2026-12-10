<?php

declare(strict_types=1);

namespace Ecommerce\Ecommerce;

use Twig\Environment;

class Page
{
    public function __construct(
        private Environment $twig
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, $data);
    }
}