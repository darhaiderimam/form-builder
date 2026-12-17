<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Hidden field bots fill in. Humans leave it empty.
 */
final class Honeypot
{
    public const FIELD = 'website_url';

    public static function field(): string
    {
        return '<div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">'
            . '<label>Leave blank<input type="text" name="' . self::FIELD . '" tabindex="-1" autocomplete="off"></label>'
            . '</div>';
    }

    /** @param array<string, mixed> $input */
    public static function isSpam(array $input): bool
    {
        $value = $input[self::FIELD] ?? '';
        return is_string($value) && trim($value) !== '';
    }
}
