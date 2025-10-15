<?php

namespace Tests\Integration;

use App\Models\Cobranca;
use App\Models\User;
use App\Services\CobrancaService;
use App\Services\NuvendeApiService;
use App\Services\NuvendeMockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SystemIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected CobrancaService $cobrancaService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        // Usar serviços reais para teste de integração
        $nuvendeApiService = app(NuvendeApiService::class);
        $nuvendeMockService = app(NuvendeMockService::class);

        $this->cobrancaService = new CobrancaService($nuvendeApiService, $nuvendeMockService);
    }

    /** @test */
    public function complete_cobranca_workflow_with_mock_service()
    {
        Queue::fake();

        // 1. Criar cobrança
        $cobrancaData = [
            'valor' => 150.75,
            'descricao' => 'Teste de integração completa'
        ];

        $cobranca = $this->cobrancaService->createCobranca($cobrancaData, $this->user->id);

        // Verificar se a cobrança foi criada
        $this->assertInstanceOf(Cobranca::class, $cobranca);
        $this->assertEquals(150.75, $cobranca->valor);
        $this->assertEquals('Teste de integração completa', $cobranca->descricao);
        $this->assertEquals($this->user->id, $cobranca->user_id);
        $this->assertNotNull($cobranca->txid);
        $this->assertNotNull($cobranca->pix_copia_cola);
        $this->assertNotNull($cobranca->qr_code_text);

        // 2. Consultar status
        $statusData = $this->cobrancaService->consultarStatus($cobranca->txid);

        $this->assertIsArray($statusData);
        $this->assertArrayHasKey('txid', $statusData);
        $this->assertArrayHasKey('status', $statusData);

        // 3. Atualizar status
        $updated = $this->cobrancaService->updateStatus($cobranca->txid, 'PAGA');
        $this->assertTrue($updated);

        $cobranca->refresh();
        $this->assertEquals('PAGA', $cobranca->status);

        // 4. Listar cobranças do usuário
        $cobrancas = $this->cobrancaService->listCobrancas($this->user->id);
        $this->assertCount(1, $cobrancas);
        $this->assertEquals($cobranca->id, $cobrancas->first()->id);

        // 5. Verificar se o job foi disparado
        Queue::assertPushed(\App\Jobs\ConsultarStatusCobranca::class, function ($job) use ($cobranca) {
            return $job->txid === $cobranca->txid;
        });
    }

    /** @test */
    public function cobranca_model_relationships_work_correctly()
    {
        $cobranca = Cobranca::factory()->create(['user_id' => $this->user->id]);

        // Testar relacionamento com usuário
        $this->assertInstanceOf(User::class, $cobranca->user);
        $this->assertEquals($this->user->id, $cobranca->user->id);

        // Testar relacionamento reverso
        $this->assertTrue($this->user->cobrancas->contains($cobranca));
    }

    /** @test */
    public function cobranca_scopes_work_correctly()
    {
        // Criar cobranças com diferentes status
        $pendente = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PENDENTE'
        ]);

        $paga = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PAGA'
        ]);

        $expirada = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'EXPIRADA',
            'expira_em' => now()->subHour()
        ]);

        // Testar scopes
        $this->assertCount(1, Cobranca::pendentes()->get());
        $this->assertCount(1, Cobranca::pagas()->get());
        $this->assertCount(1, Cobranca::expiradas()->get());

        $this->assertEquals($pendente->id, Cobranca::pendentes()->first()->id);
        $this->assertEquals($paga->id, Cobranca::pagas()->first()->id);
        $this->assertEquals($expirada->id, Cobranca::expiradas()->first()->id);
    }

    /** @test */
    public function cobranca_helper_methods_work_correctly()
    {
        $cobrancaPaga = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PAGA'
        ]);

        $cobrancaPendente = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PENDENTE'
        ]);

        $cobrancaExpirada = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'EXPIRADA'
        ]);

        // Testar métodos helper
        $this->assertTrue($cobrancaPaga->isPaga());
        $this->assertFalse($cobrancaPaga->isPendente());
        $this->assertFalse($cobrancaPaga->isExpirada());

        $this->assertTrue($cobrancaPendente->isPendente());
        $this->assertFalse($cobrancaPendente->isPaga());
        $this->assertFalse($cobrancaPendente->isExpirada());

        $this->assertTrue($cobrancaExpirada->isExpirada());
        $this->assertFalse($cobrancaExpirada->isPaga());
        $this->assertFalse($cobrancaExpirada->isPendente());
    }

    /** @test */
    public function cobranca_formats_values_correctly()
    {
        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'valor' => 123.45
        ]);

        $this->assertEquals('R$ 123,45', $cobranca->getValorFormatadoAttribute());
    }

    /** @test */
    public function system_handles_multiple_users_correctly()
    {
        $user2 = User::factory()->create();

        // Criar cobranças para diferentes usuários
        $cobranca1 = Cobranca::factory()->create(['user_id' => $this->user->id]);
        $cobranca2 = Cobranca::factory()->create(['user_id' => $user2->id]);

        // Verificar isolamento de dados
        $cobrancasUser1 = $this->cobrancaService->listCobrancas($this->user->id);
        $cobrancasUser2 = $this->cobrancaService->listCobrancas($user2->id);

        $this->assertCount(1, $cobrancasUser1);
        $this->assertCount(1, $cobrancasUser2);
        $this->assertEquals($cobranca1->id, $cobrancasUser1->first()->id);
        $this->assertEquals($cobranca2->id, $cobrancasUser2->first()->id);

        // Verificar que usuário 1 não pode acessar cobrança do usuário 2
        $result = $this->cobrancaService->getCobrancaByTxid($cobranca2->txid);
        $this->assertNull($result);
    }

    /** @test */
    public function system_handles_edge_cases_correctly()
    {
        // Testar com valor zero
        $cobrancaData = [
            'valor' => 0.01, // Valor mínimo
            'descricao' => 'Teste valor mínimo'
        ];

        $cobranca = $this->cobrancaService->createCobranca($cobrancaData, $this->user->id);
        $this->assertEquals(0.01, $cobranca->valor);

        // Testar com descrição longa
        $cobrancaData = [
            'valor' => 100.00,
            'descricao' => str_repeat('A', 255) // Descrição máxima
        ];

        $cobranca = $this->cobrancaService->createCobranca($cobrancaData, $this->user->id);
        $this->assertEquals(str_repeat('A', 255), $cobranca->descricao);

        // Testar consulta de TXID inexistente
        $result = $this->cobrancaService->getCobrancaByTxid('txid-inexistente');
        $this->assertNull($result);

        // Testar atualização de status de cobrança inexistente
        $result = $this->cobrancaService->updateStatus('txid-inexistente', 'PAGA');
        $this->assertFalse($result);
    }
}
