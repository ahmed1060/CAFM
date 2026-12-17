<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * P1-37 (plan 1.I step 7): raised (reported, never thrown at a user) when many queued jobs
 * failed in a short time, so the error tracker and the log show it.
 */
class FailedJobsSpike extends RuntimeException
{
}
