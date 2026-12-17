<?php

declare(strict_types=1);

namespace Careminate\View;

final class HtmlEscaper
{
    public static function escape(string|int|float|bool|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
