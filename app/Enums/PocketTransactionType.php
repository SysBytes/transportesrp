<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum PocketTransactionType: string implements HasColor, HasIcon, HasLabel
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case TripAdvance = 'trip_advance';
    case TripPayment = 'trip_payment';
    case Adjustment = 'adjustment';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Deposit => 'Depósito',
            self::Withdrawal => 'Retiro / Salida',
            self::TripAdvance => 'Anticipo de Viaje',
            self::TripPayment => 'Pago de Viaje',
            self::Adjustment => 'Ajuste Contable',
            self::TransferIn => 'Transferencia Recibida',
            self::TransferOut => 'Transferencia Enviada',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Deposit, self::TransferIn => 'success',
            self::Withdrawal => 'danger',
            self::TripAdvance, self::TransferOut => 'warning',
            self::TripPayment => 'info',
            self::Adjustment => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Deposit => 'heroicon-m-arrow-down-tray',
            self::Withdrawal => 'heroicon-m-arrow-up-tray',
            self::TripAdvance => 'heroicon-m-truck',
            self::TripPayment => 'heroicon-m-banknotes',
            self::Adjustment => 'heroicon-m-adjustments-horizontal',
            self::TransferIn => 'heroicon-m-arrow-down-left',
            self::TransferOut => 'heroicon-m-arrow-up-right',
        };
    }

    public function isInflow(): bool
    {
        return in_array($this, [self::Deposit, self::TransferIn], true);
    }

    public function isOutflow(): bool
    {
        return in_array($this, [self::Withdrawal, self::TripAdvance, self::TripPayment, self::TransferOut], true);
    }
}
