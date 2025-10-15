<?php

namespace Tests\Unit\Models;

use App\Models\Cobranca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CobrancaTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_cobranca()
    {
        $user = User::factory()->create();

        $cobranca = Cobranca::create([
            'user_id' => $user->id,
            'txid' => 'test-txid-123',
            'valor' => 100.50,
            'descricao' => 'Teste de cobrança',
            'status' => 'PENDENTE',
            'pix_copia_cola' => 'test-pix-code',
            'qr_code_text' => 'test-qr-code'
        ]);

        $this->assertInstanceOf(Cobranca::class, $cobranca);
        $this->assertEquals($user->id, $cobranca->user_id);
        $this->assertEquals('test-txid-123', $cobranca->txid);
        $this->assertEquals(100.50, $cobranca->valor);
        $this->assertEquals('Teste de cobrança', $cobranca->descricao);
        $this->assertEquals('PENDENTE', $cobranca->status);
    }

    /** @test */
    public function it_belongs_to_user()
    {
        $user = User::factory()->create();
        $cobranca = Cobranca::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $cobranca->user);
        $this->assertEquals($user->id, $cobranca->user->id);
    }

    /** @test */
    public function it_can_scope_pendentes()
    {
        $user = User::factory()->create();

        Cobranca::factory()->create(['user_id' => $user->id, 'status' => 'PENDENTE']);
        Cobranca::factory()->create(['user_id' => $user->id, 'status' => 'PAGA']);
        Cobranca::factory()->create(['user_id' => $user->id, 'status' => 'ATIVA']);

        $pendentes = Cobranca::pendentes()->get();

        $this->assertCount(1, $pendentes);
        $this->assertEquals('PENDENTE', $pendentes->first()->status);
    }

    /** @test */
    public function it_can_scope_pagas()
    {
        $user = User::factory()->create();

        Cobranca::factory()->create(['user_id' => $user->id, 'status' => 'PENDENTE']);
        Cobranca::factory()->create(['user_id' => $user->id, 'status' => 'PAGA']);
        Cobranca::factory()->create(['user_id' => $user->id, 'status' => 'CONCLUIDA']);

        $pagas = Cobranca::pagas()->get();

        $this->assertCount(2, $pagas);
        $this->assertTrue($pagas->every(fn($c) => in_array($c->status, ['PAGA', 'CONCLUIDA'])));
    }

    /** @test */
    public function it_can_scope_expiradas()
    {
        $user = User::factory()->create();

        Cobranca::factory()->create([
            'user_id' => $user->id,
            'status' => 'EXPIRADA',
            'expira_em' => now()->subHour()
        ]);

        Cobranca::factory()->create([
            'user_id' => $user->id,
            'status' => 'PENDENTE',
            'expira_em' => now()->addHour()
        ]);

        $expiradas = Cobranca::expiradas()->get();

        $this->assertCount(1, $expiradas);
        $this->assertEquals('EXPIRADA', $expiradas->first()->status);
    }

    /** @test */
    public function it_can_check_if_paga()
    {
        $cobrancaPaga = Cobranca::factory()->create(['status' => 'PAGA']);
        $cobrancaPendente = Cobranca::factory()->create(['status' => 'PENDENTE']);

        $this->assertTrue($cobrancaPaga->isPaga());
        $this->assertFalse($cobrancaPendente->isPaga());
    }

    /** @test */
    public function it_can_check_if_pendente()
    {
        $cobrancaPendente = Cobranca::factory()->create(['status' => 'PENDENTE']);
        $cobrancaPaga = Cobranca::factory()->create(['status' => 'PAGA']);

        $this->assertTrue($cobrancaPendente->isPendente());
        $this->assertFalse($cobrancaPaga->isPendente());
    }

    /** @test */
    public function it_can_check_if_expirada()
    {
        $cobrancaExpirada = Cobranca::factory()->create(['status' => 'EXPIRADA']);
        $cobrancaPendente = Cobranca::factory()->create(['status' => 'PENDENTE']);

        $this->assertTrue($cobrancaExpirada->isExpirada());
        $this->assertFalse($cobrancaPendente->isExpirada());
    }

    /** @test */
    public function it_can_check_if_expired_by_time()
    {
        $cobrancaExpirada = Cobranca::factory()->create([
            'expira_em' => now()->subHour()
        ]);

        $cobrancaValida = Cobranca::factory()->create([
            'expira_em' => now()->addHour()
        ]);

        $this->assertTrue($cobrancaExpirada->isExpiredByTime());
        $this->assertFalse($cobrancaValida->isExpiredByTime());
    }

    /** @test */
    public function it_formats_valor_correctly()
    {
        $cobranca = Cobranca::factory()->create(['valor' => 123.45]);

        $this->assertEquals('R$ 123,45', $cobranca->getValorFormatadoAttribute());
    }

    /** @test */
    public function it_casts_attributes_correctly()
    {
        $cobranca = Cobranca::factory()->create([
            'valor' => '100.50',
            'expira_em' => now()->toISOString()
        ]);

        $this->assertIsFloat($cobranca->valor);
        $this->assertInstanceOf(\Carbon\Carbon::class, $cobranca->expira_em);
    }

    /** @test */
    public function it_has_correct_fillable_attributes()
    {
        $fillable = [
            'user_id',
            'txid',
            'valor',
            'descricao',
            'status',
            'qr_code',
            'qr_code_text',
            'pix_copia_cola',
            'expira_em'
        ];

        $cobranca = new Cobranca();

        $this->assertEquals($fillable, $cobranca->getFillable());
    }
}
