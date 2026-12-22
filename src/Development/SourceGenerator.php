<?php

declare(strict_types=1);

namespace Careminate\Development;

use Careminate\Development\Exception\InvalidGenerationInput;

final readonly class SourceGenerator
{
    public function __construct(
        private ExclusiveSourceWriter $writer,
        private TemplateRepository $templates,
    ) {
    }

    /** @return string Application-relative generated or planned filename. */
    public function generate(GeneratorKind $kind, string $name, ?string $option = null, bool $dryRun = false): string
    {
        $segments = ClassName::segments($name);
        $class = array_pop($segments);
        $namespace = $kind->baseNamespace().($segments === [] ? '' : '\\'.implode('\\', $segments));
        $relative = $kind->directory().'/'.($segments === [] ? '' : implode('/', $segments).'/').$class.'.php';
        $values = ['namespace' => $namespace, 'class' => $class];
        $required = $kind->requiredOption();
        if ($required === null && $option !== null) {
            throw new InvalidGenerationInput('This generator does not accept a type-specific option.');
        }
        if ($required !== null) {
            if ($option === null || $option === '') {
                throw new InvalidGenerationInput('Required option: --'.$required.'=value.');
            }
            $values[$required] = match ($kind) {
                GeneratorKind::Model => $this->table($option),
                GeneratorKind::Command => $this->command($option),
                GeneratorKind::Listener => '\\'.implode('\\', ClassName::segments($option)),
                default => throw new InvalidGenerationInput('Unsupported generator option.'),
            };
        }
        $source = $this->templates->render($kind, $values);
        $this->writer->write($relative, $source, $dryRun);

        return $relative;
    }

    private function table(string $value): string
    {
        if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,63}\z/', $value) !== 1) {
            throw new InvalidGenerationInput('Invalid database table identifier.');
        }

        return $value;
    }

    private function command(string $value): string
    {
        if (preg_match('/\A[a-z][a-z0-9:_-]{0,63}\z/', $value) !== 1) {
            throw new InvalidGenerationInput('Invalid console command name.');
        }

        return $value;
    }
}
