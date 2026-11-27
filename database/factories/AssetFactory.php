<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Asset>
 */
class AssetFactory extends Factory
{
    protected $model = Asset::class;

    protected static array $brands = ['Carrier', 'Trane', 'Daikin', 'Samsung', 'LG', 'Bosch', 'Siemens', 'ABB', 'Schneider'];

    protected static array $equipments = [
        'Ar Condicionado Split',
        'Chiller Industrial',
        'Gerador a Diesel',
        'Quadro de Distribuição',
        'Compressor de Ar',
        'Bomba Hidráulica',
        'Sistema de CFTV',
        'Painel Solar',
        'No-Break UPS',
        'Elevador de Carga',
    ];

    public function definition(): array
    {
        return [
            'customer_id'  => Customer::factory(),
            'name'         => $this->faker->randomElement(self::$equipments),
            'serial'       => strtoupper($this->faker->bothify('??###??###')),
            'model'        => $this->faker->bothify('MOD-####'),
            'brand'        => $this->faker->randomElement(self::$brands),
            'installed_at' => $this->faker->dateTimeBetween('-5 years', '-3 months')->format('Y-m-d'),
            'notes'        => $this->faker->optional()->sentence(),
        ];
    }
}
