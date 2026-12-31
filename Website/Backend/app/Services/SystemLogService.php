<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\WorkOrder;
use App\Repositories\SystemLogRepository;
use App\Support\Audit\AuditAlerts;
use App\Support\Audit\AuditSource;
use App\Support\WorkOrderExecution;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SystemLogService extends BaseService
{
    public function __construct(private SystemLogRepository $systemLogRepository)
    {
        parent::__construct($systemLogRepository);
    }

    /**
     * Writes one line of the log at once, inside the transaction of the change.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
        ?int $actorId = null,
        ?string $actorType = null,
        ?int $siteId = null,
        ?int $companyId = null,
    ): void {
        $request = request();
        $ip = $request?->ip();
        $userAgent = $request?->userAgent();

        if ($actorId !== null && $actorType === null) {
            $actorType = User::class;
        }

        if ($actorId === null && ($signedIn = $request?->user() ?? Auth::user()) !== null) {
            $actorId = $signedIn->id;
            $actorType = User::class;
        }

        // Step 5.3: a job acts for whoever asked for it; otherwise it is the system, by name (A6).
        if ($actorId === null && ($actorId = AuditSource::actorId()) !== null) {
            $actorType = User::class;
        }
        if ($actorId === null && ($source = AuditSource::name()) !== null) {
            $metadata = [...($metadata ?? []), 'source' => $source];
        }

        if ($companyId === null && $siteId !== null) {
            // P1-39 (PERF-14): a site never moves to another company (D12), so the lookup is kept.
            $companyId = app(\App\Support\SiteCompanyLookup::class)->companyId((int) $siteId);
        }

        // P1-18: "by X on behalf of Y" on work-order rows written while acting for the assignee.
        $metadata = app(WorkOrderExecution::class)->decorateLogMetadata($subjectType, $subjectId, $metadata);

        $payload = [
            'uuid' => (string) Str::uuid(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'actor_id' => $actorId,
            'actor_type' => $actorType,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata,
            'site_id' => $siteId,
            'company_id' => $companyId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'created_at' => now(),
        ];

        // Step 5.3: in the transaction of the change itself, so neither exists without the other.
        AuditAlerts::about(SystemLog::query()->create($payload));
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function recordForSubject(
        string $action,
        Model $subject,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
        ?int $actorId = null,
        ?string $actorType = null,
    ): void {
        $siteId = null;
        if ($subject instanceof WorkOrder || $subject instanceof Asset) {
            $siteId = $subject->site_id ? (int) $subject->site_id : null;
        } elseif ($subject instanceof Site) {
            $siteId = (int) $subject->getKey();
        }

        $this->record(
            $action,
            $subject::class,
            (int) $subject->getKey(),
            $oldValues,
            $newValues,
            $metadata,
            $actorId,
            $actorType,
            $siteId,
            null
        );
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function diffAttributeSnapshots(array $before, array $after): array
    {
        $old = [];
        $new = [];
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));

        foreach ($keys as $key) {
            $a = $before[$key] ?? null;
            $b = $after[$key] ?? null;
            if ($this->normalizedJson($a) !== $this->normalizedJson($b)) {
                $old[$key] = $a;
                $new[$key] = $b;
            }
        }

        return [$old, $new];
    }

    private function normalizedJson(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DateTimeInterface::ATOM);
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);

        return $encoded === false ? serialize($value) : $encoded;
    }

    /**
     * Latest audit rows where the user is the actor (performed the action).
     *
     * @return Collection<int, SystemLog>
     */
    public function recentForUser(int $userId, int $limit = 25): Collection
    {
        return SystemLog::query()
            ->forEveryone()
            ->where('actor_type', User::class)
            ->where('actor_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
