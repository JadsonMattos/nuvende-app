<?php

namespace Tests\Feature;

use App\Models\Cobranca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CobrancaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function user_can_view_cobrancas_index()
    {
        $this->actingAs($this->user);

        Cobranca::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->get('/cobrancas');

        $response->assertStatus(200);
        $response->assertViewIs('cobrancas.index');
        $response->assertSee('Cobranças PIX');
    }

    /** @test */
    public function user_can_view_create_cobranca_form()
    {
        $this->actingAs($this->user);

        $response = $this->get('/cobrancas/create');

        $response->assertStatus(200);
        $response->assertViewIs('cobrancas.create');
        $response->assertSee('Nova Cobrança PIX');
    }

    /** @test */
    public function user_can_create_cobranca()
    {
        Queue::fake();

        $this->actingAs($this->user);

        $cobrancaData = [
            'valor' => 100.50,
            'descricao' => 'Teste de cobrança',
            'expira_em' => now()->addHour()->format('Y-m-d\TH:i')
        ];

        $response = $this->post('/cobrancas', $cobrancaData);

        $response->assertRedirect();

        $this->assertDatabaseHas('cobrancas', [
            'user_id' => $this->user->id,
            'valor' => 100.50,
            'descricao' => 'Teste de cobrança'
        ]);

        // Verificar se o job foi disparado
        Queue::assertPushed(\App\Jobs\ConsultarStatusCobranca::class);
    }

    /** @test */
    public function user_cannot_create_cobranca_with_invalid_data()
    {
        $this->actingAs($this->user);

        $cobrancaData = [
            'valor' => -10, // Valor inválido
            'descricao' => '', // Descrição vazia
        ];

        $response = $this->post('/cobrancas', $cobrancaData);

        $response->assertSessionHasErrors(['valor', 'descricao']);

        $this->assertDatabaseMissing('cobrancas', [
            'user_id' => $this->user->id
        ]);
    }

    /** @test */
    public function user_can_view_own_cobranca()
    {
        $this->actingAs($this->user);

        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'txid' => 'test-txid-123',
            'pix_copia_cola' => 'test-pix-code',
            'qr_code_text' => 'test-qr-code'
        ]);

        $response = $this->get("/cobrancas/{$cobranca->id}");

        $response->assertStatus(200);
        $response->assertViewIs('cobrancas.show');
        $response->assertSee($cobranca->descricao);
        $response->assertSee('R$ ' . number_format($cobranca->valor, 2, ',', '.'));
    }

    /** @test */
    public function user_cannot_view_other_user_cobranca()
    {
        $otherUser = User::factory()->create();
        $this->actingAs($this->user);

        $cobranca = Cobranca::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->get("/cobrancas/{$cobranca->id}");

        $response->assertStatus(404);
    }

    /** @test */
    public function user_can_consult_cobranca_status()
    {
        $this->actingAs($this->user);

        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'txid' => 'test-txid-123'
        ]);

        $response = $this->get("/cobrancas/{$cobranca->id}/status");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'status',
            'message'
        ]);
    }

    /** @test */
    public function user_can_get_qr_code()
    {
        $this->actingAs($this->user);

        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'qr_code_text' => 'test-qr-code'
        ]);

        $response = $this->get("/cobrancas/{$cobranca->id}/qr-code");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'qr_code',
            'qr_code_text',
            'pix_copia_cola'
        ]);
    }

    /** @test */
    public function user_cannot_get_qr_code_for_cobranca_without_qr()
    {
        $this->actingAs($this->user);

        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'qr_code_text' => null
        ]);

        $response = $this->get("/cobrancas/{$cobranca->id}/qr-code");

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'message' => 'QR Code não disponível para esta cobrança'
        ]);
    }

    /** @test */
    public function user_can_view_dashboard()
    {
        $this->actingAs($this->user);

        Cobranca::factory()->count(5)->create(['user_id' => $this->user->id]);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
        $response->assertSee('Dashboard');
    }

    /** @test */
    public function dashboard_shows_correct_statistics()
    {
        $this->actingAs($this->user);

        // Criar cobranças com diferentes status
        Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PENDENTE',
            'valor' => 100.00
        ]);

        Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PAGA',
            'valor' => 200.00
        ]);

        Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'ATIVA',
            'valor' => 150.00
        ]);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('3'); // Total de cobranças
        $response->assertSee('R$ 450,00'); // Valor total
    }

    /** @test */
    public function user_can_filter_cobrancas_by_status()
    {
        $this->actingAs($this->user);

        Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PENDENTE'
        ]);

        Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PAGA'
        ]);

        $response = $this->get('/cobrancas?status=PENDENTE');

        $response->assertStatus(200);
        $response->assertSee('PENDENTE');
        $response->assertDontSee('PAGA');
    }

    /** @test */
    public function guest_cannot_access_cobranca_routes()
    {
        $cobranca = Cobranca::factory()->create();

        $this->get('/cobrancas')->assertRedirect('/login');
        $this->get('/cobrancas/create')->assertRedirect('/login');
        $this->post('/cobrancas', [])->assertRedirect('/login');
        $this->get("/cobrancas/{$cobranca->id}")->assertRedirect('/login');
        $this->get("/cobrancas/{$cobranca->id}/status")->assertRedirect('/login');
        $this->get("/cobrancas/{$cobranca->id}/qr-code")->assertRedirect('/login');
    }
}
