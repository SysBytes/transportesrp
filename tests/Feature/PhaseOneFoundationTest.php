<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\BankAccountResource;
use App\Filament\Widgets\QuickActionsWidget;
use App\Models\BankAccount;
use App\Models\User;
use App\Services\BankAccountDashboardService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_domain_renders_home_page_with_brand_assets(): void
    {
        $response = $this->get('http://' . config('app.domain') . '/');

        $response->assertOk();
        $response->assertSee('Transportes Ruiz Pino');
        $response->assertSee('favicon.png');
        $response->assertSee('logo-trp.png');
    }

    public function test_admin_subdomain_renders_login_page(): void
    {
        $response = $this->get('http://' . config('app.admin_domain') . '/login');

        $response->assertOk();
        $response->assertSee('favicon.png');
        $response->assertSee('logo-trp.png');
    }

    public function test_admin_panel_configuration_matches_ui_requirements(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertFalse($panel->hasDarkMode());
        $this->assertTrue($panel->hasTopNavigation());
        $this->assertTrue($panel->hasProfile());
        $this->assertNull($panel->getGlobalSearchProvider());
        $this->assertStringContainsString('favicon.png', (string) $panel->getFavicon());
    }

    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('bank_accounts', 2);
        $this->assertDatabaseHas('bank_accounts', ['code' => 'CTA1']);
        $this->assertDatabaseHas('bank_accounts', ['code' => 'CTA2']);

        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $this->assertEqualsCanonicalizing(['CTA1', 'CTA2'], $admin->bankAccounts->pluck('code')->all());
        $this->assertSame(['CTA1'], $operador->bankAccounts->pluck('code')->all());
        $this->assertSame(['CTA2'], $consulta->bankAccounts->pluck('code')->all());
    }

    public function test_bank_account_resource_scopes_query_by_user_role_and_assignment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $this->actingAs($admin);
        $this->assertEqualsCanonicalizing(
            ['CTA1', 'CTA2'],
            BankAccountResource::getEloquentQuery()->pluck('code')->all()
        );

        $this->actingAs($operador);
        $this->assertSame(
            ['CTA1'],
            BankAccountResource::getEloquentQuery()->pluck('code')->all()
        );

        $this->actingAs($consulta);
        $this->assertSame(
            ['CTA2'],
            BankAccountResource::getEloquentQuery()->pluck('code')->all()
        );
    }

    public function test_dashboard_metrics_and_quick_actions_respect_user_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);

        BankAccount::where('code', 'CTA1')->update(['current_balance' => 1500000.00]);
        BankAccount::where('code', 'CTA2')->update(['current_balance' => 500000.00]);

        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();

        $service = app(BankAccountDashboardService::class);

        $adminSummary = $service->getSummaryForUser($admin);
        $this->assertSame(2000000.0, $adminSummary['total_balance']);
        $this->assertSame(2, $adminSummary['total_accounts']);
        $this->assertArrayNotHasKey('users_count', $adminSummary);

        $operadorSummary = $service->getSummaryForUser($operador);
        $this->assertSame(1500000.0, $operadorSummary['total_balance']);
        $this->assertSame(1, $operadorSummary['total_accounts']);

        $this->actingAs($operador);
        $operadorLabels = collect((new QuickActionsWidget())->getActions())->pluck('label')->all();
        $this->assertSame(['Bolsillos', 'Movimientos', 'Cuentas Bancarias', 'Clientes'], $operadorLabels);
        $this->assertNotContains('Usuarios', $operadorLabels);
        $this->assertNotContains('Sitio Público', $operadorLabels);
        $this->assertNotContains('Mi Perfil', $operadorLabels);

        $this->actingAs($admin);
        $adminLabels = collect((new QuickActionsWidget())->getActions())->pluck('label')->all();
        $this->assertSame(['Bolsillos', 'Movimientos', 'Cuentas Bancarias', 'Clientes'], $adminLabels);
    }

    public function test_authenticated_dashboard_renders_full_user_name_and_profile_route(): void
    {
        $this->seed(DatabaseSeeder::class);

        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $dashboardResponse = $this->actingAs($operador)
            ->get('http://' . config('app.admin_domain') . '/');

        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('trp-user-name');
        $dashboardResponse->assertSee('Operador Financiero');
        $dashboardResponse->assertDontSee('trp-user-dot');
        $dashboardResponse->assertSee('Saldo Total Disponible');
        $dashboardResponse->assertDontSee('Gestión de Usuarios');
        $dashboardResponse->assertDontSee('Sitio Público');

        $profileResponse = $this->actingAs($operador)
            ->get('http://' . config('app.admin_domain') . '/profile');

        $profileResponse->assertOk();

        $this->actingAs($operador)
            ->get('http://' . config('app.admin_domain') . '/users')
            ->assertForbidden();
    }

    public function test_consulta_role_cannot_access_users_management(): void
    {
        $this->seed(DatabaseSeeder::class);

        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $this->actingAs($consulta)
            ->get('http://' . config('app.admin_domain') . '/users')
            ->assertForbidden();
    }

    public function test_inactive_user_cannot_access_admin_panel(): void
    {
        $panel = Filament::getPanel('admin');

        $inactive = User::factory()->create([
            'role' => UserRole::Operador,
            'is_active' => false,
        ]);

        $active = User::factory()->create([
            'role' => UserRole::Consulta,
            'is_active' => true,
        ]);

        $this->assertFalse($inactive->canAccessPanel($panel));
        $this->assertTrue($active->canAccessPanel($panel));
    }

    public function test_user_and_bank_account_policies_enforce_access_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $cta1 = BankAccount::where('code', 'CTA1')->firstOrFail();
        $cta2 = BankAccount::where('code', 'CTA2')->firstOrFail();

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertFalse($operador->can('viewAny', User::class));

        $this->assertTrue($operador->can('view', $cta1));
        $this->assertFalse($operador->can('view', $cta2));
        $this->assertFalse($operador->can('create', BankAccount::class));
        $this->assertTrue($admin->can('create', BankAccount::class));
    }
}
