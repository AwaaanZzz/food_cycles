<?php

namespace App\Support;

use App\Models\Recipe;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Words for the Riwayat page: when a recipe was made, and what the user cooks with most.
 */
class CookingHistory
{
    /** In nearly every recipe, so they say nothing about what somebody likes to cook. */
    private const SEASONING = ['bawang', 'cabai', 'botol', 'kantong'];

    /** Heading above the recipes of one period: "Hari ini", "7 hari terakhir", "November", "November 2025". */
    public static function period(CarbonInterface $madeAt): string
    {
        return match (true) {
            $madeAt->isToday() => 'Hari ini',
            $madeAt->greaterThanOrEqualTo(today()->subDays(7)) => '7 hari terakhir',
            default => $madeAt->translatedFormat($madeAt->isCurrentYear() ? 'F' : 'F Y'),
        };
    }

    /** "26 resep sejak 8 November. Telur, ayam, dan tahu paling sering kamu pakai." */
    public static function summary(User $user): string
    {
        $recipes = Recipe::where('user_id', $user->id)->oldest()->get(['id', 'ingredients', 'created_at']);

        if ($recipes->isEmpty()) {
            return 'Resep yang kamu buat akan berdiri di rak ini.';
        }

        $since = $recipes->first()->created_at;
        $favourites = self::favourites($recipes);

        return $recipes->count() . ' resep sejak ' . $since->translatedFormat($since->isCurrentYear() ? 'j F' : 'j F Y') . '.'
            . ($favourites->count() > 1 ? ' ' . Str::ucfirst(PantryShelf::phrase($favourites)) . ' paling sering kamu pakai.' : '');
    }

    /**
     * The three ingredients that are in most recipes, if they are in more than one.
     *
     * @param  Collection<int, Recipe>  $recipes
     * @return Collection<int, string>
     */
    private static function favourites(Collection $recipes): Collection
    {
        return $recipes
            ->flatMap(fn (Recipe $recipe) => collect(FoodArt::shelf(FoodArt::items($recipe->ingredients), 20))
                ->reject(fn (array $food) => in_array($food['art'], self::SEASONING, true))
                ->pluck('name'))
            ->countBy()
            ->filter(fn (int $times) => $times > 1)
            ->sortDesc()
            ->keys()
            ->take(3);
    }
}
