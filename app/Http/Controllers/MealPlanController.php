<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use App\Models\PantryItem;
use App\Services\GeminiCookingService;
use App\Support\ShoppingReceipt;
use App\Support\WeekMenu;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MealPlanController extends Controller
{
    public function __construct(protected GeminiCookingService $geminiService) {}

    /**
     * The latest weekly menu, or the form when there is none yet.
     */
    public function index(): View
    {
        return $this->page(Auth::user()->mealPlans()->first());
    }

    public function show(int $id): View
    {
        return $this->page(Auth::user()->mealPlans()->findOrFail($id));
    }

    private function page(?MealPlan $plan): View
    {
        $user = Auth::user();

        return view('meal-plans.index', [
            'week' => $plan ? new WeekMenu($plan, $user) : null,
            'others' => $user->mealPlans()->whereKeyNot($plan?->id)->limit(12)->get(),
            'stock' => collect(ShoppingReceipt::usableStock($user))->unique(PantryItem::nameKey(...))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'budget' => ['required', 'integer', 'min:50000', 'max:5000000'],
            'servings' => ['required', 'string', 'max:50'],
            'meals' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:300'],
            'use_stock' => ['nullable', 'boolean'],
        ], [
            'budget.required' => 'Isi dulu anggaran belanja seminggu.',
            'budget.min' => 'Anggaran seminggu minimal Rp 50.000.',
            'budget.max' => 'Anggaran seminggu maksimal Rp 5.000.000.',
        ]);

        $data['stock'] = $request->boolean('use_stock') ? ShoppingReceipt::usableStock(Auth::user()) : [];

        try {
            $plan = $this->geminiService->generateWeeklyPlan($data, Auth::user());
        } catch (Exception $e) {
            Log::error('Meal plan failed: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyusun menu mingguan: ' . $e->getMessage())->withInput();
        }

        $mealPlan = Auth::user()->mealPlans()->create([
            'title' => $plan['title'],
            'budget' => $data['budget'],
            'estimated_cost' => $plan['estimated_cost'],
            'servings' => $data['servings'],
            'days' => $plan['days'],
            'shopping_list' => $plan['shopping_list'],
            'tips' => $plan['tips'],
            'source_input' => Arr::except($data, 'stock') + ['ai_model' => $plan['ai_model'], 'is_ai_generated' => $plan['is_ai_generated']],
        ]);

        $redirect = redirect()->route('meal-plans.show', $mealPlan->id);
        if ($plan['estimated_cost'] > $data['budget']) {
            return $redirect->with('warning', 'Perhatian: total belanja (' . MealPlan::rupiah($plan['estimated_cost'])
                . ') melebihi anggaranmu (' . MealPlan::rupiah($data['budget']) . ').');
        }

        return $plan['is_ai_generated']
            ? $redirect->with('success', 'Menu seminggu berhasil disusun!')
            : $redirect->with('warning', 'Menu disajikan dari mode demo (kunci API Gemini belum diisi).');
    }

    /**
     * Remember what is in the shopping basket ("bought" = positions in the list).
     */
    public function shop(Request $request, int $id): RedirectResponse|Response
    {
        $this->tick(Auth::user()->mealPlans()->findOrFail($id), $request);

        return $request->expectsJson() ? response()->noContent() : back();
    }

    /**
     * Shopping done: what is in the basket goes into the pantry, once.
     */
    public function stock(Request $request, int $id): RedirectResponse
    {
        $plan = $this->tick(Auth::user()->mealPlans()->findOrFail($id), $request);
        $bought = collect($plan->shopping_list)->filter(fn (array $item) => !empty($item['bought']) && empty($item['stored']));

        if ($bought->isEmpty()) {
            return back()->with('warning', 'Centang dulu yang sudah dibeli.');
        }

        DB::transaction(function () use ($plan, $bought) {
            Auth::user()->pantryItems()->createMany($bought->map(fn (array $item) => [
                'name' => Str::limit($item['name'], 97),
                'quantity' => Str::limit($item['amount'] ?? '', 47) ?: null,
            ]));
            $plan->update(['shopping_list' => collect($plan->shopping_list)
                ->map(fn (array $item, int $i) => $bought->has($i) ? ['stored' => true] + $item : $item)->all()]);
        });

        return back()->with('success', $bought->count() . ' bahan masuk ke dapur. Beri tanggal di Stok dapur supaya kamu diingatkan.');
    }

    private function tick(MealPlan $plan, Request $request): MealPlan
    {
        $bought = $request->validate(['bought' => ['nullable', 'array'], 'bought.*' => ['integer']])['bought'] ?? [];
        $plan->update(['shopping_list' => collect($plan->shopping_list)->values()
            ->map(fn (array $item, int $i) => ['bought' => !empty($item['stored']) || in_array($i, array_map('intval', $bought), true)] + $item)->all()]);

        return $plan;
    }

    public function destroy(int $id): RedirectResponse
    {
        MealPlan::where('id', $id)->where('user_id', Auth::id())->firstOrFail()->delete();

        return redirect()->route('meal-plans.index')->with('success', 'Menu dihapus.');
    }
}
