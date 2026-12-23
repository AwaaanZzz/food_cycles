<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\User;
use App\Services\CommunityRecommender;
use App\Support\CookingHistory;
use App\Support\PantryShelf;
use App\Support\ShoppingReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\View\View;

class RecipeController extends Controller
{
    /**
     * Dashboard page: pantry shelf, the three recipe forms, this month's stats and the community feed.
     */
    public function dashboard(): View
    {
        $user = Auth::user();

        $stats = [
            'total_generated' => Recipe::where('user_id', $user->id)->count(),
            'total_saved' => Recipe::where('user_id', $user->id)->where('is_saved', true)->count(),
            'total_fcai' => Recipe::where('user_id', $user->id)->where('type', 'fcai')->count(),
            'total_fcbb' => Recipe::where('user_id', $user->id)->where('type', 'fcbb')->count(),
            'total_fbpb' => Recipe::where('user_id', $user->id)->where('type', 'fbpb')->count(),
        ];

        // The user's stock, soonest expiry first (the page shows at most PantryShelf::SIZE of it)
        $shelf = new PantryShelf($user);

        // "Jejak Hemat": this month's activity
        $monthRecipes = Recipe::where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->get(['type', 'ingredients', 'estimated_cost', 'share_token']);
        $monthStats = [
            'recipes' => $monthRecipes->count(),
            // Ingredients put to use in "from what I have" (FCAI) recipes = leftovers that didn't go to waste
            'ingredients_used' => $monthRecipes->where('type', 'fcai')->sum(fn ($r) => count($r->ingredients ?? [])),
            'avg_cost' => (int) round($monthRecipes->avg('estimated_cost') ?? 0),
            'shared' => $monthRecipes->whereNotNull('share_token')->count(),
            'month' => now()->translatedFormat('F Y'),
        ];

        // Other users' recipes: one large card and four small ones per tab
        $communityFeeds = app(CommunityRecommender::class)->feeds($user, limit: 5);

        return view('dashboard', compact('user', 'stats', 'shelf', 'monthStats', 'communityFeeds'));
    }

    /**
     * Display a specific recipe.
     */
    public function show(int $id): View|RedirectResponse
    {
        $recipe = Recipe::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('recipes.show', ['recipe' => $recipe, 'public' => false, 'receipt' => new ShoppingReceipt($recipe, Auth::user())]);
    }

    /**
     * Turn the public share link on (creating a random token) or off.
     */
    public function toggleShare(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $recipe = Recipe::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

        if ($request->input('action') === 'disable') {
            $recipe->update(['share_token' => null]);
            $url = null;
            $message = 'Tautan publik dinonaktifkan. Orang lain tidak bisa lagi membuka resep ini.';
        } else {
            if (!$recipe->share_token) {
                $recipe->update(['share_token' => Str::random(32)]);
            }
            $url = route('recipes.public', $recipe->share_token);
            $message = 'Tautan publik siap dibagikan.';
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'url' => $url, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Save the owner's private rating (0 = none, 1-5) and notes for a recipe.
     */
    public function review(Request $request, int $id): RedirectResponse
    {
        $recipe = Recipe::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

        $data = $request->validate([
            'rating' => ['nullable', 'integer', 'between:0,5'],
            'user_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $recipe->update([
            'rating' => ($data['rating'] ?? 0) ?: null,
            'user_notes' => $data['user_notes'] ?? null,
        ]);

        return back()->with('success', 'Catatan dan rating resep disimpan.');
    }

    /**
     * Public read-only view of a shared recipe (no login required).
     */
    public function showPublic(string $token): View
    {
        $recipe = Recipe::where('share_token', $token)->firstOrFail();

        return view('recipes.show', ['recipe' => $recipe, 'public' => true, 'receipt' => new ShoppingReceipt($recipe, Auth::user())]);
    }

    /**
     * Photo of a shared recipe, served only through its share token.
     */
    public function publicPhoto(string $token): Response
    {
        $recipe = Recipe::where('share_token', $token)->whereNotNull('image_path')->firstOrFail();
        $disk = Storage::disk('public');
        abort_unless($disk->exists($recipe->image_path), 404);

        return response($disk->get($recipe->image_path), 200, [
            'Content-Type' => $disk->mimeType($recipe->image_path) ?? 'image/jpeg',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Full history of every recipe the user generated (saved or not).
     */
    public function index(Request $request): View
    {
        return $this->listRecipes($request, 'all');
    }

    /**
     * Display the user's saved / favorite recipes.
     */
    public function saved(Request $request): View
    {
        return $this->listRecipes($request, 'saved');
    }

    /**
     * Shared listing with type filter, search and pagination: $mode is 'all' (Riwayat) or 'saved' (Tersimpan).
     * Tersimpan can also be narrowed to the recipes whose ingredients are all at home.
     */
    protected function listRecipes(Request $request, string $mode): View
    {
        $user = Auth::user();
        $saved = $mode === 'saved';
        $perPage = 12; // three shelves of four

        $type = in_array($request->type, ['fcai', 'fcbb', 'fbpb'], true) ? $request->type : null;
        $ready = $saved && $request->boolean('ready');
        $search = trim((string) $request->q);

        $query = Recipe::where('user_id', $user->id)
            ->when($saved, fn ($query) => $query->where('is_saved', true))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query->whereAny(['title', 'description', 'ingredients'], 'like', '%' . $search . '%')
            ))
            ->latest()->latest('id');

        // What is at home decides "Bahan lengkap", so that filter needs every recipe before it can cut pages
        $stock = ShoppingReceipt::usableStock($user);
        $withReceipt = fn (Recipe $recipe) => $recipe->receipt = new ShoppingReceipt($recipe, $user, $stock);

        if ($ready) {
            $complete = $query->get()->each($withReceipt)->filter(fn (Recipe $recipe) => $recipe->receipt->isComplete());
            $page = LengthAwarePaginator::resolveCurrentPage();
            $recipes = new LengthAwarePaginator($complete->forPage($page, $perPage)->values(), $complete->count(), $perPage, $page, ['path' => $request->url()]);
        } else {
            $recipes = $query->paginate($perPage);
            $recipes->getCollection()->each($withReceipt);
        }

        $history = $saved ? null : new CookingHistory($user);

        return view('recipes.index', [
            'recipes' => $recipes->withQueryString(),
            'saved' => $saved,
            'summary' => $history?->summary() ?? $this->savedSummary($user, $stock),
            'favourites' => $history?->favourites ?? collect(),
            'type' => $type,
            'ready' => $ready,
            'search' => $search,
        ]);
    }

    /** "5 resep yang ingin kamu masak lagi. Bahan untuk 3 di antaranya sudah ada di dapur." */
    protected function savedSummary(User $user, array $stock): string
    {
        $saved = Recipe::where('user_id', $user->id)->where('is_saved', true)->get();
        $complete = $saved->filter(fn (Recipe $recipe) => (new ShoppingReceipt($recipe, $user, $stock))->isComplete())->count();

        return match (true) {
            $saved->isEmpty() => 'Ketuk hati di resep mana pun, lalu resepnya pindah ke rak ini.',
            $complete === 0 => $saved->count() . ' resep yang ingin kamu masak lagi.',
            $complete === $saved->count() => $saved->count() . ' resep yang ingin kamu masak lagi. Semua bahannya sudah ada di dapur.',
            default => $saved->count() . ' resep yang ingin kamu masak lagi. Bahan untuk ' . $complete . ' di antaranya sudah ada di dapur.',
        };
    }

    /**
     * Toggle saved status (favorite/unfavorite).
     */
    public function toggleSave(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $recipe = Recipe::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $recipe->is_saved = !$recipe->is_saved;
        $recipe->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_saved' => $recipe->is_saved,
                'message' => $recipe->is_saved
                    ? 'Resep berhasil ditambahkan ke koleksi tersimpan!'
                    : 'Resep dihapus dari koleksi tersimpan.',
            ]);
        }

        $msg = $recipe->is_saved
            ? 'Resep berhasil disimpan ke favorit!'
            : 'Resep dihapus dari favorit.';

        return back()->with('success', $msg);
    }

    /**
     * Show or hide one of my recipes in the community feed.
     */
    public function toggleCommunity(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $recipe = Recipe::where('id', $id)->where('user_id', Auth::id())->whereNull('saved_from_id')->firstOrFail();

        $recipe->update(['is_community' => !$recipe->is_community]);

        $message = $recipe->is_community
            ? 'Resep ditampilkan di komunitas.'
            : 'Resep disembunyikan dari komunitas.';

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'is_community' => $recipe->is_community, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Delete a recipe from the database.
     */
    public function destroy(int $id): RedirectResponse
    {
        $recipe = Recipe::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        // Delete photo if stored and no saved copy of this recipe still uses it
        $photoInUse = $recipe->image_path && Recipe::where('image_path', $recipe->image_path)
            ->where('id', '!=', $recipe->id)->exists();
        if ($recipe->image_path && !$photoInUse && Storage::disk('public')->exists($recipe->image_path)) {
            Storage::disk('public')->delete($recipe->image_path);
        }

        $recipe->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Resep berhasil dihapus.');
    }
}
