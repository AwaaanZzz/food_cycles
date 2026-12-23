<?php

namespace App\Support;

use App\Models\User;

/**
 * The food characters users can be (drawings: resources/views/components/character/*.blade.php).
 */
class Character
{
    /** Stored when somebody prefers the first letter of their name. */
    public const LETTER = 'huruf';

    /**
     * back = colour behind the face, face = height of the face in the drawing (0-160), wide = how much of the drawing a round picture shows
     *
     * @var array<string, array{name: string, back: string, face: int, wide: int}>
     */
    public const ALL = [
        'cabai' => ['name' => 'Cabai', 'back' => '#FFE08A', 'face' => 92, 'wide' => 122],
        'wortel' => ['name' => 'Wortel', 'back' => '#BFD9F7', 'face' => 76, 'wide' => 122],
        'terong' => ['name' => 'Terong', 'back' => '#FFC44D', 'face' => 94, 'wide' => 122],
        'brokoli' => ['name' => 'Brokoli', 'back' => '#FFC0AB', 'face' => 80, 'wide' => 136],
        'bawang' => ['name' => 'Bawang', 'back' => '#BCE0B2', 'face' => 96, 'wide' => 122],
        'jagung' => ['name' => 'Jagung', 'back' => '#7DB3EE', 'face' => 82, 'wide' => 122],
        'alpukat' => ['name' => 'Alpukat', 'back' => '#FFC44D', 'face' => 84, 'wide' => 136],
        'semangka' => ['name' => 'Semangka', 'back' => '#BFD9F7', 'face' => 92, 'wide' => 128],
        'nanas' => ['name' => 'Nanas', 'back' => '#FFC0AB', 'face' => 90, 'wide' => 122],
        'pisang' => ['name' => 'Pisang', 'back' => '#7DB3EE', 'face' => 70, 'wide' => 122],
        'durian' => ['name' => 'Durian', 'back' => '#FFE08A', 'face' => 90, 'wide' => 142],
        'manggis' => ['name' => 'Manggis', 'back' => '#BCE0B2', 'face' => 96, 'wide' => 122],
        'telur' => ['name' => 'Telur', 'back' => '#FF8A66', 'face' => 90, 'wide' => 138],
        'tempe' => ['name' => 'Tempe', 'back' => '#BFD9F7', 'face' => 88, 'wide' => 130],
        'ikan' => ['name' => 'Ikan', 'back' => '#FFE08A', 'face' => 88, 'wide' => 134],
        'daging' => ['name' => 'Daging', 'back' => '#BCE0B2', 'face' => 86, 'wide' => 136],
    ];

    /** @return list<string> what may be stored */
    public static function keys(): array
    {
        return [...array_keys(self::ALL), self::LETTER];
    }

    /** Who this user is. Without a choice everybody gets a character of their own, always the same one. */
    public static function of(User $user): string
    {
        return in_array($user->character, self::keys(), true) ? $user->character : array_keys(self::ALL)[$user->id % count(self::ALL)];
    }
}
