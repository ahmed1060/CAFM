<?php

namespace Tests\Concerns;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Step 5.3: in every test of the whole suite, a request that changed something must have left a line
 * in the audit log. A new feature that forgets its line fails its own tests.
 */
trait ChecksAuditLog
{
    /** Not changes of the system's data: how it works, or a copy of what is logged elsewhere. */
    private array $tablesWithoutAudit = [
        'cache', 'cache_locks', 'sessions', 'jobs', 'failed_jobs', 'job_batches', 'number_sequences',
        'personal_access_tokens', 'user_device_tokens', 'device_tokens',
        'notifications', 'scheduled_summary_sends',
    ];

    /** Addresses that write and still need no line, each with its reason. */
    private array $addressesWithoutAudit = [
        // Which phone gets the notifications of the person who is signed in.
        'POST api/v1/auth/device-tokens', 'DELETE api/v1/auth/device-tokens',
        // The two-step code was only sent. Signing in with it leaves the line.
        'POST api/v1/auth/login', 'POST api/v1/auth/2fa/send',
        // The code of a password reset was right. Asking for it and the new password leave lines.
        'POST api/v1/auth/verify-reset-otp',
    ];

    private ?array $written = null;

    protected function watchWrites(): void
    {
        DB::listen(function (QueryExecuted $query): void {
            if ($this->written !== null && preg_match('/^\s*(?:insert(?: ignore)? into|update|delete from|replace into) `?(\w+)`?/i', $query->sql, $match)) {
                $this->written[$match[1]] = true;
            }
        });
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $changes = in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        $this->written = $changes ? [] : null;
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        $written = array_diff(array_keys($this->written ?? []), $this->tablesWithoutAudit);
        $this->written = null;
        $address = ($route = $this->app->make(Request::class)->route()) ? strtoupper($method).' '.$route->uri() : $uri;
        if ($changes && getenv('AUDIT_COLLECT')) {
            file_put_contents(getenv('AUDIT_COLLECT'), json_encode([$address, $response->getStatusCode(), array_values($written), $this->name()])."\n", FILE_APPEND | LOCK_EX);
        }

        if ($written !== [] && $response->isSuccessful() && ! in_array('system_logs', $written, true) && ! in_array($address, $this->addressesWithoutAudit, true)) {
            $this->fail("$address changed ".implode(', ', $written).' and left no line in the audit log. A model gets its lines from the Audited trait (step 5.3).');
        }

        return $response;
    }
}
