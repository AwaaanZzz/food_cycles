<?php

namespace App\Support;

use App\Models\PantryItem;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The page "Stok dapur": everything in the kitchen, on one rack per urgency.
 */
class PantryRacks
{
    /** @var Collection<int, PantryItem> the whole stock, soonest date first */
    public readonly Collection $items;

    public function __construct(private readonly User $user)
    {
        $this->items = $user->pantryItems()->get();
    }

    /**
     * Racks that hold something, most urgent first.
     *
     * @return Collection<string, array{title: string, note: ?string, items: Collection<int, PantryItem>}>
     */
    public function racks(): Collection
    {
        $items = $this->items->groupBy(fn (PantryItem $item) => match (true) {
            $item->days_left === null => 'undated',
            $item->isExpired() => 'expired',
            $item->isSoon() => 'soon',
            default => 'safe',
        });

        return collect([
            'soon' => ['Masak dulu', 'habis masanya dalam ' . PantryItem::SOON_DAYS . ' hari'],
            'safe' => ['Masih aman', null],
            'undated' => ['Belum ada tanggal', 'ketuk “Beri tanggal” supaya bisa diingatkan'],
            'expired' => ['Lewat tanggal', 'cek dulu sebelum dipakai'],
        ])
            ->filter(fn (array $rack, string $key) => $items->has($key))
            ->map(fn (array $rack, string $key) => ['title' => $rack[0], 'note' => $rack[1], 'items' => $items[$key]]);
    }

    /**
     * What is in the pot when the page opens: only what has to be cooked soon, never something past its date.
     *
     * @return list<int>
     */
    public function pickedIds(): array
    {
        return $this->items->filter->isSoon()->pluck('id')->values()->all();
    }

    public function summary(): string
    {
        if ($this->items->isEmpty()) {
            return 'Kulkasmu masih kosong. Taruh bahan pertamamu di rak, lalu kamu diingatkan sebelum masanya habis.';
        }

        $undated = $this->items->whereNull('expires_at')->count();

        return (new PantryShelf($this->user))->summary() . ($undated ? " {$undated} bahan belum punya tanggal." : '');
    }

    /** The first ingredient that is recorded more than once, with how often. */
    public function double(): ?array
    {
        $twins = $this->items->reject->isExpired()->groupBy('name_key')->first(fn (Collection $items) => $items->count() > 1);

        return $twins ? ['name' => $twins->first()->name, 'times' => $twins->count()] : null;
    }
}
