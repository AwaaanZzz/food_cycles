<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\User;
use App\Support\IngredientMatcher;
use App\Support\PantryShelf;
use App\Support\ShoppingReceipt;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the community feed (other users' recipes; own ones live in Riwayat) for one user.
 *
 * Score = pantry match (anti-waste) + popularity + freshness + personal habits, in the points users see
 * under "Kenapa resep ini?". Recipes get a short "reason" only when a signal is actually informative.
 */
class CommunityRecommender
{
    /** How many of the newest community recipes are considered. */
    public const CANDIDATES = 300;

    /** Max recipes from the same author in a row of results, to keep the feed varied. */
    public const PER_AUTHOR = 2;

    /** Saves needed before popularity counts as a reason. */
    public const POPULAR_SAVES = 2;

    /** Feed tabs, in display order. */
    public const FEEDS = [
        'for_you' => 'Untuk kamu',
        'latest' => 'Terbaru',
        'popular' => 'Populer',
    ];

    /**
     * One feed for $user (default: "Untuk kamu"). Each recipe gets
     * ->rec_points (what the score is made of), ->rec_score, ->rec_reason and ->rec_signal (stock, saves or cost),
     * ->receipt (which ingredients the user already has) and ->saved_copy_id (user's copy, if any).
     */
    public function recommend(User $user, string $feed = 'for_you'): Collection
    {
        return $this->feed($this->scored($user), $feed);
    }

    /**
     * The start of every feed, scoring the candidates only once (used by the dashboard tabs).
     *
     * @return array<string, Collection<int, Recipe>>
     */
    public function feeds(User $user, int $limit): array
    {
        $scored = $this->scored($user);

        return collect(self::FEEDS)->map(fn ($label, $key) => $this->feed($scored, $key)->take($limit))->all();
    }

    /** Arrange already-scored recipes into one feed. */
    protected function feed(Collection $scored, string $feed): Collection
    {
        return match ($feed) {
            'latest' => $scored->sortByDesc('created_at')->values(),
            'popular' => $scored->sortBy([['saved_copies_count', 'desc'], ['rec_score', 'desc']])->values(),
            // "Untuk kamu": ranked, varied by author, no identical photos side by side
            default => $this->spreadDuplicates($this->diversify($scored->sortByDesc('rec_score')->values())),
        };
    }

    /** All community candidates, scored for $user. */
    protected function scored(User $user): Collection
    {
        $candidates = Recipe::community()
            ->where('user_id', '!=', $user->id)
            ->with('user:id,name')
            ->withCount('savedCopies')
            ->latest()
            ->take(self::CANDIDATES)
            ->get()
            // Skip offline fallback recipes: they are generic placeholders, not real AI recipes
            ->filter(fn (Recipe $r) => $r->is_live_ai);

        if ($candidates->isEmpty()) {
            return collect();
        }

        // --- User profile -------------------------------------------------
        $stock = ShoppingReceipt::usableStock($user);
        $soon = (new PantryShelf($user))->soonNames();

        $own = Recipe::where('user_id', $user->id)->whereNull('saved_from_id')->get(['type', 'estimated_cost']);
        $favType = $own->countBy('type')->sortDesc()->keys()->first();
        $avgCost = (int) round($own->avg('estimated_cost') ?? 0);

        // Recipes this user already saved: original id => copy id
        $savedMap = Recipe::where('user_id', $user->id)->whereNotNull('saved_from_id')
            ->pluck('id', 'saved_from_id');

        // --- Scoring --------------------------------------------------------
        return $candidates->each(function (Recipe $r) use ($user, $stock, $soon, $favType, $avgCost, $savedMap) {
            $r->receipt = new ShoppingReceipt($r, $user, $stock);
            $toFinish = collect($soon)->filter(
                fn (string $name) => collect($r->receipt->items)->contains(fn (array $item) => IngredientMatcher::has($item['name'], [$name]))
            );
            $usualCost = $avgCost > 0 && abs($r->estimated_cost - $avgCost) <= $avgCost * 0.3;

            // Rounded first, so the points on the page add up to the score that decides the order
            $r->rec_points = array_filter(array_map(fn ($points) => round($points, 1), [
                'Bahan yang kamu punya' => 3 * min($r->receipt->haveCount(), 4),
                'Hampir kedaluwarsa' => 2 * min($toFinish->count(), 3),
                'Banyak disimpan' => 2 * log(1 + $r->saved_copies_count),
                'Masih baru' => 2 * exp(-$r->created_at->diffInHours(now()) / 168), // ~1 week decay
                'Mirip yang biasa kamu buat' => ($favType && $r->type === $favType ? 1 : 0) + ($usualCost ? 1 : 0),
            ]));
            $r->rec_score = round(array_sum($r->rec_points), 1);
            [$r->rec_reason, $r->rec_signal] = $this->reason($r, $toFinish, $usualCost);
            $r->saved_copy_id = $savedMap[$r->id] ?? null;
        })->values();
    }

    /**
     * The most useful thing to say about why this recipe is here, and the signal it comes from.
     *
     * @return array{?string, ?string} nulls when there is nothing worth saying
     */
    protected function reason(Recipe $r, Collection $toFinish, bool $usualCost): array
    {
        $have = $r->receipt->haveCount();
        $all = count($r->receipt->items);

        return match (true) {
            $toFinish->isNotEmpty() => ['Habiskan ' . PantryShelf::phrase($toFinish) . ' sebelum kedaluwarsa', 'stock'],
            $have > 0 && $have === $all => ['Semua bahannya sudah ada', 'stock'],
            $have * 2 > $all => ['Sebagian besar bahannya sudah ada', 'stock'],
            $r->saved_copies_count >= self::POPULAR_SAVES => ['Sering disimpan pengguna lain', 'saves'],
            $usualCost => ['Biayanya mirip masakan yang biasa kamu buat', 'cost'],
            default => [null, null],
        };
    }

    /**
     * Keep the ranking, but push an author's 3rd+ recipe down so one person
     * cannot fill the whole first screen.
     */
    protected function diversify(Collection $ranked): Collection
    {
        $first = collect();
        $rest = collect();
        $perAuthor = [];

        foreach ($ranked as $r) {
            $perAuthor[$r->user_id] = ($perAuthor[$r->user_id] ?? 0) + 1;
            ($perAuthor[$r->user_id] <= self::PER_AUTHOR ? $first : $rest)->push($r);
        }

        return $first->concat($rest)->values();
    }

    /**
     * Recipes made from the same photo look identical in the feed: keep the first,
     * move the repeats to the end.
     */
    protected function spreadDuplicates(Collection $ranked): Collection
    {
        $seen = [];

        [$unique, $repeats] = $ranked->partition(function (Recipe $r) use (&$seen) {
            $hash = $this->photoHash($r);
            if ($hash === null) {
                return true;
            }
            if (isset($seen[$hash])) {
                return false;
            }

            return $seen[$hash] = true;
        });

        return $unique->concat($repeats)->values();
    }

    /** Content hash of the recipe photo (files never change, so it is cached for good). */
    protected function photoHash(Recipe $r): ?string
    {
        if (!$r->image_path) {
            return null;
        }

        return Cache::rememberForever('recipe-photo-hash:' . $r->image_path, function () use ($r) {
            $disk = Storage::disk('public');

            return $disk->exists($r->image_path) ? md5($disk->get($r->image_path)) : null;
        });
    }
}
