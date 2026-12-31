<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PocketResource;
use App\Models\User;
use App\Services\DashboardMetricsService;
use Filament\Widgets\Widget;

class PocketsDistributionWidget extends Widget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.pockets-distribution-widget';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAccountsBreakdown(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return app(DashboardMetricsService::class)->getMetricsForUser($user)['accounts_breakdown'];
    }

    public function getPocketUrl(int $pocketId): string
    {
        return PocketResource::getUrl('view', ['record' => $pocketId]);
    }
}
