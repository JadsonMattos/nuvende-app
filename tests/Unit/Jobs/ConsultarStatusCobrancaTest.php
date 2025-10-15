<?php

namespace Tests\Unit\Jobs;

use App\Jobs\ConsultarStatusCobranca;
use App\Models\Cobranca;
use App\Models\User;
use App\Services\CobrancaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ConsultarStatusCobrancaTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function job_can_be_dispatched()
    {
        Queue::fake();

        $user = User::factory()->create();
        $cobranca = Cobranca::factory()->create([
            'user_id' => $user->id,
            'txid' => 'test-txid-123'
        ]);

        ConsultarStatusCobranca::dispatch($cobranca);

        Queue::assertPushed(ConsultarStatusCobranca::class);
    }

    /** @test */
    public function job_can_be_executed()
    {
        $user = User::factory()->create();
        $cobranca = Cobranca::factory()->create([
            'user_id' => $user->id,
            'txid' => 'test-txid-123',
            'status' => 'PENDENTE'
        ]);

        $job = new ConsultarStatusCobranca($cobranca);

        // Mock do CobrancaService
        $cobrancaService = $this->createMock(CobrancaService::class);
        $cobrancaService->expects($this->once())
            ->method('consultarStatus')
            ->with('test-txid-123')
            ->willReturn([
                'txid' => 'test-txid-123',
                'status' => 'PAGA'
            ]);

        $cobrancaService->expects($this->once())
            ->method('updateStatus')
            ->with('test-txid-123', 'PAGA')
            ->willReturn(true);

        $this->app->instance(CobrancaService::class, $cobrancaService);

        $job->handle($cobrancaService);

        $cobranca->refresh();
        $this->assertEquals('PAGA', $cobranca->status);
    }

    /** @test */
    public function job_handles_exceptions_gracefully()
    {
        $user = User::factory()->create();
        $cobranca = Cobranca::factory()->create([
            'user_id' => $user->id,
            'txid' => 'test-txid-123',
            'status' => 'PENDENTE'
        ]);

        $job = new ConsultarStatusCobranca($cobranca);

        // Mock do CobrancaService que lança exceção
        $cobrancaService = $this->createMock(CobrancaService::class);
        $cobrancaService->expects($this->once())
            ->method('consultarStatus')
            ->with('test-txid-123')
            ->willThrowException(new \Exception('API Error'));

        $this->app->instance(CobrancaService::class, $cobrancaService);

        // O job deve falhar silenciosamente e não alterar o status
        $job->handle($cobrancaService);

        $cobranca->refresh();
        $this->assertEquals('PENDENTE', $cobranca->status);
    }

    /** @test */
    public function job_has_correct_retry_configuration()
    {
        $user = User::factory()->create();
        $cobranca = Cobranca::factory()->create(['user_id' => $user->id]);
        $job = new ConsultarStatusCobranca($cobranca);

        $this->assertEquals(3, $job->tries);
        $this->assertEquals(60, $job->timeout);
    }

    /** @test */
    public function job_marks_cobranca_as_expired_when_appropriate()
    {
        $user = User::factory()->create();
        $cobranca = Cobranca::factory()->create([
            'user_id' => $user->id,
            'txid' => 'test-txid-123',
            'status' => 'PENDENTE',
            'expira_em' => now()->subHour() // Expirada
        ]);

        $job = new ConsultarStatusCobranca($cobranca);

        // Mock do CobrancaService
        $cobrancaService = $this->createMock(CobrancaService::class);
        $cobrancaService->expects($this->once())
            ->method('consultarStatus')
            ->with('test-txid-123')
            ->willReturn([
                'txid' => 'test-txid-123',
                'status' => 'ATIVA'
            ]);

        $this->app->instance(CobrancaService::class, $cobrancaService);

        $job->handle($cobrancaService);

        $cobranca->refresh();
        // Como a cobrança está expirada por tempo, deve ser marcada como EXPIRADA
        $this->assertEquals('EXPIRADA', $cobranca->status);
    }
}
