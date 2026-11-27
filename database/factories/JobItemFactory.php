<?php

namespace Database\Factories;

use App\Models\Job;
use App\Models\JobItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\JobItem>
 */
class JobItemFactory extends Factory
{
    protected $model = JobItem::class;

    protected static array $parts = [
        'Mão de obra técnica',
        'Filtro de ar HEPA',
        'Gás refrigerante R410A (kg)',
        'Cabo elétrico THHN 6mm (m)',
        'Disjuntor 20A',
        'Fusível 10A',
        'Rolamento 6205',
        'Correia trapezoidal A-50',
        'Válvula solenoide 3/4"',
        'Sensor de temperatura NTC',
        'Transformador 220/24V',
        'Placa eletrônica inverter',
        'Fluido lubrificante (L)',
        'Condensador eletrolítico 470uF',
        'Relé de controle 24V',
    ];

    public function definition(): array
    {
        return [
            'job_id'      => Job::factory(),
            'description' => $this->faker->randomElement(self::$parts),
            'quantity'    => $this->faker->randomElement([1, 1, 2, 3, 0.5]),
            'unit_price'  => $this->faker->randomFloat(2, 25, 450),
        ];
    }
}
