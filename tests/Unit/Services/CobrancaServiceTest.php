<?php

namespace Tests\Unit\Services;

use App\Models\Cobranca;
use App\Models\User;
use App\Services\CobrancaService;
use App\Services\NuvendeApiService;
use App\Services\NuvendeMockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CobrancaServiceTest extends TestCase
{
    use RefreshDatabase;

    protected CobrancaService $service;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $nuvendeApiService = $this->createMock(NuvendeApiService::class);
        $nuvendeMockService = $this->createMock(NuvendeMockService::class);

        $this->service = new CobrancaService($nuvendeApiService, $nuvendeMockService);
    }

    /** @test */
    public function it_can_create_cobranca_with_mock_service()
    {
        Queue::fake();

        $data = [
            'valor' => 100.00,
            'descricao' => 'Teste de cobrança'
        ];

        $cobranca = $this->service->createCobranca($data, $this->user->id);

        $this->assertInstanceOf(Cobranca::class, $cobranca);
        $this->assertEquals(100.00, $cobranca->valor);
        $this->assertEquals('Teste de cobrança', $cobranca->descricao);
        $this->assertEquals($this->user->id, $cobranca->user_id);
        $this->assertNotNull($cobranca->txid);
        $this->assertNotNull($cobranca->pix_copia_cola);
        $this->assertNotNull($cobranca->qr_code_text);
    }

    /** @test */
    public function it_can_get_cobranca_by_txid()
    {
        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'txid' => 'test-txid-123'
        ]);

        $result = $this->service->getCobrancaByTxid('test-txid-123');

        $this->assertInstanceOf(Cobranca::class, $result);
        $this->assertEquals($cobranca->id, $result->id);
    }

    /** @test */
    public function it_returns_null_for_nonexistent_txid()
    {
        $result = $this->service->getCobrancaByTxid('nonexistent-txid');

        $this->assertNull($result);
    }

    /** @test */
    public function it_can_update_cobranca_status()
    {
        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PENDENTE'
        ]);

        $result = $this->service->updateStatus($cobranca->txid, 'PAGA');

        $this->assertTrue($result);

        $cobranca->refresh();
        $this->assertEquals('PAGA', $cobranca->status);
    }

    /** @test */
    public function it_returns_false_when_updating_nonexistent_cobranca()
    {
        $result = $this->service->updateStatus('nonexistent-txid', 'PAGA');

        $this->assertFalse($result);
    }

    /** @test */
    public function it_can_list_user_cobrancas()
    {
        // Criar cobranças para o usuário
        Cobranca::factory()->count(3)->create(['user_id' => $this->user->id]);

        // Criar cobrança para outro usuário
        $otherUser = User::factory()->create();
        Cobranca::factory()->create(['user_id' => $otherUser->id]);

        $cobrancas = $this->service->listCobrancas($this->user->id);

        $this->assertCount(3, $cobrancas);
        $this->assertTrue($cobrancas->every(fn($c) => $c->user_id === $this->user->id));
    }

    /** @test */
    public function it_can_filter_cobrancas_by_status()
    {
        Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PENDENTE'
        ]);

        Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'PAGA'
        ]);

        $cobrancasPendentes = $this->service->listCobrancas($this->user->id, ['status' => 'PENDENTE']);
        $cobrancasPagas = $this->service->listCobrancas($this->user->id, ['status' => 'PAGA']);

        $this->assertCount(1, $cobrancasPendentes);
        $this->assertCount(1, $cobrancasPagas);
        $this->assertEquals('PENDENTE', $cobrancasPendentes->first()->status);
        $this->assertEquals('PAGA', $cobrancasPagas->first()->status);
    }

    /** @test */
    public function it_can_consult_status_with_mock_service()
    {
        $cobranca = Cobranca::factory()->create([
            'user_id' => $this->user->id,
            'txid' => 'test-txid-123',
            'status' => 'PENDENTE'
        ]);

        $result = $this->service->consultarStatus('test-txid-123');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('txid', $result);
        $this->assertArrayHasKey('status', $result);
    }

    /** @test */
    public function it_dispatches_job_when_creating_cobranca()
    {
        Queue::fake();

        $data = [
            'valor' => 50.00,
            'descricao' => 'Teste com job'
        ];

        $cobranca = $this->service->createCobranca($data, $this->user->id);

        Queue::assertPushed(\App\Jobs\ConsultarStatusCobranca::class, function ($job) use ($cobranca) {
            return $job->txid === $cobranca->txid;
        });
    }
}
