<?php

namespace App\Support\Audit;

use App\Enums\SystemLogAction;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetMedia;
use App\Models\Building;
use App\Models\Checklist;
use App\Models\ChecklistTaskGroup;
use App\Models\Company;
use App\Models\CompanyDefaultSla;
use App\Models\Department;
use App\Models\DepartmentCategory;
use App\Models\Floor;
use App\Models\ImportBatch;
use App\Models\Incident;
use App\Models\IncidentMedia;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkPermit;
use App\Models\WorkPermitTask;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

/** The areas people filter the activity log by. Their names are in lang/{en,ar}/audit.php. */
class AuditAreas
{
    private const SIGN_IN = [
        SystemLogAction::SIGNED_IN, SystemLogAction::SIGN_IN_FAILED, SystemLogAction::SIGN_IN_LOCKED, SystemLogAction::SIGNED_OUT,
        SystemLogAction::SESSION_ENDED, SystemLogAction::PASSWORD_CHANGED, SystemLogAction::PASSWORD_RESET_REQUESTED,
        SystemLogAction::USER_SIGN_IN_UNLOCKED,
    ];

    private const RECORDS = [
        'users' => [User::class, Role::class],
        'clients' => [Company::class, Site::class, Building::class, Floor::class, Unit::class, Zone::class],
        'settings' => [Department::class, DepartmentCategory::class, AssetCategory::class, SiteServiceSla::class, CompanyDefaultSla::class],
        'assets' => [Asset::class, AssetMedia::class],
        'work_orders' => [WorkOrder::class],
        'ppm' => [PpmPlan::class, Checklist::class, ChecklistTaskGroup::class, MaintenanceTask::class],
        'imports' => [ImportBatch::class],
        'safety' => [Incident::class, IncidentMedia::class, WorkPermit::class, WorkPermitTask::class],
    ];

    /** @return list<string> */
    public static function names(): array
    {
        return ['sign_in', ...array_keys(self::RECORDS), 'exports'];
    }

    public static function filter(Builder $query, string $area): void
    {
        match ($area) {
            'sign_in' => $query->whereIn('action', self::SIGN_IN),
            'exports' => $query->where('action', SystemLogAction::DATA_EXPORTED),
            default => $query->whereIn('subject_type', self::RECORDS[$area])->whereNotIn('action', self::SIGN_IN),
        };
    }

    /** The full name of a record type the screen names in short ("Asset"). */
    public static function record(string $short): ?string
    {
        foreach (self::RECORDS as $classes) {
            foreach ($classes as $class) {
                if (class_basename($class) === $short) {
                    return $class;
                }
            }
        }

        return null;
    }
}
