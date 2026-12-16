<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Plank\Mediable\Media;
use Plank\Mediable\Mediable;

class Team extends Model
{
    use HasFactory;
    use Mediable;
    protected $fillable = [
        'name', 'team_category_id', 'designation', 'qualification', 'organization', 'location','is_home', 'sort_order', 'status', 'year'
    ];
    public function category(){
        return $this->belongsTo(TeamCategory::class,'team_category_id','id');
    }

    /**
     * Absolute URL for the uploaded portrait (mediable tag "team"). Falls back to an image
     * dropped in public/front/images/speakers/ named after the person, then to $fallbackRelative.
     */
    public function portraitUrl(string $fallbackRelative = 'front/images/user-img.png'): string
    {
        $media = $this->firstMedia('team');
        if ($media) {
            return self::publicUrlForMedia($media);
        }

        return $this->legacySpeakerImageUrl() ?? asset($fallbackRelative);
    }

    /**
     * Static portrait in public/front/images/speakers/, matched on name variants (e.g. "drjohnsmith.jpg").
     */
    protected function legacySpeakerImageUrl(): ?string
    {
        $dir = public_path('front/images/speakers');
        if (! is_dir($dir)) {
            return null;
        }

        $name = trim((string) $this->name);
        $bare = trim(preg_replace('/^(dr|mr|mrs|ms|prof)\.?\s*/i', '', $name));
        $variants = [];
        foreach ([$bare, $name] as $n) {
            $variants[] = strtolower(str_replace([' ', '-', '.', ','], '', $n));
            $variants[] = strtolower(str_replace([' ', '-'], '_', $n));
            $variants[] = strtolower(str_replace(' ', '', $n));
            $variants[] = strtolower($n);
        }

        foreach (array_unique($variants) as $variant) {
            foreach (['jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'] as $ext) {
                $path = 'front/images/speakers/' . $variant . '.' . $ext;
                if (is_file(public_path($path))) {
                    return asset($path);
                }
            }
        }

        return null;
    }

    /**
     * Public URL for a mediable row (e.g. speakers who use the same uploads disk).
     */
    public static function publicUrlForMedia(Media $media): string
    {
        $raw = $media->getUrl();

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return self::upgradeHttpToHttpsWhenNeeded($raw);
        }
        if (str_starts_with($raw, '//')) {
            $raw = (URL::getRequest()?->getScheme() ?? 'https') . ':' . $raw;
        } else {
            $raw = url('/' . ltrim($raw, '/'));
        }

        return self::upgradeHttpToHttpsWhenNeeded($raw);
    }

    protected static function upgradeHttpToHttpsWhenNeeded(string $url): string
    {
        if (! str_starts_with($url, 'http://')) {
            return $url;
        }
        $app = rtrim((string) config('app.url'), '/');
        if (str_starts_with($app, 'https://') || request()?->secure()) {
            return 'https://' . substr($url, 7);
        }

        return $url;
    }
}
