<?php

namespace Tests\Unit\Services;

use App\Services\NuvendeApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NuvendeApiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected NuvendeApiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Configurar variáveis de ambiente para teste
        config([
            'nuvende.base_url' => 'https://api-h.nuvende.com.br',
            'nuvende.client_id' => 'test-client-id',
            'nuvende.client_secret' => 'test-client-secret',
            'nuvende.pix_key' => 'test-pix-key',
            'nuvende.account_id' => 'test-account-id',
            'nuvende.endpoints.auth' => '/api/v2/auth/login',
            'nuvende.endpoints.pix_charges' => '/api/v2/cobranca/cob/{txid}',
            'nuvende.endpoints.pix_charge_status' => '/api/v2/cobranca/cob/{txid}',
        ]);

        $this->service = new NuvendeApiService();
    }

    /** @test */
    public function it_can_authenticate_successfully()
    {
        // Mock da resposta de autenticação
        Http::fake([
            'api-h.nuvende.com.br/api/v2/auth/login' => Http::response([
                'access_token' => 'test-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600
            ], 200)
        ]);

        $token = $this->service->authenticate();

        $this->assertEquals('test-access-token', $token);

        // Verificar se o token foi armazenado em cache
        $this->assertEquals('test-access-token', Cache::get('nuvende_access_token'));
    }

    /** @test */
    public function it_uses_cached_token_when_available()
    {
        // Simular token em cache
        Cache::put('nuvende_access_token', 'cached-token', 3600);

        $token = $this->service->authenticate();

        $this->assertEquals('cached-token', $token);

        // Verificar que não foi feita requisição HTTP
        Http::assertNothingSent();
    }

    /** @test */
    public function it_handles_authentication_failure()
    {
        // Mock de falha na autenticação
        Http::fake([
            'api-h.nuvende.com.br/api/v2/auth/login' => Http::response([
                'error' => 'invalid_client'
            ], 401)
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Falha na autenticação com a API Nuvende');

        $this->service->authenticate();
    }

    /** @test */
    public function it_can_create_pix_charge_successfully()
    {
        // Mock da autenticação
        Cache::put('nuvende_access_token', 'test-token', 3600);

        // Mock da criação de cobrança
        Http::fake([
            'api-h.nuvende.com.br/api/v2/cobranca/cob/*' => Http::response([
                'txid' => 'test-txid-123',
                'status' => 'ATIVA',
                'pixCopiaECola' => 'test-pix-code',
                'qrCode' => 'test-qr-code',
                'valor' => ['original' => '100.00'],
                'calendario' => ['criacao' => now()->toISOString()]
            ], 200)
        ]);

        $data = [
            'valor' => 100.00,
            'nome_recebedor' => 'Teste',
            'nome_devedor' => 'Cliente Teste',
            'cpf_devedor' => '12345678901',
            'solicitacao_pagador' => 'Teste de cobrança',
            'expiracao' => 3600
        ];

        $result = $this->service->createPixCharge($data);

        $this->assertArrayHasKey('txid', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertEquals('ATIVA', $result['status']);
    }

    /** @test */
    public function it_can_consult_pix_charge_status()
    {
        // Mock da autenticação
        Cache::put('nuvende_access_token', 'test-token', 3600);

        // Mock da consulta de status
        Http::fake([
            'api-h.nuvende.com.br/api/v2/cobranca/cob/test-txid' => Http::response([
                'txid' => 'test-txid',
                'status' => 'ATIVA',
                'valor' => ['original' => '100.00'],
                'calendario' => ['criacao' => now()->toISOString()]
            ], 200)
        ]);

        $result = $this->service->getPixChargeStatus('test-txid');

        $this->assertArrayHasKey('txid', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertEquals('ATIVA', $result['status']);
    }

    /** @test */
    public function it_handles_api_errors_gracefully()
    {
        // Mock da autenticação
        Cache::put('nuvende_access_token', 'test-token', 3600);

        // Mock de erro na API
        Http::fake([
            'api-h.nuvende.com.br/api/v2/cobranca/cob/*' => Http::response([
                'error' => 'Operação não permitida'
            ], 401)
        ]);

        $data = [
            'valor' => 100.00,
            'nome_recebedor' => 'Teste',
            'nome_devedor' => 'Cliente Teste',
            'cpf_devedor' => '12345678901'
        ];

        $this->expectException(\Exception::class);

        $this->service->createPixCharge($data);
    }

    /** @test */
    public function it_generates_unique_txid()
    {
        $txid1 = $this->invokeMethod($this->service, 'generateTxid');
        $txid2 = $this->invokeMethod($this->service, 'generateTxid');

        $this->assertNotEquals($txid1, $txid2);
        $this->assertStringStartsWith('TX', $txid1);
        $this->assertStringStartsWith('TX', $txid2);
    }

    /**
     * Helper method to invoke private/protected methods
     */
    private function invokeMethod($object, $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($object, $parameters);
    }
}
