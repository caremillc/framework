<?php

declare(strict_types=1);

namespace Careminate\Development;

use Careminate\Development\Exception\InvalidGenerationInput;
use ParseError;

final class ClassName
{
    /**
     * @return non-empty-list<string>
     */
    public static function segments(string $name): array
    {
        if ($name === '' || strlen($name) > 160) {
            throw new InvalidGenerationInput('Class name must contain 1–160 ASCII characters.');
        }

        $segments = explode('/', str_replace('\\', '/', $name));
        foreach ($segments as $segment) {
            if (
                preg_match('/\A[A-Z][A-Za-z0-9_]{0,63}\z/', $segment) !== 1
                || preg_match('/\A(?:CON|PRN|AUX|NUL|COM[0-9]|LPT[0-9])\z/i', $segment) === 1
                || in_array(strtolower($segment), [
                    'int',
                    'float',
                    'string',
                    'bool',
                    'object',
                    'mixed',
                    'never',
                    'void',
                    'iterable',
                    'resource',
                    'numeric',
                    'true',
                    'false',
                    'null',
                    'self',
                    'parent',
                    'static',
                    'enum',
                    'readonly',
                    'class',
                    'trait',
                    'interface',
                    'match',
                    'fn',
                    'namespace',
                    'callable',
                    'array',
                    'die',
                    'exit',
                    'list',
                    'eval',
                    'halt_compiler',
                ], true)
            ) {
                throw new InvalidGenerationInput('Invalid or reserved class/namespace segment.');
            }
            // Use PHP's actual grammar to reject additional language keywords.
            try {
                $tokens = token_get_all(
                    '<?php class ' . $segment . ' {}',
                    TOKEN_PARSE
                );

                if ($tokens === []) {
                    throw new InvalidGenerationInput(
                        'Invalid PHP class/namespace segment.'
                    );
                }
            } catch (ParseError) {
                throw new InvalidGenerationInput(
                    'Reserved PHP class/namespace segment.'
                );
            }
        }

        return $segments;
    }
}
