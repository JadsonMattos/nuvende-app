<?php

namespace Tests\Integration;

use App\Services\NuvendeApiService;
use App\Services\CobrancaPixService;
use App\Services\ConsultaCobrancaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NuvendeApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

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
        ]);
    }

    /** @test */
    public function it_can_authenticate_and_create_pix_charge()
    {
        // Mock completo do fluxo de autenticação e criação
        Http::fake([
            'api-h.nuvende.com.br/api/v2/auth/login' => Http::response([
                'access_token' => 'test-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600
            ], 200),

            'api-h.nuvende.com.br/api/v2/cobranca/cob/*' => Http::response([
                'txid' => 'test-txid-123',
                'status' => 'ATIVA',
                'pixCopiaECola' => '00020126580014br.gov.bcb.pix...',
                'qrCode' => 'data:image/png;base64,iVBORw0KGgo...',
                'valor' => ['original' => '100.00'],
                'calendario' => [
                    'criacao' => now()->toISOString(),
                    'expiracao' => 3600
                ],
                'devedor' => [
                    'nome' => 'Cliente Teste',
                    'cpf' => '12345678901'
                ]
            ], 200)
        ]);

        $nuvendeService = new NuvendeApiService();
        $cobrancaPixService = new CobrancaPixService();

        // Testar autenticação
        $token = $nuvendeService->authenticate();
        $this->assertEquals('test-access-token', $token);

        // Configurar token no serviço de cobrança
        $cobrancaPixService->setAccessToken($token);

        // Testar criação de cobrança
        $dadosCobranca = [
            'chave' => 'test-pix-key',
            'nomeRecebedor' => 'Teste Recebedor',
            'valor' => 100.00,
            'modalidadeAlteracao' => 0,
            'solicitacaoPagador' => 'Teste de integração',
            'expiracao' => 3600,
            'devedor' => [
                'nome' => 'Cliente Teste',
                'cpf' => '12345678901'
            ]
        ];

        $resultado = $cobrancaPixService->criarCobranca($dadosCobranca);

        $this->assertArrayHasKey('txid', $resultado);
        $this->assertArrayHasKey('status', $resultado);
        $this->assertArrayHasKey('qrCode', $resultado);
        $this->assertEquals('ATIVA', $resultado['status']);
    }

    /** @test */
    public function it_can_authenticate_and_consult_charge_status()
    {
        // Mock do fluxo de autenticação e consulta
        Http::fake([
            'api-h.nuvende.com.br/api/v2/auth/login' => Http::response([
                'access_token' => 'test-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600
            ], 200),

            'api-h.nuvende.com.br/api/v2/cobranca/cob/test-txid' => Http::response([
                'txid' => 'test-txid',
                'status' => 'ATIVA',
                'valor' => ['original' => '100.00'],
                'calendario' => [
                    'criacao' => now()->toISOString(),
                    'expiracao' => 3600
                ],
                'devedor' => [
                    'nome' => 'Cliente Teste',
                    'cpf' => '12345678901'
                ]
            ], 200)
        ]);

        $nuvendeService = new NuvendeApiService();
        $consultaService = new ConsultaCobrancaService();

        // Testar autenticação
        $token = $nuvendeService->authenticate();
        $this->assertEquals('test-access-token', $token);

        // Configurar token no serviço de consulta
        $consultaService->setAccessToken($token);

        // Testar consulta de status
        $resultado = $consultaService->consultarCobranca('test-txid');

        $this->assertArrayHasKey('txid', $resultado);
        $this->assertArrayHasKey('status', $resultado);
        $this->assertArrayHasKey('valor', $resultado);
        $this->assertEquals('ATIVA', $resultado['status']);
    }

    /** @test */
    public function it_handles_api_errors_gracefully()
    {
        // Mock de erro na API
        Http::fake([
            'api-h.nuvende.com.br/api/v2/auth/login' => Http::response([
                'error' => 'invalid_client'
            ], 401)
        ]);

        $nuvendeService = new NuvendeApiService();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Falha na autenticação com a API Nuvende');

        $nuvendeService->authenticate();
    }

    /** @test */
    public function it_validates_cobranca_data_correctly()
    {
        $cobrancaPixService = new CobrancaPixService();

        // Dados válidos
        $dadosValidos = [
            'chave' => '550e8400-e29b-41d4-a716-446655440000',
            'nomeRecebedor' => 'Teste Recebedor',
            'valor' => 100.00,
            'devedor' => [
                'nome' => 'Cliente Teste',
                'cpf' => '12345678901'
            ]
        ];

        $validacao = $cobrancaPixService->validarDadosCobranca($dadosValidos);
        $this->assertTrue($validacao['valido']);
        $this->assertEmpty($validacao['erros']);

        // Dados inválidos
        $dadosInvalidos = [
            'chave' => 'chave-invalida',
            'nomeRecebedor' => '',
            'valor' => -10,
            'devedor' => [
                'nome' => '',
                'cpf' => '123'
            ]
        ];

        $validacao = $cobrancaPixService->validarDadosCobranca($dadosInvalidos);
        $this->assertFalse($validacao['valido']);
        $this->assertNotEmpty($validacao['erros']);
    }

    /** @test */
    public function it_can_handle_token_expiration()
    {
        // Mock de token expirado seguido de renovação
        Http::fake([
            'api-h.nuvende.com.br/api/v2/auth/login' => Http::sequence()
                ->push([
                    'access_token' => 'first-token',
                    'token_type' => 'Bearer',
                    'expires_in' => 3600
                ], 200)
                ->push([
                    'access_token' => 'new-token',
                    'token_type' => 'Bearer',
                    'expires_in' => 3600
                ], 200),

            'api-h.nuvende.com.br/api/v2/cobranca/cob/*' => Http::sequence()
                ->push(['error' => 'Token expired'], 401)
                ->push([
                    'txid' => 'test-txid',
                    'status' => 'ATIVA',
                    'valor' => ['original' => '100.00']
                ], 200)
        ]);

        $nuvendeService = new NuvendeApiService();

        // Primeira autenticação
        $token1 = $nuvendeService->authenticate();
        $this->assertEquals('first-token', $token1);

        // Simular expiração e nova autenticação
        $token2 = $nuvendeService->authenticate();
        $this->assertEquals('new-token', $token2);
    }
}
