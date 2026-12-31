<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BankAccountResource;
use App\Filament\Resources\ClientResource;
use App\Filament\Resources\PocketResource;
use App\Filament\Resources\PocketTransactionResource;
use Filament\Widgets\Widget;

class QuickActionsWidget extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.quick-actions-widget';

    /**
     * @return array<int, array{label: string, description: string, url: string, icon: string, accent: string, new_tab: bool}>
     */
    public function getActions(): array
    {
        return [
            [
                'label' => 'Bolsillos',
                'description' => 'Depósitos, retiros y traslados',
                'url' => PocketResource::getUrl('index'),
                'icon' => 'heroicon-o-wallet',
                'accent' => 'primary',
                'new_tab' => false,
            ],
            [
                'label' => 'Movimientos',
                'description' => 'Extracto contable inmutable',
                'url' => PocketTransactionResource::getUrl('index'),
                'icon' => 'heroicon-o-clipboard-document-list',
                'accent' => 'accent-slate',
                'new_tab' => false,
            ],
            [
                'label' => 'Cuentas Bancarias',
                'description' => 'Saldos y cuentas asignadas',
                'url' => BankAccountResource::getUrl('index'),
                'icon' => 'heroicon-o-building-library',
                'accent' => 'accent-orange',
                'new_tab' => false,
            ],
            [
                'label' => 'Clientes',
                'description' => 'Directorio de clientes',
                'url' => ClientResource::getUrl('index'),
                'icon' => 'heroicon-o-briefcase',
                'accent' => 'primary',
                'new_tab' => false,
            ],
        ];
    }
}
