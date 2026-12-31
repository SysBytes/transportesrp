<?php

namespace Tests\Feature;

use App\Enums\ContactInquiryStatus;
use App\Models\ContactInquiry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFivePublicSiteAndInquiriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_home_renders_all_corporate_sections(): void
    {
        $response = $this->get('http://' . config('app.domain') . '/');

        $response->assertOk();
        $response->assertSee('Transportes Ruiz Pino');
        $response->assertSee('Inicio');
        $response->assertSee('Servicios');
        $response->assertSee('Cobertura');
        $response->assertSee('Flota');
        $response->assertSee('Cotizar');
        $response->assertSee('Acceso Admin');
        $response->assertSee('wa.me/');
        $response->assertSee('Solicitar cotización');
        $response->assertSee('favicon.png');
        $response->assertSee('logo-trp.png');
    }

    public function test_public_inquiry_submission_sanitizes_and_stores_record(): void
    {
        $response = $this->post('http://' . config('app.domain') . '/cotizar', [
            'full_name' => '  <b>María Fernanda Gómez</b>  ',
            'company_name' => 'Logística Andina SAS',
            'phone' => '3105551234',
            'email' => 'MARIA@LOGISTICA.COM',
            'origin_city' => 'Bogotá',
            'destination_city' => 'Medellín',
            'cargo_type' => 'Carga paletizada',
            'message' => '<script>alert(1)</script>Necesitamos un tractomula para el próximo lunes.',
            'website_url' => '',
        ]);

        $response->assertRedirect(route('home') . '#cotizar');
        $response->assertSessionHas('inquiry_success');

        $inquiry = ContactInquiry::firstOrFail();
        $this->assertSame('María Fernanda Gómez', $inquiry->full_name);
        $this->assertSame('maria@logistica.com', $inquiry->email);
        $this->assertSame(ContactInquiryStatus::Nuevo, $inquiry->status);
        $this->assertStringNotContainsString('<script>', $inquiry->message);
    }

    public function test_honeypot_blocks_spam_submissions(): void
    {
        $response = $this->from('http://' . config('app.domain') . '/')
            ->post('http://' . config('app.domain') . '/cotizar', [
                'full_name' => 'Spam Bot',
                'phone' => '3001112233',
                'email' => 'bot@spam.test',
                'message' => 'Este es un mensaje automatizado de prueba.',
                'website_url' => 'https://spam.example.com',
            ]);

        $response->assertRedirect(route('home') . '#cotizar');
        $response->assertSessionHasErrors('website_url');
        $this->assertDatabaseCount('contact_inquiries', 0);
    }

    public function test_inquiry_endpoint_enforces_rate_limiting(): void
    {
        $payload = [
            'full_name' => 'Cliente Frecuente',
            'phone' => '3001234567',
            'email' => 'cliente@empresa.com',
            'message' => 'Solicitud de transporte Bogotá a Cali urgente.',
            'website_url' => '',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post('http://' . config('app.domain') . '/cotizar', $payload)
                ->assertRedirect(route('home') . '#cotizar');
        }

        $this->post('http://' . config('app.domain') . '/cotizar', $payload)
            ->assertStatus(429);
    }

    public function test_public_inquiry_route_is_isolated_from_admin_subdomain(): void
    {
        $response = $this->post('http://' . config('app.admin_domain') . '/cotizar', [
            'full_name' => 'Test Isolation',
            'phone' => '3001234567',
            'email' => 'test@example.com',
            'message' => 'Intentando enviar al subdominio admin.',
        ]);

        $this->assertContains($response->status(), [404, 405]);
        $this->assertDatabaseCount('contact_inquiries', 0);
    }

    public function test_contact_inquiry_filament_resource_and_policies(): void
    {
        $admin = User::where('email', 'admin@transporteruizpino.com')->firstOrFail();
        $operador = User::where('email', 'operador@transporteruizpino.com')->firstOrFail();
        $consulta = User::where('email', 'consulta@transporteruizpino.com')->firstOrFail();

        $inquiry = ContactInquiry::create([
            'full_name' => 'Andrés Morales',
            'company_name' => 'Distribuidora del Sur',
            'phone' => '3129998877',
            'email' => 'andres@delsur.co',
            'origin_city' => 'Cali',
            'destination_city' => 'Barranquilla',
            'cargo_type' => 'Seca',
            'message' => 'Cotización para 18 toneladas.',
            'status' => ContactInquiryStatus::Nuevo,
        ]);

        $this->assertTrue($admin->can('update', $inquiry));
        $this->assertTrue($operador->can('update', $inquiry));
        $this->assertFalse($consulta->can('update', $inquiry));
        $this->assertTrue($admin->can('delete', $inquiry));
        $this->assertFalse($operador->can('delete', $inquiry));

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/contact-inquiries')
            ->assertOk()
            ->assertSee('Cotizaciones Web')
            ->assertSee('Andrés Morales');

        $this->actingAs($admin)
            ->get('http://' . config('app.admin_domain') . '/contact-inquiries/' . $inquiry->id)
            ->assertOk()
            ->assertSee('Distribuidora del Sur');
    }
}
