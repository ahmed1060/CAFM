<?php

namespace App\Models;

use App\Traits\UseBaseQueryBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Department extends Model
{
    use HasFactory;
    use HasTranslations;
    use UseBaseQueryBuilder;
    use SoftDeletes;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    protected $translatable = [
        'name',
        'description',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
        'active',
    ];

    /**
     * Filterable attributes for BaseQueryBuilder filtering.
     *
     * @var array
     */
    public $filterable = [
        'active',
    ];

    /**
     * Searchable attributes for BaseQueryBuilder search.
     *
     * @var array
     */
    public $searchable = [
        'name',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'active' => 'boolean',
    ];

    /**
     * Get users whose primary department_id points at this department (legacy single-dept).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Users assigned to this department via department_user (multi-department).
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'department_user')->withTimestamps();
    }

    /**
     * P1-19 (D5): the Maintenance department, where a request with no department lands.
     * Departments are still shared across companies until P1-30 adds the company owner,
     * so this is the oldest active department named "Maintenance" in English.
     */
    public static function maintenance(): ?self
    {
        return static::query()
            ->where('active', true)
            ->where('name->en', 'Maintenance')
            ->orderBy('id')
            ->first();
    }
}
