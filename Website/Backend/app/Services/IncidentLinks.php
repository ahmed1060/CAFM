<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Floor;
use App\Models\Incident;
use Illuminate\Validation\ValidationException;

/**
 * CLS-05 (IC-12): the building and floor on an incident.
 *
 * Both are optional and belong to the incident's site. A link that is already saved is not
 * checked again, so an old incident can still be edited after its building was deleted. The
 * machine on an incident is the Industrial version's (its `asset_id` column stays empty here).
 */
class IncidentLinks
{
    private const FIELDS = ['building_id', 'floor_id'];

    /**
     * @param  array<string, mixed>  $data  create or update data, changed in place
     *
     * @throws ValidationException
     */
    public function prepare(array &$data, ?Incident $incident = null): void
    {
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = empty($data[$field]) ? null : (int) $data[$field];
            }
        }

        $siteId = (int) (array_key_exists('site_id', $data) ? $data['site_id'] : $incident?->site_id);

        // Moved to another site: what isn't sent again belonged to the old one.
        $moved = $incident !== null && $siteId !== (int) $incident->site_id;
        if ($moved) {
            $data += array_fill_keys(self::FIELDS, null);
        }

        // Another building and no floor sent: the old floor is in the old building.
        if ($incident !== null && ! array_key_exists('floor_id', $data) && $this->changes($data, 'building_id', $incident)) {
            $data['floor_id'] = null;
        }

        if (isset($data['building_id']) && ($moved || $this->changes($data, 'building_id', $incident))
            && ! Building::query()->whereKey($data['building_id'])->where('site_id', $siteId)->exists()) {
            throw ValidationException::withMessages(['building_id' => __('messages.incident.building_not_at_site')]);
        }

        if (isset($data['floor_id'])
            && ($moved || $this->changes($data, 'floor_id', $incident) || $this->changes($data, 'building_id', $incident))) {
            $buildingId = array_key_exists('building_id', $data) ? $data['building_id'] : $incident?->building_id;
            if ($buildingId === null
                || ! Floor::query()->whereKey($data['floor_id'])->where('building_id', $buildingId)->exists()) {
                throw ValidationException::withMessages(['floor_id' => __('messages.incident.floor_not_in_building')]);
            }
        }
    }

    /** @param  array<string, mixed>  $data */
    private function changes(array $data, string $field, ?Incident $incident): bool
    {
        return array_key_exists($field, $data) && $data[$field] !== $incident?->{$field};
    }
}
