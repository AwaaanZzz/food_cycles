<?php

namespace App\Services;

use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds the community feed (other users' recipes; own ones live in Riwayat) for one user.
 *
 * Score = pantry match (anti-waste) + popularity + freshness + personal habits.
 * Recipes get a short "reason" label only when a signal is actually informative.
 */
class CommunityRecommender
{
    /** How many of the newest community recipes are considered. */
    public const CANDIDATES = 300;

    /** Max recipes from the same author in a row of results, to keep the feed varied. */
    public const PER_AUTHOR = 2;

    /** Saves needed before a recipe is labelled "Populer". */
    public const POPULAR_SAVES = 2;

    /** Feed tabs, in display order. */
    public const FEEDS = [
        'for_you' => 'Untuk Anda',
        'latest' => 'Terbaru',
        'popular' => 'Populer',
    ];

    /**
     * One feed for $user (default: "Untuk Anda").
     * Each recipe gets ->rec_score, ->rec_reason, ->saved_copy_id (user's copy, if any).
     */
    public function recommend(User $user, string $feed = 'for_you'): Collection
    {
        return $this->feed($this->scored($user), $feed);
    }

    /**
     * Every feed at once, scoring the candidates only once (used by the dashboard tabs).
     * Each feed is split into recipes with a photo (shown as cards) and without (shown as compact posts).
     *
     * @return array<string, array{photo: Collection, text: Collection}>
     */
    public function feeds(User $user, int $photoLimit, int $textLimit): array
    {
        $scored = $this->scored($user);

        return collect(self::FEEDS)
            ->map(function ($label, $key) use ($scored, $photoLimit, $textLimit) {
                [$photo, $text] = $this->feed($scored, $key)->partition(fn (Recipe $r) => filled($r->image_path));

                return [
                    'photo' => $photo->take($photoLimit)->values(),
                    'text' => $text->take($textLimit)->values(),
                ];
            })
            ->all();
    }

    /** Arrange already-scored recipes into one feed. */
    protected function feed(Collection $scored, string $feed): Collection
    {
        return match ($feed) {
            'latest' => $scored->sortByDesc('created_at')->values(),
            'popular' => $scored->sortBy([['saved_copies_count', 'desc'], ['rec_score', 'desc']])->values(),
            // "Untuk Anda": ranked, varied by author, no identical photos side by side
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
        $pantry = $user->pantryItems()->get(['name', 'expires_at']);
        $pantryNames = $pantry->map(fn ($p) => Str::lower(trim($p->name)))->filter()->unique()->values();
        $expiringNames = $pantry->filter(fn ($p) => $p->expires_at && $p->days_left <= PantryItem::SOON_DAYS)
            ->map(fn ($p) => Str::lower(trim($p->name)))->unique()->values();

        $own = Recipe::where('user_id', $user->id)->whereNull('saved_from_id')->get(['type', 'estimated_cost']);
        $favType = $own->countBy('type')->sortDesc()->keys()->first();
        $avgCost = (int) round($own->avg('estimated_cost') ?? 0);

        // Recipes this user already saved: original id => copy id
        $savedMap = Recipe::where('user_id', $user->id)->whereNotNull('saved_from_id')
            ->pluck('id', 'saved_from_id');

        // --- Scoring --------------------------------------------------------
        return $candidates->map(function (Recipe $r) use ($pantryNames, $expiringNames, $favType, $avgCost, $savedMap) {
            $ingredientNames = collect($r->ingredients ?? [])
                ->map(fn ($i) => Str::lower(is_array($i) ? ($i['name'] ?? '') : (string) $i))
                ->filter();

            $matches = $pantryNames->filter(fn ($p) => $ingredientNames->contains(fn ($ing) => Str::contains($ing, $p)));
            $expiringMatches = $matches->intersect($expiringNames);

            $signals = [
                'pantry' => 3 * min($matches->count(), 4) + 2 * min($expiringMatches->count(), 3),
                'popular' => 2 * log(1 + $r->saved_copies_count),
                'fresh' => 2 * exp(-$r->created_at->diffInHours(now()) / 168), // ~1 week decay
                'habit' => ($favType && $r->type === $favType ? 1 : 0)
                    + ($avgCost > 0 && abs($r->estimated_cost - $avgCost) <= $avgCost * 0.3 ? 1 : 0),
            ];

            $r->rec_score = round(array_sum($signals), 3);
            $r->rec_reason = $this->reason($matches->count(), $expiringMatches->count(), $r);
            $r->saved_copy_id = $savedMap[$r->id] ?? null;

            return $r;
        })->values();
    }

    /** Label from an informative signal, or null when there is nothing worth saying. */
    protected function reason(int $matches, int $expiring, Recipe $r): ?string
    {
        return match (true) {
            $expiring > 0 => 'Habiskan ' . $expiring . ' bahan hampir kedaluwarsa',
            $matches > 0 => 'Pakai ' . $matches . ' bahan di dapurmu',
            $r->saved_copies_count >= self::POPULAR_SAVES => 'Populer',
            default => null,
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
