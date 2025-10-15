<?php

namespace Tests\Unit\Services;

use App\Services\NuvendeMockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NuvendeMockServiceTest extends TestCase
{
    use RefreshDatabase;

    protected NuvendeMockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'nuvende.pix_key' => 'test-pix-key-123'
        ]);

        $this->service = new NuvendeMockService();
    }

    /** @test */
    public function it_can_authenticate()
    {
        $token = $this->service->authenticate();

        $this->assertIsString($token);
        $this->assertStringStartsWith('mock_access_token_', $token);
    }

    /** @test */
    public function it_can_create_pix_charge()
    {
        $data = [
            'valor' => 100.00,
            'nome_recebedor' => 'Teste Recebedor',
            'nome_devedor' => 'Teste Devedor',
            'cpf_devedor' => '12345678901',
            'solicitacao_pagador' => 'Teste de pagamento',
            'expiracao' => 3600
        ];

        $result = $this->service->createPixCharge($data);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('txid', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('pixCopiaECola', $result);
        $this->assertArrayHasKey('qrCode', $result);
        $this->assertArrayHasKey('valor', $result);

        $this->assertEquals('ATIVA', $result['status']);
        $this->assertEquals('100.00', $result['valor']['original']);
        $this->assertStringStartsWith('TX', $result['txid']);
    }

    /** @test */
    public function it_can_consult_pix_charge_status()
    {
        $txid = 'test-txid-123';

        $result = $this->service->getPixChargeStatus($txid);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('txid', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('pixCopiaECola', $result);
        $this->assertArrayHasKey('qrCode', $result);

        $this->assertEquals($txid, $result['txid']);
        $this->assertContains($result['status'], ['ATIVA', 'CONCLUIDA', 'REMOVIDA_PELO_USUARIO_RECEBEDOR']);
    }

    /** @test */
    public function it_can_list_pix_charges()
    {
        $result = $this->service->listPixCharges();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('cobrancas', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertArrayHasKey('message', $result);

        $this->assertIsArray($result['cobrancas']);
        $this->assertIsInt($result['total']);
        $this->assertGreaterThan(0, $result['total']);
    }

    /** @test */
    public function it_generates_valid_pix_copia_cola()
    {
        $data = [
            'valor' => 50.00,
            'nome_recebedor' => 'Teste',
            'solicitacao_pagador' => 'Teste PIX'
        ];

        $result = $this->service->createPixCharge($data);

        $this->assertArrayHasKey('pixCopiaECola', $result);
        $this->assertIsString($result['pixCopiaECola']);
        $this->assertStringStartsWith('000201', $result['pixCopiaECola']);
    }

    /** @test */
    public function it_generates_valid_qr_code()
    {
        $data = [
            'valor' => 75.00,
            'nome_recebedor' => 'Teste QR',
            'solicitacao_pagador' => 'Teste QR Code'
        ];

        $result = $this->service->createPixCharge($data);

        $this->assertArrayHasKey('qrCode', $result);
        $this->assertIsString($result['qrCode']);
        $this->assertStringStartsWith('data:image/png;base64,', $result['qrCode']);
    }

    /** @test */
    public function it_generates_unique_txids()
    {
        $data = [
            'valor' => 100.00,
            'nome_recebedor' => 'Teste',
            'nome_devedor' => 'Cliente',
            'cpf_devedor' => '12345678901'
        ];

        $result1 = $this->service->createPixCharge($data);
        $result2 = $this->service->createPixCharge($data);

        $this->assertNotEquals($result1['txid'], $result2['txid']);
    }

    /** @test */
    public function it_handles_missing_optional_fields()
    {
        $data = [
            'valor' => 25.00,
            'nome_recebedor' => 'Teste Mínimo'
        ];

        $result = $this->service->createPixCharge($data);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('txid', $result);
        $this->assertArrayHasKey('status', $result);
        $this->assertEquals('ATIVA', $result['status']);
    }
}
