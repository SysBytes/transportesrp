<?php

namespace App\Support;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

class MoneyInput
{
    /**
     * Builds a COP-formatted masked TextInput (`100.000,00`) that dehydrates cleanly to a SQL decimal string (`100000.00`).
     */
    public static function make(
        string $name,
        ?float $min = 0.01,
        float|Closure|null $max = null,
    ): TextInput {
        return TextInput::make($name)
            ->prefix('$')
            ->placeholder('0,00')
            ->inputMode('decimal')
            ->mask(RawJs::make("\$money(\$input, ',', '.', 2)"))
            ->formatStateUsing(fn (mixed $state): ?string => self::format($state))
            ->dehydrateStateUsing(fn (mixed $state): ?string => self::parse($state))
            ->rule(function ($component) use ($min, $max): Closure {
                return function (string $attribute, mixed $value, Closure $fail) use ($component, $min, $max): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }

                    $parsed = self::parse($value);

                    if ($parsed === null) {
                        $fail('Ingresa un monto numérico válido.');

                        return;
                    }

                    if ($min !== null && bccomp($parsed, number_format($min, 2, '.', ''), 2) < 0) {
                        $minFormatted = number_format($min, 2, ',', '.');
                        $fail("El monto debe ser al menos \$ {$minFormatted} COP.");

                        return;
                    }

                    $resolvedMax = $max instanceof Closure
                        ? $component->evaluate($max)
                        : $max;

                    if ($resolvedMax !== null && bccomp($parsed, number_format((float) $resolvedMax, 2, '.', ''), 2) > 0) {
                        $maxFormatted = number_format((float) $resolvedMax, 2, ',', '.');
                        $fail("El monto no puede superar \$ {$maxFormatted} COP.");
                    }
                };
            });
    }

    /**
     * Formats a numeric/decimal value into Colombian display format (`1.250.000,50`).
     */
    public static function format(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $parsed = self::parse($value);

        if ($parsed === null) {
            return null;
        }

        return number_format((float) $parsed, 2, ',', '.');
    }

    /**
     * Parses Colombian formatted money (`1.250.000,50` or `100.000`) or plain decimal (`100000.50`) into SQL decimal (`1250000.50`).
     */
    public static function parse(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $raw = str_replace(['$', ' '], '', trim((string) $value));

        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, ',')) {
            // Colombian format: dots are thousand separators, comma is decimal separator
            $normalized = str_replace('.', '', $raw);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (substr_count($raw, '.') > 1) {
            // Multiple dots: thousand separators only (e.g. 1.000.000)
            $normalized = str_replace('.', '', $raw);
        } elseif (preg_match('/^-?\d{1,3}\.\d{3}$/', $raw) === 1) {
            // Single dot followed by 3 digits (e.g. 100.000 from $money mask without decimals)
            $normalized = str_replace('.', '', $raw);
        } else {
            // Plain numeric or SQL decimal (e.g. 100000 or 100000.50)
            $normalized = $raw;
        }

        if (! is_numeric($normalized)) {
            return null;
        }

        return number_format((float) $normalized, 2, '.', '');
    }
}
