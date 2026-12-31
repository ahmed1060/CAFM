<?php

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AuditedBelongsToMany extends BelongsToMany
{
    use LogsLinks;
}
