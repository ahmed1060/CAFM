<?php

namespace App\Support\Audit;

use App\Enums\SystemLogAction;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\Incident;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkPermit;
use App\Services\SystemLogService;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Writes the audit lines of records and of the links between them (step 5.3). */
class AuditTrail
{
    /** Passwords, codes, tokens and keys never reach the log. */
    private const SECRET = '/password|otp|token|secret|api_key/i';

    /** Written by the system itself, on every save or at sign-in. */
    private const NOISE = ['created_at', 'updated_at', 'deleted_at', 'email_verified_at', 'two_factor_verified_at', 'fcm_token_last_used_at', 'active_email', 'active_employee_id', 'uuid', 'stored_path', 'queue_batch_id'];

    private const PARENTS = [
        'building_id' => Building::class, 'asset_id' => Asset::class, 'checklist_id' => Checklist::class,
        'incident_id' => Incident::class, 'work_permit_id' => WorkPermit::class, 'department_id' => Department::class,
    ];

    /** @var array<class-string, array<int, array{0: ?int, 1: ?int}>> an import asks for the same parent again and again */
    private array $places = [];

    /** Changes of links under way: only the outermost writes a line. */
    private int $linking = 0;

    public function __construct(private SystemLogService $logs)
    {
    }

    /** The change and its line in one transaction. */
    public function together(ConnectionInterface $connection, Closure $change): mixed
    {
        return $connection->transactionLevel() > 0 ? $change() : $connection->transaction($change);
    }

    public function recordChanged(string $event, Model $model): void
    {
        $old = $new = null;
        if ($event === SystemLogAction::RECORD_UPDATED) {
            // The site a person is looking at, changed by themselves, is not a change of their account.
            $ignore = $model instanceof User && (int) $model->getKey() === (int) Auth::id() ? ['current_site_id'] : [];
            $changed = array_diff(array_keys($this->values($model, $model->getChanges())), $ignore);
            if ($model->wasChanged('password')) {
                $this->write(SystemLogAction::PASSWORD_CHANGED, $model);
            }
            if ($changed === []) {
                return;
            }
            $old = array_intersect_key($this->values($model, $model->getRawOriginal()), array_flip($changed));
            $new = array_intersect_key($this->values($model, $model->getAttributes()), array_flip($changed));
        } elseif ($event === SystemLogAction::RECORD_CREATED) {
            $new = array_filter($this->values($model, $model->getAttributes()), fn ($value) => $value !== null);
        } elseif ($event === SystemLogAction::RECORD_DELETED) {
            $old = array_filter($this->values($model, $model->getAttributes()), fn ($value) => $value !== null);
        }

        $this->write($event, $model, $old, $new);
    }

    /**
     * Runs a change of the links of a record (a user's sites, a role's permissions) and logs which
     * were added and which taken away.
     *
     * @param  Closure(): array<int, int|string>  $links  the ids or names linked now
     * @param  array<string, mixed>  $about  what else the line says, such as the reason
     */
    public function links(Model $model, string $name, Closure $links, Closure $change, string $action = SystemLogAction::LINKS_CHANGED, array $about = []): mixed
    {
        if ($this->linking > 0) {
            return $change();
        }

        $this->linking++;

        try {
            return $this->together(DB::connection(), function () use ($model, $name, $links, $change, $action, $about) {
                $before = $links();
                $result = $change();
                $after = $links();
                $removed = array_values(array_diff($before, $after));
                $added = array_values(array_diff($after, $before));
                if ($added !== [] || $removed !== []) {
                    $this->write($action, $model, $removed === [] ? null : [$name => $removed], ($added === [] ? [] : [$name => $added]) + $about ?: null);
                }

                return $result;
            });
        } finally {
            $this->linking--;
        }
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     * @param  array<string, mixed>  $metadata
     */
    public function write(string $action, ?Model $model, ?array $old = null, ?array $new = null, array $metadata = [], ?int $actorId = null): void
    {
        [$siteId, $companyId] = $model ? $this->place($model) : [null, null];
        $name = $model ? $this->nameOf($model) : null;

        $this->logs->record(
            $action,
            $model ? $model::class : null,
            $model ? (int) $model->getKey() : null,
            $old,
            $new,
            array_filter([...$metadata, 'name' => $name], fn ($value) => $value !== null) ?: null,
            $actorId,
            null,
            $siteId,
            $companyId,
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function values(Model $model, array $attributes): array
    {
        $values = [];
        foreach ($attributes as $key => $value) {
            if (in_array($key, self::NOISE, true) || preg_match(self::SECRET, $key)) {
                continue;
            }
            $values[$key] = match (true) {
                $model->hasCast($key, ['date', 'immutable_date']) && $value !== null => substr((string) $value, 0, 10),
                is_string($value) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $value) === 1, $value instanceof \DateTimeInterface => Carbon::parse($value)->toIso8601String(),
                // Translated names and lists are kept as JSON text in the table.
                is_string($value) && preg_match('/^[\[{]/', $value) === 1 => json_decode($value, true) ?? $value,
                default => $value,
            };
        }

        return $values;
    }

    /** @return array{0: ?int, 1: ?int} site and company */
    private function place(Model $model): array
    {
        $attributes = $model->getAttributes();
        $site = match (true) {
            $model instanceof Site => $model->getKey(),
            $model instanceof User => $attributes['current_site_id'] ?? null,
            default => $attributes['site_id'] ?? null,
        };
        $company = $model instanceof Company ? $model->getKey() : ($attributes['company_id'] ?? null);

        // A floor has no site of its own: its building has one.
        if ($site === null && $company === null) {
            foreach (self::PARENTS as $key => $parent) {
                if (isset($attributes[$key])) {
                    return $this->places[$parent][(int) $attributes[$key]] ??= ($found = $parent::withoutGlobalScopes()->find($attributes[$key])) ? $this->place($found) : [null, null];
                }
            }
        }

        return [$site !== null ? (int) $site : null, $company !== null ? (int) $company : null];
    }

    /** What people call the record, kept on the line because the record can be deleted later. */
    private function nameOf(Model $model): array|string|null
    {
        if ($model instanceof User) {
            return trim(implode(' ', array_filter([$model->first_name, $model->last_name]))) ?: $model->email;
        }
        $values = $this->values($model, $model->getAttributes());
        foreach (['name', 'title', 'incident_number', 'original_filename', 'file_name', 'code'] as $key) {
            if (! empty($values[$key])) {
                return $values[$key];
            }
        }

        return null;
    }
}
