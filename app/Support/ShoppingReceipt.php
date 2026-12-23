<?php

namespace App\Support;

use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\User;

/**
 * The ingredients of a recipe as a shopping receipt, with what the viewer already has ticked off.
 */
class ShoppingReceipt
{
    /** @var list<array{name: string, amount: string, price: int, have: bool}> */
    public readonly array $items;

    /** Sum of everything on the receipt, never lower than the cost shown on the recipe cards. */
    public readonly int $total;

    /** The part of the AI's total that is not in any ingredient price. */
    public readonly int $other;

    public function __construct(Recipe $recipe, ?User $viewer)
    {
        $available = $viewer ? $this->availableTo($viewer, $recipe) : [];

        $this->items = collect($recipe->ingredients)->map(function ($item) use ($available) {
            $name = trim(is_array($item) ? (string) ($item['name'] ?? 'Bahan') : (string) $item);

            return [
                'name' => $name,
                'amount' => is_array($item) ? trim((string) ($item['amount'] ?? '')) : '',
                'price' => is_array($item) ? max(0, (int) ($item['estimated_price'] ?? 0)) : 0,
                'have' => IngredientMatcher::has($name, $available),
            ];
        })->values()->all();

        $prices = array_sum(array_column($this->items, 'price'));
        $this->total = max((int) $recipe->estimated_cost, $prices);
        $this->other = $prices > 0 ? $this->total - $prices : 0;
    }

    /** Prices per ingredient are missing in some old recipes; then only the total can be shown. */
    public function hasPrices(): bool
    {
        return array_sum(array_column($this->items, 'price')) > 0;
    }

    /** How many ingredients still have to be bought. */
    public function toBuyCount(): int
    {
        return count(array_filter($this->items, fn (array $item) => ! $item['have']));
    }

    /** What the missing ingredients cost. */
    public function toBuyCost(): int
    {
        $missing = array_filter($this->items, fn (array $item) => ! $item['have']);

        return $missing ? array_sum(array_column($missing, 'price')) + $this->other : 0;
    }

    /**
     * What the viewer has at home: stock that is not past its date, plus what they typed to make this recipe.
     * What somebody else typed never counts.
     *
     * @return list<string>
     */
    private function availableTo(User $viewer, Recipe $recipe): array
    {
        $stock = $viewer->pantryItems()->get()
            ->reject(fn (PantryItem $item) => $item->days_left !== null && $item->days_left < 0)
            ->pluck('name');

        $typed = $recipe->user_id === $viewer->id && ! $recipe->saved_from_id
            ? explode(',', (string) ($recipe->source_input['ingredients'] ?? ''))
            : [];

        return $stock->concat($typed)->filter(fn (string $name) => trim($name) !== '')->values()->all();
    }
}
