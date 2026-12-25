<?php

namespace App\Services;

use App\Enums\AssetDomainEnum;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Incident;
use Illuminate\Validation\ValidationException;

/**
 * CLS-05 (IC-12): the machine, building and floor on an incident.
 *
 * All three are optional and belong to the incident's site. The machine must be an Industrial
 * asset (owner's rule: new industrial features don't touch Facility). A link that is already
 * saved is not checked again, so an old incident can still be edited after its machine moved.
 */
class IncidentLinks
{
    private const FIELDS = ['asset_id', 'building_id', 'floor_id'];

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

        if (isset($data['asset_id']) && ($moved || $this->changes($data, 'asset_id', $incident))) {
            $this->assertMachine($data['asset_id'], $siteId);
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

    private function assertMachine(int $assetId, int $siteId): void
    {
        $asset = Asset::query()->whereKey($assetId)->where('site_id', $siteId)->first(['id', 'asset_domain']);

        if (! $asset) {
            throw ValidationException::withMessages(['asset_id' => __('messages.incident.machine_not_at_site')]);
        }
        if ((int) $asset->asset_domain !== AssetDomainEnum::INDUSTRIAL) {
            throw ValidationException::withMessages(['asset_id' => __('messages.incident.machine_not_industrial')]);
        }
    }
}
