<?php

declare(strict_types=1);

namespace Careminate\View;

use Careminate\View\Exception\ViewException;

final class TemplateContext
{
    private ?string $layout = null;
    /** @var array<string, string> */
    private array $sections;
    /** @param \Closure(string, array<string,mixed>):string $renderer
     * @param array<string,mixed> $data
     * @param array<string,string> $sections
     */
    public function __construct(private readonly \Closure $renderer, private readonly array $data, array $sections = [])
    {
        $this->sections = $sections;
    }
    public function escape(string|int|float|bool|null $value): string
    {
        return HtmlEscaper::escape($value);
    }
    public function extend(string $layout): void
    {
        if ($this->layout !== null) {
            throw new ViewException('Only one layout may be selected.');
        }
        $this->layout = $layout;
    }
    public function layout(): ?string
    {
        return $this->layout;
    }
    public function section(string $name, string $html): void
    {
        if (preg_match('/\A[A-Za-z0-9_-]+\z/', $name) !== 1) {
            throw new ViewException('Invalid section name.');
        }
        $this->sections[$name] = $html;
    }
    public function yieldSection(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }
    /** @return array<string,string> */
    public function sections(): array
    {
        return $this->sections;
    }
    /** @param array<string,mixed> $data */
    public function partial(string $name, array $data = []): string
    {
        return ($this->renderer)($name, array_replace($this->data, $data));
    }
    public function csrfField(string $token): string
    {
        return '<input type="hidden" name="_token" value="' . $this->escape($token) . '">';
    }
}
