<?php

namespace App\Support;

/**
 * What a kitchen can have and what a cook may want to watch, as offered in the preferences (components/kitchen-setup).
 * The names are what is stored with the user and sent to the AI.
 */
class KitchenSetup
{
    /** @var array<string, array{label: string, art: string, says: string}> art = component name of the drawing */
    public const TOOLS = [
        'Kompor Gas/Listrik' => ['label' => 'Kompor', 'art' => 'tool.kompor', 'says' => 'kompor'],
        'Wajan / Kuali' => ['label' => 'Wajan', 'art' => 'dish.wajan', 'says' => 'wajan'],
        'Teflon Anti Lengket' => ['label' => 'Teflon', 'art' => 'tool.teflon', 'says' => 'teflon'],
        'Panci Rebus' => ['label' => 'Panci', 'art' => 'dish.panci', 'says' => 'panci'],
        'Pisau & Talenan' => ['label' => 'Pisau', 'art' => 'tool.pisau', 'says' => 'pisau'],
        'Rice Cooker' => ['label' => 'Rice cooker', 'art' => 'food.rice-cooker', 'says' => 'rice cooker'],
        'Air Fryer' => ['label' => 'Air fryer', 'art' => 'tool.air-fryer', 'says' => 'air fryer'],
        'Blender / Chopper' => ['label' => 'Blender', 'art' => 'tool.blender', 'says' => 'blender'],
        'Oven / Microwave' => ['label' => 'Oven', 'art' => 'tool.oven', 'says' => 'oven'],
    ];

    /** @var array<string, array{art: string, sign: string}> sign = "" | "low" | "high" | "none", drawn on the magnet */
    public const DIETS = [
        'Halal' => ['art' => 'diet.halal', 'sign' => ''],
        'Vegetarian' => ['art' => 'food.sawi', 'sign' => ''],
        'Vegan' => ['art' => 'food.wortel', 'sign' => ''],
        'Rendah Gula' => ['art' => 'diet.gula', 'sign' => 'low'],
        'Rendah Garam' => ['art' => 'diet.garam', 'sign' => 'low'],
        'Bebas Gluten' => ['art' => 'diet.gandum', 'sign' => 'none'],
        'Bebas Laktosa' => ['art' => 'diet.susu', 'sign' => 'none'],
        'Tinggi Protein' => ['art' => 'food.telur', 'sign' => 'high'],
    ];

    public const BASIC_TOOLS = ['Kompor Gas/Listrik', 'Wajan / Kuali', 'Rice Cooker'];

    /** Short names that older accounts were created with. */
    private const FORMER = [
        'Kompor' => 'Kompor Gas/Listrik', 'Wajan' => 'Wajan / Kuali', 'Teflon' => 'Teflon Anti Lengket', 'Panci' => 'Panci Rebus',
        'Pisau' => 'Pisau & Talenan', 'Blender' => 'Blender / Chopper', 'Oven' => 'Oven / Microwave',
    ];

    /**
     * Stored tools under the names used here; what is not on the list is left out.
     *
     * @param  list<string>|null  $stored
     * @return list<string>
     */
    public static function tools(?array $stored): array
    {
        $names = array_map(fn (string $name) => self::FORMER[$name] ?? $name, $stored ?? self::BASIC_TOOLS);

        return array_values(array_intersect(array_keys(self::TOOLS), $names));
    }
}
