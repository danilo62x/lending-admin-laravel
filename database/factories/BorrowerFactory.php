<?php

namespace Database\Factories;

use App\Models\Borrower;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Borrower>
 */
class BorrowerFactory extends Factory
{
    protected $model = Borrower::class;

    public function definition(): array
    {
        $name = $this->faker->name();

        $digits = fn (int $n): string => implode('', array_map(fn () => (string) rand(0, 9), range(1, $n)));

        $cpf = $digits(3) . '.' . $digits(3) . '.' . $digits(3) . '-' . $digits(2);

        $states = ['SP', 'RJ', 'MG', 'RS', 'PR', 'SC', 'BA', 'GO', 'DF', 'PE'];

        return [
            'name'         => $name,
            'cpf'          => $cpf,
            'email'        => $this->faker->unique()->safeEmail(),
            'phone'        => $this->faker->phoneNumber(),
            'avatar'       => 'https://ui-avatars.com/api/?background=0ea5e9&color=fff&name=' . urlencode($name),
            'city'         => $this->faker->city(),
            'state'        => $this->faker->randomElement($states),
            'credit_score' => $this->faker->numberBetween(300, 1000),
            'status'       => $this->faker->randomElement(['active', 'active', 'active', 'inactive']),
            'notes'        => $this->faker->optional()->sentence(),
        ];
    }
}
