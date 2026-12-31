<?php

namespace App\Jobs;

use App\Models\SystemLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Since step 5.3 a line is written with its change, not by a job. This stays for the lines already
 * waiting in the queue when that version is installed, and can go in the version after it.
 */
class RecordSystemLogJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public array $payload
    ) {
    }

    public function handle(): void
    {
        $data = $this->payload;

        if (empty($data['uuid'])) {
            $data['uuid'] = (string) Str::uuid();
        }

        SystemLog::query()->create([
            'uuid' => $data['uuid'],
            'subject_id' => $data['subject_id'] ?? null,
            'subject_type' => $data['subject_type'] ?? null,
            'actor_id' => $data['actor_id'] ?? null,
            'actor_type' => $data['actor_type'] ?? null,
            'action' => $data['action'],
            'old_values' => $data['old_values'] ?? null,
            'new_values' => $data['new_values'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'site_id' => $data['site_id'] ?? null,
            'company_id' => $data['company_id'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'created_at' => $data['created_at'] ?? now(),
        ]);
    }
}
