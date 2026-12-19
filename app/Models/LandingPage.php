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

    /** Static logo used when the current landing page has no (or a missing) header logo. */
    public const FALLBACK_LOGO = 'front/images/unbound-logo.png';

    /**
     * Header logo of the current landing page, as a path relative to the web root
     * (e.g. "uploads/landing-pages/5/x.png"). Falls back to the static logo.
     */
    public static function currentLogoRelativePath(): string
    {
        try {
            $logo = static::query()->where('year', static::currentYear())->value('header_logo');
        } catch (QueryException $e) {
            $logo = null;
        }

        if ($logo && is_file(rtrim((string) config('filesystems.disks.uploads.root'), '/\\') . '/' . ltrim($logo, '/'))) {
            return 'uploads/' . ltrim($logo, '/');
        }

        return self::FALLBACK_LOGO;
    }

    /** Absolute URL of the current header logo, for mails. */
    public static function currentLogoUrl(): string
    {
        return url(static::currentLogoRelativePath());
    }

    /** Absolute filesystem path of the current header logo, for PDF and Word exports. */
    public static function currentLogoPath(): string
    {
        $relative = static::currentLogoRelativePath();
        $root = is_dir(base_path('public_html')) ? base_path('public_html') : public_path();

        return $root . '/' . $relative;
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