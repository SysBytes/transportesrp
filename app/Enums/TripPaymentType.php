<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TripPaymentType: string implements HasColor, HasIcon, HasLabel
{
    case Adelanto = 'adelanto';
    case AbonoParcial = 'abono_parcial';
    case LiquidacionFinal = 'liquidacion_final';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Adelanto => 'Adelanto',
            self::AbonoParcial => 'Abono Parcial',
            self::LiquidacionFinal => 'Liquidación Final',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Adelanto => 'warning',
            self::AbonoParcial => 'info',
            self::LiquidacionFinal => 'success',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Adelanto => 'heroicon-m-arrow-up-right',
            self::AbonoParcial => 'heroicon-m-banknotes',
            self::LiquidacionFinal => 'heroicon-m-check-badge',
        };
    }

    public function toLedgerTransactionType(): PocketTransactionType
    {
        return match ($this) {
            self::Adelanto => PocketTransactionType::TripAdvance,
            self::AbonoParcial, self::LiquidacionFinal => PocketTransactionType::TripPayment,
        };
    }
}
