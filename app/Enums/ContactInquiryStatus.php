<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum ContactInquiryStatus: string implements HasColor, HasIcon, HasLabel
{
    case Nuevo = 'nuevo';
    case Contactado = 'contactado';
    case Cotizado = 'cotizado';
    case Cerrado = 'cerrado';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Nuevo => 'Nuevo',
            self::Contactado => 'Contactado',
            self::Cotizado => 'Cotizado',
            self::Cerrado => 'Cerrado',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Nuevo => 'warning',
            self::Contactado => 'info',
            self::Cotizado => 'primary',
            self::Cerrado => 'success',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Nuevo => 'heroicon-m-sparkles',
            self::Contactado => 'heroicon-m-phone-arrow-up-right',
            self::Cotizado => 'heroicon-m-document-check',
            self::Cerrado => 'heroicon-m-check-circle',
        };
    }
}
