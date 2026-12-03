<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LandingPage extends Model
{
    use HasFactory;

    /** Used when no page is marked current, or before the is_current column has been migrated. */
    public const DEFAULT_YEAR = 2026;

    protected $fillable = ['year', 'title', 'is_active', 'header_logo', 'footer_logo', 'banner_image', 'video', 'video_thumbnail'];

    protected $casts = [
        'year' => 'integer',
        'is_active' => 'boolean',
        'is_current' => 'boolean',
        'content' => 'array',
    ];

    /**
     * The event year the site is running: home page, default header/footer and new registration numbers.
     */
    public static function currentYear(): int
    {
        try {
            $year = static::query()->where('is_current', true)->value('year');
        } catch (QueryException $e) {
            return self::DEFAULT_YEAR;
        }

        return (int) ($year ?: self::DEFAULT_YEAR);
    }

    /**
     * Mark this page's year as current. Exactly one page is current afterwards.
     */
    public function makeCurrent(): void
    {
        DB::transaction(function () {
            static::query()->whereKeyNot($this->getKey())->update(['is_current' => false]);
            static::query()->whereKey($this->getKey())->update(['is_current' => true]);
        });
    }

    /**
     * Years offered by an admin list filter: every landing page year, plus any year already saved on that model.
     */
    public static function filterYears(string $modelClass): Collection
    {
        return static::query()->pluck('year')
            ->merge($modelClass::query()->whereNotNull('year')->distinct()->pluck('year'))
            ->map(fn ($year) => (int) $year)
            ->unique()
            ->sortDesc()
            ->values();
    }
}