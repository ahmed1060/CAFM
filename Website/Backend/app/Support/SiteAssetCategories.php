<?php

namespace App\Support;

use App\Models\AssetCategory;
use App\Models\Site;
use App\Support\Audit\AuditTrail;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CC-27 (D19): the part of the shared asset category tree each site uses. A site that uses a sub
 * category or type also uses everything above it, so the lists in the forms never break.
 */
final class SiteAssetCategories
{
    private const TABLE = 'asset_category_site';

    /** A new site starts with the whole tree. */
    public static function offerAllAt(int $siteId): void
    {
        self::insert(DB::table('asset_categories')
            ->crossJoin('sites')
            ->whereNull('asset_categories.deleted_at')
            ->where('sites.id', $siteId));
    }

    /** A new category goes to every site, or to the sites that use its parent. */
    public static function offerNew(AssetCategory $category): void
    {
        $query = DB::table('asset_categories')
            ->crossJoin('sites')
            ->where('asset_categories.id', $category->id);

        if ($category->parent_id !== null) {
            $query->whereExists(fn (Builder $parent) => $parent
                ->from(self::TABLE . ' as parent_offer')
                ->whereColumn('parent_offer.site_id', 'sites.id')
                ->where('parent_offer.asset_category_id', $category->parent_id));
        }

        self::insert($query);
    }

    /** After a category moves, the sites that use it also use its new parents. */
    public static function offerParentsOf(AssetCategory $category): void
    {
        $parents = array_diff(self::withParents([(int) $category->id]), [(int) $category->id]);
        if ($parents === []) {
            return;
        }

        self::insert(DB::table('asset_categories')
            ->crossJoin('sites')
            ->whereIn('asset_categories.id', $parents)
            ->whereExists(fn (Builder $offer) => $offer
                ->from(self::TABLE . ' as child_offer')
                ->whereColumn('child_offer.site_id', 'sites.id')
                ->where('child_offer.asset_category_id', $category->id)));
    }

    /**
     * Replace the site's list. Parents of what was chosen are added.
     *
     * @param  list<int>  $categoryIds
     */
    public static function replace(int $siteId, array $categoryIds): void
    {
        $wanted = self::withParents($categoryIds);

        $change = function () use ($siteId, $wanted): void {
            DB::table(self::TABLE)->where('site_id', $siteId)->whereNotIn('asset_category_id', $wanted)->delete();
            if ($wanted !== []) {
                self::insert(DB::table('asset_categories')
                    ->crossJoin('sites')
                    ->whereIn('asset_categories.id', $wanted)
                    ->where('sites.id', $siteId));
            }
        };

        app(AuditTrail::class)->links(
            Site::withoutGlobalScopes()->findOrFail($siteId),
            'asset_categories',
            fn () => DB::table(self::TABLE)->where('site_id', $siteId)->pluck('asset_category_id')->map(fn ($id) => (int) $id)->all(),
            $change,
        );
    }

    /**
     * Stops new work from using a category the site doesn't use. What is already saved is never
     * checked again: callers pass only a category or a site that is new to the record.
     *
     * @param  list<int>  $siteIds
     */
    public static function assertOffered(?int $categoryId, array $siteIds, string $field = 'category_id'): void
    {
        if ($categoryId === null || $siteIds === []) {
            return;
        }

        $offered = DB::table(self::TABLE)
            ->where('asset_category_id', $categoryId)
            ->whereIn('site_id', $siteIds)
            ->pluck('site_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $missing = array_values(array_diff(array_map('intval', $siteIds), $offered));
        if ($missing === []) {
            return;
        }

        $names = Site::query()->whereKey($missing)->get(['id', 'name'])
            ->map(fn (Site $site) => $site->name)
            ->implode(', ');

        throw ValidationException::withMessages([
            $field => trim("This asset category is not used at the site: {$names}", ': ')
                . '. Choose another one, or add it in the site\'s settings.',
        ]);
    }

    /**
     * @param  list<int>  $categoryIds
     * @return list<int>
     */
    private static function withParents(array $categoryIds): array
    {
        $ids = array_fill_keys(array_map('intval', $categoryIds), true);
        $frontier = array_keys($ids);

        while ($frontier !== []) {
            $parents = AssetCategory::query()->whereKey($frontier)->whereNotNull('parent_id')
                ->distinct()->pluck('parent_id')->map(fn ($id) => (int) $id)->all();
            $frontier = array_values(array_filter($parents, fn (int $id) => ! isset($ids[$id])));
            foreach ($frontier as $id) {
                $ids[$id] = true;
            }
        }

        return array_keys($ids);
    }

    /** Adds the (category, site) pairs of the query that are not there yet. */
    private static function insert(Builder $pairs): void
    {
        $now = now()->toDateTimeString();

        DB::table(self::TABLE)->insertUsing(
            ['asset_category_id', 'site_id', 'created_at', 'updated_at'],
            $pairs
                ->whereNotExists(fn (Builder $existing) => $existing
                    ->from(self::TABLE . ' as existing_offer')
                    ->whereColumn('existing_offer.asset_category_id', 'asset_categories.id')
                    ->whereColumn('existing_offer.site_id', 'sites.id'))
                ->select('asset_categories.id', 'sites.id as site_id')
                ->selectRaw('? as created_at, ? as updated_at', [$now, $now])
        );
    }
}
