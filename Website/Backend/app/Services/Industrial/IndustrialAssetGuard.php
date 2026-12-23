<?php

namespace App\Services\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Models\Asset;
use App\Models\ProductionLine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * V7 / CAFM Industrial, S1 (docs/v7/S1-asset-type.md).
 *
 * Rules for the asset domain (facility / industrial) that need the asset's site and its
 * existing state, so they run in the controller after the site is resolved, not in the
 * FormRequest. Every refusal is a 422 with the field that caused it.
 */
class IndustrialAssetGuard
{
    /** Fields that only an industrial asset may carry. */
    public const INDUSTRIAL_FIELDS = [
        'parent_id',
        'industrial_level',
        'production_line_id',
        'line_area',
        'line_position',
        'criticality',
    ];

    /** Fields a unit or component takes from its machine instead of carrying them. */
    public const MACHINE_ONLY_FIELDS = [
        'production_line_id',
        'line_area',
        'line_position',
    ];

    /**
     * Check and complete the data of a create ($existing null) or an update.
     * Sets asset_domain (facility by default) and clears fields that no longer apply.
     *
     * @param  array<string, mixed>  $data  validated request data, changed in place
     *
     * @throws ValidationException
     */
    public function prepare(array &$data, ?Asset $existing = null): void
    {
        $domain = (int) ($data['asset_domain'] ?? $existing?->asset_domain ?? AssetDomainEnum::FACILITY);
        $data['asset_domain'] = $domain;

        $siteId = $data['site_id'] ?? $existing?->site_id;
        $siteId = $siteId !== null ? (int) $siteId : null;

        $errors = $domain === AssetDomainEnum::INDUSTRIAL
            ? $this->checkIndustrial($data, $existing, $siteId)
            : $this->checkFacility($data, $existing);

        // Owner decision (Dec 22): no Industrial asset on a Facility-only site.
        if ($domain === AssetDomainEnum::INDUSTRIAL) {
            $errors = app(SiteDomainGuard::class)->assetErrors($domain, $siteId) + $errors;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * A machine or unit that still has units or components can't be deleted.
     *
     * @throws ValidationException
     */
    public function assertCanDelete(Asset $asset): void
    {
        if ($asset->children()->exists()) {
            throw ValidationException::withMessages([
                'asset' => 'This asset has units or components. Delete or move them first.',
            ]);
        }
    }

    /**
     * Asset list filter by production line: machines on the line and their units and components.
     */
    public function applyListFilters(Request $request, Builder $query): void
    {
        $lineId = $request->input('production_line_id');
        if ($lineId === null || $lineId === '') {
            return;
        }

        $lineId = (int) $lineId;
        $query->where(function (Builder $q) use ($lineId) {
            $q->where('production_line_id', $lineId)
                ->orWhereHas('parent', function (Builder $parent) use ($lineId) {
                    $parent->where('production_line_id', $lineId)
                        ->orWhereHas('parent', fn (Builder $machine) => $machine->where('production_line_id', $lineId));
                });
        });
    }

    /**
     * @return array<string, string>
     */
    private function checkFacility(array &$data, ?Asset $existing): array
    {
        $errors = [];

        foreach (self::INDUSTRIAL_FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                $errors[$field] = 'Only an industrial asset can have this field.';
            }
        }

        if ($existing && $existing->isIndustrial() && $existing->children()->exists()) {
            $errors['asset_domain'] = 'This asset has units or components. Move or delete them before making it a facility asset.';
        }

        if ($errors === []) {
            foreach (self::INDUSTRIAL_FIELDS as $field) {
                $data[$field] = null;
            }
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    private function checkIndustrial(array &$data, ?Asset $existing, ?int $siteId): array
    {
        $errors = [];
        $value = fn (string $field) => array_key_exists($field, $data)
            ? $data[$field]
            : ($existing?->isIndustrial() ? $existing->{$field} : null);

        $level = $value('industrial_level');
        if ($level === null || $level === '') {
            return ['industrial_level' => 'Choose the level of an industrial asset: machine, unit or component.'];
        }
        $level = (int) $level;
        $data['industrial_level'] = $level;

        $parentId = $value('parent_id');
        $parentId = ($parentId === null || $parentId === '') ? null : (int) $parentId;

        if ($level === IndustrialLevelEnum::MACHINE) {
            if ($parentId !== null) {
                $errors['parent_id'] = 'A machine has no parent.';
            }
        } elseif ($parentId === null) {
            $errors['parent_id'] = $level === IndustrialLevelEnum::UNIT
                ? 'A unit needs its machine.'
                : 'A component needs its machine or unit.';
        } else {
            $errors += $this->checkParent($parentId, $level, $existing, $siteId);
        }
        $data['parent_id'] = $parentId;

        if ($level === IndustrialLevelEnum::MACHINE) {
            $lineId = $value('production_line_id');
            if ($lineId !== null && $lineId !== '') {
                $line = ProductionLine::query()->find((int) $lineId);
                if (! $line || ($siteId !== null && (int) $line->site_id !== $siteId)) {
                    $errors['production_line_id'] = 'The line must belong to the same site as the machine.';
                }
            }
        } else {
            foreach (self::MACHINE_ONLY_FIELDS as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                    $errors[$field] = 'Units and components take this from their machine.';
                }
                $data[$field] = null;
            }
        }

        if ($existing && $existing->children()->exists()) {
            $errors += $this->checkChildrenStillFit($existing, $level, $siteId);
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    private function checkParent(int $parentId, int $level, ?Asset $existing, ?int $siteId): array
    {
        if ($existing && $parentId === (int) $existing->id) {
            return ['parent_id' => 'An asset can\'t be its own parent.'];
        }

        $parent = Asset::query()->find($parentId);
        if (! $parent) {
            return ['parent_id' => 'The parent asset was not found.'];
        }
        if ($siteId !== null && (int) $parent->site_id !== $siteId) {
            return ['parent_id' => 'The parent must be on the same site.'];
        }
        if (! $parent->isIndustrial()) {
            return ['parent_id' => 'The parent must be an industrial asset.'];
        }

        $allowed = IndustrialLevelEnum::allowedParentLevels()[$level] ?? [];
        if (! in_array((int) $parent->industrial_level, $allowed, true)) {
            return ['parent_id' => $level === IndustrialLevelEnum::UNIT
                ? 'A unit\'s parent must be a machine.'
                : 'A component\'s parent must be a machine or a unit.'];
        }

        return [];
    }

    /**
     * An asset with children keeps its site and a level its children accept.
     *
     * @return array<string, string>
     */
    private function checkChildrenStillFit(Asset $existing, int $newLevel, ?int $siteId): array
    {
        $errors = [];

        if ($siteId !== null && $siteId !== (int) $existing->site_id) {
            $errors['site_id'] = 'This asset has units or components on its site. Move them first.';
        }

        $childLevels = $existing->children()->distinct()->pluck('industrial_level')->filter()->map(fn ($l) => (int) $l);
        foreach ($childLevels as $childLevel) {
            if (! in_array($newLevel, IndustrialLevelEnum::allowedParentLevels()[$childLevel] ?? [], true)) {
                $errors['industrial_level'] = 'This asset has units or components that need it to stay at its level.';

                break;
            }
        }

        return $errors;
    }
}
