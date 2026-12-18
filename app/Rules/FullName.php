<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Requires a first name and a last name (e.g. "Maria da Silva", "Jean-Luc O'Neil").
 */
class FullName implements ValidationRule
{
    public const int MIN_PART_LENGTH = 2;

    private const string PART_PATTERN = "/^\p{L}+(?:['’-]\p{L}+)*$/u";

    /**
     * Name particles that do not count as a first or last name on their own.
     */
    private const array PARTICLES = [
        'da', 'das', 'de', 'del', 'della', 'der', 'di', 'do', 'dos', 'du', 'e', 'la', 'le', 'van', 'von', 'y',
    ];

    /**
     * Trim the name and collapse any sequence of whitespace into a single space.
     */
    public static function normalize(mixed $value): string
    {
        return is_string($value) ? Str::squish($value) : '';
    }

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = explode(' ', self::normalize($value));

        foreach ($parts as $part) {
            if (preg_match(self::PART_PATTERN, $part) !== 1) {
                $fail(__('The :attribute may only contain letters, spaces, apostrophes and hyphens.'));

                return;
            }
        }

        $first = $parts[0];
        $last = $parts[array_key_last($parts)];

        if (count($parts) < 2 || ! $this->isNamePart($first) || ! $this->isNamePart($last)) {
            $fail(__('Please enter your full name (first and last name).'));
        }
    }

    private function isNamePart(string $part): bool
    {
        return Str::length($part) >= self::MIN_PART_LENGTH
            && ! in_array(Str::lower($part), self::PARTICLES, true);
    }
}
