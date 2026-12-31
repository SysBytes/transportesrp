<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Admin = 'admin';
    case Operador = 'operador';
    case Consulta = 'consulta';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Operador => 'Operador',
            self::Consulta => 'Consulta',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Operador => 'info',
            self::Consulta => 'gray',
        };
    }
}
