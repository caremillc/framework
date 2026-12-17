<?php

declare(strict_types=1);

namespace Careminate\View\Engine;

use Careminate\View\Contract\ViewEngineInterface;
use Careminate\View\Exception\ViewException;
use Careminate\View\TemplateContext;
use Careminate\View\ViewFinder;

final readonly class PhpEngine implements ViewEngineInterface
{
    public function __construct(private ViewFinder $finder)
    {
    }
    /** @param array<string,mixed> $data */
    public function render(string $name, array $data = []): string
    {
        return $this->renderFrame($name, $data, [], []);
    }
    /** @param array<string,mixed> $data
     * @param list<string> $stack
     * @param array<string,string> $sections
     */
    private function renderFrame(string $name, array $data, array $stack, array $sections): string
    {
        $path = $this->finder->find($name);
        $identity = DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
        if (count($stack) >= 32 || in_array($identity, $stack, true)) {
            throw new ViewException('Recursive or excessively nested view.');
        }
        $stack[] = $identity;
        $view = new TemplateContext(fn (string $partial, array $values): string => $this->renderFrame($partial, $values, $stack, []), $data, $sections);
        $level = ob_get_level();
        ob_start();
        try {
            self::execute($path, $data, $view);
            if (ob_get_level() !== $level + 1) {
                throw new ViewException('Template changed the output buffer stack.');
            }
            $html = ob_get_contents();
            if ($html === false) {
                throw new ViewException('Unable to capture template output.');
            }
        } finally {
            while (ob_get_level() > $level) {
                if (!ob_end_clean()) {
                    throw new ViewException('Unable to clean template output buffer.');
                }
            }
        }
        $layout = $view->layout();
        if ($layout === null) {
            return $html;
        }
        $view->section('content', $html);
        return $this->renderFrame($layout, $data, $stack, $view->sections());
    }
    /** @param array<string,mixed> $data */
    private static function execute(string $path, array $data, TemplateContext $view): void
    {
        require $path;
    }
}
