<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Job;
use App\Models\Technician;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Job>
 */
class JobFactory extends Factory
{
    protected $model = Job::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement([
            'aberta', 'aberta',
            'agendada', 'agendada',
            'em_execucao',
            'concluida', 'concluida', 'concluida',
            'cancelada',
        ]);

        $scheduledAt = $this->faker->dateTimeBetween('-3 months', '+2 months');
        $completedAt = $status === 'concluida'
            ? (clone $scheduledAt)->modify('+' . $this->faker->numberBetween(2, 120) . ' hours')
            : null;

        return [
            'number'       => 'OS-' . strtoupper(Str::random(6)),
            'customer_id'  => Customer::factory(),
            'technician_id' => $this->faker->optional(0.8)->passthrough(null),
            'asset_id'     => null,
            'tipo'         => $this->faker->randomElement(['instalacao', 'manutencao', 'reparo', 'inspecao', 'emergencia']),
            'prioridade'   => $this->faker->randomElement(['baixa', 'media', 'media', 'alta']),
            'status'       => $status,
            'description'  => $this->faker->sentence(12),
            'notes'        => $this->faker->optional()->sentence(),
            'valor'        => 0,
            'scheduled_at' => $scheduledAt,
            'completed_at' => $completedAt,
        ];
    }
}
