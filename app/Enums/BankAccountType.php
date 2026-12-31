<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BankAccountType: string implements HasLabel
{
    case Ahorros = 'ahorros';
    case Corriente = 'corriente';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Ahorros => 'Ahorros',
            self::Corriente => 'Corriente',
        };
    }
}
