<?php

namespace App\Mail;

use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderSparePartsRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * P1-35 (FRM-17): tells the company's procurement address that a technician asked for parts.
 */
class SparePartsRequestMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public WorkOrder $workOrder, public WorkOrderSparePartsRequest|WorkOrderPart $partsRequest)
    {
        $this->afterCommit();
    }

    public function build(): self
    {
        $this->workOrder->loadMissing('site');
        $siteName = $this->workOrder->site?->getTranslation('name', 'en') ?? '';

        $rows = [
            'Work order' => (string) $this->workOrder->wo_number,
            'Site' => $siteName,
            'Part' => (string) $this->partsRequest->part_name,
            'Quantity' => (string) $this->partsRequest->quantity,
            'Reason' => (string) ($this->partsRequest->reason ?? ''),
            'Needed by' => (string) ($this->partsRequest->estimated_delivery ?? ''),
        ];

        $html = '<p>A spare parts request was made in CAFM.</p><table>';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td><strong>' . e($label) . '</strong></td><td>' . e($value) . '</td></tr>';
        }
        $html .= '</table>';

        return $this->subject('Spare parts request for work order ' . $this->workOrder->wo_number)
            ->html($html);
    }
}
