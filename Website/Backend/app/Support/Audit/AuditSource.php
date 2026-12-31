<?php

namespace App\Support\Audit;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

/**
 * Who stands behind a change made in the background (decision A6): the person whose request put the
 * job on the queue, or else "System" with the name of the job or command.
 */
class AuditSource
{
    private const ACTOR = 'audit.actor_id';

    private const SOURCE = 'audit.source';

    /** Laravel calls it when a job is put on the queue; what is added travels with the job. */
    public static function dehydrating(\Illuminate\Log\Context\Repository $context): void
    {
        $id = (request()?->user() ?? Auth::user())?->getAuthIdentifier();
        if ($id !== null) {
            $context->addHidden(self::ACTOR, (int) $id);
        }
    }

    public static function running(string $name): void
    {
        Context::addHidden(self::SOURCE, class_basename($name));
    }

    public static function actorId(): ?int
    {
        return Context::getHidden(self::ACTOR);
    }

    public static function name(): ?string
    {
        return Context::getHidden(self::SOURCE);
    }

    /** Runs a change on behalf of someone who isn't signed in yet, such as a password reset. */
    public static function as(int $userId, \Closure $change): mixed
    {
        return Context::scope($change, [], [self::ACTOR => $userId]);
    }
}
