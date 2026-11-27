<?php

namespace Database\Factories;

use App\Models\Technician;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Technician>
 */
class TechnicianFactory extends Factory
{
    protected $model = Technician::class;

    protected static array $specialties = [
        'Elétrica Predial',
        'Refrigeração e Climatização',
        'Hidráulica',
        'Redes e Telecom',
        'Automação Industrial',
        'Energia Solar',
        'Alarmes e CFTV',
        'Elevadores',
    ];

    public function definition(): array
    {
        $name = $this->faker->name('male');

        return [
            'name'      => $name,
            'email'     => $this->faker->unique()->safeEmail(),
            'phone'     => $this->faker->phoneNumber(),
            'specialty' => $this->faker->randomElement(self::$specialties),
            'avatar'    => 'https://ui-avatars.com/api/?background=0f766e&color=fff&name=' . urlencode($name),
            'status'    => $this->faker->randomElement(['disponivel', 'disponivel', 'em_campo', 'em_campo', 'folga']),
            'notes'     => $this->faker->optional()->sentence(),
        ];
    }
}
