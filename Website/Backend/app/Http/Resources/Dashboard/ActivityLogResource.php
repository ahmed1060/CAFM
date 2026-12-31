<?php

namespace App\Http\Resources\Dashboard;

use App\Support\Audit\AuditReader;
use Illuminate\Http\Request;

/** A line of the activity log in words, on top of what the line holds (step 5.3). */
class ActivityLogResource extends SystemLogResource
{
    public function toArray(Request $request): array
    {
        $reader = app(AuditReader::class);

        return [
            ...parent::toArray($request),
            'subject' => $reader->subject($this->resource),
            'changes' => $reader->changes($this->resource),
            'site_name' => $this->site?->name,
            'company_name' => $this->company?->name,
        ];
    }
}
