<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Concerns\Audited;
use App\Services\ApiTokenRevocation;
use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use Audited;
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if (! $user->current_site_id) {
                return;
            }

            if ($user->wasRecentlyCreated || $user->wasChanged('current_site_id')) {
                $user->syncPrimarySiteMembershipFromCurrentSite();
            }
        });

        // P1-14: a new password, a suspension or a deactivation signs the user out.
        static::updated(function (User $user): void {
            app(ApiTokenRevocation::class)->afterUserUpdated($user);
        });
    }

    /**
     * Ensure site_memberships contains the primary site row for users.current_site_id.
     * Called after registration, admin create, and whenever current_site_id is set or changed.
     */
    public function syncPrimarySiteMembershipFromCurrentSite(): void
    {
        if (! $this->current_site_id) {
            return;
        }

        $this->assignedSites()->syncWithoutDetaching([
            (int) $this->current_site_id => [
                'is_primary' => true,
                'joined_at' => now(),
            ],
        ]);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'employee_id',
        'department_id',
        'company_id',
        'current_site_id',
        'first_name',
        'middle_name',
        'last_name',
        'email',
        'two_factor_verified_at',
        'two_factor_otp_code',
        'two_factor_otp_expires_at',
        'password_reset_otp',
        'password_reset_otp_expires_at',
        'password_reset_token',
        'password_reset_token_expires_at',
        'phone',
        'password',
        'avatar_url',
        'status',
        'web_access',
        'mobile_access',
        'fcm_token',
        'fcm_token_last_used_at',
    ];

    /** Owner decision (Dec 28): a new user works on both unless said otherwise. */
    protected $attributes = [
        'web_access' => true,
        'mobile_access' => true,
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'department_id',
        'status',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'first_name',
        'middle_name',
        'last_name',
        'email',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'password_reset_otp',
        'password_reset_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_system' => 'boolean',
        'email_verified_at' => 'datetime',
        'two_factor_verified_at' => 'datetime',
        'two_factor_otp_expires_at' => 'datetime',
        'password_reset_otp_expires_at' => 'datetime',
        'password_reset_token_expires_at' => 'datetime',
        'password' => 'hashed',
        'status' => 'integer',
        'web_access' => 'boolean',
        'mobile_access' => 'boolean',
        'fcm_token_last_used_at' => 'datetime',
    ];

    /**
     * P1-26 (BE-05): e-mail of the hidden System account. The .invalid domain can never
     * receive mail, so no message can reach anyone through it.
     */
    public const SYSTEM_ACCOUNT_EMAIL = 'system@cafm.invalid';

    /**
     * P1-26 (BE-05): id of the hidden System account shown as the creator of work orders the
     * PPM generator makes. It is made on first use, inactive, with a random password nobody
     * holds, no role, no site and no company. Sign-in and password reset refuse it, and the
     * user screens leave it out.
     */
    public static function systemAccountId(): int
    {
        $id = static::withTrashed()->where('is_system', true)->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        DB::table('users')->insertOrIgnore([
            'first_name' => 'System',
            'last_name' => null,
            'email' => self::SYSTEM_ACCOUNT_EMAIL,
            'password' => Hash::make(Str::random(64)),
            'status' => UserStatusEnum::INACTIVE,
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) static::withTrashed()->where('is_system', true)->value('id');
    }

    /**
     * P1-26: leave the hidden System account out of user lists and counts.
     */
    public function scopeWithoutSystemAccount($query)
    {
        return $query->where($query->getModel()->getTable() . '.is_system', false);
    }

    /**
     * Generate the next available employee ID in format EMP-001, EMP-002, ...
     *
     * Uses withTrashed() so soft-deleted users are included in both the MAX
     * calculation and the uniqueness check — the DB unique index covers all
     * rows regardless of deleted_at, so skipping trashed rows causes conflicts.
     *
     * Starts from MAX(numeric part) + 1 and increments until an unused slot
     * is found, so gaps caused by manual assignments are safely skipped.
     */
    public static function generateNextEmployeeId(): string
    {
        $maxNum = (int) (static::withTrashed()
            ->whereNotNull('employee_id')
            ->where('employee_id', 'like', 'EMP-%')
            ->selectRaw('MAX(CAST(SUBSTRING(employee_id, 5) AS UNSIGNED)) as max_num')
            ->value('max_num') ?? 0);

        do {
            $maxNum++;
            $candidate = 'EMP-' . str_pad((string) $maxNum, 3, '0', STR_PAD_LEFT);
        } while (static::withTrashed()->where('employee_id', $candidate)->exists());

        return $candidate;
    }

    /**
     * Global super admin (bypasses permission checks via Gate::before).
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRoleEnum::SUPER_ADMIN);
    }

    /**
     * Company-level admin role (matrix "Admin"); scoped by company/site, not global.
     */
    public function isCompanyAdmin(): bool
    {
        return $this->hasRole(UserRoleEnum::ADMIN);
    }

    /**
     * Super admin or company admin (e.g. optional site_id filters, changing site_id on update).
     */
    public function isSuperAdminOrCompanyAdmin(): bool
    {
        return $this->isSuperAdmin() || $this->isCompanyAdmin();
    }

    /**
     * Company id from the user's current site (for company-scoped admin actions).
     */
    public function resolveCompanyIdFromContext(): ?int
    {
        if ($this->current_site_id === null) {
            return null;
        }

        return Site::query()->find($this->current_site_id)?->company_id;
    }

    /**
     * Distinct company ids for sites the user can access (memberships / current site).
     *
     * @return list<int>
     */
    public function getCompanyIdsFromAssignedSites(): array
    {
        $siteIds = $this->getAllowedSiteIds() ?? [];
        if ($siteIds === []) {
            return [];
        }

        return Site::query()->whereIn('id', $siteIds)->pluck('company_id')->unique()->values()->all();
    }

    /**
     * Get the site that owns the user (single-site assignment - backward compatibility).
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the sites assigned to this user via site_memberships (multi-site assignment).
     */
    public function assignedSites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'site_memberships')
            ->withPivot('is_primary', 'joined_at')
            ->withTimestamps();
    }

    /**
     * Current (primary) site from site_memberships where is_primary is true.
     * Returns a relation (0 or 1 site). Use currentSite()->first() or $user->currentSite->first() for the single site.
     */
    public function currentSite(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'site_memberships')
            ->withPivot('is_primary', 'joined_at')
            ->withTimestamps()
            ->wherePivot('is_primary', true);
    }

    /**
     * Current site via the user model field (source of truth): users.current_site_id.
     */
    public function currentSiteById(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'current_site_id');
    }

    /**
     * Work orders assigned to this user (as technician).
     */
    public function assignedWorkOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'assigned_to');
    }

    /**
     * Get the primary site for display (first assigned site, or single site, or null).
     * Uses already-loaded relations only; does not trigger extra queries.
     */
    public function getPrimarySite(): ?Site
    {
        if ($this->relationLoaded('assignedSites') && $this->assignedSites->isNotEmpty()) {
            return $this->assignedSites->first();
        }
        if ($this->relationLoaded('site') && $this->site) {
            return $this->site;
        }

        return null;
    }

    /**
     * Get all sites the user has access to (via site_id or site_memberships).
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAllSites()
    {
        $sites = collect();

        // Add single site assignment if exists
        if ($this->site_id && $this->site) {
            $sites->push($this->site);
        }

        // Add multi-site assignments
        $assignedSites = $this->assignedSites()->get();
        foreach ($assignedSites as $site) {
            if (! $sites->contains('id', $site->id)) {
                $sites->push($site);
            }
        }

        return $sites;
    }

    /**
     * Check if user has access to a specific site (Gate `access-site`).
     * Super admin: all sites. Everyone else: site_memberships plus current_site_id when set.
     *
     * @param int $siteId
     * @return bool
     */
    public function hasAccessToSite(int $siteId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array((int) $siteId, $this->getAssignedSiteIdsForListing(), true);
    }

    /**
     * Site IDs for listing sites (dashboard index/export): site_memberships plus current_site_id when set.
     * All roles use this for visibility except super admin (who sees all sites).
     *
     * @return list<int>
     */
    public function getAssignedSiteIdsForListing(): array
    {
        // P1-39 (PERF-14): one column straight from the pivot instead of whole site rows. Not
        // remembered on the user, because sites are assigned and moved within one request.
        $ids = $this->assignedSites()->pluck('sites.id')->map(fn ($id) => (int) $id)->all();

        if ($this->current_site_id !== null) {
            $current = (int) $this->current_site_id;
            if (! in_array($current, $ids, true)) {
                $ids[] = $current;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Get allowed site IDs for list scoping and validation.
     * Super admin: null (meaning "all"). Everyone else: same as {@see getAssignedSiteIdsForListing()}.
     *
     * @return array<int>|null
     */
    public function getAllowedSiteIds(): ?array
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        return $this->getAssignedSiteIdsForListing();
    }

    /**
     * Get the primary department (legacy users.department_id).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Departments assigned to this user via department_user (multi-department).
     */
    public function assignedDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_user')->withTimestamps();
    }

    /**
     * All department IDs for this user (pivot + legacy department_id fallback).
     *
     * @return list<int>
     */
    public function getAssignedDepartmentIds(): array
    {
        if ($this->relationLoaded('assignedDepartments')) {
            $ids = $this->assignedDepartments->pluck('id')->map(fn ($id) => (int) $id)->all();
        } else {
            $ids = $this->assignedDepartments()->pluck('departments.id')->map(fn ($id) => (int) $id)->all();
        }

        if ($this->department_id !== null) {
            $ids[] = (int) $this->department_id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * P1-42 (WO-10): every department the user works in, as Department models: the
     * department_user rows first, then the legacy users.department_id if it is not
     * among them. Load `assignedDepartments` and `department` first on a list.
     *
     * @return \Illuminate\Support\Collection<int, Department>
     */
    public function allDepartments(): \Illuminate\Support\Collection
    {
        $departments = $this->assignedDepartments->values();

        if ($this->department !== null && ! $departments->contains('id', $this->department->id)) {
            $departments->push($this->department);
        }

        return $departments;
    }

    /**
     * Removed the FCM tokens relationship as it is no longer needed.
     */

    /**
     * Get the user's full name.
     *
     * @return string
     */
    public function getFullNameAttribute(): string
    {
        $name = $this->first_name;
        if ($this->middle_name) {
            $name .= ' ' . $this->middle_name;
        }
        $name .= ' ' . $this->last_name;

        return $name;
    }
}
