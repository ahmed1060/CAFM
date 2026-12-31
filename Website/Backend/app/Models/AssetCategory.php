<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Support\SiteAssetCategories;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class AssetCategory extends Model
{
    use Audited;
    use HasFactory;
    use HasTranslations;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    protected $translatable = [
        'name',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'parent_id',
        'name',
        'code',
        'level',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'parent_id',
        'level',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'level' => 'integer',
    ];

    /**
     * Get the parent category.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Get the child categories.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Get the assets for the category.
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'category_id');
    }

    /**
     * CC-27 (D19): the sites that use this category.
     */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'asset_category_site')->withTimestamps();
    }

    /**
     * CC-27 (D19): only the categories used at every one of these sites.
     *
     * @param  list<int>  $siteIds
     */
    public function scopeOfferedAt(Builder $query, array $siteIds): void
    {
        foreach ($siteIds as $siteId) {
            $query->whereExists(fn ($offer) => $offer
                ->from('asset_category_site')
                ->whereColumn('asset_category_site.asset_category_id', 'asset_categories.id')
                ->where('asset_category_site.site_id', $siteId));
        }
    }

    /**
     * Boot the model.
     *
     * Automatically generate a unique code from the English name on create
     * (4-5 alphabetic characters, uppercased). Ensures no redundancy by checking
     * for existing codes and appending incremental suffix if needed.
     */
    protected static function booted(): void
    {
        static::creating(function (AssetCategory $category) {
            if ($category->code) {
                return;
            }

            $name = $category->name;

            // Extract English name from translatable field
            if (is_array($name)) {
                $englishName = $name['en'] ?? reset($name) ?? '';
            } else {
                $englishName = (string) $name;
            }

            // Keep only letters and take up to 5 characters
            $lettersOnly = preg_replace('/[^A-Za-z]/', '', $englishName) ?? '';
            $baseCode = strtoupper(substr($lettersOnly, 0, 5));

            // Ensure we have a base code of at least 4 characters, pad if needed
            if (strlen($baseCode) < 4) {
                $baseCode = str_pad($baseCode, 4, 'X');
            }

            // Check for uniqueness and append suffix if duplicate exists
            $code = $baseCode;
            $counter = 1;
            // P1-28 (DB-05): codes of deleted categories stay taken; a unique index backs this.
            while (self::withTrashed()->where('code', $code)->exists()) {
                // Append counter to ensure uniqueness (e.g., ELEC1, ELEC2)
                $suffix = (string) $counter;
                $code = substr($baseCode, 0, 5 - strlen($suffix)) . $suffix;
                $counter++;
            }

            $category->code = $code;
        });

        // CC-27 (D19): each site has its own list out of this tree.
        static::created(fn (AssetCategory $category) => SiteAssetCategories::offerNew($category));
        static::updated(function (AssetCategory $category) {
            if ($category->wasChanged('parent_id')) {
                SiteAssetCategories::offerParentsOf($category);
            }
        });
    }
}
