<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PantryItem extends Model
{
    /** Days before expiry when an item counts as "segera habis masa simpan". */
    public const SOON_DAYS = 3;

    protected $fillable = ['user_id', 'name', 'quantity', 'expires_at'];

    protected $casts = ['expires_at' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Whole days until expiry (negative = already expired), or null when no date is set. */
    public function getDaysLeftAttribute(): ?int
    {
        return $this->expires_at ? (int) now()->startOfDay()->diffInDays($this->expires_at->startOfDay(), false) : null;
    }

    /** Status on the tag of an item on a shelf. */
    public function getExpiryShortAttribute(): string
    {
        $d = $this->days_left;

        return match (true) {
            $d === null => 'tanpa tanggal',
            $d < 0 => 'lewat ' . abs($d) . ' hari',
            $d === 0 => 'hari ini',
            $d === 1 => 'besok',
            default => $d . ' hari lagi',
        };
    }

    /** Close to its date, but not past it. */
    public function isSoon(): bool
    {
        return $this->days_left !== null && $this->days_left >= 0 && $this->days_left <= self::SOON_DAYS;
    }

    public function isExpired(): bool
    {
        return $this->days_left !== null && $this->days_left < 0;
    }

    /** The same for "Telur", " telur " and "TELUR". */
    public function getNameKeyAttribute(): string
    {
        return self::nameKey($this->name);
    }

    public static function nameKey(string $name): string
    {
        return Str::lower(Str::squish($name));
    }
}
