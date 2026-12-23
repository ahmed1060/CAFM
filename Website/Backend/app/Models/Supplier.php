<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * V7 parts catalog: a company's supplier of spare parts, found again by its cleaned name.
 */
class Supplier extends Model
{
    protected $fillable = [
        'is_test_data',
        'company_id',
        'name',
        'name_key',
        'phone',
        'email',
        'note',
    ];

    protected $casts = [
        'is_test_data' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function partLinks(): HasMany
    {
        return $this->hasMany(SparePartSupplier::class);
    }
}
