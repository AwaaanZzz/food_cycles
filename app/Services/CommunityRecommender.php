<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Ranks the community feed (everyone's recipes, including the user's own) for one user.
 *
 * Score = pantry match (anti-waste) + popularity + freshness + personal habits.
 * Each recipe also gets a short "reason" label from its strongest signal.
 */
class CommunityRecommender
{
    /** How many of the newest community recipes are considered for ranking. */
    public const CANDIDATES = 300;

    /** Max recipes from the same author in a row of results, to keep the feed varied. */
    public const PER_AUTHOR = 2;

    /**
     * Ranked recommendations for $user (sorted, best first).
     * Each recipe gets ->rec_score, ->rec_reason, ->is_own, ->saved_copy_id (user's copy, if any).
     */
    public function recommend(User $user): Collection
    {
        $candidates = Recipe::community()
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
        $expiringNames = $pantry->filter(fn ($p) => $p->expires_at && $p->days_left <= \App\Models\PantryItem::SOON_DAYS)
            ->map(fn ($p) => Str::lower(trim($p->name)))->unique()->values();

        $own = Recipe::where('user_id', $user->id)->whereNull('saved_from_id')->get(['type', 'estimated_cost']);
        $favType = $own->countBy('type')->sortDesc()->keys()->first();
        $avgCost = (int) round($own->avg('estimated_cost') ?? 0);

        // Recipes this user already saved: original id => copy id
        $savedMap = Recipe::where('user_id', $user->id)->whereNotNull('saved_from_id')
            ->pluck('id', 'saved_from_id');

        // --- Scoring --------------------------------------------------------
        $scored = $candidates->map(function (Recipe $r) use ($user, $pantryNames, $expiringNames, $favType, $avgCost, $savedMap) {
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

            $r->is_own = $r->user_id === $user->id;
            if ($r->is_own) {
                // My own recipes only rank by freshness/popularity, so others' recipes come first
                $signals['pantry'] = 0;
                $signals['habit'] = 0;
            }

            $r->rec_score = round(array_sum($signals), 3);
            $r->rec_reason = $r->is_own ? 'Resep Anda' : $this->reason($signals, $matches->count(), $expiringMatches->count(), $r);
            $r->saved_copy_id = $savedMap[$r->id] ?? null;

            return $r;
        })->sortByDesc('rec_score')->values();

        return $this->diversify($scored);
    }

    /** Human label from the strongest signal. */
    protected function reason(array $signals, int $matches, int $expiring, Recipe $r): string
    {
        if ($expiring > 0) {
            return 'Habiskan ' . $expiring . ' bahan yang hampir kedaluwarsa';
        }
        if ($matches > 0) {
            return 'Pakai ' . $matches . ' bahan di dapurmu';
        }
        if ($r->saved_copies_count > 0 && $signals['popular'] >= $signals['fresh']) {
            return 'Disimpan ' . $r->saved_copies_count . '× oleh pengguna lain';
        }
        if ($signals['fresh'] >= 1) {
            return 'Baru dibuat';
        }
        if ($signals['habit'] > 0) {
            return 'Mirip resep yang biasa kamu buat';
        }

        return 'Dari komunitas';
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
}
