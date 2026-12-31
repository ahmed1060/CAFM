<?php

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Relations\MorphToMany;

class AuditedMorphToMany extends MorphToMany
{
    use LogsLinks;
}
