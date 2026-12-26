<?php

namespace App\Support;

use App\Models\PantryItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The fridge shelf on the dashboard: at most SIZE ingredients, however much the user has in stock.
 * What has to be cooked first comes first; items past their date come last and are never picked automatically.
 */
class PantryShelf
{
    public const SIZE = 8;

    /** Fills the empty places, so new users can start without recording their stock first. */
    private const COMMON = ['Telur', 'Tahu', 'Tempe', 'Ayam', 'Kangkung', 'Bawang', 'Wortel', 'Nasi'];

    /** @var Collection<int, PantryItem> the whole stock in shelf order, one entry per name */
    public readonly Collection $stock;

    public function __construct(User $user)
    {
        $this->stock = $user->pantryItems()->get()
            ->sortBy(fn (PantryItem $item) => match (true) {
                $item->days_left === null => [1, 0],
                $item->days_left < 0 => [2, -$item->days_left],
                default => [0, $item->days_left],
            })
            ->unique('name_key')
            ->values();
    }

    /**
     * What stands on the shelf. What is not in the pantry (owned = false) only fills the empty places, as a suggestion to buy;
     * for users who have not recorded anything yet it is simply what they may have at home.
     *
     * @return Collection<int, array{name: string, art: string, note: ?string, soon: bool, owned: bool}>
     */
    public function items(): Collection
    {
        $items = $this->stock->take(self::SIZE)->map(fn (PantryItem $item) => [
            'name' => $item->name,
            'art' => FoodArt::for($item->name),
            'note' => $item->expiry_short,
            'soon' => $item->isSoon() || $item->isExpired(),
            'owned' => true,
        ]);

        $bare = $this->stock->every(fn (PantryItem $item) => $item->isExpired()); // as ShoppingReceipt sees it: nothing recorded
        $common = collect(self::COMMON)
            ->reject(fn (string $name) => $this->stock->contains(fn (PantryItem $item) => Str::contains($item->name, $name, true)))
            ->map(fn (string $name) => [
                'name' => $name,
                'art' => FoodArt::for($name),
                'note' => $bare ? null : 'belum punya',
                'soon' => false,
                'owned' => $bare,
            ]);

        return $items->concat($common)->take(self::SIZE)->values();
    }

    /** How many ingredients are in stock but not on the shelf. */
    public function hiddenCount(): int
    {
        return max(0, $this->stock->count() - self::SIZE);
    }

    /**
     * Names worth cooking first: close to their date, but not past it.
     *
     * @return list<string>
     */
    public function soonNames(): array
    {
        return $this->stock->filter->isSoon()->pluck('name')->values()->all();
    }

    /**
     * The stock as suggestions for the ingredient field.
     *
     * @return list<array{name: string, note: string, soon: bool}>
     */
    public function suggestions(): array
    {
        return $this->stock->map(fn (PantryItem $item) => [
            'name' => $item->name,
            'note' => $item->expiry_short,
            'soon' => $item->isSoon() || $item->isExpired(),
        ])->all();
    }

    /** One or two sentences about what to cook first. */
    public function summary(): string
    {
        if ($this->stock->isEmpty()) {
            return 'Stokmu masih kosong, jadi ketuk saja bahan yang ada di dapur.';
        }

        [$today, $later] = $this->stock->filter->isSoon()->partition(fn (PantryItem $item) => $item->days_left <= 1);
        $expired = $this->stock->filter->isExpired();

        $summary = match (true) {
            $today->isNotEmpty() && $later->isNotEmpty() => Str::ucfirst($this->names($today)) . ' harus dimasak hari ini, ' . $this->names($later) . ' menyusul.',
            $today->isNotEmpty() => Str::ucfirst($this->names($today)) . ' harus dimasak hari ini.',
            $later->isNotEmpty() => Str::ucfirst($this->names($later)) . ' sebaiknya dimasak dalam ' . PantryItem::SOON_DAYS . ' hari ini.',
            default => 'Belum ada bahan yang mendesak, jadi ketuk yang mau kamu pakai.',
        };

        return $expired->isEmpty()
            ? $summary
            : $summary . ' ' . Str::ucfirst($this->names($expired)) . ' sudah lewat tanggal, cek dulu sebelum dipakai.';
    }

    private function names(Collection $items): string
    {
        return self::phrase($items->pluck('name'));
    }

    /**
     * "sawi, tahu, dan ayam", or "sawi, tahu, dan 3 bahan lain" when there are more than $most.
     *
     * @param  Collection<int, string>  $names
     */
    public static function phrase(Collection $names, int $most = 3): string
    {
        $names = $names->map(fn (string $name) => Str::limit(
            preg_match('/^\p{Lu}{2}/u', $name) ? $name : Str::lcfirst($name), // keep "ABC" as it is
            24
        ))->values();

        if ($names->count() > $most) {
            $names = $names->take($most - 1)->push(($names->count() - $most + 1) . ' bahan lain');
        }

        return $names->count() === 2 ? $names->join(' dan ') : $names->join(', ', ', dan ');
    }
}
