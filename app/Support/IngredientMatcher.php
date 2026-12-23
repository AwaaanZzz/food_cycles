<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Compares ingredient names the way an Indonesian cook reads them: the first word says what it is.
 * "Telur ayam" is an egg, "dada ayam" is chicken, "bawang merah" is not "bawang putih".
 */
class IngredientMatcher
{
    /** Spelling variants of the same thing. */
    private const SPELLING = ['cabe' => 'cabai', 'lombok' => 'cabai', 'telor' => 'telur', 'mie' => 'mi', 'krupuk' => 'kerupuk', 'saos' => 'saus'];

    /** Cuts and forms that come before the actual ingredient. */
    private const FORMS = ['fillet', 'filet', 'potongan', 'irisan', 'sisa'];
    private const CUTS = ['daging', 'dada', 'paha', 'sayap', ...self::FORMS];

    /** The animal when only the cut is named: "daging cincang" is beef, "sayap" is chicken. */
    private const ANIMAL = ['daging' => 'sapi', 'dada' => 'ayam', 'paha' => 'ayam', 'sayap' => 'ayam'];

    private const ANIMALS = ['sapi', 'ayam', 'kambing', 'domba', 'kerbau', 'bebek', 'kalkun', 'kelinci', 'babi', 'ikan', 'udang', 'kepiting', 'rajungan', 'cumi', 'kerang'];

    /** Amounts and filler words people type along with a name. */
    private const NOISE = ['gram', 'gr', 'g', 'kg', 'kilo', 'ons', 'ml', 'liter', 'butir', 'buah', 'siung', 'ikat', 'papan', 'potong', 'lembar', 'batang',
        'bungkus', 'sachet', 'kotak', 'ekor', 'biji', 'ruas', 'sdm', 'sdt', 'sendok', 'gelas', 'mangkuk', 'piring', 'setengah', 'segar', 'secukupnya', 'sedikit', 'untuk'];

    /**
     * Is everything this ingredient line asks for in the given list of names?
     *
     * @param  iterable<int, string>  $available
     */
    public static function has(string $ingredient, iterable $available): bool
    {
        $available = collect($available)->map(self::words(...))->filter()->values();
        $parts = preg_split('/,|&|\+|\bdan\b/iu', preg_replace('/\([^)]*\)/u', ' ', $ingredient));

        // "Kecap manis, garam, dan minyak" needs all three; "ayam atau tahu" needs one of them
        return collect($parts)
            ->map(fn (string $part) => collect(preg_split('#/|\batau\b#iu', $part))->map(self::words(...))->filter())
            ->filter->isNotEmpty()
            ->whenEmpty(fn () => collect([collect()]))
            ->every(fn ($choices) => $choices->contains(
                fn (array $wanted) => $available->contains(fn (array $have) => self::same($wanted, $have))
            ));
    }

    /** Same first word, and neither name contradicts the other ("minyak" fits "minyak goreng"). */
    private static function same(array $a, array $b): bool
    {
        return $a[0] === $b[0] && (array_diff($a, $b) === [] || array_diff($b, $a) === []);
    }

    /** @var array<string, list<string>> names already split; the community feed compares the same ones hundreds of times */
    private static array $split = [];

    /** @return list<string> the words that say what it is, main word first */
    private static function words(string $name): array
    {
        return self::$split[$name] ??= self::split($name);
    }

    /** @return list<string> */
    private static function split(string $name): array
    {
        $words = preg_split('/[^\p{L}]+/u', Str::lower($name), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_map(fn (string $word) => self::SPELLING[$word] ?? $word, $words);
        $words = array_values(array_diff($words, self::NOISE));

        $words = self::without(self::FORMS, $words);
        if (isset(self::ANIMAL[$words[0] ?? '']) && !array_intersect($words, self::ANIMALS)) {
            $words = [self::ANIMAL[$words[0]], ...array_diff(array_slice($words, 1), self::CUTS)];
        }

        return self::without(self::CUTS, $words);
    }

    /**
     * The name from the first word that is not one of these; the last word always stays.
     *
     * @param  list<string>  $before
     * @param  list<string>  $words
     * @return list<string>
     */
    private static function without(array $before, array $words): array
    {
        while (count($words) > 1 && in_array($words[0], $before, true)) {
            array_shift($words);
        }

        return $words;
    }
}
