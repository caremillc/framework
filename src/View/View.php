<?php

declare(strict_types=1);

namespace Careminate\View;

use Careminate\View\Contract\ViewEngineInterface;
use Careminate\View\Contract\ViewInterface;

final readonly class View implements ViewInterface
{
    /** @param array<string,mixed> $data */
    public function __construct(private ViewEngineInterface $engine, private string $name, private array $data = [])
    {
    }
    public function render(): string
    {
        return $this->engine->render($this->name, $this->data);
    }
}
