<?php

namespace App\Support;

use App\Models\Building;
use App\Models\Floor;
use App\Models\Unit;
use Illuminate\Validation\Validator;

class LocationHierarchy
{
    /**
     * Normalize work-order location fields from unit/floor selection.
     *
     * @param  array<string, mixed>  $data
     */
    public static function normalizeWorkOrderLocation(array &$data): void
    {
        if (! empty($data['unit_id'])) {
            $unit = Unit::query()->find((int) $data['unit_id']);
            if ($unit) {
                $data['building_id'] = $unit->building_id;
                $data['floor_id'] = $unit->floor_id;
                if (empty($data['site_id'])) {
                    $data['site_id'] = $unit->site_id;
                }
            }

            return;
        }

        if (! empty($data['floor_id']) && empty($data['building_id'])) {
            $floor = Floor::query()->find((int) $data['floor_id']);
            if ($floor) {
                $data['building_id'] = $floor->building_id;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function validateWorkOrderLocation(Validator $validator, array $data): void
    {
        $unitId = isset($data['unit_id']) ? (int) $data['unit_id'] : null;
        $floorId = array_key_exists('floor_id', $data) && $data['floor_id'] !== null && $data['floor_id'] !== ''
            ? (int) $data['floor_id']
            : null;
        $buildingId = isset($data['building_id']) ? (int) $data['building_id'] : null;
        $siteId = isset($data['site_id']) ? (int) $data['site_id'] : null;

        if ($siteId && $buildingId && ! Building::query()->whereKey($buildingId)->where('site_id', $siteId)->exists()) {
            $validator->errors()->add('building_id', 'The selected building does not belong to the site.');
        }

        if ($unitId) {
            $unit = Unit::query()->find($unitId);
            if (! $unit) {
                return;
            }

            if ($buildingId !== null && $buildingId !== 0 && $buildingId !== $unit->building_id) {
                $validator->errors()->add('building_id', 'The selected building does not match the unit.');
            }

            if ($siteId !== null && $siteId !== 0 && $siteId !== $unit->site_id) {
                $validator->errors()->add('site_id', 'The selected site does not match the unit.');
            }

            if ($unit->floor_id === null) {
                if ($floorId !== null) {
                    $validator->errors()->add('floor_id', 'This unit is not on a floor; leave floor empty.');
                }
            } elseif ($floorId !== null && $floorId !== $unit->floor_id) {
                $validator->errors()->add('floor_id', 'The selected floor does not match the unit.');
            }

            return;
        }

        if ($floorId) {
            $floor = Floor::query()->find($floorId);
            if (! $floor) {
                return;
            }

            if ($buildingId !== null && $buildingId !== 0 && $buildingId !== $floor->building_id) {
                $validator->errors()->add('floor_id', 'The selected floor does not belong to the building.');
            }

            if ($siteId && (int) $floor->building?->site_id !== $siteId) {
                $validator->errors()->add('floor_id', 'The selected floor does not belong to the site.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function validateUnitPlacement(Validator $validator, array $data, ?Unit $existing = null): void
    {
        $buildingId = (int) ($data['building_id'] ?? $existing?->building_id ?? 0);
        $floorId = array_key_exists('floor_id', $data)
            ? ($data['floor_id'] === null || $data['floor_id'] === '' ? null : (int) $data['floor_id'])
            : $existing?->floor_id;
        $siteId = (int) ($data['site_id'] ?? $existing?->site_id ?? 0);

        if ($floorId) {
            $floor = Floor::query()->find($floorId);
            if (! $floor) {
                return;
            }

            if ($buildingId && $floor->building_id !== $buildingId) {
                $validator->errors()->add('floor_id', 'The selected floor does not belong to the building.');
            }

            if ($siteId) {
                $floor->loadMissing('building');
                if ($floor->building && (int) $floor->building->site_id !== $siteId) {
                    $validator->errors()->add('site_id', 'The selected site does not match the building.');
                }
            }
        }
    }
}
