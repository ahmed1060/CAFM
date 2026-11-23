<?php

namespace Tests\Unit;

use App\Models\WorkOrder;
use App\Services\WorkOrderPhotoAttachmentService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkOrderPhotoAttachmentServiceTest extends TestCase
{
    public function test_throws_when_tmp_file_missing(): void
    {
        Storage::fake('tmp');
        Storage::fake('public');

        $workOrder = WorkOrder::make([
            'id' => 99,
            'created_by' => 1,
        ]);

        $this->expectException(ValidationException::class);

        app(WorkOrderPhotoAttachmentService::class)->attachFromTmpPaths($workOrder, [
            'missing-folder/photo.jpg',
        ]);
    }
}
