<?php

namespace App\Support;

use App\Models\PantryItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The kitchen on the page "Stok dapur": which ingredient is in the fridge and which in the cupboard, and in what order.
 */
class PantryRacks
{
    /** Drawings of food that keeps outside the fridge. */
    private const DRY = ['kantong', 'botol', 'bawang', 'kentang'];

    /** Names that say more about the place than their drawing does. */
    private const IN_CUPBOARD = 'bubuk|kental manis|uht|kaleng|kalengan|sarden|nori|rumput laut|roti|biskuit|sereal|cokelat|coklat|meses|selai|kurma|jahe|kunyit|lengkuas|pisang';
    private const IN_FRIDGE = 'susu|yogurt|kupas|cincang|rebus';

    /** Suggestions for the empty places, so an empty kitchen shows what can go where. */
    private const COMMON_DRY = ['Beras', 'Kecap', 'Bawang', 'Kentang', 'Garam'];

    /** @var Collection<int, PantryItem> the whole stock: what has to be cooked first, then by date, then without a date, expired last */
    public readonly Collection $items;

    public function __construct(private readonly User $user)
    {
        [$expired, $good] = $user->pantryItems()->get()->partition->isExpired();
        $this->items = $good->concat($expired)->values();
    }

    /**
     * Shelves of the fridge that hold something.
     *
     * @return Collection<int, array{title: ?string, items: Collection<int, PantryItem>}>
     */
    public function fridge(): Collection
    {
        $items = $this->items->reject(fn (PantryItem $item) => self::isDry($item->name))
            ->groupBy(fn (PantryItem $item) => $item->isExpired() ? 'expired' : ($item->isSoon() ? 'soon' : 'rest'));

        return collect(['soon' => 'Masak dulu', 'rest' => null, 'expired' => 'Lewat tanggal'])
            ->filter(fn (?string $title, string $key) => $items->has($key))
            ->map(fn (?string $title, string $key) => ['title' => $title, 'items' => $items[$key]])
            ->values();
    }

    /** @return Collection<int, PantryItem> */
    public function cupboard(): Collection
    {
        return $this->items->filter(fn (PantryItem $item) => self::isDry($item->name))->values();
    }

    /**
     * What could stand in the rest of the first row of the cupboard.
     *
     * @return Collection<int, string>
     */
    public function missingFromCupboard(): Collection
    {
        return collect(self::COMMON_DRY)
            ->reject(fn (string $name) => $this->items->contains(fn (PantryItem $item) => Str::contains($item->name, $name, true)))
            ->take(max(0, count(self::COMMON_DRY) - $this->cupboard()->count()))
            ->values();
    }

    /** Rice, spices and onions belong in the cupboard; what we do not recognise goes in the fridge. */
    public static function isDry(string $name): bool
    {
        $has = fn (string $words) => preg_match('/\b(?:' . $words . ')\b/u', Str::lower($name)) === 1;

        return $has(self::IN_CUPBOARD) || (!$has(self::IN_FRIDGE) && in_array(FoodArt::for($name), self::DRY, true));
    }

    /** @return Collection<int, PantryItem> close to their date, but not past it */
    public function soon(): Collection
    {
        return $this->items->filter->isSoon()->values();
    }

    public function summary(): string
    {
        return $this->items->isEmpty() ? 'Kulkas dan lemarimu masih kosong.' : (new PantryShelf($this->user))->summary();
    }

    /** The first ingredient that is recorded more than once, with how often. */
    public function double(): ?array
    {
        $twins = $this->items->reject->isExpired()->groupBy('name_key')->first(fn (Collection $items) => $items->count() > 1);

        return $twins ? ['name' => $twins->first()->name, 'times' => $twins->count()] : null;
    }
}
