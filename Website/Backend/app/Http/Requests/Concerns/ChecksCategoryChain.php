<?php

namespace App\Http\Requests\Concerns;

use App\Support\AssetCategoryHierarchy;
use Illuminate\Validation\Validator;

/**
 * P1-33 (INT-25): the category, sub category and type sent with an asset or checklist must
 * each be of their own level and sit under one another.
 */
trait ChecksCategoryChain
{
    protected function addCategoryChainErrors(Validator $validator): void
    {
        $id = function (string ...$fields): ?int {
            foreach ($fields as $field) {
                $value = $this->input($field);
                if ($value !== null && ! (is_string($value) && trim($value) === '')) {
                    return (int) $value;
                }
            }

            return null;
        };

        $typeField = $this->filled('type_id') ? 'type_id' : 'asset_type_id';
        $problems = AssetCategoryHierarchy::chainProblems(
            $id('category_id'),
            $id('sub_category_id'),
            $id('type_id', 'asset_type_id'),
        );

        foreach ($problems as $field => $message) {
            $validator->errors()->add($field === 'type_id' ? $typeField : $field, $message);
        }
    }
}
