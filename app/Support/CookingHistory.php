<?php

namespace App\Support;

use App\Models\Recipe;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The top of the Riwayat page: how much the user has cooked, and what with.
 */
class CookingHistory
{
    /** In nearly every recipe, so they say nothing about what somebody likes to cook. */
    private const SEASONING = ['bawang', 'cabai', 'botol', 'kantong'];

    /** @var Collection<int, Recipe> oldest first */
    private readonly Collection $recipes;

    /** @var Collection<int, string> the ingredients that are in most recipes, at most three */
    public readonly Collection $favourites;

    public function __construct(User $user)
    {
        $this->recipes = Recipe::where('user_id', $user->id)->oldest()->get(['id', 'ingredients', 'created_at']);
        $this->favourites = $this->favourites();
    }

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
    public function summary(): string
    {
        if ($this->recipes->isEmpty()) {
            return 'Resep yang kamu buat akan berdiri di rak ini.';
        }

        $since = $this->recipes->first()->created_at;

        return $this->recipes->count() . ' resep sejak ' . $since->translatedFormat($since->isCurrentYear() ? 'j F' : 'j F Y') . '.'
            . ($this->favourites->isNotEmpty() ? ' ' . Str::ucfirst(PantryShelf::phrase($this->favourites)) . ' paling sering kamu pakai.' : '');
    }

    /** Only what is in more than one recipe counts, and a single favourite says too little to mention. */
    private function favourites(): Collection
    {
        $favourites = $this->recipes
            ->flatMap(fn (Recipe $recipe) => collect(FoodArt::shelf(FoodArt::items($recipe->ingredients), 20))
                ->reject(fn (array $food) => in_array($food['art'], self::SEASONING, true))
                ->pluck('name'))
            ->countBy()
            ->filter(fn (int $times) => $times > 1)
            ->sortDesc()
            ->keys()
            ->take(3);

        return $favourites->count() > 1 ? $favourites : collect();
    }
}
