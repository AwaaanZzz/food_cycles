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
        'sawi' => 'kacang panjang|daun|sawi|bayam|kangkung|selada|kol|kubis|brokoli|pakcoy|pokcoy|buncis|seledri|katuk|kemangi|toge|tauge|timun|ketimun|mentimun|labu siam|terong|terung|oyong|pare|lalapan|sayur|sayuran',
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

    /**
     * What a dish is cooked or served in (resources/views/components/dish/*.blade.php), read from its title.
     * The first match wins: "Nasi goreng" is a bowl and "Tumis sawi kuah gurih" is a wok.
     *
     * @var list<array{string, string}> vessel and the words for it
     */
    private const VESSELS = [
        ['panci', 'rice cooker|magic com'],
        ['mangkuk', '^(?:nasi|mi|mie|bihun|kwetiau|bubur|lontong|ketupat|ramen|spageti|spaghetti|pasta)'],
        ['wajan', 'tumis|oseng|orak|cah|capcay|sambal goreng|teriyaki|lada hitam'],
        ['panci', 'kukus|sup|sop|soto|kuah|rebus|semur|gulai|rendang|opor|sayur|bening|lodeh|kari|rawon|pepes|tim|santan'],
    ];

    /** For dishes whose title does not say how they are made: fried, grilled, baked. */
    private const PLATE = 'piring';

    /** First words that say too little on their own, so the full name is kept. */
    private const VAGUE = ['daun', 'sayur', 'sayuran', 'sisa', 'kacang', 'bubuk'];

    /** @return list<string> every drawing there is */
    public static function arts(): array
    {
        return array_keys(self::WORDS);
    }

    /** @return array<string, string> the words per drawing, for the same choice in the browser (recipe-forms.js) */
    public static function words(): array
    {
        return self::WORDS;
    }

    public static function for(string $name): string
    {
        return self::recognise($name)[0];
    }

    /** @return array{string, ?string} the drawing, and the word that decided it */
    private static function recognise(string $name): array
    {
        foreach (self::WORDS as $art => $words) {
            if (preg_match('/\b(?:' . $words . ')\b/u', Str::lower($name), $match)) {
                return [$art, $match[0]];
            }
        }

        return [self::FALLBACK, null];
    }

    /**
     * The recipe as a dish: what it is served in, and up to three of its ingredients. Bottles and bags stay in the cupboard.
     *
     * @param  list<array{name: string, amount: string}>  $ingredients
     * @return array{vessel: string, foods: list<string>}
     */
    public static function dish(string $title, array $ingredients): array
    {
        $match = collect(self::VESSELS)->first(fn (array $vessel) => preg_match('/\b(?:' . $vessel[1] . ')\b/u', Str::lower(trim($title))) === 1);

        return [
            'vessel' => $match[0] ?? self::PLATE,
            'foods' => collect(self::shelf($ingredients, 20))->pluck('art')->diff(['botol', 'kantong'])->take(3)->values()->all(),
        ];
    }

    /**
     * Ingredients of a recipe in one form; old recipes hold plain names.
     *
     * @return list<array{name: string, amount: string}>
     */
    public static function items(?array $ingredients): array
    {
        return array_values(array_map(fn ($item) => [
            'name' => trim(is_array($item) ? (string) ($item['name'] ?? '') : (string) $item),
            'amount' => is_array($item) ? trim((string) ($item['amount'] ?? '')) : '',
        ], $ingredients ?? []));
    }

    /**
     * Ingredients with a drawing of their own, for the shelf on the recipe page. Bottles and bags only fill free places.
     * Names are short enough for a shelf tag: "Daging ayam (dada)" becomes "Ayam".
     *
     * @param  list<array{name: string, amount: string}>  $ingredients
     * @return list<array{art: string, name: string, amount: string}>
     */
    public static function shelf(array $ingredients, int $limit): array
    {
        return collect($ingredients)
            ->map(function (array $item) {
                $name = trim(preg_replace('/\([^)]*\)|,.*$/u', '', $item['name'])) ?: $item['name'];
                [$art, $word] = self::recognise($name);

                return [
                    'art' => $art,
                    'name' => $word === null || in_array($word, self::VAGUE, true) ? $name : Str::ucfirst($word),
                    'amount' => $item['amount'],
                ];
            })
            ->reject(fn (array $item) => $item['art'] === self::FALLBACK)
            ->unique('art')
            ->sortBy(fn (array $item) => in_array($item['art'], ['botol', 'kantong'], true))
            ->take($limit)
            ->values()
            ->all();
    }
}
