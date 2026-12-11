<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 10, 900);
        $vat = round($subtotal * 0.15, 2);

        return [
            'merchant' => fake()->randomElement(['بنده', 'الدانوب', 'جرير', 'الدواء', 'كافيه بلاك', 'محطة ساسكو']),
            'vat_number' => '3'.fake()->numerify('#############').'3',
            'invoice_date' => fake()->dateTimeBetween('-2 months')->format('Y-m-d'),
            'subtotal' => $subtotal,
            'vat_amount' => $vat,
            'total' => round($subtotal + $vat, 2),
            'currency' => 'SAR',
            'category' => fake()->randomElement(Expense::CATEGORIES),
            'items' => [],
        ];
    }
}
