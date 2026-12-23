<?php

namespace App\Support;

use App\Models\PantryItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The same ingredient recorded more than once, made into one item.
 * Items past their date are left alone: what is in them may not be good any more.
 */
class PantryMerge
{
    /** Length of the quantity column. */
    private const QUANTITY_LENGTH = 50;

    /** @return Collection<int, PantryItem> what is in stock under this name and not past its date */
    public static function twins(User $user, string $name): Collection
    {
        return $user->pantryItems()->get()
            ->filter(fn (PantryItem $item) => $item->name_key === PantryItem::nameKey($name) && !$item->isExpired())
            ->values();
    }

    /**
     * Quantity and date of the items together. The nearest date wins, so nobody is reminded too late.
     *
     * @param  Collection<int, PantryItem>  $items
     * @return array{quantity: ?string, expires_at: ?CarbonInterface}
     */
    public static function total(Collection $items): array
    {
        return [
            'quantity' => $items->pluck('quantity')->reduce(self::add(...)),
            'expires_at' => $items->pluck('expires_at')->filter()->min(),
        ];
    }

    /** "2 butir" and "3 butir" are "5 butir"; quantities in other units stand next to each other: "1 kg + 2 potong". */
    public static function add(?string $a, ?string $b): ?string
    {
        [$a, $b] = [Str::squish((string) $a), Str::squish((string) $b)];

        if ($a === '' || $b === '') {
            return ($a . $b) ?: null;
        }

        $pattern = '/^(\d[\d.,]*) ?(\p{L}[\p{L} ]*)?$/u';
        if (preg_match($pattern, $a, $first) && preg_match($pattern, $b, $second) && Str::lower($first[2] ?? '') === Str::lower($second[2] ?? '')) {
            $sum = round(self::number($first[1]) + self::number($second[1]), 2);

            return trim(str_replace('.', ',', (string) $sum) . ' ' . ($first[2] ?? ''));
        }

        return Str::limit("{$a} + {$b}", self::QUANTITY_LENGTH - 3);
    }

    /** Indonesian notation: "1,5" is one and a half and "1.500" is fifteen hundred. */
    private static function number(string $text): float
    {
        return (float) (preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', $text) ? str_replace('.', '', $text) : str_replace(',', '.', $text));
    }
}
