<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $title = null;
        $content = null;

        try {
            $title = method_exists($this->resource, 'getTranslations')
                ? $this->getTranslations('title')
                : $this->title;
            $content = method_exists($this->resource, 'getTranslations')
                ? $this->getTranslations('content')
                : $this->content;
        } catch (\Throwable) {
            $title = $this->title;
            $content = $this->content;
        }

        if (is_string($title)) {
            $title = ['en' => $title, 'ar' => $title];
        }
        if (is_string($content) || $content === null) {
            $text = is_string($content) ? $content : '';
            $content = ['en' => $text, 'ar' => $text];
        }

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $title,
            'content' => $content,
            'reference_id' => $this->reference_id,
            'reference_type' => $this->reference_type,
            'reference_kind' => $this->reference_kind,
            'status' => $this->status,
            'is_global' => $this->is_global,
            'read_at' => $this->read_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
            'delivery_statuses' => $this->delivery_statuses,
        ];
    }
}
