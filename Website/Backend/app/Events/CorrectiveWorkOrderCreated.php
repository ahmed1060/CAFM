<?php

namespace App\Events;

use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CorrectiveWorkOrderCreated
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public WorkOrder $workOrder;
    public ?User $creator;

    public function __construct(WorkOrder $workOrder, ?User $creator = null)
    {
        $this->workOrder = $workOrder;
        $this->creator = $creator;
    }
}
