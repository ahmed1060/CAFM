<?php

namespace App\Exports\Concerns;

use Illuminate\Database\Eloquent\Model;

trait BuildsTranslatableLabels
{
    /**
     * @return array{en: string, ar: string}
     */
    protected function translationPair(Model $model, string $field): array
    {
        if (method_exists($model, 'getTranslation')) {
            return [
                'en' => (string) ($model->getTranslation($field, 'en', false) ?? ''),
                'ar' => (string) ($model->getTranslation($field, 'ar', false) ?? ''),
            ];
        }

        $raw = $model->getAttributes()[$field] ?? '';
        $plain = is_string($raw) ? trim($raw) : '';

        return [
            'en' => $plain,
            'ar' => $plain,
        ];
    }

    protected function displayLabel(int $id, string $en, string $ar): string
    {
        return $id . ' - ' . trim($en) . ' | ' . trim($ar);
    }
}
