<?php

namespace Database\Factories;

use App\Models\Cobranca;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Cobranca>
 */
class CobrancaFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Cobranca::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statuses = ['PENDENTE', 'PAGA', 'EXPIRADA', 'CANCELADA', 'ATIVA', 'CONCLUIDA'];
        $status = fake()->randomElement($statuses);

        return [
            'user_id' => User::factory(),
            'txid' => 'TX' . fake()->unique()->regexify('[A-Z0-9]{16}'),
            'valor' => fake()->randomFloat(2, 1, 1000),
            'descricao' => fake()->sentence(6),
            'status' => $status,
            'qr_code' => fake()->optional()->imageUrl(200, 200, 'business'),
            'qr_code_text' => fake()->optional()->regexify('[A-Za-z0-9+/=]{100}'),
            'pix_copia_cola' => fake()->optional()->regexify('000201[0-9A-Za-z]{100,}'),
            'expira_em' => fake()->optional()->dateTimeBetween('now', '+1 day'),
        ];
    }

    /**
     * Indicate that the cobranca is pending.
     */
    public function pendente(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'PENDENTE',
        ]);
    }

    /**
     * Indicate that the cobranca is paid.
     */
    public function paga(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'PAGA',
        ]);
    }

    /**
     * Indicate that the cobranca is expired.
     */
    public function expirada(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'EXPIRADA',
            'expira_em' => fake()->dateTimeBetween('-1 day', 'now'),
        ]);
    }

    /**
     * Indicate that the cobranca is active.
     */
    public function ativa(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'ATIVA',
            'expira_em' => fake()->dateTimeBetween('now', '+1 day'),
        ]);
    }

    /**
     * Indicate that the cobranca has QR code.
     */
    public function withQrCode(): static
    {
        return $this->state(fn (array $attributes) => [
            'qr_code_text' => fake()->regexify('[A-Za-z0-9+/=]{100}'),
            'pix_copia_cola' => fake()->regexify('000201[0-9A-Za-z]{100,}'),
        ]);
    }
}
