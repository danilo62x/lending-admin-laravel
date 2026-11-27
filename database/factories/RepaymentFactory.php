<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\Repayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Repayment>
 */
class RepaymentFactory extends Factory
{
    protected $model = Repayment::class;

    public function definition(): array
    {
        $paid   = $this->faker->boolean(60);
        $dueAt  = $this->faker->dateTimeBetween('-12 months', '+6 months');

        return [
            'loan_id'            => Loan::factory(),
            'installment_number' => $this->faker->numberBetween(1, 24),
            'due_at'             => $dueAt,
            'amount'             => $this->faker->randomFloat(2, 150, 2500),
            'paid'               => $paid,
            'paid_at'            => $paid ? $this->faker->dateTimeBetween($dueAt, 'now') : null,
        ];
    }
}
