<?php

namespace App\Services\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\PermissionEnum;
use App\Models\Asset;
use App\Models\AssetSparePart;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartStock;
use App\Models\SparePartSupplier;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * V7 parts catalog (owner decisions Dec 23), Industrial only:
 *
 *   catalog part   one maker's part number per company (spare_parts)
 *   place          where a part is fitted on a machine, unit or component, with its quantity (asset_spare_parts)
 *   stock          on hand, minimum and shelf per part per site; empty means unknown (spare_part_stocks).
 *                  Every change of the number on hand goes through StockService, as a count
 *   supplier       a company's suppliers, several per part (suppliers, spare_part_suppliers)
 *
 * Every write goes through here, from the form under the machine and from the import alike, so a
 * part or a place is found again by its cleaned keys and is updated, never added twice. A value
 * left empty never wipes a value already stored.
 */
class SparePartCatalogService
{
    public function __construct(private StockService $stock)
    {
    }

    /** Fields of a catalog part that a form or a file may fill. */
    public const PART_FIELDS = [
        'maker', 'part_number', 'description', 'description_original', 'category',
        'spare_class', 'failure_characteristic', 'rated_life', 'unit',
    ];

    /** Fields of a place on a machine that a form or a file may fill. */
    public const PLACE_FIELDS = [
        'assembly_no', 'assembly_group', 'position', 'quantity', 'unit', 'is_critical',
        'electrical_tag', 'process_unit', 'source_document', 'source_page', 'note',
    ];

    public static function makerKey(?string $maker): string
    {
        return mb_strtolower(self::squash($maker));
    }

    public static function partNumberKey(?string $partNumber): string
    {
        return mb_strtoupper(self::squash($partNumber));
    }

    public static function placeKey(?string $assemblyNo, ?string $group, ?string $position): string
    {
        return sha1(implode('|', array_map(fn ($v) => mb_strtolower(self::squash($v)), [$assemblyNo, $group, $position])));
    }

    private static function squash(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    /** A machine, unit or component the catalog may be used on: Industrial only. */
    public function assertIndustrial(Asset $asset): void
    {
        if ((int) $asset->asset_domain !== AssetDomainEnum::INDUSTRIAL) {
            throw ValidationException::withMessages([
                'asset_id' => 'Spare parts lists are for Industrial machines only.',
            ]);
        }
    }

    public function companyIdOf(Asset $asset): int
    {
        $companyId = Site::query()->whereKey($asset->site_id)->value('company_id');
        if ($companyId === null) {
            throw ValidationException::withMessages(['asset_id' => 'The machine\'s site has no company.']);
        }

        return (int) $companyId;
    }

    /**
     * Find the company's part by maker and part number, or create it. Filled values update it.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: SparePart, 1: bool} the part, and whether it was new
     */
    public function savePart(int $companyId, array $data, ?int $userId = null): array
    {
        $number = self::squash($data['part_number'] ?? null);
        if ($number === '') {
            throw ValidationException::withMessages(['part_number' => 'The part number is required.']);
        }

        $keys = [
            'company_id' => $companyId,
            'maker_key' => self::makerKey($data['maker'] ?? null),
            'part_number_key' => self::partNumberKey($number),
        ];
        $filled = $this->filled($data, self::PART_FIELDS);
        $filled['part_number'] = $number;

        $part = SparePart::query()->where($keys)->first();
        if ($part) {
            $part->fill(array_diff_key($filled, ['part_number' => true, 'maker' => true]))->save();

            return [$part, false];
        }

        if (! isset($filled['description'])) {
            throw ValidationException::withMessages(['description' => 'A new part needs a description.']);
        }

        try {
            $part = SparePart::query()->create($keys + $filled + ['created_by' => $userId]);

            return [$part, true];
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            // Another import chunk created it a moment ago: use that one.
            $part = SparePart::query()->where($keys)->firstOrFail();
            $part->fill(array_diff_key($filled, ['part_number' => true, 'maker' => true]))->save();

            return [$part, false];
        }
    }

    /**
     * Fit a catalog part at one place on a machine, or update that place. Filled values update it.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: AssetSparePart, 1: bool} the place, and whether it was new
     */
    public function savePlace(Asset $asset, SparePart $part, array $data, ?int $userId = null): array
    {
        $this->assertIndustrial($asset);
        $keys = [
            'asset_id' => $asset->id,
            'spare_part_id' => $part->id,
            'place_key' => self::placeKey($data['assembly_no'] ?? null, $data['assembly_group'] ?? null, $data['position'] ?? null),
        ];
        $filled = $this->filled($data, self::PLACE_FIELDS);

        $place = AssetSparePart::query()->where($keys)->first();
        if ($place) {
            $place->fill($filled)->save();

            return [$place, false];
        }

        try {
            return [AssetSparePart::query()->create($keys + $filled + ['created_by' => $userId]), true];
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            $place = AssetSparePart::query()->where($keys)->firstOrFail();
            $place->fill($filled)->save();

            return [$place, false];
        }
    }

    /**
     * The form under the machine: the part goes into the company's catalog (or is found there) and
     * is fitted on the machine, both in one step.
     *
     * @param  array<string, mixed>  $data
     */
    public function addToMachine(Asset $asset, array $data, User $user): AssetSparePart
    {
        $this->assertIndustrial($asset);

        return DB::transaction(function () use ($asset, $data, $user) {
            [$part] = $this->savePart($this->companyIdOf($asset), $data, $user->id);
            [$place] = $this->savePlace($asset, $part, $data, $user->id);
            $data = $this->withoutCount($data, $part, (int) $asset->site_id, $user);
            if (array_key_exists('quantity_on_hand', $data) || array_key_exists('min_stock', $data)) {
                $this->saveStock($part, (int) $asset->site_id, $data, $user->id, reason: $this->formReason($data));
            }

            return $place;
        });
    }

    /**
     * Change a place on a machine: its place fields, and the catalog part's own fields.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePlace(AssetSparePart $place, array $data, User $user): AssetSparePart
    {
        return DB::transaction(function () use ($place, $data, $user) {
            $part = $place->sparePart;
            $part->fill(array_intersect_key($data, array_flip(array_diff(self::PART_FIELDS, ['maker', 'part_number']))))->save();

            $fields = array_intersect_key($data, array_flip(self::PLACE_FIELDS));
            if (array_intersect(['assembly_no', 'assembly_group', 'position'], array_keys($fields)) !== []) {
                $fields['place_key'] = self::placeKey(
                    $fields['assembly_no'] ?? $place->assembly_no,
                    $fields['assembly_group'] ?? $place->assembly_group,
                    $fields['position'] ?? $place->position,
                );
                $taken = AssetSparePart::query()
                    ->where(['asset_id' => $place->asset_id, 'spare_part_id' => $place->spare_part_id, 'place_key' => $fields['place_key']])
                    ->whereKeyNot($place->id)->exists();
                if ($taken) {
                    throw ValidationException::withMessages(['position' => 'This part is already listed at that place on the machine.']);
                }
            }
            $place->fill($fields)->save();
            $data = $this->withoutCount($data, $part, (int) $place->asset->site_id, $user);
            if (array_key_exists('quantity_on_hand', $data) || array_key_exists('min_stock', $data)) {
                $this->saveStock($part, (int) $place->asset->site_id, $data, $user->id, true, reason: $this->formReason($data));
            }

            return $place->fresh(['sparePart']);
        });
    }

    /**
     * Stock of a part at a site. From a file, an empty value leaves the stored one alone; from the
     * form ($exact), the value sent is stored, empty meaning unknown. The number on hand is a count
     * of the shelf: StockService writes the difference as a movement, with the reason.
     *
     * @param  array<string, mixed>  $data  quantity_on_hand, min_stock, location
     */
    public function saveStock(SparePart $part, int $siteId, array $data, ?int $userId = null, bool $exact = false, bool $testData = false, ?string $reason = null): ?SparePartStock
    {
        $fields = [];
        if (array_key_exists('location', $data) && ($exact || self::squash($data['location']) !== '')) {
            $fields['location'] = self::squash($data['location']) ?: null;
        }
        foreach (['quantity_on_hand', 'min_stock'] as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if ($value === null || $value === '') {
                if ($exact) {
                    $fields[$key] = null;
                }

                continue;
            }
            $fields[$key] = (float) $value;
        }
        if ($fields === []) {
            return SparePartStock::query()->where(['spare_part_id' => $part->id, 'site_id' => $siteId])->first();
        }

        return DB::transaction(function () use ($part, $siteId, $fields, $userId, $testData, $reason) {
            $keys = ['spare_part_id' => $part->id, 'site_id' => $siteId];
            // Real numbers replace test ones; a test fill never marks real numbers as test data.
            $testRow = $testData && SparePartStock::query()->where($keys)->value('is_test_data') !== false;
            if (array_key_exists('quantity_on_hand', $fields)) {
                $this->stock->count($part, $siteId, $fields['quantity_on_hand'], $testData ? StockService::REASON_TEST_DATA : $reason, $userId);
                unset($fields['quantity_on_hand']);
            }
            $stock = SparePartStock::query()->firstOrNew($keys);
            $stock->fill($fields + ['updated_by' => $userId]);
            $stock->is_test_data = $testRow;
            $stock->save();

            return $stock;
        });
    }

    /** @param  array<string, mixed>  $data */
    private function formReason(array $data): string
    {
        return self::squash($data['stock_reason'] ?? null) ?: StockService::REASON_PARTS_FORM;
    }

    /**
     * The number on the shelf is changed by who counts (warehouse.count). For anyone else the machine's
     * form may only send back the number it shows, as the installed app does with every save.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withoutCount(array $data, SparePart $part, int $siteId, User $user): array
    {
        if (! array_key_exists('quantity_on_hand', $data) || $user->can(PermissionEnum::WAREHOUSE_COUNT)) {
            return $data;
        }
        $now = SparePartStock::query()->where(['spare_part_id' => $part->id, 'site_id' => $siteId])->first()?->quantity_on_hand;
        $sent = $data['quantity_on_hand'] === null || $data['quantity_on_hand'] === '' ? null : round((float) $data['quantity_on_hand'], 2);
        if ($sent !== null && $sent !== $now) {
            throw ValidationException::withMessages(['quantity_on_hand' => 'The stock on hand is counted in the warehouse. Leave it as it is, or open the form again if it moved since.']);
        }
        unset($data['quantity_on_hand']);

        return $data;
    }

    /**
     * A supplier of a part, found again by name in the company's list.
     *
     * @param  array<string, mixed>  $data  supplier_part_number, lead_time, is_preferred
     */
    public function saveSupplier(SparePart $part, string $name, array $data = [], bool $testData = false): SparePartSupplier
    {
        $name = self::squash($name);
        if ($name === '') {
            throw ValidationException::withMessages(['supplier' => 'The supplier\'s name is required.']);
        }

        $supplier = Supplier::query()->firstOrCreate(
            ['company_id' => $part->company_id, 'name_key' => mb_strtolower($name)],
            ['name' => mb_substr($name, 0, 150), 'is_test_data' => $testData],
        );
        if (! $testData && $supplier->is_test_data) {
            $supplier->update(['is_test_data' => false]);
        }

        $link = SparePartSupplier::query()->firstOrNew(['spare_part_id' => $part->id, 'supplier_id' => $supplier->id]);
        $link->fill($this->filled($data, ['supplier_part_number', 'lead_time', 'is_preferred']));
        $link->is_test_data = $testData && (! $link->exists || $link->is_test_data);
        $link->save();

        return $link;
    }

    public function removePlace(AssetSparePart $place): void
    {
        $place->delete();
    }

    /**
     * The machine's parts list, with each part's stock at the machine's site and its suppliers.
     * A machine's list holds its own rows and those of its units and components.
     *
     * @return Collection<int, AssetSparePart>
     */
    public function listFor(Asset $machine, bool $withChildren = true): Collection
    {
        return $this->listQuery($machine, $withChildren)->get();
    }

    /**
     * One page of a machine's list. A machine can carry thousands of parts, so the screens page
     * and search here instead of loading the whole list. The search looks in the part number,
     * description, maker, assembly number, assembly group and position.
     */
    public function pageFor(Asset $machine, ?string $search, int $perPage, bool $withChildren = true): LengthAwarePaginator
    {
        $page = $this->listQuery($machine, $withChildren)
            ->when($search !== null && trim($search) !== '', function (Builder $q) use ($search) {
                $like = '%' . addcslashes(trim((string) $search), '%_\\') . '%';
                $q->where(fn (Builder $w) => $w
                    ->where('assembly_no', 'like', $like)
                    ->orWhere('assembly_group', 'like', $like)
                    ->orWhere('position', 'like', $like)
                    ->orWhereHas('sparePart', fn (Builder $p) => $p
                        ->where('part_number', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('maker', 'like', $like)));
            })
            ->paginate($perPage);
        $this->stock->loadReserved($page->getCollection()->map(fn (AssetSparePart $place) => $place->sparePart), (int) $machine->site_id);

        return $page;
    }

    private function listQuery(Asset $machine, bool $withChildren): Builder
    {
        $assetIds = $withChildren ? $this->assetIdsUnder($machine) : [$machine->id];

        return AssetSparePart::query()
            ->whereIn('asset_id', $assetIds)
            ->with([
                'asset:id,name,serial_number,industrial_level,site_id',
                'sparePart.stocks' => fn ($q) => $q->where('site_id', $machine->site_id),
                'sparePart.supplierLinks.supplier:id,name',
            ])
            ->orderBy('assembly_no')->orderBy('assembly_group')->orderBy('position')->orderBy('id');
    }

    /**
     * The asset and every unit and component under it (five levels at most, as the parts rule).
     *
     * @return list<int>
     */
    public function assetIdsUnder(Asset $asset): array
    {
        $ids = [(int) $asset->id];
        $level = [(int) $asset->id];
        for ($depth = 0; $level !== [] && $depth < 5; $depth++) {
            $level = Asset::query()->whereIn('parent_id', $level)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $ids = array_merge($ids, $level);
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function filled(array $data, array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if (is_string($value)) {
                $value = self::squash($value);
            }
            if ($value === null || $value === '') {
                continue;
            }
            $out[$field] = $value;
        }

        return $out;
    }
}
