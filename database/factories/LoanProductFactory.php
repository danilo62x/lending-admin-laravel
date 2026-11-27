<?php

namespace Database\Factories;

use App\Models\LoanProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LoanProduct>
 */
class LoanProductFactory extends Factory
{
    protected $model = LoanProduct::class;

    protected static array $products = [
        ['name' => 'Crédito Pessoal Rápido',    'type' => 'pessoal',    'rate' => 3.99, 'term' => 24,  'min' => 500,   'max' => 15000],
        ['name' => 'Empréstimo Consignado',      'type' => 'consignado', 'rate' => 1.79, 'term' => 48,  'min' => 1000,  'max' => 50000],
        ['name' => 'Capital de Giro PME',        'type' => 'empresarial','rate' => 2.49, 'term' => 36,  'min' => 5000,  'max' => 200000],
        ['name' => 'Crédito com Garantia',       'type' => 'garantia',   'rate' => 1.29, 'term' => 60,  'min' => 10000, 'max' => 500000],
        ['name' => 'Microcrédito Empreendedor',  'type' => 'pessoal',    'rate' => 4.50, 'term' => 12,  'min' => 300,   'max' => 5000],
        ['name' => 'Refinanciamento Imobiliário','type' => 'imobiliario', 'rate' => 0.89, 'term' => 120, 'min' => 50000, 'max' => 1000000],
    ];

    protected static int $index = 0;

    public function definition(): array
    {
        $p = self::$products[self::$index % count(self::$products)];
        self::$index++;

        return [
            'name'          => $p['name'],
            'description'   => $this->faker->sentence(12),
            'interest_rate' => $p['rate'],
            'term_months'   => $p['term'],
            'min_amount'    => $p['min'],
            'max_amount'    => $p['max'],
            'type'          => $p['type'],
            'status'        => 'active',
        ];
    }
}
