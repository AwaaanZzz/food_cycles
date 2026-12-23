<?php

namespace App\Support;

use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Collection;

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

    /** Do the ticks come from the pantry? Otherwise from what the viewer typed for this recipe. */
    public readonly bool $fromStock;

    /** @param  list<string>|null  $stock  the viewer's usable stock, when it is already loaded (see usableStock) */
    public function __construct(Recipe $recipe, ?User $viewer, ?array $stock = null)
    {
        // Whoever keeps a pantry has what is in it. For the others, what they cook with is what they have.
        $stock = $viewer ? $stock ?? self::usableStock($viewer) : [];
        $this->fromStock = $stock !== [];
        $available = $stock ?: ($viewer ? $this->typedBy($viewer, $recipe) : []);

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

    public function haveCount(): int
    {
        return count($this->items) - $this->toBuyCount();
    }

    /** How many ingredients still have to be bought. */
    public function toBuyCount(): int
    {
        return count(array_filter($this->items, fn (array $item) => ! $item['have']));
    }

    /** Can it be cooked without shopping? */
    public function isComplete(): bool
    {
        return $this->items !== [] && $this->toBuyCount() === 0;
    }

    /** What the missing ingredients cost. */
    public function toBuyCost(): int
    {
        $missing = array_filter($this->items, fn (array $item) => ! $item['have']);

        return $missing ? array_sum(array_column($missing, 'price')) + $this->other : 0;
    }

    /**
     * What the viewer has at home that is not past its date.
     *
     * @return list<string>
     */
    public static function usableStock(User $viewer): array
    {
        return self::filled($viewer->pantryItems()->get()
            ->reject(fn (PantryItem $item) => $item->days_left !== null && $item->days_left < 0)
            ->pluck('name'));
    }

    /**
     * What the viewer typed to make this recipe, on the day itself: later it has been cooked, and only the stock counts.
     * What somebody else typed never counts.
     *
     * @return list<string>
     */
    private function typedBy(User $viewer, Recipe $recipe): array
    {
        return $recipe->user_id === $viewer->id && ! $recipe->saved_from_id && $recipe->created_at?->isToday()
            ? self::filled(collect(explode(',', (string) ($recipe->source_input['ingredients'] ?? ''))))
            : [];
    }

    /** @return list<string> */
    private static function filled(Collection $names): array
    {
        return $names->filter(fn (string $name) => trim($name) !== '')->values()->all();
    }
}
