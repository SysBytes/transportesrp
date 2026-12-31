<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TripStatus: string implements HasColor, HasIcon, HasLabel
{
    case Programado = 'programado';
    case EnRuta = 'en_ruta';
    case ConAdelanto = 'con_adelanto';
    case Liquidado = 'liquidado';
    case Cancelado = 'cancelado';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::EnRuta => 'En Ruta',
            self::ConAdelanto => 'Con Adelanto',
            self::Liquidado => 'Liquidado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Programado => 'gray',
            self::EnRuta => 'info',
            self::ConAdelanto => 'warning',
            self::Liquidado => 'success',
            self::Cancelado => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Programado => 'heroicon-m-calendar',
            self::EnRuta => 'heroicon-m-truck',
            self::ConAdelanto => 'heroicon-m-clock',
            self::Liquidado => 'heroicon-m-check-circle',
            self::Cancelado => 'heroicon-m-x-circle',
        };
    }

    public function canReceivePayments(): bool
    {
        return ! in_array($this, [self::Liquidado, self::Cancelado], true);
    }
}
