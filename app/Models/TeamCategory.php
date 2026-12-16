<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeamCategory extends Model
{
    use HasFactory;

    /** Root categories that back the public /speakers and /committee pages. */
    public const SPEAKERS_ID = 1;
    public const COMMITTEE_ID = 4;

    protected $fillable = [
        'name', 'parent_id','sort_order', 'status'
    ];
    public function parent(){
        return $this->belongsTo(TeamCategory::class,'parent_id','id');
    }
    public function teams(){
        return $this->hasMany(Team::class,'team_category_id','id');
    }

    /**
     * Root category for a public page: the enabled parentless category with this id,
     * else the first enabled parentless category whose name contains $nameFallback.
     */
    public static function publicRoot(int $id, string $nameFallback): ?self
    {
        $roots = static::whereNull('parent_id')->where('status', 1);

        return (clone $roots)->where('id', $id)->first()
            ?? (clone $roots)->where('name', 'LIKE', '%' . $nameFallback . '%')->first();
    }

    /**
     * Public tree under a root category, ready to render. Every node has:
     *  - members:        enabled teams of the current event year (or with no year), ordered
     *  - publicChildren: enabled sub-categories that hold members somewhere below them
     * Returns null when the root category does not exist.
     */
    public static function publicTree(int $rootId, string $nameFallback): ?self
    {
        $root = static::publicRoot($rootId, $nameFallback);
        if (! $root) {
            return null;
        }

        $year = LandingPage::currentYear();
        $categories = static::where('status', 1)->orderBy('sort_order')->orderBy('id')->get()->groupBy('parent_id');
        $members = Team::with('media')
            ->where('status', 1)
            ->where(function ($q) use ($year) {
                $q->where('year', $year)->orWhereNull('year');
            })
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->groupBy('team_category_id');

        $build = function (TeamCategory $category, array $path) use (&$build, $categories, $members): TeamCategory {
            $category->setRelation('members', $members->get($category->id, collect()));
            $children = $categories->get($category->id, collect())
                ->reject(fn (TeamCategory $child) => in_array($child->id, $path, true))
                ->map(fn (TeamCategory $child) => $build($child, array_merge($path, [$category->id])))
                ->filter(fn (TeamCategory $child) => $child->members->isNotEmpty() || $child->publicChildren->isNotEmpty())
                ->values();
            $category->setRelation('publicChildren', $children);

            return $category;
        };

        return $build($root, []);
    }
}
