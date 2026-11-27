<?php

namespace Database\Factories;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Loan>
 */
class LoanFactory extends Factory
{
    protected $model = Loan::class;

    public function definition(): array
    {
        $status = $this->faker->randomElement([
            'analise', 'aprovado', 'ativo', 'ativo', 'ativo', 'quitado', 'inadimplente',
        ]);

        $disbursedAt = in_array($status, ['ativo', 'quitado', 'inadimplente'])
            ? $this->faker->dateTimeBetween('-18 months', '-1 month')
            : null;

        return [
            'number'          => 'EMP-' . strtoupper(Str::random(8)),
            'borrower_id'     => Borrower::factory(),
            'loan_product_id' => LoanProduct::factory(),
            'principal'       => $this->faker->randomElement([2000, 3500, 5000, 8000, 12000, 20000, 30000]),
            'interest_rate'   => $this->faker->randomFloat(2, 1.0, 4.5),
            'installments'    => $this->faker->randomElement([6, 12, 18, 24, 36, 48]),
            'status'          => $status,
            'disbursed_at'    => $disbursedAt,
            'notes'           => $this->faker->optional()->sentence(),
        ];
    }
}
