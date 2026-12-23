<?php

namespace App\Support;

use App\Models\MealPlan;
use App\Models\User;

/**
 * A weekly menu as it stands on the shelves of "Menu mingguan": the dishes, what is at home for them, and the shopping list.
 */
class WeekMenu
{
    /** @var list<array{day: string, menu: string, description: string, cost: int, dish: array{vessel: string, foods: list<string>}, ingredients: list<array{name: string, art: string, have: bool}>}> */
    public readonly array $days;

    /** @var list<array{name: string, amount: string, price: int, art: string, have: bool, bought: bool, stored: bool}> */
    public readonly array $shopping;

    public function __construct(public readonly MealPlan $plan, User $viewer)
    {
        $stock = ShoppingReceipt::usableStock($viewer);

        $this->days = array_map(function (array $day) use ($stock) {
            $names = array_values(array_filter(array_map('trim', $day['main_ingredients'] ?? [])));

            return [
                'day' => $day['day'],
                'menu' => $day['menu'],
                'description' => $day['description'] ?? '',
                'cost' => (int) ($day['estimated_cost'] ?? 0),
                'dish' => FoodArt::dish($day['menu'], FoodArt::items($names)),
                'ingredients' => array_map(fn (string $name) => ['name' => $name, 'art' => FoodArt::for($name), 'have' => IngredientMatcher::has($name, $stock)], $names),
            ];
        }, array_values($plan->days));

        $this->shopping = array_map(fn (array $item) => [
            'name' => $item['name'],
            'amount' => $item['amount'] ?? '',
            'price' => (int) ($item['estimated_price'] ?? 0),
            'art' => FoodArt::for($item['name']),
            'have' => empty($item['stored']) && IngredientMatcher::has($item['name'], $stock),
            'bought' => !empty($item['bought']),
            'stored' => !empty($item['stored']),
        ], array_values($plan->shopping_list));
    }

    /** Position of today in this menu, or null when the menu is from another week. */
    public function today(): ?int
    {
        if ($this->plan->created_at->lt(today()->subDays(6))) {
            return null;
        }

        $index = array_search(mb_strtolower(today()->translatedFormat('l')), array_map(fn (array $day) => mb_strtolower($day['day']), $this->days), true);

        return $index === false ? null : $index;
    }

    /** "Belanja Rp 128.000, masih sisa Rp 22.000 dari anggaran Rp 150.000." */
    public function summary(): string
    {
        $cost = $this->plan->estimated_cost;
        $budget = $this->plan->budget;
        $rupiah = fn (int $amount) => str_replace(' ', "\u{a0}", MealPlan::rupiah($amount)); // never split at the end of a line

        return 'Belanja ' . $rupiah($cost) . match (true) {
            $cost < $budget => ', masih sisa ' . $rupiah($budget - $cost) . ' dari anggaran ' . $rupiah($budget) . '.',
            $cost > $budget => ', lebih ' . $rupiah($cost - $budget) . ' dari anggaran ' . $rupiah($budget) . '.',
            default => ', pas dengan anggarannya.',
        };
    }
}
