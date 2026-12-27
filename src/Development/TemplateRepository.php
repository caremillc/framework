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
            if (GeneratorKind::tryFrom($kind) === null || $path === '') {
                throw new GenerationException('Invalid generator template configuration.');
            }
        }
    }

    /** @param array<string, string> $values */
    public function render(GeneratorKind $kind, array $values): string
    {
        $path = $this->overrides[$kind->value] ?? __DIR__.'/Stubs/'.$kind->value.'.stub';
        if (!is_file($path) || is_link($path) || !is_readable($path)) {
            throw new GenerationException('Generator template unavailable.');
        }
        // Read one byte beyond the limit, starting at the beginning.
        $template = @file_get_contents($path, false, null, 0, 65537);
        if ($template === false) {
            throw new GenerationException('Cannot read generator template.');
        }

        if (strlen($template) > 65536) {
            throw new GenerationException('Generator template exceeds 65536 bytes.');
        }

        if (str_starts_with($template, "\xEF\xBB\xBF")) {
            throw new GenerationException('Generator template has a UTF-8 BOM. Save it as UTF-8 without BOM.');
        }

        if (!str_starts_with($template, '<?php')) {
            throw new GenerationException('Generator template must begin with <?php.');
        }

        if (str_contains($template, "\0")) {
            throw new GenerationException('Generator template contains a null byte.');
        }

        if (!str_contains($template, '{{namespace}}')) {
            throw new GenerationException('Generator template omits the {{namespace}} placeholder.');
        }

        if (!str_contains($template, '{{class}}')) {
            throw new GenerationException('Generator template omits the {{class}} placeholder.');
        }

        $replacements = [];
        foreach ($values as $key => $value) {
            $replacements['{{'.$key.'}}'] = $value;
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
            $tokens = token_get_all($source, TOKEN_PARSE);
            $opening = $tokens[0] ?? null;
            if (!is_array($opening) || $opening[0] !== T_OPEN_TAG) {
                throw new GenerationException('Generated source must begin with a PHP opening tag.');
            }
        } catch (ParseError) {
            throw new GenerationException('Generated PHP does not parse.');
        }

        return rtrim($source)."\n";
    }
}
