<?php

namespace App\Http\Controllers;

use App\Models\Souvenir;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SouvenirController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $souvenirs = Souvenir::where('public', 1)->get();

        return view('souvenirs.index', compact('souvenirs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.souvenirs.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string|max:100',
            'subtitle' => 'required|string|max:255',
            'tagline' => 'required|string|max:255',
            'description' => 'required|string',

            'list_image' => 'required|image|mimes:webp|dimensions:width=600,height=800',
            'background_image' => 'required|image|mimes:webp',

            'shop_items' => 'nullable|array|min:1',
            'shop_items.*.name' => 'required_with:shop_items|string|max:100',
            'shop_items.*.description' => 'required_with:shop_items|string|max:255',
            'shop_items.*.price' => 'required_with:shop_items|integer',

            'public' => 'boolean'
        ]);

        $validated['list_image'] = $request->file('list_image')->store('souvenirs', 'public');
        $validated['background_image'] = $request->file('background_image')->store('souvenirs', 'public');

        $slug = Str::slug($request->input('name'));
        $originalSlug = $slug;
        $counter = 1;
        while (Souvenir::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }
        $validated['slug'] = $slug;

        if (!empty($validated['shop_items'])) {
            $shopItems = $validated['shop_items'];
            unset($validated['shop_items']);
        }

        $souvenir = Souvenir::create($validated);

        foreach ($shopItems ?? [] as $shopItem) {
            $souvenir->shopItems()->create($shopItem);
        }

        return redirect()->route('admin.souvenirs.index')
            ->with('alert', "De souvenirwinkel {$validated['name']} is aangemaakt!");
    }

    /**
     * Display the specified resource.
     */
    public function show(Souvenir $souvenir)
    {
        if (!$souvenir->public && Gate::denies('admin')) abort(404);

        $souvenirs = Souvenir::where('public', 1)
            ->where('id', '!=', $souvenir->id)
            ->inRandomOrder()
            ->take(3)
            ->get();

        $souvenir->load('shopItems');

        return view('souvenirs.show', compact('souvenir', 'souvenirs'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Souvenir $souvenir)
    {
        $souvenir->load('shopItems');

        return view('admin.souvenirs.edit', compact('souvenir'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Souvenir $souvenir)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string|max:100',
            'subtitle' => 'required|string|max:255',
            'tagline' => 'required|string|max:255',
            'description' => 'required|string',

            'list_image' => 'nullable|image|mimes:webp|dimensions:width=600,height=800',
            'background_image' => 'nullable|image|mimes:webp',

            'shop_items' => 'nullable|array|min:1',
            'shop_items.*.id' => ['nullable', Rule::exists('shop_items', 'id')->where('souvenir_id', $souvenir->id)],
            'shop_items.*.name' => 'required_with:shop_items|string|max:100',
            'shop_items.*.description' => 'required_with:shop_items|string|max:255',
            'shop_items.*.price' => 'required_with:shop_items|integer',

            'public' => 'boolean'
        ]);

        if ($request->hasFile('list_image')) {
            $validated['list_image'] = $request->file('list_image')->store('souvenirs', 'public');
        }
        if ($request->hasFile('background_image')) {
            $validated['background_image'] = $request->file('background_image')->store('souvenirs', 'public');
        }

        $souvenir->update(collect($validated)->except('shop_items')->toArray());

        $existingIds = $souvenir->shopItems()->pluck('id')->toArray();
        $submittedIds = [];

        foreach ($validated['shop_items'] ?? [] as $itemData) {
            if (isset($itemData['id'])) {
                $shopItem = $souvenir->shopItems()->find($itemData['id']);
                $shopItem->update($itemData);
                $submittedIds[] = $shopItem->id;
            } else {
                $new = $souvenir->shopItems()->create($itemData);
                $submittedIds[] = $new->id;
            }
        }

        $toDelete = array_diff($existingIds, $submittedIds);
        $souvenir->shopItems()->whereIn('id', $toDelete)->delete();

        return redirect()->route('admin.souvenirs.index')
            ->with('alert', "De souvenirwinkel {$souvenir->name} is bijgewerkt!");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Souvenir $souvenir)
    {
        $souvenir->delete();

        return redirect()->route('admin.souvenirs.index')
            ->with('alert', "De souvenirwinkel {$souvenir->name} is verwijderd!");
    }
}
