<?php

namespace App\Http\Controllers;

use App\Models\PantryItem;
use App\Support\PantryMerge;
use App\Support\PantryRacks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PantryController extends Controller
{
    /**
     * The user's kitchen: fridge, cupboard and pot.
     */
    public function index(): View
    {
        return view('pantry.index', ['pantry' => new PantryRacks(Auth::user())]);
    }

    /**
     * Add an ingredient. If it is already in stock the user is asked first ("merge" is the answer).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'quantity' => ['nullable', 'string', 'max:50'],
            'expires_at' => $this->dateRules(),
            'merge' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Tulis nama bahannya dulu.',
        ] + $this->dateMessages());

        $item = new PantryItem(Arr::only($data, ['name', 'quantity', 'expires_at']));
        $twins = $item->isExpired() ? collect() : PantryMerge::twins(Auth::user(), $item->name);

        if ($twins->isNotEmpty() && !isset($data['merge'])) {
            return back()->withInput()->with('twin', [
                'name' => $twins->first()->name,
                'now' => $this->describe(PantryMerge::total($twins)),
                'merged' => $this->describe(PantryMerge::total($twins->concat([$item]))),
            ]);
        }

        if ($twins->isNotEmpty() && $data['merge']) {
            return $this->mergeInto($twins, PantryMerge::total($twins->concat([$item])));
        }

        Auth::user()->pantryItems()->save($item);

        return back()->with('success', '"' . $item->name . '" disimpan di dapur.');
    }

    /**
     * Make one item of an ingredient that is recorded more than once.
     */
    public function merge(Request $request): RedirectResponse
    {
        $twins = PantryMerge::twins(Auth::user(), $request->validate(['name' => ['required', 'string', 'max:100']])['name']);

        return $twins->count() > 1 ? $this->mergeInto($twins, PantryMerge::total($twins)) : back();
    }

    /**
     * Give an item a date, change it, or take it away.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validateWithBag('kitchen', ['expires_at' => ['present', ...$this->dateRules()]], $this->dateMessages());

        $item = Auth::user()->pantryItems()->findOrFail($id);
        $item->update($data);

        return back()->with('success', $item->expires_at
            ? '"' . $item->name . '" tahan sampai ' . $item->expires_at->translatedFormat('j F Y') . '.'
            : 'Tanggal "' . $item->name . '" dihapus.');
    }

    /**
     * Remove items that are used up or thrown away (e.g. after cooking with them).
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $request->validateWithBag('kitchen', ['ids' => ['required', 'array'], 'ids.*' => ['integer']], ['ids.required' => 'Pilih bahannya dulu.'])['ids'];
        $items = Auth::user()->pantryItems()->whereIn('id', $ids)->get();
        PantryItem::whereKey($items->modelKeys())->delete();

        return back()->with('success', $items->count() === 1
            ? '"' . $items->first()->name . '" dihapus dari stok dapur.'
            : $items->count() . ' bahan dihapus dari stok dapur.');
    }

    /** Puts the total in the first item and removes the others. */
    private function mergeInto(Collection $twins, array $total): RedirectResponse
    {
        $item = $twins->first();
        $item->update($total);
        PantryItem::whereKey($twins->skip(1)->pluck('id'))->delete();

        return back()->with('success', '"' . $item->name . '" digabung, sekarang ' . $this->describe($total) . '.');
    }

    /** "jumlahnya 5 butir, 9 hari lagi" */
    private function describe(array $total): string
    {
        return ($total['quantity'] ? "jumlahnya {$total['quantity']}, " : '') . (new PantryItem($total))->expiry_short;
    }

    private function dateRules(): array
    {
        return ['nullable', 'date', 'after_or_equal:' . now()->subYear()->toDateString(), 'before:' . now()->addYears(20)->toDateString()];
    }

    private function dateMessages(): array
    {
        return array_fill_keys(['expires_at.date', 'expires_at.after_or_equal', 'expires_at.before'], 'Tanggalnya tidak masuk akal, coba cek lagi.');
    }
}
