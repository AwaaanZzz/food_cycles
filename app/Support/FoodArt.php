<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Picks the drawing (resources/views/components/food/*.blade.php) for an ingredient name typed by a user or the AI.
 */
class FoodArt
{
    /** Drawing for anything we do not recognise: a food container. */
    public const FALLBACK = 'wadah';

    /** Whole words per drawing. The first match wins, so "kecap manis" is a bottle and "daun bawang" is a green. */
    private const WORDS = [
        'wadah' => 'sisa|rendang|semur|opor|sambal|sayur asem',
        'botol' => 'kecap|minyak|saus|saos|susu|santan|cuka|sirup|madu|yogurt',
        'sawi' => 'kacang panjang|daun|sawi|bayam|kangkung|selada|kol|kubis|brokoli|pakcoy|pokcoy|buncis|seledri|katuk|kemangi|toge|tauge|sayur|sayuran',
        'kantong' => 'tepung|terigu|maizena|tapioka|beras|gula|garam|kerupuk|krupuk|mie|mi|bihun|soun|kaldu|bubuk|merica|lada|ketumbar|kopi|teh|kacang|pasta|spageti|spaghetti|makaroni|oat|indomie|penyedap',
        'cabai' => 'cabai|cabe|rawit|lombok|paprika',
        'bawang' => 'bawang',
        'tomat' => 'tomat',
        'wortel' => 'wortel',
        'telur' => 'telur|telor',
        'tahu' => 'tahu',
        'tempe' => 'tempe',
        'ikan' => 'ikan|lele|nila|tongkol|tuna|salmon|bandeng|gurame|kembung|teri|patin|mujair|sarden',
        'ayam' => 'ayam|bebek',
        'daging' => 'daging|sapi|kambing|iga',
        'kentang' => 'kentang|ubi|singkong|talas',
        'nasi' => 'nasi|lontong|ketupat',
    ];

    public static function for(string $name): string
    {
        $name = Str::lower($name);

        foreach (self::WORDS as $art => $words) {
            if (preg_match('/\b(?:' . $words . ')\b/u', $name)) {
                return $art;
            }
        }

        return self::FALLBACK;
    }

    /**
     * Different drawings that show what a recipe is made of. Bottles, bags and unknown items say little, so they are skipped.
     *
     * @param  iterable<int, mixed>|null  $ingredients
     * @return list<string>
     */
    public static function forRecipe(?iterable $ingredients, int $limit = 4): array
    {
        return collect($ingredients)
            ->map(fn ($item) => self::for(is_array($item) ? (string) ($item['name'] ?? '') : (string) $item))
            ->reject(fn (string $art) => in_array($art, [self::FALLBACK, 'botol', 'kantong'], true))
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }
}
