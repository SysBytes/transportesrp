<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VehicleOwnershipType: string implements HasColor, HasLabel
{
    case Propio = 'propio';
    case Tercero = 'tercero';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Propio => 'Propio',
            self::Tercero => 'Tercero',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Propio => 'primary',
            self::Tercero => 'warning',
        };
    }
}
