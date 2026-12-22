<?php

declare(strict_types=1);

namespace Careminate\Development;

use Careminate\Development\Exception\GenerationException;
use ParseError;

final readonly class TemplateRepository
{
    /** @param array<string, string> $overrides Trusted absolute template filenames. */
    public function __construct(private array $overrides = [])
    {
        foreach ($overrides as $kind => $path) {
            //  var_dump($path);
            if (GeneratorKind::tryFrom($kind) === null || $path === '') {
                throw new GenerationException('Invalid generator template configuration.');
            }
        }

    }


    /** @param array<string, string> $values */
    public function render(GeneratorKind $kind, array $values): string
    {
        // var_dump($kind->value);

        $path = $this->overrides[$kind->value] ?? __DIR__ . '/Stubs/' . $kind->value . '.stub';
        // var_dump($path);

        if (!is_file($path) || is_link($path) || !is_readable($path)) {
            throw new GenerationException('Generator template unavailable.');
        }


        $template = @file_get_contents($path, false, null, 65537);

        //  var_dump($template);

        if (
            $template === false || strlen($template) > 65536
            || !str_starts_with($template, '<?php') || str_contains($template, "\0")
            || !str_contains($template, '{{namespace}}') || !str_contains($template, '{{class}}')
        ) {
            throw new GenerationException('Invalid generator template.');
        }

        $replacements = [];
        foreach ($values as $key => $value) {
            $replacements['{{' . $key . '}}'] = $value;
        }
        foreach ($replacements as $placeholder => $value) {
            if (!str_contains($template, $placeholder)) {
                throw new GenerationException('Template omits a required placeholder.');
            }
        }
        $source = strtr($template, $replacements);
        if (str_contains($source, '{{') || str_contains($source, '}}')) {
            throw new GenerationException('Unresolved generator template placeholder.');
        }
        try {
            $tokens = token_get_all(
                $source,
                TOKEN_PARSE
            );

            if ($tokens === []) {
                throw new GenerationException(
                    'Generated PHP contains no tokens.'
                );
            }
        } catch (ParseError) {
            throw new GenerationException(
                'Generated PHP does not parse.'
            );
        }

        return rtrim($source) . "\n";
    }
}
