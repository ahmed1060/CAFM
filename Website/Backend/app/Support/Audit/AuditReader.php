<?php

namespace App\Support\Audit;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Building;
use App\Models\Checklist;
use App\Models\ChecklistTaskGroup;
use App\Models\Company;
use App\Models\Department;
use App\Models\DepartmentCategory;
use App\Models\Floor;
use App\Models\Incident;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkPermit;
use App\Support\EnumCatalog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

/**
 * Turns the lines of the audit log into what a person reads (step 5.3): "Priority: Low → High",
 * not a column name and two numbers, in the reader's language.
 */
class AuditReader
{
    /** Which record a number in a field points to. */
    private const POINTS_TO = [
        'company_id' => Company::class,
        'site_id' => Site::class, 'current_site_id' => Site::class, 'sites' => Site::class, 'assignedSites' => Site::class,
        'department_id' => Department::class, 'departments' => Department::class, 'assignedDepartments' => Department::class,
        'department_category_id' => DepartmentCategory::class,
        'category_id' => AssetCategory::class, 'asset_category_id' => AssetCategory::class, 'parent_id' => AssetCategory::class,
        'asset_categories' => AssetCategory::class,
        'building_id' => Building::class, 'floor_id' => Floor::class, 'unit_id' => Unit::class,
        'asset_id' => Asset::class, 'assets' => Asset::class,
        'checklist_id' => Checklist::class, 'checklists' => Checklist::class, 'task_group_id' => ChecklistTaskGroup::class,
        'ppm_plan_id' => PpmPlan::class, 'work_permit_id' => WorkPermit::class, 'incident_id' => Incident::class,
        'admin_id' => User::class, 'site_manager_id' => User::class, 'assigned_to' => User::class, 'created_by' => User::class,
        'updated_by' => User::class, 'reported_by' => User::class, 'reported_by_id' => User::class, 'uploaded_by' => User::class,
        'archived_by' => User::class,
    ];

    /** Which fixed list a value comes from: by record and field, or by field alone. */
    private const LISTS = [
        'Asset.status' => 'asset_status', 'Company.industry' => 'company_industry', 'Company.type' => 'company_type',
        'Site.contract_type' => 'contract_type', 'Site.status' => 'site_status', 'Site.site_type' => 'site_type',
        'Site.working_hours_type' => 'working_hours_type', 'PpmPlan.frequency' => 'frequency', 'PpmPlan.status' => 'ppm_plan_status',
        'Checklist.frequency' => 'frequency', 'Incident.classification' => 'incident_classification', 'Incident.severity' => 'incident_severity',
        'Incident.status' => 'incident_status', 'Incident.type' => 'incident_type', 'Unit.status' => 'unit_status', 'User.status' => 'user_status',
        'WorkOrder.status' => 'work_order_status', 'WorkOrder.work_order_type' => 'work_order_type',
        'WorkOrder.maintenance_category' => 'maintenance_category', 'WorkPermit.work_type' => 'work_permit_work_type',
        'WorkPermitTask.work_type' => 'work_permit_work_type', 'WorkPermit.category' => 'safety_category',
        'priority' => 'work_order_priority', 'service_class' => 'service_class', 'service_type' => 'service_type',
    ];

    private const YES_NO = [
        'two_factor_required', 'lock_late_ppm_assignment', 'enable_multi_site_management', 'require_sla_configuration',
        'enable_procurement_integration', 'active', 'required', 'mandatory', 'escalation_required', 'web_access', 'mobile_access',
        'is_system', 'paused_by_site_archive',
    ];

    /** @var array<class-string, array<int, string>> */
    private array $names = [];

    /** @var array<string, array<int|string, string>>|null */
    private ?array $lists = null;

    /**
     * Reads the names behind every number on these lines at once.
     *
     * @param  iterable<SystemLog>  $logs
     */
    public function prepare(iterable $logs): self
    {
        $wanted = [];
        foreach ($logs as $log) {
            // A work order's lines hold what changed, not its number.
            if (in_array($log->subject_type, [WorkOrder::class, Asset::class], true) && ! isset($this->names[$log->subject_type][$log->subject_id])) {
                $wanted[$log->subject_type][(int) $log->subject_id] = true;
            }
            foreach ([$log->old_values, $log->new_values] as $values) {
                foreach (is_array($values) ? $values : [] as $field => $value) {
                    foreach (isset(self::POINTS_TO[$field]) ? (array) $value : [] as $id) {
                        if (is_numeric($id) && ! isset($this->names[self::POINTS_TO[$field]][(int) $id])) {
                            $wanted[self::POINTS_TO[$field]][(int) $id] = true;
                        }
                    }
                }
            }
        }

        foreach ($wanted as $class => $ids) {
            foreach ($class::withoutGlobalScopes()->whereKey(array_keys($ids))->get() as $record) {
                $this->names[$class][(int) $record->getKey()] = $this->nameOf($record);
            }
        }

        return $this;
    }

    /** @return list<array{field: string, label: string, from: string|array|null, to: string|array|null}> */
    public function changes(SystemLog $log): array
    {
        $old = is_array($log->old_values) ? $log->old_values : [];
        $new = is_array($log->new_values) ? $log->new_values : [];
        $record = class_basename((string) $log->subject_type);

        $changes = [];
        foreach (array_keys($old + $new) as $field) {
            if ($field === 'id' || ($old[$field] ?? null) === ($new[$field] ?? null)) {
                continue;
            }
            $changes[] = [
                'field' => $field,
                'label' => $this->label($field),
                'from' => $this->value($record, $field, $old[$field] ?? null),
                'to' => $this->value($record, $field, $new[$field] ?? null),
            ];
        }
        // Which part it was, on the lines that hold only its status.
        if (isset($log->metadata['work_order_part_id'], $log->metadata['description']) && ! array_key_exists('part_name', $new + $old)) {
            $changes[] = ['field' => 'part_name', 'label' => $this->label('part_name'), 'from' => null, 'to' => (string) $log->metadata['description']];
        }

        return $changes;
    }

    /** What the line is about: "Asset: Pump 3". */
    public function subject(SystemLog $log): array
    {
        $type = class_basename((string) $log->subject_type);
        $values = ($log->new_values ?? []) + ($log->old_values ?? []);
        $name = $log->metadata['name'] ?? $values['wo_number'] ?? $values['name'] ?? $values['title'] ?? $log->metadata['email']
            ?? $this->names[$log->subject_type][$log->subject_id] ?? $log->metadata['what'] ?? null;

        return [
            'type' => $type ?: null,
            'type_label' => $type ? $this->words("audit.subjects.$type", $type) : null,
            'id' => $log->subject_id,
            'name' => $type === 'Role' ? $this->words("audit.roles.$name", (string) $name) : $this->text($name),
        ];
    }

    private function label(string $field): string
    {
        return $this->words("audit.fields.$field", Str::headline(preg_replace('/_id$/', '', $field)));
    }

    private function value(string $record, string $field, mixed $value): string|array|null
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }
        if (isset(self::POINTS_TO[$field])) {
            $names = array_map(fn ($id) => $this->names[self::POINTS_TO[$field]][(int) $id] ?? '#'.$id, (array) $value);

            return is_array($value) ? $names : $names[0];
        }
        if ($field === 'roles') {
            return array_map(fn ($role) => $this->words("audit.roles.$role", (string) $role), (array) $value);
        }
        if (in_array($field, self::YES_NO, true)) {
            return $this->words($value ? 'audit.yes' : 'audit.no', '');
        }
        $list = self::LISTS["$record.$field"] ?? self::LISTS[$field] ?? null;
        if ($list !== null && is_scalar($value)) {
            return $this->lists()[$list][$value] ?? (string) $value;
        }

        if (is_string($value) && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d/', $value)) {
            return Carbon::parse($value)->toIso8601String(); // the screen writes it its own way
        }

        return $this->text($value);
    }

    /** A translated name in the reader's language, a plain list as it is, anything else as text. */
    private function text(mixed $value): string|array|null
    {
        if (! is_array($value)) {
            return $value === null ? null : (is_bool($value) ? $this->words($value ? 'audit.yes' : 'audit.no', '') : (string) $value);
        }
        if (array_key_exists('en', $value) || array_key_exists('ar', $value)) {
            return (string) (($value[App::getLocale()] ?? null) ?: ($value['en'] ?? null) ?: ($value['ar'] ?? ''));
        }
        if (array_is_list($value) && array_filter($value, 'is_array') === []) {
            return array_map('strval', $value);
        }

        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function nameOf(object $record): string
    {
        return match (true) {
            $record instanceof User => trim(implode(' ', array_filter([$record->first_name, $record->last_name]))) ?: (string) $record->email,
            $record instanceof WorkOrder => (string) $record->wo_number,
            $record instanceof Incident => (string) ($record->incident_number ?? $record->title),
            default => (string) $record->name,
        };
    }

    /** @return array<string, array<int|string, string>> */
    private function lists(): array
    {
        $language = App::getLocale() === 'ar' ? 'ar' : 'en';

        return $this->lists ??= array_map(
            fn (array $values) => array_column(array_map(fn (array $value) => [$value['id'], $value['name'][$language]], $values), 1, 0),
            EnumCatalog::all(),
        );
    }

    private function words(string $key, string $otherwise): string
    {
        $words = __($key);

        return is_string($words) && $words !== $key ? $words : $otherwise;
    }
}
