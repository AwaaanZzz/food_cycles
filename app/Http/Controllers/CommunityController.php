<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Services\CommunityRecommender;
use App\Support\PantryShelf;
use App\Support\ShoppingReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Dari komunitas": recipes other users generated, ranked for the current user.
 */
class CommunityController extends Controller
{
    public function __construct(protected CommunityRecommender $recommender)
    {
    }

    /**
     * Full recommendation feed with type filter and pagination.
     */
    public function index(Request $request): View
    {
        $feed = array_key_exists((string) $request->feed, CommunityRecommender::FEEDS) ? $request->feed : 'for_you';
        $recommended = $this->recommender->recommend(Auth::user(), $feed);

        $type = in_array($request->type, ['fcai', 'fcbb', 'fbpb'], true) ? $request->type : null;
        if ($type) {
            $recommended = $recommended->where('type', $type)->values();
        }

        $perPage = 10; // one large card and three rows of three
        $page = LengthAwarePaginator::resolveCurrentPage();
        $recipes = new LengthAwarePaginator(
            $recommended->forPage($page, $perPage)->values(),
            $recommended->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $shelf = new PantryShelf(Auth::user());

        return view('community.index', compact('recipes', 'type', 'feed', 'shelf'));
    }

    /**
     * Read-only view of someone else's community recipe.
     */
    public function show(int $id): View|RedirectResponse
    {
        $recipe = Recipe::community()->with('user:id,name')->withCount('savedCopies')->findOrFail($id);

        if ($recipe->user_id === Auth::id()) {
            return redirect()->route('recipes.show', $recipe->id);
        }

        $savedCopyId = Recipe::where('user_id', Auth::id())->where('saved_from_id', $recipe->id)->value('id');

        return view('recipes.show', [
            'recipe' => $recipe,
            'public' => true,
            'community' => true,
            'savedCopyId' => $savedCopyId,
            'receipt' => new ShoppingReceipt($recipe, Auth::user()),
        ]);
    }

    /**
     * Photo of a community recipe (any logged-in user may see it).
     */
    public function photo(int $id): Response
    {
        $recipe = Recipe::community()->whereNotNull('image_path')->findOrFail($id);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($recipe->image_path), 404);

        return response($disk->get($recipe->image_path), 200, [
            'Content-Type' => $disk->mimeType($recipe->image_path) ?? 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Save (copy into my collection) or un-save a community recipe.
     */
    public function toggleSave(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $original = Recipe::community()->where('user_id', '!=', Auth::id())->findOrFail($id);

        $copy = Recipe::where('user_id', Auth::id())->where('saved_from_id', $original->id)->first();

        if ($copy) {
            // The photo file belongs to the original, so only the row is removed
            $copy->delete();
            $saved = false;
            $copyId = null;
            $message = 'Resep dihapus dari koleksi Anda.';
        } else {
            $copy = $original->replicate(['share_token', 'rating', 'user_notes', 'saved_copies_count']);
            $copy->fill([
                'user_id' => Auth::id(),
                'is_saved' => true,
                'is_community' => false,
                'saved_from_id' => $original->id,
            ])->save();
            $saved = true;
            $copyId = $copy->id;
            $message = 'Resep disimpan ke koleksi Anda!';
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_saved' => $saved,
                'copy_id' => $copyId,
                'saves' => $original->savedCopies()->count(),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
